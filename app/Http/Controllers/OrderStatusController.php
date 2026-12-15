<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class OrderStatusController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $orderId = $request->session()->get('last_order_id');

        if ($request->user() !== null) {
            $ownedOrder = Order::query()
                ->where('user_id', $request->user()->id)
                ->whereKey($orderId)
                ->exists();

            if (! $ownedOrder) {
                $orderId = Order::query()
                    ->where('user_id', $request->user()->id)
                    ->latest('id')
                    ->value('id');
            }
        }

        if (! is_numeric($orderId)) {
            return redirect()->route('home')
                ->withErrors(['order' => 'Tidak ada pesanan yang dapat ditampilkan.']);
        }

        return $this->show($request, (string) $orderId);
    }

    public function show(Request $request, string $orderId): View
    {
        abort_unless(ctype_digit($orderId), 404);

        $order = Order::query()
            ->with(['items', 'payments', 'prescriptions'])
            ->findOrFail((int) $orderId);
        $this->ensureOrderAccess($request, $order);
        $latestPayment = $order->payments->sortByDesc('id')->first();
        $latestPrescription = $order->prescriptions->sortByDesc('id')->first();
        $paymentMethod = $order->payment_method ?? $latestPayment?->method;

        $orderData = [
            'id' => $order->id,
            'code' => $order->code,
            'customer_name' => $order->recipient_name,
            'contact_number' => $order->recipient_phone ?? '-',
            'pickup_method' => $order->pickup_method ?? 'pickup',
            'pickup_time' => $order->pickup_time ?? 'Belum dijadwalkan',
            'total' => $order->total_amount,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'payment_method' => $paymentMethod,
            'payment_record_status' => $latestPayment?->status,
            'payment_proof_uploaded' => $latestPayment?->evidence_path !== null,
            'can_upload_payment_proof' => $this->canUploadPaymentProof($order)
                && ($paymentMethod === null || in_array($paymentMethod, ['bank_transfer', 'ewallet'], true)),
            'prescription_status' => $latestPrescription?->status ?? $order->prescription_status,
            'items' => $order->items->map(static fn ($item): string => $item->quantity.'x '.$item->medicine_name),
        ];

        return view('order.status', [
            'order' => $orderData,
            'paymentSecondsRemaining' => null,
        ]);
    }

    public function uploadPaymentProof(Request $request, string $orderId): RedirectResponse|JsonResponse
    {
        abort_unless(ctype_digit($orderId), 404);

        $order = Order::query()->findOrFail((int) $orderId);
        $this->ensureOrderAccess($request, $order);

        if ($order->payment_method === 'cash') {
            return $this->paymentProofConflict(
                $request,
                $order,
                'Bukti hanya dapat diunggah untuk pembayaran transfer bank atau E-Wallet.'
            );
        }

        $methodIsAlreadySelected = in_array($order->payment_method, ['bank_transfer', 'ewallet'], true);
        $validated = $request->validate([
            'payment_method' => [
                Rule::requiredIf(! $methodIsAlreadySelected),
                'nullable',
                Rule::in(['bank_transfer', 'ewallet']),
            ],
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'payment_method.required' => 'Pilih metode transfer bank atau E-Wallet.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'payment_proof.required' => 'Pilih bukti pembayaran untuk diunggah.',
            'payment_proof.file' => 'Berkas bukti pembayaran tidak valid.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berupa JPG, PNG, atau PDF.',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ]);

        $paymentMethod = $methodIsAlreadySelected
            ? $order->payment_method
            : $validated['payment_method'];

        if (! $this->canUploadPaymentProof($order)) {
            return $this->paymentProofConflict(
                $request,
                $order,
                'Bukti pembayaran tidak dapat diunggah karena pesanan sudah dibayar, dibatalkan, atau tidak lagi menunggu pembayaran.'
            );
        }

        $path = $request->file('payment_proof')->store('payment-proofs/'.$order->id, 'local');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Bukti pembayaran gagal disimpan ke storage privat.');
        }

        try {
            $result = DB::transaction(function () use ($request, $order, $paymentMethod, $path): ?array {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
                $this->ensureOrderAccess($request, $lockedOrder);

                if (! $this->canUploadPaymentProof($lockedOrder)
                    || ! in_array($paymentMethod, ['bank_transfer', 'ewallet'], true)
                    || ($lockedOrder->payment_method !== null
                        && $lockedOrder->payment_method !== $paymentMethod)) {
                    return null;
                }

                $approvedPayment = $lockedOrder->payments()
                    ->where('status', Payment::STATUS_APPROVED)
                    ->lockForUpdate()
                    ->first();
                if ($approvedPayment !== null) {
                    return null;
                }

                $payment = $lockedOrder->payments()
                    ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_REJECTED])
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();
                $previousEvidencePath = $payment?->evidence_path;
                $paymentData = [
                    'method' => $paymentMethod,
                    'status' => Payment::STATUS_PENDING,
                    'amount' => $lockedOrder->total_amount,
                    'evidence_path' => $path,
                    'reviewer_id' => null,
                    'review_note' => null,
                    'rejection_reason' => null,
                    'uploaded_at' => now(),
                    'reviewed_at' => null,
                    'paid_at' => null,
                ];

                if ($payment === null) {
                    $lockedOrder->payments()->create($paymentData);
                } else {
                    $payment->update($paymentData);
                }

                $nextOrderStatus = in_array(
                    $lockedOrder->prescription_status,
                    ['pending', 'resubmission_requested'],
                    true
                )
                    ? Order::STATUS_AWAITING_PRESCRIPTION_REVIEW
                    : Order::STATUS_AWAITING_PAYMENT_VERIFICATION;
                $lockedOrder->update([
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'pending_verification',
                    'status' => $nextOrderStatus,
                ]);

                return ['previous_evidence_path' => $previousEvidencePath];
            }, 3);
        } catch (Throwable $exception) {
            $this->deletePrivateEvidence($path, 'New payment evidence could not be removed after a failed upload transaction.');
            throw $exception;
        }

        if ($result === null) {
            $this->deletePrivateEvidence($path, 'Payment evidence could not be removed after the order became ineligible.');

            return $this->paymentProofConflict(
                $request,
                $order,
                'Status pesanan berubah. Muat ulang halaman status dan periksa kembali sebelum mengunggah bukti.'
            );
        }

        $this->deletePrivateEvidence(
            $result['previous_evidence_path'],
            'Replaced payment evidence could not be removed from private storage.'
        );

        return redirect()
            ->route('status.pesanan.detail', $order->id)
            ->with('success', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.');
    }

    private function canUploadPaymentProof(Order $order): bool
    {
        return in_array($order->status, [
            Order::STATUS_PENDING,
            Order::STATUS_AWAITING_PAYMENT,
            Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
            Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
        ], true)
            && in_array($order->payment_status, ['unpaid', 'pending_verification', 'rejected'], true)
            && $order->prescription_status !== 'rejected';
    }

    private function ensureOrderAccess(Request $request, Order $order): void
    {
        $isAuthenticatedOwner = $order->user_id !== null
            && (int) $request->user()?->id === (int) $order->user_id;
        $isGuestSessionOrder = $request->user() === null
            && $order->user_id === null
            && (int) $request->session()->get('last_order_id') === $order->id;

        abort_unless($isAuthenticatedOwner || $isGuestSessionOrder, 404);
    }

    private function paymentProofConflict(Request $request, Order $order, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 409);
        }

        return redirect()
            ->route('status.pesanan.detail', $order->id)
            ->withErrors(['payment_proof' => $message]);
    }

    private function deletePrivateEvidence(?string $path, string $logMessage): void
    {
        if ($path !== null
            && Storage::disk('local')->exists($path)
            && ! Storage::disk('local')->delete($path)) {
            Log::warning($logMessage, ['path' => $path]);
        }
    }
}
