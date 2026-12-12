<?php

namespace App\Http\Controllers;

use App\Services\MedicineCatalog;
use Illuminate\Http\Request;

class MedicineDetailController extends Controller
{
    public function __invoke(Request $request, MedicineCatalog $catalog, string $slug)
    {
        $medicine = $catalog->findBySlug($slug);

        if ($medicine === null) {
            abort(404);
        }

        $requestedQuantity = $request->query('qty', 1);
        $requestedQuantity = is_scalar($requestedQuantity) && is_numeric($requestedQuantity)
            ? (int) $requestedQuantity
            : 1;
        $qty = max(1, min(max(1, (int) $medicine['stock']), $requestedQuantity));
        $fulfillmentDescription = $medicine['is_prescription']
            ? 'Obat ini tidak dikirim kurir. Setelah resep diverifikasi, ambil langsung di kasir resep Jl. Jend. Sudirman No. 07, Purwokerto Selatan.'
            : 'Pilih pengiriman kurir ke alamat Anda atau ambil pesanan langsung di apotek.';
        $whatsappMessage = 'Halo Apoteker, saya ingin berkonsultasi tentang ' . $medicine['name'] . '.';
        $whatsappUrl = 'https://wa.me/628112607114?text=' . rawurlencode($whatsappMessage);

        return view('medicines.show', [
            'medicine' => $medicine,
            'qty' => $qty,
            'subtotal' => $medicine['price'] * $qty,
            'fulfillmentDescription' => $fulfillmentDescription,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }
}
