<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PharmacyProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PickupHandoverController extends Controller
{
    private const CHECKLIST_ITEMS = [
        'order-code',
        'recipient-identity',
        'usage-instructions',
    ];

    public function index(Request $request): View
    {
        $this->ensureAdmin($request);
        $selectedStatus = $request->query('status', 'ready');
        abort_unless(is_string($selectedStatus) && in_array($selectedStatus, ['ready', 'preparing', 'completed'], true), 404);

        $profileName = PharmacyProfile::query()->active()->value('name') ?? 'Apotek Karya Sehat';
        $orders = Order::query()
            ->with('items')
            ->where(function ($query): void {
                $query->where(function ($ready): void {
                    $ready->where('status', Order::STATUS_READY_FOR_PICKUP)
                        ->where('pickup_status', 'ready');
                })->orWhere(function ($completed): void {
                    $completed->where('status', Order::STATUS_COMPLETED)
                        ->where('pickup_status', 'completed');
                })->orWhere(function ($preparing): void {
                    $preparing->where('status', Order::STATUS_PROCESSING)
                        ->where('pickup_status', 'not_ready');
                });
            })
            ->orderByDesc('ready_for_pickup_at')
            ->orderByDesc('placed_at')
            ->get()
            ->map(fn (Order $order): array => $this->presentOrder($order, $profileName))
            ->all();
        $filteredOrders = array_values(array_filter(
            $orders,
            static fn (array $order): bool => $order['status'] === $selectedStatus
        ));
        $selectedId = $request->query('order');
        $selectedOrder = collect($filteredOrders)->firstWhere('id', $selectedId)
            ?? collect($filteredOrders)->first()
            ?? collect($orders)->firstWhere('id', $selectedId);

        return view('admin.pickup-handover.index', [
            'orders' => $filteredOrders,
            'selectedOrder' => $selectedOrder,
            'selectedStatus' => $selectedStatus,
            'filterCounts' => [
                'ready' => count(array_filter($orders, static fn (array $order): bool => $order['status'] === 'ready')),
                'preparing' => count(array_filter($orders, static fn (array $order): bool => $order['status'] === 'preparing')),
                'completed' => count(array_filter($orders, static fn (array $order): bool => $order['status'] === 'completed')),
            ],
            'metrics' => [
                'preparing' => Order::query()
                    ->where('status', Order::STATUS_PROCESSING)
                    ->where('pickup_status', 'not_ready')
                    ->count(),
                'ready' => Order::query()
                    ->where('status', Order::STATUS_READY_FOR_PICKUP)
                    ->where('pickup_status', 'ready')
                    ->count(),
                'completedToday' => Order::query()
                    ->where('status', Order::STATUS_COMPLETED)
                    ->where('pickup_status', 'completed')
                    ->whereDate('picked_up_at', today())
                    ->count(),
            ],
            'activeAdminNav' => 'pickup-handover',
        ]);
    }

    public function complete(Request $request, string $code): Response
    {
        $this->ensureAdmin($request);
        $validated = $request->validate([
            'checks' => ['required', 'array'],
            'checks.*' => ['required', 'in:'.implode(',', self::CHECKLIST_ITEMS)],
        ], [
            'checks.required' => 'Centang semua item daftar periksa sebelum menyelesaikan serah terima.',
            'checks.array' => 'Daftar periksa serah terima tidak valid.',
            'checks.*.required' => 'Daftar periksa serah terima tidak valid.',
            'checks.*.in' => 'Daftar periksa serah terima tidak valid.',
        ]);
        if (array_diff(self::CHECKLIST_ITEMS, $validated['checks']) !== []) {
            $message = 'Centang semua item daftar periksa sebelum menyelesaikan serah terima.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['checks' => [$message]],
                ], 422);
            }

            return redirect()
                ->route('admin.pickup-handover', ['status' => 'ready', 'order' => $code])
                ->withErrors(['checks' => $message])
                ->withInput();
        }

        $completed = DB::transaction(function () use ($code): bool {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            if (! $this->canComplete($order)) {
                return false;
            }

            $order->update([
                'status' => Order::STATUS_COMPLETED,
                'pickup_status' => 'completed',
                'picked_up_at' => now(),
                'picked_up_by' => $order->recipient_name,
            ]);

            return true;
        });

        if (! $completed) {
            $message = 'Pesanan belum dapat diselesaikan. Pastikan statusnya siap diambil, pembayaran lunas, dan resep disetujui atau tidak diwajibkan.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 409);
            }

            return redirect()
                ->route('admin.pickup-handover', ['status' => 'ready', 'order' => $code])
                ->with('error', $message);
        }

        return redirect()
            ->route('admin.pickup-handover', ['status' => 'completed', 'order' => $code])
            ->with('status', 'Serah terima dan waktu pengambilan berhasil disimpan.');
    }

    public function markReady(Request $request, string $code): RedirectResponse
    {
        $this->ensureAdmin($request);

        DB::transaction(function () use ($code): void {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless(
                $order->status === Order::STATUS_PROCESSING
                    && $order->pickup_status === 'not_ready'
                    && $order->payment_status === 'paid'
                    && in_array($order->prescription_status, ['not_required', 'approved'], true),
                409
            );

            $order->update([
                'status' => Order::STATUS_READY_FOR_PICKUP,
                'pickup_status' => 'ready',
                'ready_for_pickup_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.pickup-handover', ['status' => 'ready', 'order' => $code])
            ->with('status', 'Pesanan berhasil ditandai siap diambil.');
    }

    public function recordReminder(Request $request, string $code): RedirectResponse
    {
        $this->ensureAdmin($request);

        $whatsappUrl = DB::transaction(function () use ($request, $code): ?string {
            $order = Order::query()->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless(
                $order->pickup_status === 'ready'
                    && $order->status === Order::STATUS_READY_FOR_PICKUP
                    && $order->payment_status === 'paid'
                    && in_array($order->prescription_status, ['not_required', 'approved'], true)
                    && ! in_array($order->status, [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true),
                409
            );

            $rawPhone = filled($order->recipient_phone)
                ? $order->recipient_phone
                : $order->customer?->phone;
            $phone = $this->normalizeWhatsappNumber($rawPhone);

            if ($phone === null) {
                return null;
            }

            $order->update([
                'reminder_requested_at' => now(),
                'reminder_requested_by' => $request->user()->id,
            ]);

            $profileName = PharmacyProfile::query()->active()->value('name') ?? 'Apotek Karya Sehat';
            $message = $this->buildReminderMessage($order, $profileName);
            $query = http_build_query([
                'phone' => $phone,
                'text' => $message,
                'type' => 'phone_number',
                'app_absent' => '0',
            ], '', '&', PHP_QUERY_RFC3986);

            return 'https://api.whatsapp.com/send/?'.$query;
        });

        if ($whatsappUrl === null) {
            return redirect()
                ->route('admin.pickup-handover', ['status' => 'ready', 'order' => $code])
                ->with('error', 'Pengingat WhatsApp tidak dapat dibuat karena nomor pelanggan kosong atau tidak valid. Perbarui nomor pada data pesanan atau profil pelanggan.');
        }

        return redirect()->away($whatsappUrl);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentOrder(Order $order, string $profileName): array
    {
        $pickupTime = $order->status === Order::STATUS_COMPLETED
            ? $order->picked_up_at
            : $order->ready_for_pickup_at;
        $status = match ($order->status) {
            Order::STATUS_COMPLETED => 'completed',
            Order::STATUS_READY_FOR_PICKUP => 'ready',
            default => 'preparing',
        };
        $prescriptionStatus = [
            'not_required' => 'Tidak memerlukan resep',
            'pending' => 'Menunggu verifikasi',
            'approved' => 'Terverifikasi APJ',
            'rejected' => 'Resep ditolak',
            'resubmission_requested' => 'Menunggu unggah ulang',
        ][$order->prescription_status] ?? $order->prescription_status;
        $paymentStatus = [
            'unpaid' => 'Belum dibayar',
            'pending_verification' => 'Menunggu verifikasi',
            'paid' => 'Lunas (Rp '.number_format($order->total_amount, 0, ',', '.').')',
            'rejected' => 'Pembayaran ditolak',
            'refunded' => 'Dikembalikan',
        ][$order->payment_status] ?? $order->payment_status;
        $items = $order->items
            ->map(static fn ($item): string => $item->medicine_name.' ('.$item->quantity.' '.$item->unit.')')
            ->implode(', ');

        return [
            'id' => $order->code,
            'recipient' => $order->recipient_name,
            'phone' => $order->recipient_phone ?? '-',
            'items' => $items,
            'schedule' => $pickupTime
                ? $pickupTime->format('d M Y, H.i').' WIB'
                : 'Belum dijadwalkan',
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'prescriptionStatus' => $prescriptionStatus,
            'location' => 'Loket resep '.$profileName,
            'pickupNote' => $order->notes ?? $order->rejection_reason ?? 'Tidak ada catatan khusus.',
            'canMarkReady' => $status === 'preparing'
                && $order->pickup_status === 'not_ready'
                && $order->payment_status === 'paid'
                && in_array($order->prescription_status, ['not_required', 'approved'], true),
            'canComplete' => $this->canComplete($order),
            'reminderRequestedAt' => $order->reminder_requested_at?->format('d M Y, H.i'),
            'completed' => $status === 'completed',
        ];
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }

    private function canComplete(Order $order): bool
    {
        return $order->status === Order::STATUS_READY_FOR_PICKUP
            && $order->pickup_status === 'ready'
            && $order->payment_status === 'paid'
            && in_array($order->prescription_status, ['not_required', 'approved'], true);
    }

    private function normalizeWhatsappNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone ?? '');

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        } elseif (! str_starts_with($digits, '62')) {
            return null;
        }

        return preg_match('/^62[0-9]{8,13}$/', $digits) === 1 ? $digits : null;
    }

    private function buildReminderMessage(Order $order, string $profileName): string
    {
        $message = 'Halo, pesanan '.$order->code.' sudah siap diambil.';
        $schedule = $this->pickupSchedule($order);

        if ($schedule !== null) {
            $message .= ' Jadwal: '.$schedule.'.';
        }

        $message .= ' Lokasi: Loket resep '.$profileName.'.';
        $message .= ' Mohon tunjukkan kode pesanan saat pengambilan. Terima kasih.';

        return $message;
    }

    private function pickupSchedule(Order $order): ?string
    {
        if ($order->ready_for_pickup_at !== null) {
            return $order->ready_for_pickup_at->format('d M Y, H.i').' WIB';
        }

        $start = $order->pickup_window_start;
        $end = $order->pickup_window_end;

        if ($start !== null && $end !== null) {
            return $start->format('d M Y, H.i').'–'.$end->format('H.i').' WIB';
        }

        if ($start !== null) {
            return $start->format('d M Y, H.i').' WIB';
        }

        if ($end !== null) {
            return $end->format('d M Y, H.i').' WIB';
        }

        return null;
    }
}
