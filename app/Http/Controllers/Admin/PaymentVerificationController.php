<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderInventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentVerificationController extends Controller
{
    private const REVIEWABLE_ORDER_STATUSES = [
        Order::STATUS_PENDING,
        Order::STATUS_AWAITING_PAYMENT,
        Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
        Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
    ];

    private const REVIEWABLE_PAYMENT_STATUSES = ['unpaid', 'pending_verification', 'rejected'];

    private const CHECKLIST_ITEMS = [
        'amount-matches',
        'destination-matches',
        'evidence-clear',
    ];

    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        $status = $request->query('status', 'pending');
        abort_unless(is_string($status) && in_array($status, ['pending', 'approved', 'rejected', 'all'], true), 404);

        $query = Payment::query()->with('order');
        if ($status === Payment::STATUS_PENDING) {
            $query
                ->where('status', Payment::STATUS_PENDING)
                ->whereHas('order', fn (Builder $orderQuery) => $this->constrainReviewableOrder($orderQuery));
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $paymentRecords = $query->orderByDesc('uploaded_at')->orderByDesc('id')->get();
        $payments = $paymentRecords
            ->map(fn (Payment $payment): array => $this->presentPayment($payment))
            ->all();
        $selectedId = $request->query('payment');
        $selectedPayment = collect($payments)->firstWhere('id', (string) $selectedId)
            ?? collect($payments)->first();

        return view('admin.payment-verification.index', [
            'payments' => $payments,
            'selectedPayment' => $selectedPayment,
            'selectedStatus' => $status,
            'metrics' => [
                'pending' => Payment::query()
                    ->where('status', Payment::STATUS_PENDING)
                    ->whereHas('order', fn (Builder $orderQuery) => $this->constrainReviewableOrder($orderQuery))
                    ->count(),
                'approved' => Payment::query()
                    ->where('status', Payment::STATUS_APPROVED)
                    ->whereDate('reviewed_at', today())
                    ->count(),
                'rejected' => Payment::query()
                    ->where('status', Payment::STATUS_REJECTED)
                    ->whereDate('reviewed_at', today())
                    ->count(),
            ],
            'activeAdminNav' => 'payment-verification',
        ]);
    }

    public function review(Request $request, Payment $payment, OrderInventoryService $inventory): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $request->validate([
            'decision' => ['required', Rule::in([Payment::STATUS_APPROVED, Payment::STATUS_REJECTED])],
            'verification' => ['required_if:decision,approved', 'array'],
            'verification.*' => ['required', Rule::in(self::CHECKLIST_ITEMS)],
            'review_note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ]);

        if ($validated['decision'] === Payment::STATUS_APPROVED
            && array_diff(self::CHECKLIST_ITEMS, $validated['verification'] ?? []) !== []) {
            return back()
                ->withErrors(['verification' => 'Seluruh pemeriksaan bukti pembayaran harus diselesaikan.'])
                ->withInput();
        }

        DB::transaction(function () use ($request, $payment, $validated, $inventory): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($lockedPayment->status === Payment::STATUS_PENDING, 409);

            $order = Order::query()->lockForUpdate()->findOrFail($lockedPayment->order_id);
            $decision = $validated['decision'];
            $reviewNote = $validated['review_note'] ?? null;
            abort_unless(
                in_array($order->status, self::REVIEWABLE_ORDER_STATUSES, true),
                409,
                'Pembayaran tidak dapat diproses karena pesanan sudah memasuki tahap pengemasan atau serah terima.'
            );
            abort_unless(
                in_array($order->payment_status, self::REVIEWABLE_PAYMENT_STATUSES, true),
                409,
                'Status pembayaran pesanan tidak lagi menunggu pemeriksaan.'
            );
            if ($decision === Payment::STATUS_REJECTED) {
                $approvedPayment = $order->payments()
                    ->where('status', Payment::STATUS_APPROVED)
                    ->where('id', '!=', $lockedPayment->id)
                    ->lockForUpdate()
                    ->first();
                abort_unless(
                    $approvedPayment === null,
                    409,
                    'Pembayaran tidak dapat ditolak karena ada pembayaran lain yang sudah disetujui.'
                );
            }
            if ($decision === Payment::STATUS_APPROVED) {
                $approvedPayment = $order->payments()
                    ->where('status', Payment::STATUS_APPROVED)
                    ->where('id', '!=', $lockedPayment->id)
                    ->lockForUpdate()
                    ->first();
                abort_unless(
                    $approvedPayment === null,
                    409,
                    'Pembayaran tidak dapat disetujui karena ada pembayaran lain yang sudah disetujui.'
                );

                abort_unless(
                    $lockedPayment->amount === $order->total_amount
                        && $lockedPayment->evidence_path
                        && Storage::disk('local')->exists($lockedPayment->evidence_path),
                    409
                );
                abort_unless(
                        in_array($order->prescription_status, [
                            'not_required',
                            'approved',
                            'pending',
                            'resubmission_requested',
                        ], true),
                        409,
                        'Status resep pesanan tidak memungkinkan pembayaran disetujui.'
                );
            }

            $lockedPayment->update([
                'status' => $decision,
                'reviewer_id' => $request->user()->id,
                'review_note' => $reviewNote,
                'rejection_reason' => $decision === Payment::STATUS_REJECTED ? $reviewNote : null,
                'reviewed_at' => now(),
                'paid_at' => $decision === Payment::STATUS_APPROVED ? now() : null,
            ]);

            if ($decision === Payment::STATUS_APPROVED) {
                $nextOrderStatus = match ($order->prescription_status) {
                    'pending', 'resubmission_requested' => Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
                    default => Order::STATUS_PROCESSING,
                };
                $order->update([
                    'payment_status' => 'paid',
                    'payment_verified_at' => now(),
                    'status' => $nextOrderStatus,
                    'rejection_reason' => null,
                ]);

                if ($nextOrderStatus === Order::STATUS_PROCESSING) {
                    $inventory->deductForProcessing($order->id);
                }
            } else {
                $order->update([
                    'payment_status' => 'rejected',
                    'status' => in_array($order->prescription_status, ['pending', 'resubmission_requested'], true)
                        ? Order::STATUS_AWAITING_PRESCRIPTION_REVIEW
                        : Order::STATUS_AWAITING_PAYMENT,
                    'rejection_reason' => $reviewNote,
                ]);
            }
        });

        return redirect()
            ->route('admin.payment-verification', ['status' => 'all', 'payment' => $payment->id])
            ->with('status', 'Keputusan pembayaran berhasil disimpan.');
    }

    public function evidence(Request $request, Payment $payment): StreamedResponse
    {
        $this->ensureAdmin($request);
        abort_unless($payment->evidence_path && Storage::disk('local')->exists($payment->evidence_path), 404);

        return Storage::disk('local')->response(
            $payment->evidence_path,
            basename($payment->evidence_path),
            ['Content-Type' => Storage::disk('local')->mimeType($payment->evidence_path) ?? 'application/octet-stream']
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function presentPayment(Payment $payment): array
    {
        $order = $payment->order;
        $methodLabels = [
            'bank_transfer' => 'Transfer Bank',
            'ewallet' => 'E-Wallet',
            'cash' => 'Tunai',
        ];
        $canReview = $payment->status === Payment::STATUS_PENDING
            && in_array($order->status, self::REVIEWABLE_ORDER_STATUSES, true)
            && in_array($order->payment_status, self::REVIEWABLE_PAYMENT_STATUSES, true);

        return [
            'id' => (string) $payment->id,
            'orderCode' => $order->code,
            'customer' => $order->recipient_name,
            'method' => $methodLabels[$payment->method] ?? $payment->method,
            'destination' => $payment->destination_account ?? 'Belum ditentukan',
            'amount' => $order->total_amount,
            'evidenceAmount' => $payment->amount,
            'uploadedAt' => $payment->uploaded_at
                ? $payment->uploaded_at->format('d M Y, H.i').' WIB'
                : '-',
            'status' => $payment->status,
            'canReview' => $canReview,
            'reviewHint' => $order->status === Order::STATUS_CANCELLED
                ? 'Pesanan sudah dibatalkan; pembayaran ini tidak dapat diverifikasi.'
                : 'Pesanan tidak lagi berada pada tahap pemeriksaan pembayaran.',
            'proofFile' => $payment->evidence_path ? basename($payment->evidence_path) : 'Bukti belum tersedia',
            'evidenceAvailable' => $payment->evidence_path
                && Storage::disk('local')->exists($payment->evidence_path),
            'evidenceMimeType' => $payment->evidence_path
                ? Storage::disk('local')->mimeType($payment->evidence_path)
                : null,
            'evidenceUrl' => route('admin.payment-verification.evidence', $payment),
            'reference' => $payment->reference ?? '-',
            'reviewNote' => $payment->review_note ?? '',
        ];
    }

    private function constrainReviewableOrder(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::REVIEWABLE_ORDER_STATUSES)
            ->whereIn('payment_status', self::REVIEWABLE_PAYMENT_STATUSES);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
