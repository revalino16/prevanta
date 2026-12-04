<?php

use App\Http\Controllers\Api\AnakkuController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BalitaController;
use App\Http\Controllers\Api\BidanController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\EdukasiController;
use App\Http\Controllers\Api\JadwalController;
use App\Http\Controllers\Api\KaderNotifikasiController;
use App\Http\Controllers\Api\PasswordResetOtpController;
use App\Http\Controllers\Api\PengukuranController;
use App\Http\Controllers\Api\ProfilOrangTuaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Prevanta (Mobile)
|--------------------------------------------------------------------------
| Mengikuti pola routes/web.php:
|   - middleware 'auth:sanctum'  → ganti 'auth' (session) untuk mobile token
|   - middleware 'role:xxx'      → cek role user (kader / bidan / orang_tua)
|   - prefix 'xxx'               → organisasi URL per role
|
| Base URL: /api/...
|--------------------------------------------------------------------------
*/

// =========================================================
// [PUBLIC] Health check
// =========================================================
Route::get('/ping', fn () => response()->json(['status' => 'ok', 'app' => 'Prevanta API']));
Route::get('/media/profil-orangtua/{filename}', [ProfilOrangTuaController::class, 'showPhoto'])
    ->where('filename', '[A-Za-z0-9._-]+')
    ->name('api.media.profil-orangtua');

// =========================================================
// AUTHENTICATION (PUBLIC)
// =========================================================
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('api.login');
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('api.register');

Route::prefix('forgot-password')
    ->name('api.password.')
    ->group(function () {
        Route::post('/request-otp', [PasswordResetOtpController::class, 'requestOtp'])
            ->middleware('throttle:password-otp-request')
            ->name('otp.request');
        Route::post('/verify-otp', [PasswordResetOtpController::class, 'verifyOtp'])
            ->middleware('throttle:password-otp-verify')
            ->name('otp.verify');
        Route::post('/reset-password', [PasswordResetOtpController::class, 'resetPassword'])
            ->middleware('throttle:password-otp-reset')
            ->name('reset');
    });

// =========================================================
// SEMUA ROLE YANG SUDAH LOGIN (auth:sanctum)
// =========================================================
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('api.logout');

    Route::get('/me', [AuthController::class, 'me'])
        ->name('api.me');

    // Registrasi & pengaturan FCM Push Notification (semua role aktif)
    Route::post('/device-tokens', [DeviceTokenController::class, 'store'])
        ->name('api.device-tokens.store');
    Route::patch('/device-tokens/preferences', [DeviceTokenController::class, 'updatePreferences'])
        ->name('api.device-tokens.preferences');
    Route::delete('/device-tokens', [DeviceTokenController::class, 'destroy'])
        ->name('api.device-tokens.destroy');
    Route::post('/notifikasi/test', [DeviceTokenController::class, 'test'])
        ->middleware('throttle:10,1')
        ->name('api.notifikasi.test');
});

