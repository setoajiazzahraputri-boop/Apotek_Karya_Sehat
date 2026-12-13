<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // Tampilkan halaman ringkasan pembayaran
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $prescriptionPhoto = $request->session()->get('prescription_photo_path');
        
        if (empty($cart)) {
            return redirect()->route('keranjang.index')->withErrors('Keranjang Anda kosong.');
        }

        // Hitung subtotal, service fee, dan total pembayaran
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }

        $serviceFee = 2000; // contoh biaya layanan sesuai desain
        $pickupFee = 0; // bebas biaya antar sesuai desain
        $total = $subtotal + $serviceFee + $pickupFee;

        // Kirim data ke view pembayaran
        return view('payment.index', compact('cart', 'subtotal', 'serviceFee', 'pickupFee', 'total', 'prescriptionPhoto'));
    }

    // Proses form pembayaran
    public function process(Request $request)
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:bank_transfer,ewallet,cash'],
            'pickup_method' => 'required|string',
            'pickup_time' => 'required|string',
            'customer_name' => 'required|string|max:255',
            'contact_number' => 'required|string|max:20',
            // bisa ditambah validasi data lain sesuai desain
        ]);

        $cart = $request->session()->get('cart');
        $prescriptionPhoto = $request->session()->get('prescription_photo_path');

        if (empty($cart) || !$prescriptionPhoto) {
            return redirect()->route('keranjang.index')->withErrors('Keranjang atau resep tidak lengkap.');
        }

        $subtotal = collect($cart)->sum(fn (array $item) => $item['price'] * $item['qty']);
        $total = $subtotal + 2000;

        // Simpan data order ke database (buat model Order, OrderItem jika belum ada)
        // Contoh sederhana:
        // $order = Order::create([...]);
        // foreach ($cart as $item) { OrderItem::create([...]); }

        // Untuk demo, simpan data sederhana ke session sebagai post check
        $orderData = [
            'customer_name' => $validated['customer_name'],
            'contact_number' => $validated['contact_number'],
            'pickup_method' => $validated['pickup_method'],
            'pickup_time' => $validated['pickup_time'],
            'payment_method' => $validated['payment_method'],
            'total' => $total,
            'status' => 'pending',
            'cart' => $cart,
            'prescription_photo' => $prescriptionPhoto,
        ];

        if ($validated['payment_method'] !== 'cash') {
            $orderData['payment_expires_at'] = now()->addMinute()->timestamp;
        }

        $request->session()->put('order_data', $orderData);

        // Bersihkan cart jika ingin
        // $request->session()->forget('cart');
        // $request->session()->forget('prescription_photo_path');

        $message = $validated['payment_method'] === 'cash'
            ? 'Pesanan dibuat. Silakan lakukan pembayaran di kasir apotek.'
            : 'Pesanan dibuat. Selesaikan pembayaran dalam 1 menit.';

        return redirect()->route('status.pesanan')->with('success', $message);
    }
}
