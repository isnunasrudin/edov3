<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AddressReferenceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CertificateNumberController;
use App\Http\Controllers\CertificateNumberingRuleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardModeController;
use App\Http\Controllers\KaderisasiSettingsController;
use App\Http\Controllers\KtaController;
use App\Http\Controllers\LeadershipApplicationController;
use App\Http\Controllers\LeadershipApplicationSettingsController;
use App\Http\Controllers\LeadershipTermController;
use App\Http\Controllers\LetterArchiveController;
use App\Http\Controllers\LetterAttachmentController;
use App\Http\Controllers\LetterDraftController;
use App\Http\Controllers\LetterIndexCodeController;
use App\Http\Controllers\LetterIssueController;
use App\Http\Controllers\LetterNumberingRuleController;
use App\Http\Controllers\LetterTemplateController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberNumberController;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\MembershipCardBatchController;
use App\Http\Controllers\OrganizationalContextController;
use App\Http\Controllers\OrganizationalUnitController;
use App\Http\Controllers\PimpinanMembershipController;
use App\Http\Controllers\PositionTypeController;
use App\Http\Controllers\PribadiController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TrainingEventController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Publik
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/statistik/pimpinan', [PublicController::class, 'statistics'])->name('statistik.pimpinan');
Route::get('/template-surat', [LetterTemplateController::class, 'publicIndex'])->name('template-surat');
Route::get('/template-surat/tulis', [LetterTemplateController::class, 'publicEditor'])->name('template-surat.tulis');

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

Route::get('/foto-anggota/{member}', [MemberProfileController::class, 'photo'])
    ->middleware('auth')
    ->name('anggota.foto');
Route::get('/logo-pimpinan/{unit}', [OrganizationalUnitController::class, 'logo'])
    ->middleware('auth')
    ->name('pimpinan.logo');
Route::get('/surat-pengesahan-pimpinan/{unit}/{term}', [LeadershipTermController::class, 'letter'])
    ->middleware('auth')
    ->name('pimpinan.periode.letter');

