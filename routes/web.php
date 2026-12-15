<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DashboardReportController;
use App\Http\Controllers\Admin\MedicineProfileController;
use App\Http\Controllers\Admin\OrderReportController;
use App\Http\Controllers\Admin\OrdersController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\PickupHandoverController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartPembayaran;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MedicineCatalogController;
use App\Http\Controllers\MedicineDetailController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
Route::get('/resep/foto', [PrescriptionController::class, 'photo'])->name('resep.foto');
Route::post('/resep/kirim-ulang', [PrescriptionController::class, 'resend'])->name('resep.kirim-ulang');

Route::get('/pembayaran', [PaymentController::class, 'index'])->name('pembayaran.index');
Route::post('/pembayaran/proses', [PaymentController::class, 'process'])->name('pembayaran.proses');

Route::get('/status-pesanan', [OrderStatusController::class, 'index'])->name('status.pesanan');
Route::get('/status-pesanan/{orderId}', [OrderStatusController::class, 'show'])->name('status.pesanan.detail');
Route::post('/status-pesanan/{orderId}/bukti-pembayaran', [OrderStatusController::class, 'uploadPaymentProof'])
    ->name('status.pesanan.payment-proof');

Route::get('/daftar', [RegistrationController::class, 'create'])->name('register');
Route::post('/daftar', [RegistrationController::class, 'store'])->name('register.store');
Route::get('/masuk', [LoginController::class, 'create'])->name('login');
Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
Route::view('/lupa-kata-sandi', 'auth.password-help')->name('password.request');

Route::middleware(['auth', 'customer'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profil/informasi', [ProfileController::class, 'updatePersonalInfo'])->name('profile.update.personal');
    Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->name('profile.update.password');
    Route::get('/pesanan-saya', [OrderController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan-saya/{order}', [OrderController::class, 'show'])->name('pesanan.show');
    Route::get('/pesanan-saya/{order}/struk', [OrderController::class, 'receipt'])->name('pesanan.receipt');
    Route::get('/notifikasi-pengambilan/{order?}', [OrderController::class, 'notification'])->name('pesanan.notification');
});

Route::post('/keluar', function (Request $request) {
    auth()->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/laporan', [DashboardReportController::class, 'download'])->name('dashboard.report');
    Route::get('/pesanan', [OrdersController::class, 'index'])->name('orders');
    Route::post('/pesanan/{code}/proses', [OrdersController::class, 'process'])->name('orders.process');
    Route::post('/pesanan/{code}/batal', [OrdersController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{code}/resep/setujui', [OrdersController::class, 'approvePrescription'])->name('orders.prescription.approve');
    Route::post('/pesanan/{code}/resep/minta-unggah-ulang', [OrdersController::class, 'requestPrescriptionUpload'])->name('orders.prescription.request-upload');
    Route::get('/pesanan/{code}/resep/{prescription}/lampiran', [OrdersController::class, 'prescriptionAttachment'])->name('orders.prescription.attachment');
    Route::get('/verifikasi-pembayaran', [PaymentVerificationController::class, 'index'])->name('payment-verification');
    Route::post('/verifikasi-pembayaran/{payment}/review', [PaymentVerificationController::class, 'review'])->name('payment-verification.review');
    Route::get('/verifikasi-pembayaran/{payment}/bukti', [PaymentVerificationController::class, 'evidence'])->name('payment-verification.evidence');
    Route::get('/serah-terima', [PickupHandoverController::class, 'index'])->name('pickup-handover');
    Route::post('/serah-terima/{code}/siap-diambil', [PickupHandoverController::class, 'markReady'])->name('pickup-handover.ready');
    Route::post('/serah-terima/{code}/selesaikan', [PickupHandoverController::class, 'complete'])->name('pickup-handover.complete');
    Route::post('/serah-terima/{code}/pengingat', [PickupHandoverController::class, 'recordReminder'])->name('pickup-handover.reminder');
    Route::get('/obat-profil', [MedicineProfileController::class, 'index'])->name('medicine-profile');
    Route::post('/obat-profil/medicines', [MedicineProfileController::class, 'storeMedicine'])->name('medicine-profile.medicines.store');
    Route::patch('/obat-profil/medicines/{sku}', [MedicineProfileController::class, 'updateMedicine'])->name('medicine-profile.medicines.update');
    Route::delete('/obat-profil/medicines/{sku}', [MedicineProfileController::class, 'destroyMedicine'])->name('medicine-profile.medicines.destroy');
    Route::put('/obat-profil/profile', [MedicineProfileController::class, 'updateProfile'])->name('medicine-profile.profile.update');
    Route::get('/laporan-pesanan', [OrderReportController::class, 'index'])->name('order-reports');
    Route::get('/laporan-pesanan/pdf', [OrderReportController::class, 'download'])->name('order-reports.pdf');
});