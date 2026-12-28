<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Backoffice\DashboardRedirectController;
use App\Http\Controllers\Backoffice\Gudang;
use App\Http\Controllers\Backoffice\Marketing;
use App\Http\Controllers\Backoffice\NotificationController;
use App\Http\Controllers\Backoffice\RoleController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Member;
use App\Http\Controllers\OrderListController;
use App\Http\Controllers\ProductController;
use App\Support\Locales;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - PT Duta Mitra Luhur (Duta Rubber)
|--------------------------------------------------------------------------
*/

// PBI 04 - Akses Company Profile Tanpa Login
Route::get('/', [CompanyController::class, 'index'])->name('home');
Route::get('/profil-perusahaan', [CompanyController::class, 'about'])->name('about');
Route::get('/kontak', [CompanyController::class, 'contact'])->name('contact');

// Pilihan bahasa website publik
Route::get('/bahasa/{locale}', LocaleController::class)->whereIn('locale', array_keys(Locales::SUPPORTED))->name('locale.switch');

// PBI 02 & PBI 03 - Katalog Produk + Spesifikasi & Panduan Material (satu halaman), Filter, Pencarian, Detail
Route::get('/katalog', [ProductController::class, 'index'])->name('catalog.index');
Route::get('/katalog/{slug}', [ProductController::class, 'show'])->name('catalog.show');

