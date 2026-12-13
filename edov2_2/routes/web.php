<?php

use App\Http\Controllers\AddressReferenceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CertificateNumberController;
use App\Http\Controllers\CertificateNumberingRuleController;
use App\Http\Controllers\KaderisasiSettingsController;
use App\Http\Controllers\LetterArchiveController;
use App\Http\Controllers\LetterAttachmentController;
use App\Http\Controllers\LetterDraftController;
use App\Http\Controllers\LetterIndexCodeController;
use App\Http\Controllers\LetterIssueController;
use App\Http\Controllers\LetterTemplateController;
use App\Http\Controllers\OrganizationalContextController;
use App\Http\Controllers\TrainingEventController;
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
Route::get('/register', [RegisterController::class, 'show'])->name('register');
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
    Route::middleware('can:letters.view')->group(function () {
        Route::get('/dashboard/persuratan', [LetterArchiveController::class, 'index'])->name('persuratan');
        Route::get('/dashboard/persuratan/surat-masuk', [LetterArchiveController::class, 'incoming'])->name('persuratan.masuk');
        Route::get('/dashboard/persuratan/surat-keluar', [LetterArchiveController::class, 'outgoing'])->name('persuratan.keluar');
        Route::get('/dashboard/persuratan/template-surat', [LetterTemplateController::class, 'index'])->name('persuratan.template-surat');
        Route::get('/dashboard/jenis-surat', [LetterIndexCodeController::class, 'index'])->name('jenis-surat');
    });

    Route::middleware('can:letters.manage')->group(function () {
        Route::post('/dashboard/persuratan/template-surat', [LetterTemplateController::class, 'store'])->name('persuratan.template-surat.store');
        Route::patch('/dashboard/persuratan/template-surat/{template}', [LetterTemplateController::class, 'update'])->name('persuratan.template-surat.update');
        Route::delete('/dashboard/persuratan/template-surat/{template}', [LetterTemplateController::class, 'destroy'])->name('persuratan.template-surat.destroy');
    });

    Route::middleware('can:letters.settings')->group(function () {
        Route::post('/dashboard/jenis-surat', [LetterIndexCodeController::class, 'store'])->name('jenis-surat.store');
        Route::patch('/dashboard/jenis-surat/{indexCode}', [LetterIndexCodeController::class, 'update'])->name('jenis-surat.update');
        Route::delete('/dashboard/jenis-surat/{indexCode}', [LetterIndexCodeController::class, 'destroy'])->name('jenis-surat.destroy');
    });

    Route::post('/dashboard/persuratan/{letter}/terbitkan', [LetterIssueController::class, 'store'])
        ->middleware('can:letters.manage')
        ->name('persuratan.terbitkan');
    Route::middleware('can:letters.manage')->group(function () {
        Route::post('/dashboard/persuratan/arsip', [LetterArchiveController::class, 'store'])->name('persuratan.arsip.store');
        Route::delete('/dashboard/persuratan/arsip/{entry}', [LetterArchiveController::class, 'destroy'])->name('persuratan.arsip.destroy');
    });
    Route::inertia('/dashboard/persuratan/template-surat/editor', 'Dashboard/TemplateSuratEditor')->name('persuratan.template-surat.editor');
    Route::inertia('/dashboard/persuratan/template-surat/tulis', 'Dashboard/TemplateSuratEditor', ['salinan' => true])->name('persuratan.template-surat.tulis');
    Route::get('/dashboard/persuratan/nomor-sertifikat', [CertificateNumberController::class, 'index'])->middleware('can:events.view')->name('persuratan.nomor-sertifikat');
    Route::get('/dashboard/persuratan/nomor-sertifikat/pengaturan', [CertificateNumberingRuleController::class, 'index'])->middleware('can:settings.manage')->name('persuratan.nomor-sertifikat.pengaturan');
    Route::put('/dashboard/persuratan/nomor-sertifikat/pengaturan/{banom}', [CertificateNumberingRuleController::class, 'update'])->middleware('can:settings.manage')->name('persuratan.nomor-sertifikat.pengaturan.update');
    Route::inertia('/dashboard/persuratan/pengaturan', 'Dashboard/PersuratanPengaturan')->name('persuratan.pengaturan');
    Route::get('/dashboard/persuratan/tulis', fn () => redirect()->route('persuratan.keluar'))->name('persuratan.tulis');
    Route::get('/dashboard/persuratan/tulis-baru', [LetterDraftController::class, 'edit'])->name('persuratan.tulis-baru');
    Route::middleware('can:letters.manage')->group(function () {
        Route::post('/dashboard/persuratan/{letter}/berkas', [LetterAttachmentController::class, 'store'])->name('persuratan.berkas.store');
        Route::get('/dashboard/persuratan/{letter}/berkas/{attachment}', [LetterAttachmentController::class, 'download'])
            ->middleware('can:letters.view')
            ->name('persuratan.berkas.download');
        Route::post('/dashboard/persuratan/draf', [LetterDraftController::class, 'store'])->name('persuratan.draf.store');
        Route::patch('/dashboard/persuratan/draf/{letter}', [LetterDraftController::class, 'update'])->name('persuratan.draf.update');
        Route::delete('/dashboard/persuratan/draf/{letter}', [LetterDraftController::class, 'destroy'])->name('persuratan.draf.destroy');
    });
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
    Route::get('/dashboard/kaderisasi', [TrainingEventController::class, 'index'])->middleware('can:events.view')->name('kaderisasi');
    Route::post('/dashboard/kaderisasi', [TrainingEventController::class, 'store'])->middleware('can:events.manage')->name('kaderisasi.store');
    Route::patch('/dashboard/kaderisasi/{event}', [TrainingEventController::class, 'update'])->middleware('can:events.manage')->name('kaderisasi.update');
    Route::delete('/dashboard/kaderisasi/{event}', [TrainingEventController::class, 'destroy'])->middleware('can:events.manage')->name('kaderisasi.destroy');
    Route::get('/dashboard/kaderisasi/pengaturan', [KaderisasiSettingsController::class, 'index'])->middleware('can:settings.manage')->name('kaderisasi.settings');
    Route::post('/dashboard/kaderisasi/pengaturan/materi', [KaderisasiSettingsController::class, 'storeMaterial'])->middleware('can:settings.manage')->name('kaderisasi.settings.materi.store');
    Route::patch('/dashboard/kaderisasi/pengaturan/materi/{material}', [KaderisasiSettingsController::class, 'updateMaterial'])->middleware('can:settings.manage')->name('kaderisasi.settings.materi.update');
    Route::delete('/dashboard/kaderisasi/pengaturan/materi/{material}', [KaderisasiSettingsController::class, 'destroyMaterial'])->middleware('can:settings.manage')->name('kaderisasi.settings.materi.destroy');
    Route::put('/dashboard/kaderisasi/pengaturan/skema/{trainingType}', [KaderisasiSettingsController::class, 'updateSchema'])->middleware('can:settings.manage')->name('kaderisasi.settings.skema.update');
    Route::put('/dashboard/kaderisasi/pengaturan/predikat/{trainingType}', [KaderisasiSettingsController::class, 'updateBands'])->middleware('can:settings.manage')->name('kaderisasi.settings.predikat.update');
    Route::get('/dashboard/kaderisasi/{id}', [TrainingEventController::class, 'show'])->middleware('can:events.view')->name('kaderisasi.detail');
    Route::post('/dashboard/kaderisasi/{event}/peserta', [TrainingEventController::class, 'storeEnrollment'])->middleware('can:events.manage')->name('kaderisasi.peserta.store');
    Route::patch('/dashboard/kaderisasi/{event}/peserta/{enrollment}', [TrainingEventController::class, 'updateEnrollment'])->middleware('can:events.manage')->name('kaderisasi.peserta.update');
    Route::delete('/dashboard/kaderisasi/{event}/peserta/{enrollment}', [TrainingEventController::class, 'destroyEnrollment'])->middleware('can:events.manage')->name('kaderisasi.peserta.destroy');
    Route::put('/dashboard/kaderisasi/{event}/nilai/{enrollment}', [TrainingEventController::class, 'updateScores'])->middleware('can:events.manage')->name('kaderisasi.nilai.update');
    Route::put('/dashboard/kaderisasi/{event}/materi', [TrainingEventController::class, 'updateMaterials'])->middleware('can:events.manage')->name('kaderisasi.materi.update');
    Route::put('/dashboard/kaderisasi/{event}/predikat', [TrainingEventController::class, 'recalculateBands'])->middleware('can:events.manage')->name('kaderisasi.predikat.update');
    Route::post('/dashboard/kaderisasi/{event}/berkas', [TrainingEventController::class, 'storeAttachment'])->middleware('can:events.manage')->name('kaderisasi.berkas.store');
    Route::put('/dashboard/kaderisasi/{event}/tim', [TrainingEventController::class, 'updateStaff'])->middleware('can:events.manage')->name('kaderisasi.tim.update');
    Route::delete('/dashboard/kaderisasi/{event}/berkas/{attachment}', [TrainingEventController::class, 'destroyAttachment'])->middleware('can:events.manage')->name('kaderisasi.berkas.destroy');
    Route::get('/dashboard/kaderisasi/{event}/berkas/{attachment}', [TrainingEventController::class, 'downloadAttachment'])->middleware('can:events.view')->name('kaderisasi.berkas.download');
    Route::post('/dashboard/kaderisasi/{event}/sertifikat/{enrollment}', [TrainingEventController::class, 'issueCertificate'])->middleware('can:events.manage')->name('kaderisasi.sertifikat.store');
    Route::delete('/dashboard/kaderisasi/{event}/sertifikat/{enrollment}', [TrainingEventController::class, 'voidCertificate'])->middleware('can:events.manage')->name('kaderisasi.sertifikat.destroy');
    Route::post('/dashboard/kaderisasi/{event}/predikat', [TrainingEventController::class, 'storeBand'])->middleware('can:events.manage')->name('kaderisasi.predikat.store');
    Route::patch('/dashboard/kaderisasi/{event}/predikat/{band}', [TrainingEventController::class, 'updateBand'])->middleware('can:events.manage')->name('kaderisasi.predikat.band.update');
    Route::delete('/dashboard/kaderisasi/{event}/predikat/{band}', [TrainingEventController::class, 'destroyBand'])->middleware('can:events.manage')->name('kaderisasi.predikat.band.destroy');
    Route::inertia('/dashboard/impersonate', 'Dashboard/Impersonate')->name('impersonate');
    Route::inertia('/dashboard/sinkronisasi', 'Dashboard/Sinkronisasi')->name('sinkronisasi');
    Route::inertia('/dashboard/kta', 'Dashboard/Kta')->name('kta');
    Route::inertia('/dashboard/jenis-jabatan', 'Dashboard/JenisJabatan')->name('jenis-jabatan');
    Route::inertia('/dashboard/alamat', 'Dashboard/Alamat')->name('alamat');
    Route::get('/dashboard/alamat/data', AddressReferenceController::class)->name('alamat.data');
});
