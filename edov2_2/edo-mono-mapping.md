# Pemetaan edo-mono → edov3

> Status: peta awal berbasis pembacaan statis terhadap alur dan file representatif, bukan audit seluruh 50 ribu lebih baris sumber. `edo-mono` tetap menjadi acuan aturan bisnis dan kontrak API. Tidak ada file `edo-mono` yang diubah; build/QA tidak dijalankan.

## 1. Kondisi kedua proyek

| Area | edo-mono (sumber) | edov3 (`edov2_2`) |
|---|---|---|
| Backend | Laravel 11, PostgreSQL, route JSON/session, policies, requests, resources, jobs | Laravel 13 + Inertia 3; sebagian besar dashboard masih state lokal Vue |
| Frontend | Nuxt 3, Vue, Pinia, PrimeVue; API composables/stores | Vue + Inertia; data contoh di `resources/js/data/*`, store reaktif di `resources/js/stores/{dashboard,kaderisasi}.js` |
| Data | Model/migrations dan aturan bisnis persisten | Seed statis/dummy; hanya tabel bawaan Laravel users/cache/jobs yang ditemukan pada migrations edov3 |
| Auth/izin | Login, registrasi, credential/OTP, Google, active jabatan context, policy/permission, impersonate | Halaman auth demo; route halaman dashboard Inertia tidak menunjukkan guard atau backend resource CRUD |
| Surat | Tidak ditemukan domain surat/editor yang setara pada bagian sumber yang diperiksa | Surat masuk/keluar dan editor surat adalah domain edov3 tersendiri; jangan diasumsikan dapat dipetakan ke API edo-mono |

Konsekuensi: ini bukan migrasi UI-ke-UI. edov3 perlu lapisan backend/persistensi dan kontrak API sebelum data dummy diganti; jangan menganggap seed, agregat publik, atau relasi prototipe sebagai data produksi.

## 2. Peta fitur, data, dan endpoint sumber

Nama endpoint di bawah diringkas dari route/controller sumber. `routes/pimpinan.php` dimuat di dalam grup `auth`, `scopeBindings`, dan `role_as`; path deploy/prefix final perlu dikonfirmasi dari konfigurasi runtime sebelum integrasi. Endpoint di `routes/web.php` mengembalikan respons JSON melalui middleware proyek.

