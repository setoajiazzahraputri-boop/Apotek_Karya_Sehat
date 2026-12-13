<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CartPembayaran extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $prescriptionPhoto = $request->session()->get('prescription_photo_path');
        $prescriptionPhotoUrl = $prescriptionPhoto
            ? Storage::disk('prescriptions')->url($prescriptionPhoto)
            : null;
        $subtotal = collect($cart)->sum(fn (array $item) => $item['price'] * $item['qty']);
        $serviceFee = 2000;
        $total = $subtotal + $serviceFee;

        return view('cartpembayaran.index', compact(
            'cart',
            'prescriptionPhoto',
            'prescriptionPhotoUrl',
            'subtotal',
            'serviceFee',
            'total',
        ));
    }
}
