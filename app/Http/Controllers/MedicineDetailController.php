<?php

namespace App\Http\Controllers;

use App\Models\PharmacyProfile;
use App\Services\MedicineCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class MedicineDetailController extends Controller
{
    public function __invoke(Request $request, MedicineCatalog $catalog, string $slug)
    {
        $medicine = $catalog->findBySlug($slug);

        if ($medicine === null) {
            abort(404);
        }

        $profile = Schema::hasTable('pharmacy_profiles')
            ? PharmacyProfile::query()->active()->first()
            : null;
        $pharmacyProfile = [
            'name' => $profile?->name ?? 'Apotek Karya Sehat',
            'responsible_pharmacist' => $profile?->responsible_pharmacist,
            'operating_hours' => $profile?->operating_hours ?? 'Senin–Sabtu: 07.00–22.00 WIB; Minggu: 07.00–21.00 WIB',
            'whatsapp_number' => $profile?->whatsapp_number ?? '+62 811-2607-114',
            'address' => $profile?->address
                ?? 'Jl. Jend. Sudirman No. 07, Berkoh, Kec. Purwokerto Selatan, Kabupaten Banyumas, Jawa Tengah 53146',
        ];
        $requestedQuantity = $request->query('qty', 1);
        $requestedQuantity = is_scalar($requestedQuantity) && is_numeric($requestedQuantity)
            ? (int) $requestedQuantity
            : 1;
        $qty = max(1, min(max(1, (int) $medicine['stock']), $requestedQuantity));
        $fulfillmentDescription = $medicine['is_prescription']
            ? 'Obat ini tidak dikirim kurir. Setelah resep diverifikasi, ambil langsung di kasir resep '.$pharmacyProfile['address'].'.'
            : 'Pilih pengiriman kurir ke alamat Anda atau ambil pesanan langsung di apotek.';
        $whatsappDigits = preg_replace('/\D+/', '', $pharmacyProfile['whatsapp_number']) ?: '628112607114';
        $whatsappMessage = 'Halo Apoteker, saya ingin berkonsultasi tentang ' . $medicine['name'] . '.';
        $whatsappUrl = 'https://wa.me/'.$whatsappDigits.'?text='.rawurlencode($whatsappMessage);

        return view('medicines.show', [
            'medicine' => $medicine,
            'qty' => $qty,
            'subtotal' => $medicine['price'] * $qty,
            'fulfillmentDescription' => $fulfillmentDescription,
            'pharmacyProfile' => $pharmacyProfile,
            'whatsappUrl' => $whatsappUrl,
        ]);
    }
}