// PBI 06-08 (revisi dosen): Daftar Permintaan multi-produk → simpan Letter of Interest (LOI) → WhatsApp
Route::get('/daftar-permintaan', [OrderListController::class, 'index'])->name('order-list.index');
Route::post('/daftar-permintaan', [OrderListController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('order-list.store');
Route::get('/daftar-permintaan/terkirim/{number}', [OrderListController::class, 'sent'])->name('order-list.sent');

// Halaman lama yang digabung/dihapus → arahkan ke penggantinya (tautan & bookmark lama tetap jalan)
Route::permanentRedirect('/tentang-pabrik', '/profil-perusahaan');
Route::permanentRedirect('/spesifikasi-teknis', '/katalog#panduan-material');
Route::permanentRedirect('/tanya-ketersediaan', '/daftar-permintaan');
Route::permanentRedirect('/penawaran', '/daftar-permintaan');
Route::get('/tanya-ketersediaan/terkirim/{number}', fn (string $number) => redirect()->route('order-list.sent', $number, 301));
Route::get('/inquiry/sukses/{number}', fn (string $number) => redirect()->route('order-list.sent', $number, 301));

// UC-07 & PBI 14 - Satu halaman Login untuk member dan staf (tujuan ditentukan oleh peran akun)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::permanentRedirect('/backoffice/login', '/login');

/*
|--------------------------------------------------------------------------
| Member Portal (UC-07 s/d UC-12)
|--------------------------------------------------------------------------
*/
Route::prefix('member')->name('member.')->group(function () {
    // UC-07 - Registrasi Member
    Route::get('/', [Member\AuthController::class, 'portal'])->name('portal');
    Route::get('daftar', [Member\AuthController::class, 'showRegister'])->name('register');
    Route::post('daftar', [Member\AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');

    Route::middleware(['auth', 'role:member'])->group(function () {
        // UC-10 - Memantau Status Pesanan
        Route::get('pesanan', [Member\OrderController::class, 'index'])->name('orders.index');
        // UC-12 - Melihat Riwayat Pesanan
        Route::get('riwayat', [Member\OrderController::class, 'history'])->name('orders.history');
        // UC-10 & UC-11 - Detail, linimasa status, Proof of Delivery
        Route::get('pesanan/{order}', [Member\OrderController::class, 'show'])->name('orders.show');
        // UC-08 - Mengonfirmasi Pesanan
        Route::post('pesanan/{order}/konfirmasi', [Member\OrderController::class, 'confirm'])->name('orders.confirm');
        // UC-09 - Informasi & unggah bukti pembayaran
        Route::put('pesanan/{order}/alamat', [Member\OrderController::class, 'updateAddress'])->middleware('throttle:10,1')->name('orders.address');
        Route::post('pesanan/{order}/bukti-bayar', [Member\OrderController::class, 'uploadPayment'])->middleware('throttle:10,1')->name('orders.payment');
        Route::get('pesanan/{order}/berkas/{type}', [Member\OrderController::class, 'file'])->name('orders.file');
        // FR-31 - Notifikasi perubahan status
        Route::get('notifikasi', [Member\OrderController::class, 'notifications'])->name('notifications');
        Route::post('notifikasi/baca-semua', [Member\OrderController::class, 'readAllNotifications'])->name('notifications.read-all');
        Route::post('notifikasi/{id}/baca', [Member\OrderController::class, 'readNotification'])->name('notifications.read');
    });
});

/*
|--------------------------------------------------------------------------
| Backoffice (Sprint 2) - Marketing & Gudang
|--------------------------------------------------------------------------
*/
Route::prefix('backoffice')->name('backoffice.')->group(function () {

    // PBI 14 - RBAC
    Route::middleware('auth')->group(function () {
        Route::middleware('role:marketing,gudang')->group(function () {
            Route::get('/', DashboardRedirectController::class)->name('home');

            // Multi-peran: pilih / ganti peran aktif
            Route::get('pilih-peran', [RoleController::class, 'choose'])->name('roles.choose');
            Route::post('pilih-peran', [RoleController::class, 'switch'])->name('roles.switch');

            Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
            Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
            Route::post('notifikasi/{id}/baca', [NotificationController::class, 'read'])->name('notifications.read');
        });

        // ---------------- MARKETING ----------------
        Route::middleware('role:marketing')->prefix('marketing')->name('marketing.')->group(function () {
            Route::get('dashboard', Marketing\DashboardController::class)->name('dashboard');

            // PBI 15 - Manajemen Inquiry
            Route::get('inquiry', [Marketing\InquiryController::class, 'index'])->name('inquiries.index');
            Route::get('inquiry/{inquiry}', [Marketing\InquiryController::class, 'show'])->name('inquiries.show');
            Route::post('inquiry/{inquiry}/tindak-lanjut', [Marketing\InquiryFollowUpController::class, 'store'])->name('inquiries.follow-ups.store');

            // PBI 16 - Ajukan verifikasi ke Gudang
            Route::post('inquiry/{inquiry}/ajukan-verifikasi', [Marketing\VerificationRequestController::class, 'store'])->name('inquiries.verification.store');

            // PBI 17 - Tandai Ditindaklanjuti
            Route::post('inquiry/{inquiry}/ditindaklanjuti', [Marketing\InquiryController::class, 'markFollowedUp'])->name('inquiries.mark-followed-up');

            // PBI 18-22 - Konversi inquiry, data pesanan, pembayaran, produksi, pengiriman & Proof of Delivery
            Route::get('inquiry/{inquiry}/konversi', [Marketing\OrderController::class, 'create'])->name('orders.create');
            Route::post('inquiry/{inquiry}/konversi', [Marketing\OrderController::class, 'store'])->name('orders.store');
            Route::get('pesanan', [Marketing\OrderController::class, 'index'])->name('orders.index');
            Route::get('pesanan/{order}', [Marketing\OrderController::class, 'show'])->name('orders.show');
            Route::get('pesanan/{order}/ubah', [Marketing\OrderController::class, 'edit'])->name('orders.edit');
            Route::put('pesanan/{order}', [Marketing\OrderController::class, 'update'])->name('orders.update');
            Route::post('pesanan/{order}/alamat-sesuai', [Marketing\OrderController::class, 'approveAddress'])->name('orders.address.approve');
            Route::post('pesanan/{order}/tagihan', [Marketing\OrderController::class, 'issueInvoice'])->name('orders.invoice');
            Route::post('pesanan/{order}/verifikasi-pembayaran', [Marketing\OrderController::class, 'approvePayment'])->name('orders.payment.approve');
            Route::post('pesanan/{order}/tolak-pembayaran', [Marketing\OrderController::class, 'rejectPayment'])->name('orders.payment.reject');
            Route::post('pesanan/{order}/produksi', [Marketing\OrderController::class, 'startProduction'])->name('orders.production');
            Route::post('pesanan/{order}/kirim', [Marketing\OrderController::class, 'ship'])->name('orders.ship');
            Route::post('pesanan/{order}/posisi', [Marketing\OrderController::class, 'storeShipmentUpdate'])->name('orders.shipment.store');
            Route::delete('pesanan/{order}/posisi/{update}', [Marketing\OrderController::class, 'destroyShipmentUpdate'])->whereNumber('update')->name('orders.shipment.destroy');
            Route::post('pesanan/{order}/diterima', [Marketing\OrderController::class, 'deliver'])->name('orders.deliver');
            Route::post('pesanan/{order}/selesai', [Marketing\OrderController::class, 'complete'])->name('orders.complete');
            Route::post('pesanan/{order}/batalkan', [Marketing\OrderController::class, 'cancel'])->name('orders.cancel');
            Route::get('pesanan/{order}/berkas/{type}', [Marketing\OrderController::class, 'file'])->name('orders.file');

            // PBI 25 - Manajemen Data Member
            Route::get('member', [Marketing\MemberController::class, 'index'])->name('members.index');
            Route::get('member/{member}', [Marketing\MemberController::class, 'show'])->name('members.show');
            Route::get('member/{member}/ubah', [Marketing\MemberController::class, 'edit'])->name('members.edit');
            Route::put('member/{member}', [Marketing\MemberController::class, 'update'])->name('members.update');
            Route::patch('member/{member}/status', [Marketing\MemberController::class, 'toggle'])->name('members.toggle');

            // PBI 26 - Rekapitulasi dan Laporan Pesanan
            Route::get('laporan', [Marketing\ReportController::class, 'index'])->name('reports.index');
            Route::get('laporan/unduh', [Marketing\ReportController::class, 'export'])->name('reports.export');

            // PBI 24 - Konten katalog & company profile
            Route::resource('kategori', Marketing\CategoryController::class)
                ->except('show')
                ->parameters(['kategori' => 'category'])
                ->names('categories');

            Route::resource('produk', Marketing\ProductController::class)
                ->except(['show', 'destroy']) // produk dinonaktifkan, bukan dihapus
                ->parameters(['produk' => 'product'])
                ->names('products');
            Route::patch('produk/{product}/status', [Marketing\ProductController::class, 'toggle'])->name('products.toggle');
            Route::delete('produk/{product}/foto/{image}', [Marketing\ProductController::class, 'destroyImage'])->name('products.images.destroy');

            Route::get('profil-perusahaan', [Marketing\CompanyProfileController::class, 'edit'])->name('company-profile.edit');
            Route::put('profil-perusahaan', [Marketing\CompanyProfileController::class, 'update'])->name('company-profile.update');
        });

        // ---------------- GUDANG ----------------
        Route::middleware('role:gudang')->prefix('gudang')->name('gudang.')->group(function () {
            Route::get('dashboard', Gudang\DashboardController::class)->name('dashboard');

            // PBI 16 & 17 - Daftar pengajuan & pencatatan hasil verifikasi
            Route::get('verifikasi', [Gudang\VerificationController::class, 'index'])->name('verifications.index');
            Route::get('verifikasi/{verificationRequest}', [Gudang\VerificationController::class, 'show'])->name('verifications.show');
            Route::put('verifikasi/{verificationRequest}', [Gudang\VerificationController::class, 'update'])->name('verifications.update');

            // PBI 21 - Pemantauan produksi & pembaruan status kesiapan barang (FR-29, FR-30)
            Route::get('kesiapan-barang', [Gudang\ReadinessController::class, 'index'])->name('readiness.index');
            Route::get('kesiapan-barang/{order}', [Gudang\ReadinessController::class, 'show'])->name('readiness.show');
            Route::post('kesiapan-barang/{order}/persiapan', [Gudang\ReadinessController::class, 'start'])->name('readiness.start');
            Route::post('kesiapan-barang/{order}/siap', [Gudang\ReadinessController::class, 'ready'])->name('readiness.ready');
        });
    });
});
