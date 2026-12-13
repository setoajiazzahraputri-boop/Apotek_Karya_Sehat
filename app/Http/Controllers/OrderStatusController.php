<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class OrderStatusController extends Controller
{
    // Tampilkan daftar status pesanan user (bisa dikembangkan untuk multi order)
    public function index(Request $request)
    {
        // Contoh ambil order dari session (atau query database sesuai user login)
        $order = $request->session()->get('order_data');

        if (!$order) {
            return redirect()->route('home')->withErrors('Tidak ada data pesanan ditemukan.');
        }

        $paymentSecondsRemaining = null;

        if ($order['status'] === 'pending' && isset($order['payment_expires_at'])) {
            $paymentSecondsRemaining = max(0, (int) $order['payment_expires_at'] - now()->timestamp);

            if ($paymentSecondsRemaining === 0) {
                $order['status'] = 'expired';
                $request->session()->put('order_data', $order);
            }
        }

        return view('order.status', compact('order', 'paymentSecondsRemaining'));
    }

    // Detail status pesanan berdasarkan ID (jika pakai database)
    public function show(Request $request, $orderId)
    {
        // Untuk sementara redirect ke index, implementasi bila sudah ada DB:
        // $order = Order::findOrFail($orderId);
        // return view('order.detail', compact('order'));

        return redirect()->route('status.pesanan');
    }
}