| Fitur edov3 | Model/data sumber yang relevan | API/operasi sumber yang diperiksa | Perubahan edov3 yang dibutuhkan |
|---|---|---|---|
| Anggota & biodata | `User`, alamat, pendidikan, credential; normalisasi profil; relasi organisasi | `users` list/detail/admin update/reset/verify; `me` profile/update/finish; `me/education` CRUD; relasi `users.pimpinans` dan `users.education` | Ganti `seedAnggota` dengan resource server; bedakan akun, profil anggota, status akun dan keanggotaan; pakai ID stabil, validasi/authorization server-side, upload foto bila dibutuhkan. Map `nia` ke nomor anggota hanya setelah aturan identitas disepakati. |
| Pimpinan & struktur wilayah | `Pimpinan`, `Address`, `Period`, `UserPimpinan`, jabatan/role; hierarchy address dan relasi induk | `pimpinans` CRUD, nested `pimpinans.periods`, users/trainings per pimpinan, enrollment/approval, role-switch dan permission | Ganti parent/region berbentuk teks menjadi FK/address path; gunakan struktur sumber dan konteks pimpinan aktif; hindari menyalin field denormalisasi seperti ketua/jumlah anggota bila bisa diturunkan dari periode/relasi. |
| Keanggotaan organisasi | `UserPimpinan` (pivot dengan status/period/permission), role/permission, status dan lifecycle anggota | `users.pimpinans` attach/detach/update; `users.pimpinans.permissions`; `me/pimpinans`; enrollment pimpinan | `dashboard.jabatan` bukan sekadar teks jabatan: pemodelan server perlu mempertahankan user, pimpinan, periode, status, jenis/role, lingkup dan aturan akses. Cegah duplikasi dan validasi status di backend. |
| Masa periode | `Period` milik pimpinan; tugas terjadwal/alumni/transisi periode | `pimpinans.periods` CRUD dan `pimpinans/{pimpinan}/migration_period` | Simpan sejarah periode dan lifecycle; jangan menghapus periode yang masih direferensikan jabatan; aturan periode aktif ditentukan backend, bukan dari urutan lokal. Metadata SK harus dipetakan ke field sumber setelah skema dikonfirmasi. |
| Pendidikan anggota | `UserEducation` | `me/education` dan `users.education` CRUD | Ganti `seedPendidikan`; simpan foreign key ke user dan gunakan resource/validasi API. |
| Pengkaderan/training | `Training`, `user_training`, material dan assignment snapshot, administration template/item/file, staff, assessment settings, predicates, score | `/trainings` CRUD; staff, administration items/files, certificate-payment, materials, scores/import/export; enrollment, participant import preview/commit; route user-training untuk status/klasifikasi/batch | Jangan simpan peserta, materi, nilai, dan administrasi sebagai nested blob satu program. Pecah entitas dan gunakan snapshot assignment sumber; implementasikan preview→commit import dan validasi skor server. Status peserta `OK` dan syarat skor seluruh materi aktif perlu dipertahankan. |
| Registrasi publik training | training, `user_training`, kuota, status peserta; policy/middleware registration | `public/training/{training}`, `public/trainings/upcoming`, `POST /register` dengan `training.registration`, relasi pengguna lewat `me/trainings` | Kartu agenda publik edov3 masih cuplikan contoh; `/register?t=…` membaca event lokal di sesi frontend saja. `TrainingPolicy` menentukan waktu buka untuk pendaftar belum terklasifikasi; `UserTrainingController::applyClassification()` membatasi kapasitas kategori ketika panitia mengklasifikasikan. Jangan pakai agregat publik sebagai kuota tersisa. |
| Penilaian | assessment settings, grade predicates, material assignments/snapshot, skor per peserta | `training-assessment-settings`, `training-grade-predicates`, `trainings/{training}/scores` (batch/single/import/export/template/clear) | Pindahkan kalkulasi dari matriks UI ke service backend. Final score perlu komponen lengkap; predicate/range configurable. Simpan audit perubahan skor dan validasi import. |
| Nomor anggota & KTA | `NomorAnggota`, `Card`, versioning, pengajuan/task, `CardBatch`, pembayaran/status; generator IPNU/IPPNU | `nomor-anggota` list/update/generate-card; `cards` CRUD/history/regenerate/pengajuan; card-batches CRUD, tambah/hapus/ubah kartu, available-cards, download | Route KTA edov3 sekarang hanya preview/cetak/unduh demo. Pertahankan nomor sebagai domain dan alur terpisah dari biodata; dukung versi kartu, batch/slot, status pembayaran, eligibility dan riwayat. Jangan membuat nomor dengan generator frontend. |
| SISTA | `SyncBatch`, `SyncItem`, provider, match/apply/import/push jobs dan status batch | `sync-batches` list/detail/items, run SISTA/push, match/resolve/apply/reject/retry, push user/training | UI Sinkronisasi demo harus menjadi workflow batch/item yang dapat dilanjutkan, ditinjau, dipetakan dan diulang; simpan identitas mapping, arah, kegagalan, status, serta idempotensi. Ikuti autentikasi session/CSRF/User-Agent/AJAX yang terdokumentasi; jangan hardcode scraping di frontend. |
| Statistik publik/internal | agregasi pimpinan/alamat/anggota/training dan kalkulasi kelengkapan | `public/stats`, `public/stats/pimpinans`, children; `public/pimpinan`; internal `stats/dashboard`, `stats/pimpinan-dashboard` | `AGGREGATES`, `pacStats`, dan `publicLevelSummary` edov3 adalah angka/rows contoh. Ambil statistik dan checklist dari API; cocokkan definisi kelengkapan/status, scope, filter, pagination dan angka per-periode dengan controller sumber. |
| Auth, akun, izin & impersonate | `User`, `Credential`, roles/permissions, active jabatan; archived users dan duplicate exclusions | login/register/reset/Google; `credential/*`; account-management/archive/restore/exclude; impersonate take/leave; switch role | UI login/register/reset dan impersonate edov3 saat ini demo. Bangun autentikasi/session/credential terlebih dahulu, lalu permission context dan scope; jangan mengandalkan hidden nav sebagai otorisasi. Perlakukan archive/restore sebagai lifecycle, bukan hard delete. |
| Log & notifikasi | activity/server logs, events/listeners/jobs/email/WhatsApp | `activity-logs`, `server-logs`; job/event/listener dan status workflow terkait | Tidak ada pemetaan persistence di edov3 saat ini. Tambah audit trail dan notifikasi bila cakupan produk memerlukannya; jangan menampilkan notifikasi dummy seolah data aktual. |
| Jenis jabatan & alamat master | `Role`/permission dan `Address` bertingkat | public address/path/list, public jabatan/permissions; CRUD/scope alamat harus diverifikasi dari modul sumber yang sesuai | Seed `reference.js` bukan source of truth. Sebelum CRUD edov3 digunakan produksi, tetapkan endpoint otorisasi dan kode wilayah canonical. Sumber yang diperiksa menunjukkan API baca publik; tidak mengasumsikan endpoint CRUD master tersedia. |
| Surat & editor | Tidak ada padanan yang teridentifikasi dalam sumber yang diperiksa | — | Tetap domain baru edov3: definisikan model surat, nomor/klasifikasi, file, akses pimpinan, lifecycle, dan penyimpanan dokumen secara mandiri. Editor V2/draft terisolasi dari domain legacy; draft browser bukan arsip server. |

