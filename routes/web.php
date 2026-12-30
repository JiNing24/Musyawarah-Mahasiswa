<?php

use App\Http\Controllers\AbsenController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CalonController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\OtoritasSuperadminController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SandiController;
use Illuminate\Support\Facades\Route;

// Rute mengikuti repo Pemira Teknik 2025.
Route::get('/', [MainController::class, 'index'])->name('home');

// `guest` dipasang di sini (pada repo lewat konstruktor controller).
Route::middleware('guest')->group(function () {
Route::get('register', [RegisterController::class, 'index'])->name('register');
Route::post('register', [RegisterController::class, 'create'])->middleware('throttle:daftar')->name('register.create');

Route::post('register/fetch', [RegisterController::class, 'fetchByNIM'])->middleware('throttle:cek-nim')->name('autocomplete.fetch');
Route::get('login', [LoginController::class, 'index'])->name('auth');
Route::post('login', [LoginController::class, 'login'])->name('login');
});

Route::post('visi-misi', [MainController::class, 'misi'])->name('visimisi');

// Bantuan lupa sandi / tidak bisa daftar: Contact Person (WhatsApp).
Route::view('bantuan', 'bantuan')->name('bantuan');

Route::middleware(['auth'])->group(function () {
    Route::post('vote', [MainController::class, 'vote'])->middleware('throttle:vote')->name('vote');

    Route::get('logout', [MainController::class, 'logout']);
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'role:superadmin|admin|sekre'])->group(function () {
    Route::get('admin', [DashboardController::class, 'index']);
    // Ganti sandi mandiri, khusus staf; dibatasi 5 percobaan/menit per akun.
    Route::get('admin/sandi', [SandiController::class, 'edit']);
    Route::put('admin/sandi', [SandiController::class, 'update'])->middleware('throttle:ganti-sandi');
    // Jumlah suara dan pencarian DPT hanya untuk panitia (sebelumnya terbuka).
    Route::get('chart', [MainController::class, 'chart'])->name('chart');
    Route::post('calon/fetch', [CalonController::class, 'fetch'])->name('calon.fetch');

    Route::get('admin/calon', [CalonController::class, 'index']);

    Route::get('admin/mahasiswa', [MahasiswaController::class, 'index']);
    Route::get('admin/mahasiswa/data', [MahasiswaController::class, 'data']);
    Route::get('admin/mahasiswa/ekspor-harian', [MahasiswaController::class, 'eksporHarian']);
    Route::get('admin/mahasiswa/berkas/{mahasiswa}', [MahasiswaController::class, 'berkas']);
    Route::put('admin/mahasiswa/verif/{mahasiswa:id}', [MahasiswaController::class, 'verif']);
    Route::put('admin/mahasiswa/tolak/{mahasiswa:id}', [MahasiswaController::class, 'tolak']);
    Route::delete('admin/mahasiswa/delete/{mahasiswa:id}', [MahasiswaController::class, 'destroy']);

    Route::get('admin/absen', [AbsenController::class, 'index']);
    Route::delete('admin/absen/reset/{absen:id}', [AbsenController::class, 'destroy']);
});

// Reset sandi pemilih (menjadi 0000): admin dan superadmin.
Route::middleware(['auth', 'role:superadmin|admin'])->group(function () {
    Route::put('admin/mahasiswa/reset-sandi/{mahasiswa:id}', [MahasiswaController::class, 'resetSandi']);
});

// Ganti sandi mandiri untuk pemilih (tidak wajib); dibatasi 5 percobaan/menit per akun.
// Unggah ulang dokumen untuk pendaftar yang ditolak panitia.
Route::middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::post('unggah-ulang', [RegisterController::class, 'unggahUlang'])->middleware('throttle:unggah-ulang');
    Route::get('ganti-sandi', [SandiController::class, 'edit']);
    Route::put('ganti-sandi', [SandiController::class, 'update'])->middleware('throttle:ganti-sandi');
});

// Khusus superadmin: kelola calon dan batalkan verifikasi yang keliru.
Route::middleware(['auth', 'role:superadmin'])->group(function () {
    Route::get('admin/calon/create', [CalonController::class, 'create']);
    Route::post('admin/calon/store', [CalonController::class, 'store']);
    Route::get('admin/calon/edit/{calon:id}', [CalonController::class, 'edit']);
    Route::put('admin/calon/update/{calon:id}', [CalonController::class, 'update']);
    Route::delete('admin/calon/delete/{calon:id}', [CalonController::class, 'destroy']);
    Route::put('admin/mahasiswa/batal-verif/{mahasiswa:id}', [MahasiswaController::class, 'batalVerif']);
    // Otoritas superadmin: verifikasi tanpa bergantung pada admin, dan ekspor daftar pemilih.
    Route::put('admin/mahasiswa/verif-massal', [OtoritasSuperadminController::class, 'massal']);
    Route::post('admin/mahasiswa/impor', [OtoritasSuperadminController::class, 'imporPratinjau']);
    Route::put('admin/mahasiswa/impor', [OtoritasSuperadminController::class, 'imporJalankan']);
    Route::get('admin/mahasiswa/ekspor', [OtoritasSuperadminController::class, 'ekspor']);
});

// Ubah peran hanya admin/superadmin, agar sekre tidak bisa menaikkan diri menjadi admin.
Route::middleware(['auth', 'role:superadmin|admin'])->group(function () {
    Route::get('admin/role/', [RoleController::class, 'index']);
    Route::put('admin/role/update/{role_model:model_id}', [RoleController::class, 'update']);
});
