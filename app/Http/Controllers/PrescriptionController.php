<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrescriptionController extends Controller
{
    // Halaman form upload resep
    public function create()
    {
        return view('prescription.upload');
    }

    // Simpan file resep yang diupload
    public function store(Request $request)
    {
        $validated = $request->validate([
            'prescription_photo' => ['required', 'image', 'max:2048'], // maksimal 2MB
        ]);

        // Simpan file ke storage, misal di folder 'prescriptions'
        $path = $request->file('prescription_photo')->store('', 'prescriptions');

        // Simpan info path ke session (atau database sesuai flow)
        $request->session()->put('prescription_photo_path', $path);

        // Redirect ke halaman verifikasi resep
        return redirect()->route('resep.verifikasi')->with('success', 'Resep berhasil diunggah. Silakan lanjut verifikasi.');
    }

    // Halaman verifikasi resep (misal menampilkan foto resep)
    public function verify(Request $request)
    {
        $photoPath = $request->session()->get('prescription_photo_path');

        if (!$photoPath) {
            return redirect()->route('resep.upload')->withErrors('Resep belum diunggah.');
        }

        $photoUrl = Storage::disk('prescriptions')->url($photoPath);

        return view('prescription.verify', compact('photoUrl'));
    }

    // Permintaan upload ulang resep karena foto tidak terbaca
    public function resend(Request $request)
    {
        // Hapus resep lama dari session jika ada
        $oldPath = $request->session()->pull('prescription_photo_path');
        if ($oldPath && Storage::disk('prescriptions')->exists($oldPath)) {
            Storage::disk('prescriptions')->delete($oldPath);
        }

        return redirect()->route('resep.upload')->with('info', 'Silakan unggah ulang resep Anda.');
    }
}