## 3. Entitas inti yang disarankan untuk edov3

Gunakan model dan nama kolom sumber sebagai dasar pemetaan, kemudian desain ulang bila kebutuhan edov3 menuntutnya—jangan mengimpor bentuk object dummy secara langsung.

- **Identitas/akses:** users + credentials, role/permission, active organizational context.
- **Organisasi:** addresses bertingkat, pimpinan dengan parent/address, periods, membership/jabatan yang merujuk user+pimpinan+periode, serta lifecycle/status.
- **Kaderisasi:** training; participant pivot/status/external classification; material master dan per-assignment snapshot; staff; administration templates/items/files; settings/predicates/scores.
- **Nomor/kartu:** nomor anggota, kartu berversi, batch kartu, item batch, pembayaran/status, task/approval.
- **Integrasi:** sync batches, sync items, external identity mapping, failure/retry history.
- **Audit:** activity logs dan jejak perubahan untuk aksi sensitif.
- **Surat edov3:** model terpisah yang belum memiliki padanan sumber yang diketahui.

Relasi high-risk untuk dijaga saat migrasi: user↔pimpinan (termasuk periode dan status), training↔participant (termasuk snapshot materi/status `OK`), score↔assignment, nomor anggota↔kartu versi/batch, sync item↔identitas eksternal. Gunakan transaksi dan constraint database untuk invariant yang telah diverifikasi.

## 4. Urutan implementasi yang disarankan

