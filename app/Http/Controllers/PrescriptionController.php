<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $request->validate([
            'prescription_photo' => ['required', 'image', 'max:2048'], // maksimal 2MB
        ]);

        $file = $request->file('prescription_photo');
        $path = $file->store('prescriptions', 'local');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Resep gagal disimpan ke storage privat.');
        }

        $request->session()->put('prescription_photo_path', $path);
        $request->session()->put('prescription_original_filename', $file->getClientOriginalName());

        return redirect()->route('resep.verifikasi')->with('success', 'Resep berhasil diunggah. Silakan lanjut verifikasi.');
    }

    // Halaman verifikasi resep (misal menampilkan foto resep)
    public function verify(Request $request)
    {
        $photoPath = $request->session()->get('prescription_photo_path');

        if (! is_string($photoPath) || ! Storage::disk('local')->exists($photoPath)) {
            return redirect()->route('resep.upload')->withErrors('Resep belum diunggah.');
        }

        $photoUrl = route('resep.foto');

        return view('prescription.verify', compact('photoUrl'));
    }

    public function photo(Request $request): StreamedResponse
    {
        $photoPath = $request->session()->get('prescription_photo_path');
        abort_unless(
            is_string($photoPath) && Storage::disk('local')->exists($photoPath),
            404
        );

        return Storage::disk('local')->response($photoPath);
    }

    // Permintaan upload ulang resep karena foto tidak terbaca
    public function resend(Request $request)
    {
        // Hapus resep lama dari session jika ada
        $oldPath = $request->session()->pull('prescription_photo_path');
        $request->session()->forget('prescription_original_filename');
        if (is_string($oldPath) && Storage::disk('local')->exists($oldPath)
            && ! Storage::disk('local')->delete($oldPath)) {
            Log::warning('Prescription upload could not be removed from private storage.', [
                'path' => $oldPath,
            ]);
        }

        return redirect()->route('resep.upload')->with('info', 'Silakan unggah ulang resep Anda.');
    }
}
