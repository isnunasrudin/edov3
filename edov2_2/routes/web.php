<?php

use App\Http\Controllers\AddressReferenceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\OrganizationalContextController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Publik
Route::inertia('/', 'Public/Home')->name('home');
Route::inertia('/statistik/pimpinan', 'Public/StatistikPimpinan')->name('statistik.pimpinan');
Route::inertia('/template-surat', 'Public/TemplateSurat')->name('template-surat');
Route::inertia('/template-surat/tulis', 'Dashboard/TemplateSuratEditor', ['salinan' => true, 'publik' => true])->name('template-surat.tulis');

// Autentikasi
Route::inertia('/login', 'Auth/Login')->name('login');
Route::inertia('/register', 'Auth/Register')->name('register');
Route::inertia('/reset-pass', 'Auth/ResetPassword')->name('password.request');
Route::get('/reset-pass/{token}', fn (string $token, Request $request) => Inertia::render('Auth/ResetPassword', [
    'token' => $token,
    'email' => $request->query('email'),
]))->name('password.reset');

Route::middleware('guest')->group(function () {
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('login.store');
    Route::post('/forgot-password', [ResetPasswordController::class, 'sendLink'])->name('password.email');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Dasbor — wajib login.
Route::middleware('auth')->group(function () {
    // Konteks jabatan aktif (unit organisasi + periode/jabatan) di sesi login.
    Route::post('/dashboard/konteks', [OrganizationalContextController::class, 'update'])->name('konteks.update');
    Route::delete('/dashboard/konteks', [OrganizationalContextController::class, 'destroy'])->name('konteks.destroy');

    Route::inertia('/dashboard', 'Dashboard/Ringkasan')->name('dashboard');
    // Pertahankan URL lama, termasuk tautan kembali dari kedua editor.
    Route::get('/dashboard/persuratan', fn (Request $request) => Inertia::render('Dashboard/Persuratan', [
        'jenis' => $request->query('jenis') === 'keluar' ? 'keluar' : 'masuk',
    ]))->name('persuratan');
    Route::inertia('/dashboard/persuratan/surat-masuk', 'Dashboard/Persuratan', ['jenis' => 'masuk'])->name('persuratan.masuk');
    Route::inertia('/dashboard/persuratan/surat-keluar', 'Dashboard/Persuratan', ['jenis' => 'keluar'])->name('persuratan.keluar');
    Route::inertia('/dashboard/persuratan/template-surat', 'Dashboard/TemplateSurat')->name('persuratan.template-surat');
    Route::inertia('/dashboard/persuratan/template-surat/editor', 'Dashboard/TemplateSuratEditor')->name('persuratan.template-surat.editor');
    Route::inertia('/dashboard/persuratan/template-surat/tulis', 'Dashboard/TemplateSuratEditor', ['salinan' => true])->name('persuratan.template-surat.tulis');
    Route::inertia('/dashboard/persuratan/nomor-sertifikat', 'Dashboard/NomorSertifikat')->name('persuratan.nomor-sertifikat');
    Route::inertia('/dashboard/persuratan/nomor-sertifikat/pengaturan', 'Dashboard/NomorSertifikatPengaturan')->name('persuratan.nomor-sertifikat.pengaturan');
    Route::inertia('/dashboard/persuratan/pengaturan', 'Dashboard/PersuratanPengaturan')->name('persuratan.pengaturan');
    Route::inertia('/dashboard/persuratan/tulis', 'Dashboard/PersuratanTulis')->name('persuratan.tulis');
    Route::inertia('/dashboard/persuratan/tulis-baru', 'Dashboard/PersuratanTulisBaru')->name('persuratan.tulis-baru');
    Route::prefix('/dashboard/pribadi')->name('pribadi.')->group(function () {
        Route::inertia('/', 'Dashboard/PribadiData', ['bagian' => 'beranda'])->name('beranda');
        Route::inertia('/profil', 'Dashboard/PribadiData', ['bagian' => 'profil'])->name('profil');
        Route::inertia('/pendidikan', 'Dashboard/PribadiData', ['bagian' => 'pendidikan'])->name('pendidikan');
        Route::inertia('/pengkaderan', 'Dashboard/PribadiData', ['bagian' => 'pengkaderan'])->name('pengkaderan');
        Route::inertia('/keanggotaan', 'Dashboard/PribadiData', ['bagian' => 'keanggotaan'])->name('keanggotaan');
        Route::inertia('/kta', 'Dashboard/PribadiData', ['bagian' => 'kta'])->name('kta');
    });
    Route::get('/dashboard/profil', function (Request $request) {
        $training = $request->query('t');
        $section = match ($request->query('tab')) {
            'pendidikan' => 'pendidikan',
            'keanggotaan', 'jabatan', 'pimpinan' => 'keanggotaan',
            'pengkaderan' => 'pengkaderan',
            'kta' => 'kta',
            default => is_string($training) && $training !== '' ? 'pengkaderan' : 'profil',
        };

        return redirect()->route('pribadi.'.$section, $section === 'pengkaderan' && is_string($training) ? ['t' => $training] : []);
    })->name('profil');
    Route::inertia('/dashboard/anggota', 'Dashboard/Anggota')->name('anggota');
    Route::get('/dashboard/anggota/{id}', fn (string $id) => Inertia::render('Dashboard/AnggotaDetail', ['id' => $id]))->name('anggota.detail');
    Route::inertia('/dashboard/pimpinan', 'Dashboard/Pimpinan')->name('pimpinan');
    Route::get('/dashboard/pimpinan/{id}', fn (string $id) => Inertia::render('Dashboard/PimpinanDetail', ['id' => $id]))->name('pimpinan.detail');
    Route::inertia('/dashboard/kaderisasi', 'Dashboard/Kaderisasi')->name('kaderisasi');
    Route::inertia('/dashboard/kaderisasi/pengaturan', 'Dashboard/KaderisasiPengaturan')->name('kaderisasi.settings');
    Route::get('/dashboard/kaderisasi/{id}', fn (string $id) => Inertia::render('Dashboard/KaderisasiDetail', ['id' => $id]))->name('kaderisasi.detail');
    Route::inertia('/dashboard/impersonate', 'Dashboard/Impersonate')->name('impersonate');
    Route::inertia('/dashboard/sinkronisasi', 'Dashboard/Sinkronisasi')->name('sinkronisasi');
    Route::inertia('/dashboard/kta', 'Dashboard/Kta')->name('kta');
    Route::inertia('/dashboard/jenis-jabatan', 'Dashboard/JenisJabatan')->name('jenis-jabatan');
    Route::inertia('/dashboard/jenis-surat', 'Dashboard/JenisSurat')->name('jenis-surat');
    Route::inertia('/dashboard/alamat', 'Dashboard/Alamat')->name('alamat');
    Route::get('/dashboard/alamat/data', AddressReferenceController::class)->name('alamat.data');
});
