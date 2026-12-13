<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\Petugas\HasilController;
use App\Http\Controllers\Petugas\LoginController;

Route::get('/', function () {
    return view('welcome');
});

// SEMENTARA: halaman uji untuk memastikan layout & tampilan berfungsi.
// Di Tahap 2 route ini diganti menjadi halaman "Pilih Peran".
//Route::view('/', 'halaman-uji')->name('beranda');
Route::view('/', 'beranda')->name('beranda');                       // Pilih peran
Route::view('/warga', 'warga.menu')->name('warga.menu');            // Info Kesehatan | Screening
Route::view('/screening/tujuan', 'warga.tujuan')->name('screening.tujuan');

Route::get('/screening/mulai/{tujuan}', [ScreeningController::class, 'mulai'])
    ->name('screening.mulai');

Route::get('/screening/biodata', [ScreeningController::class, 'biodata'])->name('screening.biodata');
Route::post('/screening/biodata', [ScreeningController::class, 'simpanBiodata'])->name('screening.biodata.simpan');

Route::get('/screening/anak', [ScreeningController::class, 'anak'])->name('screening.anak');
Route::post('/screening/anak', [ScreeningController::class, 'simpanAnak'])->name('screening.anak.simpan');

Route::get('/screening/formulir', [ScreeningController::class, 'formulir'])->name('screening.formulir');

// Pertanyaan bertahap
Route::get('/screening/pertanyaan/{halaman}', [ScreeningController::class, 'pertanyaan'])
    ->whereNumber('halaman')->name('screening.pertanyaan');
Route::post('/screening/pertanyaan/{halaman}', [ScreeningController::class, 'simpanPertanyaan'])
    ->whereNumber('halaman')->name('screening.pertanyaan.simpan');

// Halaman hasil, dibuka lewat UUID (public_id)
Route::get('/hasil/{screening}', [ScreeningController::class, 'hasil'])
    ->whereUuid('screening')->name('screening.hasil');

/*
|--------------------------------------------------------------------------
| PETUGAS PUSKESMAS (login)
|--------------------------------------------------------------------------
*/
// Nama route 'login' wajib ada: Laravel mengarahkan pengunjung yang belum masuk ke sini.
Route::get('/petugas/login', [LoginController::class, 'form'])->name('login');
// Dibatasi 6 percobaan per menit agar kata sandi tidak bisa ditebak berulang-ulang.
Route::post('/petugas/login', [LoginController::class, 'proses'])->middleware('throttle:6,1')->name('petugas.login.proses');

Route::middleware('auth')->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/', fn () => redirect()->route('petugas.screening'))->name('beranda');
    Route::post('/keluar', [LoginController::class, 'keluar'])->name('logout');

    Route::get('/screening', [HasilController::class, 'index'])->name('screening');
    Route::get('/screening/ekspor', [HasilController::class, 'ekspor'])->name('ekspor');
    Route::get('/screening/{screening}', [HasilController::class, 'show'])->whereUuid('screening')->name('detail');
    Route::post('/screening/{screening}/kirim-ulang', [HasilController::class, 'kirimUlang'])->whereUuid('screening')->name('kirim-ulang');
});

    
// SEMENTARA: diganti di Tahap 2D (simpan ke database + halaman hasil)
//Route::get('/screening/selesai', [ScreeningController::class, 'selesai'])->name('screening.selesai');
/*
|--------------------------------------------------------------------------
| Rencana struktur halaman (akan diaktifkan di Tahap 2 & 3)
|--------------------------------------------------------------------------
|
| WARGA (tanpa login)
|   /                          Pilih peran (warga / petugas)
|   /warga                     Menu: Info Kesehatan | Screening Kesehatan Jiwa
|   /screening/tujuan          Pilih tujuan: ibu hamil/nifas | dewasa | anak
|   /screening/biodata         Biodata pengisi (usia otomatis, peran, persetujuan)
|   /screening/anak            Biodata anak (hanya jalur anak)
|   /screening/formulir        Pertanyaan bertahap + progress bar
|   /hasil/{screening}         Hasil (memakai public_id / UUID)
|
| PETUGAS (login)
|   /petugas/login
|   /petugas/screening         Daftar hasil + filter + ekspor
|   /petugas/pertanyaan        Kelola pertanyaan, poin, interpretasi
|
*/