<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Order;
use App\Models\Prescription;
use App\Services\MedicineCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index(Request $request, MedicineCatalog $catalog)
    {
        $cart = $request->session()->get('cart', []);
        $prescriptionPhoto = $request->session()->get('prescription_photo_path');
        if (! is_array($cart) || $cart === []) {
            return redirect()->route('keranjang.index')
                ->withErrors(['cart' => 'Keranjang Anda kosong.']);
        }

        $cart = $catalog->refreshCart($cart);
        if ($cart === null) {
            return redirect()->route('keranjang.index')
                ->withErrors(['cart' => 'Salah satu obat di keranjang sudah tidak tersedia. Silakan perbarui keranjang.']);
        }

        $requiresPrescription = collect($cart)->contains(
            static fn (array $item): bool => $item['is_prescription']
        );
        if ($requiresPrescription && ! $prescriptionPhoto) {
            return redirect()->route('resep.upload')
                ->withErrors(['prescription_photo' => 'Unggah resep sebelum melanjutkan pembayaran.']);
        }

        $request->session()->put('cart', $cart);
        $subtotal = collect($cart)->sum(
            static fn (array $item): int => (int) $item['price'] * (int) $item['qty']
        );
        $serviceFee = 2000;
        $pickupFee = 0;
        $total = $subtotal + $serviceFee + $pickupFee;

        return view('payment.index', compact(
            'cart',
            'subtotal',
            'serviceFee',
            'pickupFee',
            'total',
            'prescriptionPhoto',
            'requiresPrescription',
        ));
    }

    public function process(Request $request, MedicineCatalog $catalog): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:bank_transfer,ewallet,cash'],
            'pickup_method' => ['required', 'in:pickup'],
            'pickup_time' => ['required', 'in:segera,besok'],
            'customer_name' => ['required', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'max:20'],
        ]);

        $cart = $request->session()->get('cart', []);
        $prescriptionPhoto = $request->session()->get('prescription_photo_path');
        if (! is_array($cart) || $cart === []) {
            return redirect()->route('keranjang.index')
                ->withErrors(['cart' => 'Keranjang Anda kosong.']);
        }

        $cart = $catalog->refreshCart($cart);
        if ($cart === null) {
            return redirect()->route('cartpembayaran.index')
                ->withErrors(['cart' => 'Salah satu obat di keranjang sudah tidak tersedia. Silakan perbarui keranjang.']);
        }

        $requiresPrescription = collect($cart)->contains(
            static fn (array $item): bool => $item['is_prescription']
        );
        if ($requiresPrescription
            && (! is_string($prescriptionPhoto) || ! Storage::disk('local')->exists($prescriptionPhoto))) {
            return redirect()->route('resep.upload')
                ->withErrors(['prescription_photo' => 'Unggah resep yang valid sebelum melanjutkan pembayaran.']);
        }

        foreach ($cart as $item) {
            if (! is_numeric($item['qty']) || (int) $item['qty'] < 1) {
                return redirect()->route('cartpembayaran.index')
                    ->withErrors(['cart' => 'Jumlah obat di keranjang tidak valid.']);
            }

            if (! is_numeric($item['medicine_id'] ?? null)) {
                return redirect()->route('cartpembayaran.index')
                    ->withErrors(['cart' => 'Data inventaris obat belum siap untuk checkout. Silakan hubungi apotek.']);
            }
        }
        if (count($cart) > 65535) {
            return redirect()->route('cartpembayaran.index')
                ->withErrors(['cart' => 'Jumlah jenis obat dalam pesanan melebihi batas.']);
        }

        $order = DB::transaction(function () use ($cart, $prescriptionPhoto, $requiresPrescription, $request, $validated): Order {
            $medicineIds = collect($cart)
                ->pluck('medicine_id')
                ->map(static fn ($id): int => (int) $id)
                ->unique()
                ->sort()
                ->values();
            $medicines = Medicine::query()
                ->whereKey($medicineIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            abort_unless($medicines->count() === $medicineIds->count(), 409, 'Salah satu obat tidak lagi tersedia.');

            $requiredByMedicine = collect($cart)->groupBy('medicine_id')->map(
                static fn ($items): int => (int) $items->sum('qty')
            );
            foreach ($requiredByMedicine as $medicineId => $quantity) {
                $medicine = $medicines->get((int) $medicineId);
                abort_unless(
                    $medicine !== null && $medicine->stock >= $quantity,
                    409,
                    'Stok obat berubah dan tidak lagi mencukupi. Perbarui keranjang sebelum mencoba kembali.'
                );
            }

            $subtotal = 0;
            foreach ($cart as $item) {
                $medicine = $medicines->get((int) $item['medicine_id']);
                abort_unless(
                    $medicine->type === $item['type']
                        && ($medicine->type === Medicine::TYPE_PRESCRIPTION) === $item['is_prescription'],
                    409,
                    'Klasifikasi obat berubah. Perbarui keranjang sebelum mencoba kembali.'
                );
                abort_unless(
                    (int) $medicine->price === (int) $item['price'],
                    409,
                    'Harga obat berubah. Perbarui keranjang sebelum mencoba kembali.'
                );
                $lineSubtotal = (int) $medicine->price * (int) $item['qty'];
                abort_unless(
                    $lineSubtotal <= PHP_INT_MAX - $subtotal,
                    409,
                    'Total pesanan melebihi batas nilai yang dapat disimpan.'
                );
                $subtotal += $lineSubtotal;
            }

            $serviceFee = 2000;
            $pickupFee = 0;
            abort_unless(
                $subtotal <= PHP_INT_MAX - $serviceFee - $pickupFee,
                409,
                'Total pesanan melebihi batas nilai yang dapat disimpan.'
            );
            $total = $subtotal + $serviceFee + $pickupFee;
            $prescriptionStatus = $requiresPrescription
                ? Prescription::STATUS_PENDING
                : 'not_required';
            $order = Order::query()->create([
                'user_id' => $request->user()?->id,
                'code' => (string) Str::uuid(),
                'recipient_name' => $validated['customer_name'],
                'recipient_phone' => $validated['contact_number'],
                'pickup_method' => $validated['pickup_method'],
                'pickup_time' => $validated['pickup_time'],
                'status' => $requiresPrescription
                    ? Order::STATUS_AWAITING_PRESCRIPTION_REVIEW
                    : Order::STATUS_AWAITING_PAYMENT,
                'prescription_status' => $prescriptionStatus,
                'payment_status' => 'unpaid',
                'payment_method' => $validated['payment_method'],
                'pickup_status' => 'not_ready',
                'subtotal' => $subtotal,
                'service_fee' => $serviceFee,
                'pickup_fee' => $pickupFee,
                'total_amount' => $total,
                'placed_at' => now(),
            ]);

            $lineNumber = 1;
            foreach ($cart as $item) {
                $medicine = $medicines->get((int) $item['medicine_id']);
                $quantity = (int) $item['qty'];
                $order->items()->create([
                    'medicine_id' => $medicine->id,
                    'line_number' => $lineNumber++,
                    'medicine_sku' => $medicine->sku,
                    'medicine_name' => $medicine->name,
                    'medicine_type' => $medicine->type,
                    'quantity' => $quantity,
                    'unit' => $medicine->unit,
                    'unit_price' => $medicine->price,
                    'subtotal' => $medicine->price * $quantity,
                ]);
            }

            if ($requiresPrescription && is_string($prescriptionPhoto)) {
                $order->prescriptions()->create([
                    'uploaded_by' => $request->user()?->id,
                    'file_path' => $prescriptionPhoto,
                    'original_filename' => $request->session()->get(
                        'prescription_original_filename',
                        basename($prescriptionPhoto)
                    ),
                    'mime_type' => Storage::disk('local')->mimeType($prescriptionPhoto),
                    'file_size' => Storage::disk('local')->size($prescriptionPhoto),
                    'status' => Prescription::STATUS_PENDING,
                    'uploaded_at' => now(),
                ]);
            }

            return $order;
        }, 3);

        if (! $requiresPrescription && is_string($prescriptionPhoto)
            && Storage::disk('local')->exists($prescriptionPhoto)
            && ! Storage::disk('local')->delete($prescriptionPhoto)) {
            Log::warning('Unused prescription upload could not be removed after checkout.', [
                'path' => $prescriptionPhoto,
            ]);
        }

        $request->session()->forget(['cart', 'prescription_photo_path', 'prescription_original_filename']);
        $request->session()->put('last_order_id', $order->id);

        return redirect()->route('status.pesanan')
            ->with('success', 'Pesanan tersimpan dan menunggu pembayaran.');
    }
}