1. **Kontrak & discovery lanjutan:** konfirmasi versi/deployment route prefix, status dan field final, kebijakan soft-delete/archive, definisi statistik, serta seluruh route/resource yang akan dipakai. Cocokkan `spec.md` edov3 dengan pemilik produk.
2. **Fondasi:** auth/session/credential, users, permission, active jabatan context, JSON errors/resources, request validation, policy, audit, dan API client edov3.
3. **Struktur organisasi:** alamat canonical, pimpinan, periode, membership/jabatan. Migrasi data dummy hanya sebagai fixture; jangan jadikan angka contoh sebagai data riil.
4. **Keanggotaan:** profil, pendidikan, enrollment pimpinan, pencarian/filter/export dan workflow archive.
5. **Training:** event, registrasi/kuota, peserta, staff, materials/snapshot, administration/files, assessment, import/export.
6. **Nomor anggota/KTA:** generate/update, approval, versioning, batch/payment, print/download.
7. **SISTA & statistik:** workflow sync yang resumable/idempotent; publik/internal stats berdasarkan kontrak sumber.
8. **Surat:** desain backend edov3 sendiri, terpisah dari pemetaan edo-mono; rancang penyimpanan dokumen/versi/draft dan kebijakan kolaborasi sebelum live collaboration.
9. **Cutover:** mapping ID, deduplikasi, import/backfill bertahap, rekonsiliasi angka, dry run dan rollback; baru setelah itu matikan data demo.

### Kontrak biodata anggota (Tahap 0–1)

Kontrak ini berlaku di prototipe frontend edov3, bukan klaim bahwa endpoint produksi sudah tersedia.

| Field/konsep | Pemilik dan aturan |
|---|---|
| Nama, jenis kelamin, NIK, kelahiran, foto, hobi, status pernikahan, pekerjaan, RT/RW/dusun | Input profil. Jenis kelamin disimpan `L`/`P`; nama panggilan ditampilkan dari nama, bukan input terpisah. |
| `joined` | Tahun masuk boleh kosong di prototipe; kelak dipetakan ke `joined_at`. Jangan mengisi otomatis dari tahun berjalan. |
| `addressId` | FK lokal ke master wilayah (`address_id` di API); perubahan alamat harus memilih desa/kelurahan. Fixture lama yang berhenti di kecamatan boleh disimpan tanpa mengubah alamat yang belum lengkap. Kecamatan ditampilkan dari rantai wilayah, bukan sebagai keanggotaan PAC. |
| Banom | Diturunkan dari jenis kelamin (`L → IPNU`, `P → IPPNU`), bukan input atau bukti keanggotaan. Jika sudah ada keanggotaan atau nomor, form biodata tidak mengubah jenis kelamin tanpa penanganan relasi yang terpisah. |
| NIA dan kartu | NIA dibaca dari `nomorAnggota` yang tertaut ke ID profil; boleh belum ada. Kartu, penerbitan, dan koreksi nomor bukan bagian payload profil. Nomor contoh lama dipertahankan tanpa regenerasi. |
| Pimpinan, periode, jabatan, status keanggotaan | Milik relasi keanggotaan, bukan biodata. ID/kode role dan lifecycle persetujuan dituntaskan pada tahap berikutnya. |
| Pengkaderan | Status pendaftaran dan riwayat milik relasi peserta. Semua profil ditampilkan sebagai anggota; jenjang pengkaderan adalah kategori kegiatan, bukan kelas akun. |
| Email/WhatsApp | Milik kredensial, termasuk verifikasinya. Tidak ditambahkan sebagai input profil yang berpura-pura sudah terverifikasi. |

Acuan sumber untuk bagian ini: `User/Form.vue`, `UpdateUserRequest`, `AdminUpdateUserRequest`, `User::general_id()`, dan pemilihan banom pada `User/Pimpinan/Dialog.vue`/`TrainingMembershipService`. Jalur Tambah Anggota di edov3 masih lokal; `UserController::store()` dan `destroy()` sumber tidak berisi implementasi CRUD generik.

### Kontrak pimpinan, periode, dan keanggotaan (Tahap 2)

