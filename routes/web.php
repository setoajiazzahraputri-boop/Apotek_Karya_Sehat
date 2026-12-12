<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MedicineCatalogController;
use App\Http\Controllers\MedicineDetailController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\RegistrationController;

Route::get('/', HomeController::class)->name('home');
Route::get('/daftar-obat', MedicineCatalogController::class)->name('katalog.index');
Route::get('/obat/{slug}', MedicineDetailController::class)->name('obat.detail');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('keranjang.tambah');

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
