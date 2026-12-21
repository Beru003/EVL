<?php

use App\Http\Controllers\EvaluasiDokumenController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\RiwayatEvaluasiController;
use App\Http\Controllers\UnggahDokumenController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'evaluasi.unggah')->name('unggah');
Route::post('/unggah', [UnggahDokumenController::class, 'simpan'])->name('unggah.simpan');
Route::get('/unggah/berkas', [UnggahDokumenController::class, 'berkas'])->name('unggah.berkas');
Route::get('/pratinjau', [UnggahDokumenController::class, 'pratinjau'])->name('pratinjau');
Route::post('/evaluasi', [EvaluasiDokumenController::class, 'simpan'])->name('evaluasi.simpan');
Route::get('/hasil', [EvaluasiDokumenController::class, 'hasil'])->name('hasil');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/riwayat', [RiwayatEvaluasiController::class, 'index'])->name('riwayat');
    Route::get('/riwayat/{evaluation}', [RiwayatEvaluasiController::class, 'show'])
        ->whereNumber('evaluation')->name('riwayat.hasil');
});
Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'autentikasi.masuk')->name('masuk');
    Route::view('/daftar', 'autentikasi.daftar')->name('daftar');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('masuk.proses');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('daftar.proses');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});
Route::get('/email/verify', fn () => view('autentikasi.verifikasi'))->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resend'])
    ->middleware('throttle:6,1')->name('verification.send');
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('keluar');