- Pimpinan baru memakai `addressId` + banom, unik untuk pasangan tersebut. Nama, tingkat, dan wilayah induk ditampilkan dari master wilayah. Komisariat memakai node instansi di bawah wilayah terpilih. PP/PCI contoh yang tidak memiliki node lokal mempertahankan identitas lama baca-saja. Alamat sekretariat, logo, dan kanal resmi bukan bagian identitas struktural.
- Pimpinan baru tidak otomatis mempunyai periode. `periode.isActive` adalah status administratif, bukan periode yang sedang dilihat. Pilihan tampilan memakai `?period=` dan tidak mengubah aktivasi. Aktivasi mempromosikan alumni periode tujuan serta mengubah keanggotaan `OK` pada periode yang lebih lama menjadi `ALUMNI`. Rentang tanggal dan Surat Pengesahan (File sesi lokal, maks. 5 MB) milik periode; nomor SK lama hanya metadata contoh.
- Keanggotaan merujuk `anggotaId`, `pimpinanId`, `periodeId`, dan `roleId`. Nama/kode jabatan dibaca dari referensi dan tanggal dibaca dari periode. Banom harus cocok, periode harus milik pimpinan, dan peran Anggota hanya di PR/PK. Satu orang hanya punya satu relasi per pimpinan/periode; jabatan selain anggota dan wakil PH yang dikecualikan bersifat satu kursi. Data pengurus historis tanpa profil hanya untuk dibaca.
- Pengajuan baru dimulai sebagai `SUBMITTED`. Persetujuan atau pengembalian status dari Detail Pimpinan tidak dicampur dengan edit jabatan. Pindah periode memvalidasi periode asal, tujuan, keanggotaan ganda, dan kursi jabatan sebelum memperbarui seluruh pilihan; status tidak berubah saat pindah.
- Otorisasi, penyimpanan berkas persisten, tugas kedaluwarsa, dan jalur persetujuan administratif lintas pimpinan belum tersambung ke server.

### Kontrak Kaderisasi (Tahap 3)

| Pemilik data | Prototipe edov3 | Pemetaan sumber yang diperiksa |
|---|---|---|
| Event dan penyelenggara | Event memiliki nama, tanggal/jam, durasi, lokasi, logo, dan pengaturan pendaftaran. Tipe dan nama panjang dibaca dari referensi. Relasi penyelenggara menyimpan `programId` × `pimpinanId` untuk satu atau lebih pimpinan; acara eksternal hanya menyimpan nama pelaksana, bukan ID fiktif. | `TrainingRequest` menerima `type`, `name` (kode enum formal huruf kecil), `executed_at`, `duration`, `location`, `logo`, `is_external`, `pimpinans` (ULID) atau `external_pelaksana`, dan field registrasi. `TrainingController` menyinkronkan relasi `training_pimpinan`; `TrainingResource` menurunkan `type`, `is_external`, dan `executor`. |
| Pendaftaran dan klasifikasi | `programId` × `anggotaId` unik. Pendaftaran baru `SUBMITTED`, `isExternal: null`, sertifikat opsional. `OK` butuh klasifikasi. Kuota memakai peserta terklasifikasi `OK`/`SUBMITTED`/`INVITED`; `null` tidak membatasi, `0` di kuota eksternal berarti tidak menerima kategori itu. | `user_training` memiliki `id`, `status`, `is_external`, `certificate_path`. `users/{user}/trainings/{training}/set_status` dan `set_classification` terpisah di grup `role_as`. `TrainingPolicy` memerlukan kedua tanggal kecuali `registration_forced`. Status `OK` di sumber dapat memicu keanggotaan/NIA; prototipe tidak memicu efek tersebut. |
| Materi katalog dan penugasan | Katalog contoh menandai jenjang yang berlaku. Penugasan menyimpan `materialId`, `programId`, urutan, dan salinan kode/nama/skema. Perubahan urutan tidak mengganti snapshot; materi yang punya nilai tidak dapat dilepas. | `PUT trainings/{training}/materials`: `materials[].material_ulid` dan `sort_order`. Controller memeriksa jenjang formal/tujuan katalog dan menyimpan snapshot (`code_snapshot`, `name_snapshot`, `name_by_gender_snapshot`, `assessment_schema`). Pengelolaan predikat dan variasi nama per gender ditambahkan pada Tahap 4. |
| Penilaian | Nilai disimpan per `pesertaId` × `assignmentId`, bukan per akun. Hanya `OK` dapat dinilai. Nilai satu materi dihitung dari komponen relatif terhadap nilai maksimum dan bobot; final dihitung setelah semua materi terisi. Pengosongan seluruh komponen satu materi menghapus nilai materi itu secara lokal. | `PUT trainings/{training}/scores/{userTraining}` menerima `assignment_ulid` dan `scores` berdasarkan key komponen. Skor diidentifikasi oleh `user_training_id` × `training_material_assignment_id`. `TrainingScoreService` menghitung final/predikat dari materi aktif; route clear yang diperiksa menghapus seluruh nilai peserta. Jangan petakan pengosongan satu materi lokal ke route clear tanpa keputusan kontrak. |
| Administrasi dan berkas | `File` tersimpan per event. TOR dan LPJ masing-masing satu berkas; `photo`/`other` memakai nama sesi/berkas. Simpan lagi di jenis/sesi yang sama berarti mengganti. Status diturunkan dari keberadaan berkas, bukan input. | `POST trainings/{training}/administration/files` menerima `type`, `session_name`, `file`; `DELETE .../files/{file}` dibatasi ke event. `TrainingAdministrationController::update()` lewat `administration/items` mengubah item template berdasarkan `training_type` (cakupan bersama), bukan berkas event. |

