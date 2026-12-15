<?php

namespace App\Http\Controllers;

use App\Services\MedicineCatalog;
use Illuminate\Http\Request;

class CartPembayaran extends Controller
{
    public function index(Request $request, MedicineCatalog $catalog)
    {
        $cart = $request->session()->get('cart', []);
        if (! is_array($cart)) {
            return redirect()->route('keranjang.index')
                ->withErrors(['cart' => 'Data keranjang tidak valid. Silakan coba kembali.']);
        }

        $cart = $catalog->refreshCart($cart);
        if ($cart === null) {
            return redirect()->route('keranjang.index')
                ->withErrors(['cart' => 'Salah satu obat di keranjang sudah tidak tersedia. Silakan perbarui keranjang.']);
        }

        $request->session()->put('cart', $cart);
        $prescriptionPhoto = $request->session()->get('prescription_photo_path');
        $prescriptionPhotoUrl = $prescriptionPhoto
            ? route('resep.foto')
            : null;
        $subtotal = collect($cart)->sum(fn (array $item) => $item['price'] * $item['qty']);
        $serviceFee = 2000;
        $total = $subtotal + $serviceFee;
        $requiresPrescription = collect($cart)->contains(
            static fn (array $item): bool => $item['is_prescription']
        );

        return view('cartpembayaran.index', compact(
            'cart',
            'prescriptionPhoto',
            'prescriptionPhotoUrl',
            'requiresPrescription',
            'subtotal',
            'serviceFee',
            'total',
        ));
    }
}
