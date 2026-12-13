<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Prescription;
use App\Services\OrderInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrdersController extends Controller
{
    private const VERIFICATION_ITEMS = [
        'patient-identity',
        'medicine-match',
        'prescription-valid',
    ];

    public function index(Request $request): View
    {
        $this->ensureAdmin($request);

        $orders = Order::query()
            ->with(['items', 'prescriptions'])
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Order $order): array => $this->presentOrder($order))
            ->all();
        $selectedId = $request->query('order');
        $ordersCollection = collect($orders);
        $requestedOrder = is_string($selectedId)
            ? $ordersCollection->firstWhere('id', $selectedId)
            : null;
        abort_if($selectedId !== null && $requestedOrder === null, 404);
        $selectedOrder = $requestedOrder
            ?? $ordersCollection->firstWhere('canReviewPrescription', true)
            ?? $ordersCollection->first();

        return view('admin.orders.index', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'activeAdminNav' => 'orders',
        ]);
    }

    public function process(Request $request, string $code, OrderInventoryService $inventory): RedirectResponse
    {
        $this->ensureAdmin($request);

        DB::transaction(function () use ($code, $inventory): void {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless(
                in_array($order->status, [Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PENDING], true)
                    && $order->payment_status === 'paid'
                    && in_array($order->prescription_status, ['not_required', 'approved'], true),
                409
            );

            $order->update(['status' => Order::STATUS_PROCESSING]);
            $inventory->deductForProcessing($order->id);
        });

        return $this->backToOrder($code, 'Pesanan berhasil ditandai untuk proses pengemasan.');
    }

    public function cancel(Request $request, string $code, OrderInventoryService $inventory): RedirectResponse
    {
        $this->ensureAdmin($request);

        DB::transaction(function () use ($code, $inventory): void {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless(
                ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true),
                409,
                $order->status === Order::STATUS_COMPLETED
                    ? 'Pesanan yang sudah selesai tidak dapat dibatalkan.'
                    : 'Pesanan sudah dibatalkan.'
            );

            $inventory->cancelOrder($order->id);
        });

        return $this->backToOrder($code, 'Pesanan berhasil dibatalkan dan stok obat yang telah dipotong dikembalikan.');
    }

    public function approvePrescription(Request $request, string $code, OrderInventoryService $inventory): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $request->validate([
            'verification' => ['required', 'array'],
            'verification.*' => ['required', Rule::in(self::VERIFICATION_ITEMS)],
            'review_note' => ['nullable', 'string', 'max:240'],
        ]);
        abort_unless(
            array_diff(self::VERIFICATION_ITEMS, $validated['verification']) === [],
            422,
            'Seluruh pemeriksaan resep harus diselesaikan.'
        );

        DB::transaction(function () use ($request, $code, $validated, $inventory): void {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless(
                ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)
                    && in_array($order->prescription_status, ['pending', 'resubmission_requested'], true),
                409
            );

            $prescription = $order->prescriptions()
                ->whereIn('status', [Prescription::STATUS_PENDING, Prescription::STATUS_RESUBMISSION_REQUESTED])
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(
                $prescription->file_path && Storage::disk('local')->exists($prescription->file_path),
                409
            );

            $prescription->update([
                'status' => Prescription::STATUS_APPROVED,
                'reviewer_id' => $request->user()->id,
                'review_note' => $validated['review_note'] ?? null,
                'rejection_reason' => null,
                'reviewed_at' => now(),
            ]);

            $nextOrderStatus = match ($order->payment_status) {
                'paid' => Order::STATUS_PROCESSING,
                'pending_verification' => Order::STATUS_AWAITING_PAYMENT_VERIFICATION,
                default => Order::STATUS_AWAITING_PAYMENT,
            };
            $order->update([
                'prescription_status' => Prescription::STATUS_APPROVED,
                'status' => $nextOrderStatus,
                'rejection_reason' => null,
            ]);

            if ($nextOrderStatus === Order::STATUS_PROCESSING) {
                $inventory->deductForProcessing($order->id);
            }
        });

        return $this->backToOrder($code, 'Resep disetujui dan status pesanan diperbarui.');
    }

    public function requestPrescriptionUpload(Request $request, string $code): RedirectResponse
    {
        $this->ensureAdmin($request);
        $validated = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $code, $validated): void {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless(
                ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)
                    && in_array($order->prescription_status, ['pending', 'resubmission_requested'], true),
                409
            );

            $prescription = $order->prescriptions()
                ->whereIn('status', [Prescription::STATUS_PENDING, Prescription::STATUS_RESUBMISSION_REQUESTED])
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            $prescription->update([
                'status' => Prescription::STATUS_RESUBMISSION_REQUESTED,
                'reviewer_id' => $request->user()->id,
                'review_note' => $validated['review_note'],
                'rejection_reason' => $validated['review_note'],
                'reviewed_at' => now(),
            ]);
            $order->update([
                'prescription_status' => Prescription::STATUS_RESUBMISSION_REQUESTED,
                'status' => Order::STATUS_AWAITING_PRESCRIPTION_REVIEW,
                'rejection_reason' => $validated['review_note'],
            ]);
        });

        return $this->backToOrder($code, 'Permintaan unggah ulang resep berhasil dicatat.');
    }

    public function prescriptionAttachment(Request $request, string $code, int $prescription): StreamedResponse
    {
        $this->ensureAdmin($request);
        $order = Order::query()->where('code', $code)->firstOrFail();
        $record = $order->prescriptions()->findOrFail($prescription);
        abort_unless($record->file_path && Storage::disk('local')->exists($record->file_path), 404);

        return Storage::disk('local')->response(
            $record->file_path,
            $record->original_filename ?? basename($record->file_path),
            ['Content-Type' => $record->mime_type ?? 'application/octet-stream']
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function presentOrder(Order $order): array
    {
        $prescription = $order->prescriptions->sortByDesc('id')->first();
        $hasPrescription = $order->prescription_status !== 'not_required';
        $prescriptionState = $prescription?->status ?? $order->prescription_status;
        $isTerminalOrder = in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true);
        $canReviewPrescription = ! $isTerminalOrder
            && in_array($order->prescription_status, ['pending', 'resubmission_requested'], true)
            && in_array($prescriptionState, ['pending', 'resubmission_requested'], true);
        $statusLabels = [
            'pending' => 'Menunggu Verifikasi APJ',
            'approved' => 'Resep Disetujui',
            'rejected' => 'Resep Ditolak',
            'resubmission_requested' => 'Menunggu Unggah Ulang',
            'not_required' => 'Obat Bebas',
        ];
        $paymentLabels = [
            'unpaid' => 'Belum bayar',
            'pending_verification' => 'Menunggu Verifikasi Pembayaran',
            'paid' => 'Dibayar',
            'rejected' => 'Pembayaran Ditolak',
            'refunded' => 'Dikembalikan',
        ];
        $orderStatusLabels = [
            Order::STATUS_PENDING => 'Menunggu Diproses',
            Order::STATUS_AWAITING_PAYMENT => 'Menunggu Pembayaran',
            Order::STATUS_AWAITING_PRESCRIPTION_REVIEW => 'Menunggu Verifikasi Resep',
            Order::STATUS_AWAITING_PAYMENT_VERIFICATION => 'Menunggu Verifikasi Pembayaran',
            Order::STATUS_PROCESSING => 'Sedang Dikemas',
            Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
            Order::STATUS_COMPLETED => 'Selesai',
            Order::STATUS_CANCELLED => 'Dibatalkan',
        ];
        $items = $order->items
            ->map(static fn ($item): string => $item->quantity.'x '.$item->medicine_name)
            ->implode(' + ');

        return [
            'id' => $order->code,
            'customer' => $order->recipient_name,
            'medicine' => $items,
            'hasPrescription' => $hasPrescription,
            'prescriptionStatus' => $order->status === Order::STATUS_CANCELLED
                ? 'Pesanan Dibatalkan'
                : ($statusLabels[$order->prescription_status] ?? $order->prescription_status),
            'prescriptionState' => $prescriptionState,
            'canReviewPrescription' => $canReviewPrescription,
            'prescriptionFileName' => $prescription?->original_filename,
            'prescriptionAvailable' => $prescription?->file_path
                && Storage::disk('local')->exists($prescription->file_path),
            'prescriptionUrl' => $prescription
                ? route('admin.orders.prescription.attachment', [$order->code, $prescription->id])
                : null,
            'canApprovePrescription' => $prescription
                && $canReviewPrescription
                && in_array($prescription->status, [Prescription::STATUS_PENDING, Prescription::STATUS_RESUBMISSION_REQUESTED], true)
                && $prescription->file_path
                && Storage::disk('local')->exists($prescription->file_path),
            'latestPrescriptionId' => $prescription?->id,
            'reviewNote' => $prescription?->review_note,
            'paymentStatus' => $paymentLabels[$order->payment_status] ?? $order->payment_status,
            'paymentTone' => $order->payment_status === 'paid' ? 'paid' : 'pending',
            'total' => $order->total_amount,
            'canProcess' => $order->payment_status === 'paid'
                && in_array($order->prescription_status, ['not_required', 'approved'], true)
                && in_array($order->status, [Order::STATUS_AWAITING_PAYMENT, Order::STATUS_PENDING], true),
            'canCancel' => ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true),
            'statusLabel' => $orderStatusLabels[$order->status] ?? $order->status,
            'prescriptionDate' => $prescription?->uploaded_at?->format('d F Y') ?? '-',
        ];
    }

    private function backToOrder(string $code, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.orders', ['order' => $code])
            ->with('status', $message);
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'admin', 403);
    }
}