- Nama, tanggal, kuota, dan nilai contoh yang sudah ada tetap dipakai. Jumlah 48/24/18/12/32 dipertahankan sebagai agregat contoh, bukan dibuat menjadi pendaftaran fiktif. Dashboard menghitung akun yang sungguh tertaut di sesi; Beranda publik menampilkan cuplikan contoh yang terpisah.
- Penghapusan lokal sengaja tidak meninggalkan relasi: event menghapus baris anaknya; hapus anggota melepas pendaftaran tanpa nilai dan ditolak jika masih memiliki nilai; pimpinan yang dirujuk tidak dapat dihapus. `Training` sumber memakai soft delete; arsip/restore, berkas persisten, dan constraint/transaksi harus dipetakan saat membuat backend.
- Belum ada integrasi policy/server, impor peserta preview/commit, atau impor/ekspor nilai. Validasi lokal tidak menggantikan policy atau validasi file server. Tidak ada build, tes, atau QA yang dijalankan untuk Tahap 3.

### Halaman turunan dan cakupan pengaturan (Tahap 4)

- Pendidikan adalah relasi pengguna, bukan field biodata. `UserEducationRequest` menerima `tingkat`, `name`, `year_from`, `year_until`, dan `jurusan` (wajib di tingkat perguruan tinggi). Prototipe mempertahankan Pesantren lama sebagai pengecualian lokal, serta alamat/status fixture sebagai metadata saja. Riwayat pengkaderan staf/admin atau diri sendiri memakai relasi `user_training`, bukan jenjang dari biodata. KTA di detail adalah pratinjau dari NIA, bukan data kartu yang sudah terbit.
- Detail Pimpinan menampilkan event berdasarkan `training_pimpinan`; tidak memakai periode organisasi sebagai FK event. Rincian publik PR/PK memakai jalur alamat dan banom fixture, tidak menurunkan jumlah atau kelengkapan dari statistik PAC. PK yang langsung tertaut ke kabupaten tidak diklaim sebagai anak PAC.
- `/dashboard/profil` mengambil identitas akun demo. Pilihan jabatan mengacu pada keanggotaan `OK` di periode aktif akun tersebut, tetapi tidak mengubah hak akses. Autentikasi, pergantian konteks yang sah, dan impersonasi pengguna tetap perlu layanan server.
- `Auth/RegisterController` sumber menerima konteks `training_ulid` melalui request yang memakai middleware `training.registration`; pendaftaran membuat pivot `SUBMITTED` dengan `is_external: null`. `/register?t=…` di edov3 menerapkan batas waktu lokal dan sekali daftar per akun/event; data akun/event baru hanya hidup dalam sesi SPA dan tidak berarti ada autentikasi nyata. Email/WhatsApp dan sandi demo tidak disimpan.
- `PUT trainings/{training}/staff` menerima `trainers` (ULID unik) dan `responsible` (ULID nullable); prototipe menyimpan relasi akun × event × peran. `PUT .../certificate-payment` menerima `certificate_fee`, `recipient_user_ulid`, dan `receipt`; bukti dipisah dari checklist administrasi. Prototipe melindungi akun yang masih menjadi staf/penerima dari hapus, tanpa melakukan transfer atau pemberian izin.
- Pengaturan global terpisah dari detail event: `TrainingMaterialRequest`/`Controller` untuk katalog, `TrainingAssessmentSettingController`/`PredicateResolver` untuk skema dasar dan predikat, `TrainingAdministrationTemplateController` untuk checklist per `training_type`. Event membaca checklist dan menambah item per assignment aktif (`Training::administrationItems()`). Penyimpanan berkas tetap per event. Salinan penugasan dan rentang predikat event tidak disunting oleh perubahan global; prototipe mengizinkan salin ulang predikat sebelum ada nilai.
- Tidak ada konfigurasi server, build, tes, atau QA yang dijalankan untuk Tahap 4. Sumber dan kode Persuratan/editor/draft tidak diubah.

