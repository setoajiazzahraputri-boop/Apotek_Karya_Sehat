<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MedicineCatalogController;
use App\Http\Controllers\MedicineDetailController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartPembayaran;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegistrationController;

Route::get('/', HomeController::class)->name('home');
Route::get('/daftar-obat', MedicineCatalogController::class)->name('katalog.index');
Route::get('/obat/{slug}', MedicineDetailController::class)->name('obat.detail');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('keranjang.tambah');
Route::post('/keranjang/{slug}/kuantitas', [CartController::class, 'updateQuantity'])->name('keranjang.kuantitas');

Route::redirect('/keranjang', '/cartpembayaran')->name('keranjang.index');
Route::get('/cartpembayaran', [CartPembayaran::class, 'index'])->name('cartpembayaran.index');
Route::post('/keranjang/hapus/{id}', [CartController::class, 'remove'])->name('keranjang.hapus');

Route::get('/resep/upload', [PrescriptionController::class, 'create'])->name('resep.upload');
Route::post('/resep/upload', [PrescriptionController::class, 'store'])->name('resep.store');
Route::get('/resep/verifikasi', [PrescriptionController::class, 'verify'])->name('resep.verifikasi');
Route::post('/resep/kirim-ulang', [PrescriptionController::class, 'resend'])->name('resep.kirim-ulang');

Route::get('/pembayaran', [PaymentController::class, 'index'])->name('pembayaran.index');
Route::post('/pembayaran/proses', [PaymentController::class, 'process'])->name('pembayaran.proses');

Route::get('/status-pesanan', [OrderStatusController::class, 'index'])->name('status.pesanan');
Route::get('/status-pesanan/{orderId}', [OrderStatusController::class, 'show'])->name('status.pesanan.detail');

Route::get('/daftar', [RegistrationController::class, 'create'])->name('register');
Route::post('/daftar', [RegistrationController::class, 'store'])->name('register.store');
Route::get('/masuk', [LoginController::class, 'create'])->name('login');
Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
Route::view('/lupa-kata-sandi', 'auth.password-help')->name('password.request');

Route::post('/keluar', function (\Illuminate\Http\Request $request) {
    auth()->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');