// Dasbor — wajib login.
Route::middleware('auth')->group(function () {
    // Konteks jabatan aktif (unit organisasi + periode/jabatan) di sesi login.
    Route::post('/sh3d0w/konteks', [OrganizationalContextController::class, 'update'])->name('konteks.update');
    Route::delete('/sh3d0w/konteks', [OrganizationalContextController::class, 'destroy'])->name('konteks.destroy');

    Route::get('/sh3d0w', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/sh3d0w/mode', [DashboardModeController::class, 'update'])->name('dashboard.mode');
    Route::get('/sh3d0w/cari', [SearchController::class, 'index'])->name('dashboard.cari');
    // Pertahankan URL lama, termasuk tautan kembali dari kedua editor.
    Route::middleware('can:letters.view')->group(function () {
        Route::get('/sh3d0w/persuratan', [LetterArchiveController::class, 'index'])->name('persuratan');
        Route::get('/sh3d0w/persuratan/surat-masuk', [LetterArchiveController::class, 'incoming'])->name('persuratan.masuk');
        Route::get('/sh3d0w/persuratan/surat-keluar', [LetterArchiveController::class, 'outgoing'])->name('persuratan.keluar');
        Route::get('/sh3d0w/persuratan/surat/{entry}', [LetterArchiveController::class, 'show'])->name('persuratan.surat.show');
        Route::get('/sh3d0w/persuratan/pengesahan', [LeadershipApplicationController::class, 'index'])->name('persuratan.pengesahan');
        Route::get('/sh3d0w/persuratan/pengesahan/buat', [LeadershipApplicationController::class, 'wizard'])->middleware('can:letters.manage')->name('persuratan.pengesahan.wizard');
        Route::get('/sh3d0w/persuratan/template-surat', [LetterTemplateController::class, 'index'])->name('persuratan.template-surat');
        Route::get('/sh3d0w/jenis-surat', [LetterIndexCodeController::class, 'index'])->name('jenis-surat');
    });

    Route::middleware('can:letters.manage')->group(function () {
        Route::post('/sh3d0w/persuratan/template-surat', [LetterTemplateController::class, 'store'])->name('persuratan.template-surat.store');
        Route::patch('/sh3d0w/persuratan/template-surat/{template}', [LetterTemplateController::class, 'update'])->name('persuratan.template-surat.update');
        Route::patch('/sh3d0w/persuratan/template-surat/{template}/dokumen', [LetterTemplateController::class, 'updateDocument'])->name('persuratan.template-surat.dokumen');
        Route::delete('/sh3d0w/persuratan/template-surat/{template}', [LetterTemplateController::class, 'destroy'])->name('persuratan.template-surat.destroy');
    });

    Route::middleware('can:letters.settings')->group(function () {
        Route::post('/sh3d0w/jenis-surat', [LetterIndexCodeController::class, 'store'])->name('jenis-surat.store');
        Route::patch('/sh3d0w/jenis-surat/{indexCode}', [LetterIndexCodeController::class, 'update'])->name('jenis-surat.update');
        Route::delete('/sh3d0w/jenis-surat/{indexCode}', [LetterIndexCodeController::class, 'destroy'])->name('jenis-surat.destroy');
    });

    Route::post('/sh3d0w/persuratan/{letter}/terbitkan', [LetterIssueController::class, 'store'])
        ->middleware('can:letters.manage')
        ->name('persuratan.terbitkan');
    Route::middleware('can:letters.manage')->group(function () {
        Route::get('/sh3d0w/persuratan/surat-masuk/catat', [LetterArchiveController::class, 'create'])->defaults('jenis', 'masuk')->name('persuratan.masuk.catat');
        Route::get('/sh3d0w/persuratan/surat-keluar/catat', [LetterArchiveController::class, 'create'])->defaults('jenis', 'keluar')->name('persuratan.keluar.catat');
        Route::get('/sh3d0w/persuratan/arsip/pratinjau-nomor', [LetterArchiveController::class, 'previewNumber'])->name('persuratan.arsip.nomor.preview');
        Route::post('/sh3d0w/persuratan/arsip', [LetterArchiveController::class, 'store'])->name('persuratan.arsip.store');
        Route::get('/sh3d0w/persuratan/surat/{entry}/edit', [LetterArchiveController::class, 'edit'])->name('persuratan.surat.edit');
        Route::patch('/sh3d0w/persuratan/surat/{entry}', [LetterArchiveController::class, 'update'])->name('persuratan.surat.update');
        Route::patch('/sh3d0w/persuratan/arsip/{entry}/status', [LetterArchiveController::class, 'updateStatus'])->name('persuratan.arsip.status');
    });
    Route::get('/sh3d0w/persuratan/template-surat/editor', [LetterTemplateController::class, 'editor'])->name('persuratan.template-surat.editor');
    Route::get('/sh3d0w/persuratan/template-surat/tulis', [LetterTemplateController::class, 'publicEditor'])->name('persuratan.template-surat.tulis');
    Route::get('/sh3d0w/persuratan/nomor-sertifikat', [CertificateNumberController::class, 'index'])->middleware('can:events.view')->name('persuratan.nomor-sertifikat');
    Route::get('/sh3d0w/persuratan/nomor-sertifikat/pengaturan', [CertificateNumberingRuleController::class, 'index'])->middleware('can:settings.manage')->name('persuratan.nomor-sertifikat.pengaturan');
    Route::put('/sh3d0w/persuratan/nomor-sertifikat/pengaturan/{banom}', [CertificateNumberingRuleController::class, 'update'])->middleware('can:settings.manage')->name('persuratan.nomor-sertifikat.pengaturan.update');
    Route::get('/sh3d0w/persuratan/pengaturan', [LetterNumberingRuleController::class, 'index'])->name('persuratan.pengaturan');
    Route::get('/sh3d0w/persuratan/pengaturan/checklist', [LeadershipApplicationSettingsController::class, 'index'])->middleware('can:settings.manage')->name('persuratan.checklist');
    Route::put('/sh3d0w/persuratan/pengaturan/checklist', [LeadershipApplicationSettingsController::class, 'update'])->middleware('can:settings.manage')->name('persuratan.checklist.update');
    Route::get('/sh3d0w/persuratan/pengajuan', [LeadershipApplicationController::class, 'create'])->middleware('can:letters.manage')->name('persuratan.pengajuan.create');
    Route::get('/sh3d0w/persuratan/pengajuan/{application}', [LeadershipApplicationController::class, 'show'])->name('persuratan.pengajuan.show');
    Route::post('/sh3d0w/persuratan/pengajuan/{application}', [LeadershipApplicationController::class, 'act'])->name('persuratan.pengajuan.act');
    Route::delete('/sh3d0w/persuratan/pengajuan/{application}', [LeadershipApplicationController::class, 'destroy'])->name('persuratan.pengajuan.destroy');
    Route::get('/sh3d0w/persuratan/pengajuan/{application}/berkas/{event}/{slot}', [LeadershipApplicationController::class, 'download'])->name('persuratan.pengajuan.file');
    Route::put('/sh3d0w/persuratan/pengaturan/{banom}', [LetterNumberingRuleController::class, 'update'])->middleware('can:settings.manage')->name('persuratan.pengaturan.update');
    Route::get('/sh3d0w/persuratan/tulis', fn () => redirect()->route('persuratan.keluar'))->name('persuratan.tulis');
    Route::get('/sh3d0w/persuratan/tulis-baru', [LetterDraftController::class, 'edit'])->name('persuratan.tulis-baru');
    Route::get('/sh3d0w/persuratan/{letter}/berkas/{attachment}', [LetterAttachmentController::class, 'download'])
        ->middleware('can:letters.view')
        ->name('persuratan.berkas.download');
    Route::middleware('can:letters.manage')->group(function () {
        Route::post('/sh3d0w/persuratan/{letter}/berkas', [LetterAttachmentController::class, 'store'])->name('persuratan.berkas.store');
        Route::post('/sh3d0w/persuratan/draf', [LetterDraftController::class, 'store'])->name('persuratan.draf.store');
        Route::patch('/sh3d0w/persuratan/draf/{letter}', [LetterDraftController::class, 'update'])->name('persuratan.draf.update');
        Route::delete('/sh3d0w/persuratan/draf/{letter}', [LetterDraftController::class, 'destroy'])->name('persuratan.draf.destroy');
    });
    Route::prefix('/me')->name('pribadi.')->group(function () {
        Route::get('/', [PribadiController::class, 'beranda'])->name('beranda');
        Route::get('/profil', [PribadiController::class, 'profil'])->name('profil');
        Route::get('/pendidikan', [PribadiController::class, 'pendidikan'])->name('pendidikan');
        Route::get('/pengkaderan', [PribadiController::class, 'pengkaderan'])->name('pengkaderan');
        Route::get('/pengkaderan/search', [PribadiController::class, 'searchTrainingEvents'])->name('pengkaderan.search');
        Route::post('/pengkaderan', [PribadiController::class, 'storeTrainingEvent'])->name('pengkaderan.store');
        Route::post('/pengkaderan/{event}/daftar', [PribadiController::class, 'daftarKegiatan'])->name('pengkaderan.daftar');
        Route::delete('/pengkaderan/pendaftaran/{enrollment}', [PribadiController::class, 'batalkanPendaftaran'])->name('pengkaderan.pendaftaran.destroy');
        Route::get('/pengkaderan/pendaftaran/{enrollment}/sertifikat', [PribadiController::class, 'downloadCertificate'])->name('pengkaderan.certificate.download');
        Route::get('/keanggotaan', [PribadiController::class, 'keanggotaan'])->name('keanggotaan');
        Route::get('/kta', [PribadiController::class, 'kta'])->name('kta');
        Route::post('/kta/pengajuan', [KtaController::class, 'storeRequest'])->name('kta.pengajuan.store');
        Route::delete('/kta/pengajuan/{membershipCardRequest}', [KtaController::class, 'destroyRequest'])->name('kta.pengajuan.destroy');

        Route::patch('/profil', [MemberProfileController::class, 'updateOwnBiodata'])->name('profil.update');
        Route::patch('/kontak', [MemberProfileController::class, 'updateOwnContacts'])->name('kontak.update');
        Route::post('/pendidikan', [MemberProfileController::class, 'storeOwnEducation'])->name('pendidikan.store');
        Route::patch('/pendidikan/{education}', [MemberProfileController::class, 'updateOwnEducation'])->name('pendidikan.update');
        Route::delete('/pendidikan/{education}', [MemberProfileController::class, 'destroyOwnEducation'])->name('pendidikan.destroy');
        Route::post('/keanggotaan', [MemberProfileController::class, 'storeOwnMembershipRequest'])->name('keanggotaan.store');
        Route::patch('/keanggotaan/{membership}', [MemberProfileController::class, 'updateOwnMembershipRequest'])->name('keanggotaan.update');
        Route::delete('/keanggotaan/{membership}', [MemberProfileController::class, 'destroyOwnMembershipRequest'])->name('keanggotaan.destroy');
        Route::post('/foto', [MemberProfileController::class, 'updateOwnPhoto'])->name('foto.update');
    });
    Route::get('/sh3d0w/profil', function (Request $request) {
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
    Route::get('/sh3d0w/anggota', [MemberController::class, 'index'])->name('anggota');
    Route::post('/sh3d0w/anggota', [MemberController::class, 'store'])->name('anggota.store');
    Route::delete('/sh3d0w/anggota/{member}', [MemberController::class, 'destroy'])->name('anggota.destroy');
    Route::patch('/sh3d0w/anggota/{member}/biodata', [MemberProfileController::class, 'updateBiodata'])->name('anggota.biodata.update');
    Route::patch('/sh3d0w/anggota/{member}/kontak', [MemberProfileController::class, 'updateContacts'])->name('anggota.kontak.update');
    Route::post('/sh3d0w/anggota/{member}/pendidikan', [MemberProfileController::class, 'storeEducation'])->name('anggota.pendidikan.store');
    Route::patch('/sh3d0w/anggota/{member}/pendidikan/{education}', [MemberProfileController::class, 'updateEducation'])->name('anggota.pendidikan.update');
    Route::delete('/sh3d0w/anggota/{member}/pendidikan/{education}', [MemberProfileController::class, 'destroyEducation'])->name('anggota.pendidikan.destroy');
    Route::get('/sh3d0w/anggota/{member}/pengkaderan/search', [MemberProfileController::class, 'searchTrainingEvents'])->name('anggota.pengkaderan.search');
    Route::post('/sh3d0w/anggota/{member}/pengkaderan', [MemberProfileController::class, 'storeTrainingEvent'])->name('anggota.pengkaderan.store');
    Route::post('/sh3d0w/anggota/{member}/pengkaderan/{event}/daftar', [MemberProfileController::class, 'storeTrainingEnrollment'])->name('anggota.pengkaderan.daftar');
    Route::delete('/sh3d0w/anggota/{member}/pengkaderan/{enrollment}', [MemberProfileController::class, 'destroyTrainingEnrollment'])->name('anggota.pengkaderan.destroy');
    Route::post('/sh3d0w/anggota/{member}/keanggotaan', [MemberProfileController::class, 'storeMembership'])->name('anggota.keanggotaan.store');
    Route::patch('/sh3d0w/anggota/{member}/keanggotaan/{membership}', [MemberProfileController::class, 'updateMembership'])->name('anggota.keanggotaan.update');
    Route::delete('/sh3d0w/anggota/{member}/keanggotaan/{membership}', [MemberProfileController::class, 'destroyMembership'])->name('anggota.keanggotaan.destroy');
    Route::post('/sh3d0w/anggota/{member}/nia', [MemberNumberController::class, 'store'])->name('anggota.nia.store');
    Route::delete('/sh3d0w/anggota/{member}/nia', [MemberNumberController::class, 'destroy'])->name('anggota.nia.destroy');
    Route::get('/sh3d0w/anggota/{id}', [MemberProfileController::class, 'show'])->name('anggota.detail');
    Route::get('/sh3d0w/pimpinan', [OrganizationalUnitController::class, 'index'])->name('pimpinan');
    Route::post('/sh3d0w/pimpinan', [OrganizationalUnitController::class, 'store'])->name('pimpinan.store');
    Route::patch('/sh3d0w/pimpinan/{unit}', [OrganizationalUnitController::class, 'update'])->name('pimpinan.update');
    Route::delete('/sh3d0w/pimpinan/{unit}', [OrganizationalUnitController::class, 'destroy'])->name('pimpinan.destroy');
    Route::post('/sh3d0w/pimpinan/{unit}/periode', [LeadershipTermController::class, 'store'])->name('pimpinan.periode.store');
    Route::post('/sh3d0w/pimpinan/{unit}/periode/{term}/pengajuan', [LeadershipApplicationController::class, 'start'])->name('pimpinan.periode.pengajuan');
    Route::match(['put', 'patch'], '/sh3d0w/pimpinan/{unit}/periode/{term}', [LeadershipTermController::class, 'update'])->name('pimpinan.periode.update');
    Route::delete('/sh3d0w/pimpinan/{unit}/periode/{term}', [LeadershipTermController::class, 'destroy'])->name('pimpinan.periode.destroy');
    Route::post('/sh3d0w/pimpinan/{unit}/periode/{term}/aktifkan', [LeadershipTermController::class, 'activate'])->name('pimpinan.periode.activate');
    Route::post('/sh3d0w/pimpinan/{unit}/keanggotaan', [PimpinanMembershipController::class, 'store'])->name('pimpinan.keanggotaan.store');
    Route::delete('/sh3d0w/pimpinan/{unit}/keanggotaan/{membership}', [PimpinanMembershipController::class, 'destroy'])->name('pimpinan.keanggotaan.destroy');
    Route::get('/sh3d0w/pimpinan/{id}', [OrganizationalUnitController::class, 'show'])->name('pimpinan.detail');
    Route::get('/sh3d0w/kaderisasi', [TrainingEventController::class, 'index'])->middleware('can:events.view')->name('kaderisasi');
    Route::post('/sh3d0w/kaderisasi', [TrainingEventController::class, 'store'])->middleware('can:events.manage')->name('kaderisasi.store');
    Route::patch('/sh3d0w/kaderisasi/{event}', [TrainingEventController::class, 'update'])->middleware('can:events.manage')->name('kaderisasi.update');
    Route::delete('/sh3d0w/kaderisasi/{event}', [TrainingEventController::class, 'destroy'])->middleware('can:events.manage')->name('kaderisasi.destroy');
    Route::get('/sh3d0w/kaderisasi/pengaturan', [KaderisasiSettingsController::class, 'index'])->middleware('can:settings.manage')->name('kaderisasi.settings');
    Route::post('/sh3d0w/kaderisasi/pengaturan/materi', [KaderisasiSettingsController::class, 'storeMaterial'])->middleware('can:settings.manage')->name('kaderisasi.settings.materi.store');
    Route::patch('/sh3d0w/kaderisasi/pengaturan/materi/{material}', [KaderisasiSettingsController::class, 'updateMaterial'])->middleware('can:settings.manage')->name('kaderisasi.settings.materi.update');
    Route::delete('/sh3d0w/kaderisasi/pengaturan/materi/{material}', [KaderisasiSettingsController::class, 'destroyMaterial'])->middleware('can:settings.manage')->name('kaderisasi.settings.materi.destroy');
    Route::put('/sh3d0w/kaderisasi/pengaturan/skema/{trainingType}', [KaderisasiSettingsController::class, 'updateSchema'])->middleware('can:settings.manage')->name('kaderisasi.settings.skema.update');
    Route::put('/sh3d0w/kaderisasi/pengaturan/predikat/{trainingType}', [KaderisasiSettingsController::class, 'updateBands'])->middleware('can:settings.manage')->name('kaderisasi.settings.predikat.update');
    Route::put('/sh3d0w/kaderisasi/pengaturan/administrasi/{trainingType}', [KaderisasiSettingsController::class, 'updateChecklist'])->middleware('can:settings.manage')->name('kaderisasi.settings.administrasi.update');
    Route::get('/sh3d0w/kaderisasi/{event}/peserta/search', [TrainingEventController::class, 'searchParticipants'])->middleware('can:events.manage')->name('kaderisasi.peserta.search');
    Route::get('/sh3d0w/kaderisasi/{id}', [TrainingEventController::class, 'show'])->middleware('can:events.view')->name('kaderisasi.detail');
    Route::post('/sh3d0w/kaderisasi/{event}/peserta', [TrainingEventController::class, 'storeEnrollment'])->middleware('can:events.manage')->name('kaderisasi.peserta.store');
    Route::patch('/sh3d0w/kaderisasi/{event}/peserta/{enrollment}', [TrainingEventController::class, 'updateEnrollment'])->middleware('can:events.manage')->name('kaderisasi.peserta.update');
    Route::delete('/sh3d0w/kaderisasi/{event}/peserta/{enrollment}', [TrainingEventController::class, 'destroyEnrollment'])->middleware('can:events.manage')->name('kaderisasi.peserta.destroy');
    Route::put('/sh3d0w/kaderisasi/{event}/nilai/{enrollment}', [TrainingEventController::class, 'updateScores'])->middleware('can:events.manage')->name('kaderisasi.nilai.update');
    Route::put('/sh3d0w/kaderisasi/{event}/materi', [TrainingEventController::class, 'updateMaterials'])->middleware('can:events.manage')->name('kaderisasi.materi.update');
    Route::post('/sh3d0w/kaderisasi/{event}/materi/tambahan', [TrainingEventController::class, 'storeAdditionalMaterial'])->middleware('can:events.manage')->name('kaderisasi.materi.tambahan.store');
    Route::delete('/sh3d0w/kaderisasi/{event}/materi/tambahan/{assignment}', [TrainingEventController::class, 'destroyAdditionalMaterial'])->middleware('can:events.manage')->name('kaderisasi.materi.tambahan.destroy');
    Route::put('/sh3d0w/kaderisasi/{event}/predikat', [TrainingEventController::class, 'recalculateBands'])->middleware('can:events.manage')->name('kaderisasi.predikat.update');
    Route::post('/sh3d0w/kaderisasi/{event}/berkas', [TrainingEventController::class, 'storeAttachment'])->middleware('can:events.manage')->name('kaderisasi.berkas.store');
    Route::put('/sh3d0w/kaderisasi/{event}/tim', [TrainingEventController::class, 'updateStaff'])->middleware('can:events.manage')->name('kaderisasi.tim.update');
    Route::delete('/sh3d0w/kaderisasi/{event}/berkas/{attachment}', [TrainingEventController::class, 'destroyAttachment'])->middleware('can:events.manage')->name('kaderisasi.berkas.destroy');
    Route::get('/sh3d0w/kaderisasi/{event}/berkas/{attachment}', [TrainingEventController::class, 'downloadAttachment'])->middleware('can:events.view')->name('kaderisasi.berkas.download');
    Route::post('/sh3d0w/kaderisasi/{event}/sertifikat/{enrollment}', [TrainingEventController::class, 'issueCertificate'])->middleware('can:events.manage')->name('kaderisasi.sertifikat.store');
    Route::delete('/sh3d0w/kaderisasi/{event}/sertifikat/{enrollment}', [TrainingEventController::class, 'voidCertificate'])->middleware('can:events.manage')->name('kaderisasi.sertifikat.destroy');
    Route::post('/sh3d0w/kaderisasi/{event}/sertifikat/{enrollment}/berkas', [TrainingEventController::class, 'storeCertificateFile'])->middleware('can:events.manage')->name('kaderisasi.sertifikat.berkas.store');
    Route::delete('/sh3d0w/kaderisasi/{event}/sertifikat/{enrollment}/berkas', [TrainingEventController::class, 'destroyCertificateFile'])->middleware('can:events.manage')->name('kaderisasi.sertifikat.berkas.destroy');
    Route::get('/sh3d0w/kaderisasi/{event}/sertifikat/{enrollment}/berkas', [TrainingEventController::class, 'downloadCertificateFile'])->middleware('can:events.view')->name('kaderisasi.sertifikat.berkas.download');
    Route::post('/sh3d0w/kaderisasi/{event}/predikat', [TrainingEventController::class, 'storeBand'])->middleware('can:events.manage')->name('kaderisasi.predikat.store');
    Route::patch('/sh3d0w/kaderisasi/{event}/predikat/{band}', [TrainingEventController::class, 'updateBand'])->middleware('can:events.manage')->name('kaderisasi.predikat.band.update');
    Route::delete('/sh3d0w/kaderisasi/{event}/predikat/{band}', [TrainingEventController::class, 'destroyBand'])->middleware('can:events.manage')->name('kaderisasi.predikat.band.destroy');
    Route::get('/sh3d0w/sinkronisasi', [SyncController::class, 'index'])->name('sinkronisasi');
    Route::get('/sh3d0w/kta', [KtaController::class, 'index'])->name('kta');
    Route::post('/sh3d0w/kta/{member}/kartu', [KtaController::class, 'storeCard'])->name('kta.kartu.store');
    Route::post('/sh3d0w/kta/pengajuan', [KtaController::class, 'storeRequest'])->name('kta.pengajuan.store');
    Route::patch('/sh3d0w/kta/pengajuan/{membershipCardRequest}', [KtaController::class, 'processRequest'])->name('kta.pengajuan.update');
    Route::post('/sh3d0w/kta/batch', [MembershipCardBatchController::class, 'store'])->name('kta.batch.store');
    Route::post('/sh3d0w/kta/batch/{batch}/kartu', [MembershipCardBatchController::class, 'storeItem'])->name('kta.batch.item.store');
    Route::patch('/sh3d0w/kta/batch/{batch}/cetak', [MembershipCardBatchController::class, 'print'])->name('kta.batch.print');
    Route::get('/sh3d0w/jenis-jabatan', [PositionTypeController::class, 'index'])->name('jenis-jabatan');
    Route::post('/sh3d0w/jenis-jabatan', [PositionTypeController::class, 'store'])->middleware('can:settings.manage')->name('jenis-jabatan.store');
    Route::patch('/sh3d0w/jenis-jabatan/{positionType}', [PositionTypeController::class, 'update'])->middleware('can:settings.manage')->name('jenis-jabatan.update');
    Route::delete('/sh3d0w/jenis-jabatan/{positionType}', [PositionTypeController::class, 'destroy'])->middleware('can:settings.manage')->name('jenis-jabatan.destroy');
    Route::get('/sh3d0w/alamat', [AddressController::class, 'index'])->name('alamat');
    Route::post('/sh3d0w/alamat', [AddressController::class, 'store'])->middleware('can:settings.manage')->name('alamat.store');
    Route::patch('/sh3d0w/alamat/{address}', [AddressController::class, 'update'])->middleware('can:settings.manage')->name('alamat.update');
    Route::delete('/sh3d0w/alamat/{address}', [AddressController::class, 'destroy'])->middleware('can:settings.manage')->name('alamat.destroy');
    Route::get('/sh3d0w/alamat/data', AddressReferenceController::class)->name('alamat.data');
});