// =========================================================
// KADER (role:kader)
// Identik dengan grup Route::middleware(['auth', 'role:kader'])
//   ->prefix('kader') di routes/web.php
// =========================================================
Route::middleware(['auth:sanctum', 'role:kader'])
    ->prefix('kader')
    ->name('api.kader.')
    ->group(function () {

        // Dashboard kader
        // Identik dengan: GET /kader/dashboard → DashboardController@index
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/ekspor-excel', [App\Http\Controllers\DashboardController::class, 'exportTrendExcel'])->name('dashboard.export-excel');

        // Notifikasi penolakan pengukuran dari Bidan
        Route::get('/notifikasi', [KaderNotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/baca', [KaderNotifikasiController::class, 'markAsRead'])->name('notifikasi.read');
        Route::delete('/notifikasi/{notificationId}', [KaderNotifikasiController::class, 'destroy'])->name('notifikasi.destroy');
        Route::delete('/notifikasi', [KaderNotifikasiController::class, 'destroyAll'])->name('notifikasi.destroy-all');

        // Monitoring balita (hanya view/read)
        // Identik dengan: GET /kader/monitoring-balita → BalitaController@index
        Route::get('/monitoring-balita', [BalitaController::class, 'index'])->name('monitoring-balita');
        Route::get('/monitoring-balita/unduh-pdf', [App\Http\Controllers\BalitaController::class, 'unduhPdf'])->name('monitoring-balita.pdf');
        Route::get('/balita/{id}/kms', [BalitaController::class, 'kms'])->name('balita.kms');
        Route::get('/pengukuran/options', [PengukuranController::class, 'options'])->name('pengukuran.options');
        Route::post('/balita/{balita}/pengukuran', [PengukuranController::class, 'store'])->name('balita.pengukuran.store');

        // Daftar orang tua (untuk dropdown form tambah/edit balita)
        Route::get('/orang-tua', [BalitaController::class, 'orangTuaList'])->name('orang-tua');

        // CRUD Balita
        // Identik dengan: tambah, edit, update, destroy balita di web
        Route::apiResource('balita', BalitaController::class)
            ->parameters(['balita' => 'id']);

        // CRUD Jadwal kegiatan posyandu
        // Identik dengan: GET/POST/DELETE /kader/jadwal → JadwalController
        Route::apiResource('jadwal', JadwalController::class)
            ->parameters(['jadwal' => 'id']);

        // Edukasi (kader): read + tambah + hapus
        // Identik dengan: GET /kader/edukasi, POST /tambah-edukasi, DELETE /edukasi/{id}
        // Tidak ada update karena web controller juga tidak punya method update
        Route::get('/edukasi/kategori', [EdukasiController::class, 'kategoriList'])->name('edukasi.kategori');
        Route::apiResource('edukasi', EdukasiController::class)
            ->parameters(['edukasi' => 'id'])
            ->only(['index', 'show', 'store', 'destroy']);
    });

// =========================================================
// BIDAN (role:bidan)
// Identik dengan grup Route::middleware(['auth', 'role:bidan'])
//   ->prefix('bidan') di routes/web.php
// =========================================================
Route::middleware(['auth:sanctum', 'role:bidan'])
    ->prefix('bidan')
    ->name('api.bidan.')
    ->group(function () {

        // Dashboard bidan
        // Identik dengan: GET /bidan/dashboard → DashboardController@index
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/ekspor-excel', [App\Http\Controllers\DashboardController::class, 'exportTrendExcel'])->name('dashboard.export-excel');

        // Monitoring balita (bidan juga bisa lihat, sama seperti di web)
        Route::get('/monitoring-balita', [BalitaController::class, 'index'])->name('monitoring-balita');
        Route::get('/monitoring-balita/unduh-pdf', [App\Http\Controllers\BalitaController::class, 'unduhPdf'])->name('monitoring-balita.pdf');
        Route::get('/balita/{id}', [BalitaController::class, 'show'])->name('balita.show');
        Route::get('/balita/{id}/kms', [BalitaController::class, 'kms'])->name('balita.kms');
        Route::get('/verifikasi', [BidanController::class, 'verifikasi'])->name('verifikasi');
        Route::post('/verifikasi/{pengukuranId}', [BidanController::class, 'storeVerifikasi'])->name('verifikasi.store');
        Route::delete('/verifikasi/{pengukuranId}', [BidanController::class, 'destroyVerifikasi'])->name('verifikasi.destroy');
    });

// =========================================================
// ORANG TUA (role:orang_tua)
// Identik dengan grup Route::middleware(['auth', 'role:orang_tua'])
//   ->prefix('orangtua') di routes/web.php
// =========================================================
Route::middleware(['auth:sanctum', 'role:orang_tua'])
    ->prefix('orangtua')
    ->name('api.orangtua.')
    ->group(function () {

        // Anakku dashboard & riwayat orang tua
        Route::get('/dashboard', [AnakkuController::class, 'dashboard'])->name('dashboard');
        Route::get('/anakku', [AnakkuController::class, 'dashboard'])->name('anakku');
        Route::get('/riwayat', [AnakkuController::class, 'riwayat'])->name('riwayat');
        Route::get('/monitoring', [AnakkuController::class, 'monitoring'])->name('monitoring');

        // Profil orang tua (GET & POST multipart)
        Route::get('/profil', [ProfilOrangTuaController::class, 'show'])->name('profil.show');
        Route::post('/profil', [ProfilOrangTuaController::class, 'update'])->name('profil.update');

        // Jadwal posyandu (read-only untuk orang tua)
        Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');

        // Edukasi (orang tua): read-only
        Route::get('/edukasi/kategori', [EdukasiController::class, 'kategoriList'])->name('edukasi.kategori');
        Route::apiResource('edukasi', EdukasiController::class)
            ->parameters(['edukasi' => 'id'])
            ->only(['index', 'show']);
    });

// Alias grup /api/ortu/... agar kompatibel dengan mobile endpoint
Route::middleware(['auth:sanctum', 'role:orang_tua'])
    ->prefix('ortu')
    ->name('api.ortu.')
    ->group(function () {
        Route::get('/dashboard', [AnakkuController::class, 'dashboard'])->name('dashboard');
        Route::get('/anakku', [AnakkuController::class, 'dashboard'])->name('anakku');
        Route::get('/riwayat', [AnakkuController::class, 'riwayat'])->name('riwayat');
        Route::get('/monitoring', [AnakkuController::class, 'monitoring'])->name('monitoring');

        // Profil orang tua (GET & POST multipart)
        Route::get('/profil', [ProfilOrangTuaController::class, 'show'])->name('profil.show');
        Route::post('/profil', [ProfilOrangTuaController::class, 'update'])->name('profil.update');

        // Jadwal posyandu (read-only untuk orang tua)
        Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
    });