## 5. Batas bukti dan hal yang perlu dikonfirmasi

- Pembacaan repo edo-mono bersifat representatif/static. Inventory 50,690 baris adalah hitungan filesystem, bukan klaim seluruh file/baris telah dibaca.
- Route domain tersedia di `be/routes/web.php`, `me.php`, dan `pimpinan.php`; route file API terpisah tidak ditemukan pada root `be/routes`. Pemetaan endpoint di dokumen ini tidak mengasumsikan prefix deployment.
- Ketersediaan CRUD untuk setiap master (khususnya address/jenis jabatan), detail seluruh payload Resource, constraint setiap tabel, serta proses import produksi harus ditelusuri/ditinjau lagi ketika integrasi dikerjakan.
- Angka edov3 di `resources/js/data/aggregates.js` dan data row di seed/store merupakan contoh; validasi silang dengan data produksi diperlukan.
- Jangan memodifikasi repository `/srv/edo-mono` atau menjalankan build/QA selama fase studi sumber tanpa instruksi baru.

## 6. Sumber yang diperiksa

Di edo-mono: `README.md`, `tech-spec.md`, `implement-plan.md`, `DESIGN.md`, `openapi/sista.md`, `openapi/sista.yaml`; route `be/routes/web.php`, `me.php`, `pimpinan.php`; domain controllers, models, migrations, policies, requests, resources, jobs/services, Nuxt pages/components/composables/stores representatif untuk auth, users, pimpinan, training, assessment, NIA/KTA, SISTA, statistics, activity logs dan public pages. Daftar lengkap file yang dibaca tercatat pada sesi studi; bukan seluruh isi repository.

Di edov3: `spec.md`, `plan.md`, `routes/web.php`, `resources/js/data/{aggregates,dashboard,kaderisasi,master,pimpinan,public,reference,relations}.js`, `resources/js/stores/{dashboard,kaderisasi,kaderisasiReferensi,sessionDemo}.js`, form/halaman Kaderisasi, halaman Anggota/Pimpinan/Persuratan, Auth/Register, dan kerangka `app/Models/User.php` serta migration bawaan.
