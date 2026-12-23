# Plan — Implementasi EDO

## Urutan implementasi aktif

Acuan skema: [DATABASE-DESIGN.md](DATABASE-DESIGN.md) dan [DBML per domain](database/erd/). PostgreSQL menjadi target rancangan. Terapkan melalui migrasi bertahap pada proyek Laravel yang sudah ada.

### Tahap 1 — Fondasi

**Sprint 0 — lingkungan, `files`, `addresses` (selesai 13 Des 2026)**

- [x] `docker-compose.yml`: PostgreSQL 17-alpine, host port **5433** (5432 dipakai PostgreSQL sistem), volume `edo-pgdata`, healthcheck `pg_isready`.
- [x] `.env` dan `.env.example` memakai `pgsql`; SQLite hanya untuk test yang tidak menyentuh constraint Postgres.
- [x] Migrasi `files`: ULID, unik `(disk, storage_key)`, check `size_bytes >= 0`, FK `uploader_user_id` → `users` RESTRICT, hanya `created_at`.
- [x] Migrasi `addresses`: ULID, self-FK `parent_id` RESTRICT, `code` unik, index `(parent_id, code)`, check `parent_id <> id`.
- [x] Model `StoredFile` (tabel `files`, `HasUlids`, tanpa `updated_at`), model `Address` (relasi `parent`/`children`, `HasUlids`), factory keduanya.
- [x] `AddressSeeder` mengimpor `resources/data/alamat.json` (53 baris: 1 provinsi, 4 kabupaten, 19 kecamatan, 27 desa, 2 komisariat). Idempoten lewat `code`; fixture `addr-*` dipetakan ke ULID saat impor.
- [ ] Selisih dengan `DATABASE-SCHEMA.sql`: PK `char(26)` (Laravel `ulid()`) vs domain `varchar(26) COLLATE "C"`; `level` belum dibatasi nilai.
- [ ] Peta ID fixture (`addr-*`) → ULID belum disimpan di skema; dibutuhkan saat kontrak props Inertia untuk alamat ditulis.
- [ ] Feature test `files`/`addresses` ditunda sesuai [Keputusan arsitektur](#keputusan-arsitektur-13-des-2026).

**Sprint 1 — organisasi, unit, role, jenis jabatan (selesai 13 Des 2026)**

- [x] Migrasi `organizations` (PK teks `code`, collation `C`), `roles` (ULID, `code` unik), `organizational_units` (ULID; FK wilayah, induk, logo, organisasi; unik `(address_id, organization_code)`; index `(organization_code, address_id)`; check induk ≠ diri dan identitas wajib ada), `position_types` (ULID; FK role & organisasi; unik `(organization_code, code)`).
- [x] Model `Organization` (PK teks), `Role`, `OrganizationalUnit` (cast `official_channels` JSONB, relasi organization/address/parent/children/logo, scope `active`), `PositionType` (cast boolean, konstanta kategori/tipe, scope `active`), plus factory dengan state `childOf`/`withAddress`/`memberPosition`.
- [x] `OrganizationSeeder`: IPNU & IPPNU. `OrganizationalUnitSeeder`: 23 unit dari `seedPimpinan` (2 pp, 2 pw, 2 pc, 2 pci, 8 pac, 3 pk, 4 pr) dengan hierarki PP → PW → PC → PAC/PK/PR, kode alamat terpetakan, dan kanal resmi untuk 2 PC.
- [x] `PositionTypeSeeder`: 18 jenis jabatan dari `seedJenisJabatan`; `allows_multiple_holders` mengikuti `jabatanBisaJamak()` (anggota + wakil ketua/sekretaris/bendahara), `restricted_to_village_or_institution_units` dari `hanyaPrPk`.
- [x] Kolom `sort_order` dan `is_default` pada `position_types`: check `is_default` hanya untuk tipe Anggota, unique index parsial satu default per banom, seeder mengisi 1 default per banom. `DATABASE-DESIGN.md`, `DATABASE-SCHEMA.sql`, dua DBML, dan `DATABASE-ERD.puml` diselaraskan; SQL diuji terpasang bersih di database kosong.
- [x] Seeder idempoten (ulang tetap 2/53/23/18); siklus `migrate:rollback` → `migrate` → `db:seed` teruji pulih.
- [x] `roles` terisi 5 role dan terhubung ke jenis jabatan; Admin Aplikasi lewat `ADMIN_ULIDS` (Sprint 3b).
- [ ] Jabatan default belum dipakai alur penugasan: mekanisme otomatis untuk PK/PR dan penyembunyian dari daftar kursi jabatan baru dibuat saat UI keanggotaan pindah ke server.
- [ ] Nilai `level` unit belum dibatasi constraint; hanya konstanta `OrganizationalUnit::LEVELS`.
- [ ] Kanal resmi baru terisi untuk 2 unit PC karena sumbernya literal `SEED_CONTACTS` di store frontend; unit lain `{}`.

**Sprint 2a — akun ber-ULID, anggota, kontak, identitas (selesai 13 Des 2026)**

- [x] `users.ulid`: kolom char(26) unik, backfill akun lama sebelum `NOT NULL`, dibuat otomatis lewat hook `creating` pada model `User`; PK bigint tidak diubah.
- [x] Migrasi `members` (ULID; `user_id` unik nullable → `users` RESTRICT; FK alamat & foto), `member_contacts` (ULID; unik `(member_id, channel)` dan `(channel, normalized_value)`), `user_identities` (ULID; unik `(provider, subject)`), `contact_verifications` (ULID; `token_hash`, `attempt_count`, `expires_at`, `consumed_at`; hanya `created_at`).
- [x] Model `Member` (cast tanggal, relasi user/address/photo/contacts, scope `active`, konstanta gender), `MemberContact` (kanal email/telepon/WhatsApp), `UserIdentity` (provider email/WhatsApp), `ContactVerification` (`isPending()`, scope `pending()`, batas 5 percobaan), plus factory dengan state `forUser`/`verified`/`expired`.
- [x] `MemberSeeder`: 16 anggota dari `seedAnggota`, alamat dipetakan ke `addresses.code`, biodata default mengikuti store prototipe (Trenggalek, RT 01, RW 02, belum menikah).
- [x] `DatabaseSeeder` tidak lagi memakai `WithoutModelEvents` karena mematikan hook ULID; urutan seed mengikuti FK.
- [x] Constraint diuji: `user_id` ganda, kanal ganda per anggota, nilai kanal ganda antar anggota, identitas ganda, FK restrict kontak → anggota dan anggota → akun.
- [x] Migrasi tetap jalan di SQLite (collation `C` dijaga khusus Postgres); siklus rollback → migrate → seed pulih dengan 1 akun / 16 anggota / 23 unit / 18 jenis jabatan.
- [ ] `member_contacts` masih kosong; terisi saat alur verifikasi kontak dibangun.
- [ ] NIK (`national_id_ciphertext`/`national_id_lookup_hash`) belum diisi: butuh keputusan enkripsi dan normalisasi sebelum dipakai.

**Sprint 2b — auth manual: daftar, masuk, keluar, reset (selesai 13 Des 2026)**

- [x] `users.email` boleh null (akun WhatsApp saja); kredensial login dibaca dari `user_identities`, bukan dari kolom email. Akun demo `test@example.com` / `password` diberi identitas email oleh seeder.
- [x] `App\Support\Kontak` menyamakan normalisasi dengan `normalisasiKontak()` frontend: email lowercase ≤254, nomor `0…`/`62…` → `+62…`, tolak `+620…`.
- [x] **Register**: satu transaksi `users` + `members` draft (nama, gender) + `user_identities`, langsung login, redirect `/dashboard/pribadi/profil`. PD & PRT hanya validasi UI sesuai keputusan (tidak ada kolom).
- [x] **Login**: identitas email **atau** WhatsApp, `Hash::check`, `Auth::login` dengan remember, regenerasi sesi, throttle 5 percobaan per identitas+IP per menit (diuji: percobaan ke-5 mengunci) plus `throttle:20,1` di route.
- [x] **Logout**: `Auth::logout`, invalidasi sesi, regenerasi token CSRF, redirect beranda.
- [x] **Reset**: `POST /forgot-password` dengan pesan netral, token 60 menit, mail driver `log`; `GET /reset-pass/{token}` menampilkan form sandi baru; `POST /reset-password` menetapkan sandi dan mengacak `remember_token`.
- [x] Halaman `Auth/Login.vue`, `Auth/Register.vue`, `Auth/ResetPassword.vue` memakai `router.post` + error bag server; ketiga SFC lolos compile check `vue/compiler-sfc`.
- [x] Verifikasi: register email & WhatsApp, duplikat ditolak tanpa baris baru, login email/WA/salah, tautan reset tercatat di `storage/logs/laravel.log` + token di DB, sandi baru tersimpan dan bisa dipakai login.
- [x] Dashboard diproteksi middleware `auth` (ditutup di Sprint 3b); tamu diarahkan ke `/login`.
- [ ] Reset lewat WhatsApp belum ada kanal pengiriman; alur hanya email.
- [ ] Verifikasi kontak (OTP) belum dijalankan: `member_contacts.verified_at` tetap kosong.

- [x] Akun dan sesi dipertahankan, ULID akun ditambahkan, dan `files` dibuat sebelum tabel yang merujuk berkas (Sprint 0 & 2a).

**Sprint 3a — periode kepengurusan, keanggotaan, penugasan role (selesai 13 Des 2026)**

- [x] Migrasi `leadership_terms`: `start_date`/`end_date`, `term_number` (1–3999), `is_active`, nomor SK + berkas; unik `(unit, term_number)`; unique parsial **satu periode aktif per unit**; exclusion constraint `daterange` + `btree_gist` agar rentang tidak beririsan (diuji: periode beririsan ditolak).
- [x] Migrasi `memberships`: FK periode/anggota/jabatan, unik `(leadership_term_id, member_id)`, check identitas wajib (`member_id` atau `historical_name`).
- [x] Migrasi `organizational_unit_users`: PK gabungan `(user_id, unit, role)`, FK user `CASCADE`, unit & role `RESTRICT`, index `(unit, user)`.
- [x] Model `LeadershipTerm` (`covers()`, scope `active`), `Membership` (konstanta status `OK/ALUMNI/SUBMITTED`, scope `effective`, `isExternal`), `OrganizationalUnitUser` (`assign()`/`revoke()` idempoten untuk PK gabungan), relasi `OrganizationalUnit::leadershipTerms()/currentTerm()`, `PositionType::memberships()`.
- [x] Seeder: **23 periode** (19 aktif) dari `seedPeriode` dan **48 keanggotaan** (40 `OK`, 8 `ALUMNI`, 30 pengurus eksternal) dari `seedJabatan`; seed periode bersifat reset (hapus anak lalu induk) agar dapat diulang.
- [x] Enam constraint diuji menolak: periode beririsan, dua periode aktif, nomor periode 4000, tanggal terbalik, anggota ganda di satu periode, baris tanpa identitas. SQLite tetap menjalankan semua migrasi (constraint khusus Postgres dijaga), siklus rollback → migrate → seed pulih.
- [x] `organizational_unit_users` terisi 2 penugasan fungsional demo pada Sprint 3b.
- [x] Middleware sesi konteks (`active_organizational_unit_id`, `active_membership_id`) selesai; policy per domain menyusul di Tahap 2.
- [ ] Aturan satu kursi (Ketua/Sekretaris tunggal per periode) masih di aplikasi; belum ada constraint DB.
- [ ] `term_number` tidak ada di fixture; diisi 1 untuk setiap unit.

**Sprint 3b — role fungsional, penugasan, konteks jabatan (selesai 13 Des 2026)**

- [x] `config/akses.php`: 10 kemampuan (`unit/member/letter/event/setting/report`) + matriks **5 role fungsional** (`admin_persuratan`, `admin_kaderisasi`, `admin_keanggotaan`, `admin_organisasi`, `admin_database`); Admin Aplikasi hanya dari `ADMIN_ULIDS` di environment, bukan penugasan unit.
- [x] `RoleSeeder`: 5 role fungsional (bukan jabatan); `position_types.role_id` dikosongkan dan **tidak dipakai** — jabatan kepengurusan tidak memberi akses aplikasi.
- [x] `App\Support\Akses`: kemampuan hanya dari penugasan langsung `organizational_unit_users`; role tak dikenal diabaikan; `capabilities()`, `can()`, `units()`.
- [x] `OrganizationalUnitPolicy` (`view`, `manage`) dengan bypass admin; teruji lewat `Gate`.
- [x] `EnsureOrganizationalContext` (middleware global) menghapus konteks sesi bila unit hilang/arsip atau akun tanpa role — tiga skenario diuji.
- [x] `OrganizationalContextController` + `POST/DELETE /dashboard/konteks`: menyimpan konteks, menolak unit tanpa akses (403).
- [x] `OrganizationalUnitUserSeeder`: akun demo `test@example.com` diberi **Admin Persuratan di PC IPNU** dan **Admin Keanggotaan di PC IPPNU**; tautan profil anggota hanya data demo.
- [x] `HandleInertiaRequests` membagikan prop `konteks` (admin, unit aktif, daftar unit + role + capability) dan `auth.user`.
- [x] Verifikasi: 2 unit terdeteksi; PC IPNU `admin_persuratan` (5 cap, `letter.manage` ya, `unit.manage` tidak), PC IPPNU `admin_keanggotaan` (4 cap, `member.manage` ya); PP IPNU tanpa akses meski akun tertaut anggota; policy `view` ya / `manage` tidak; admin override 10 cap; halaman tetap 200.
- [x] **Dashboard diproteksi `auth`** (semua route `/dashboard/*`); tamu diarahkan ke `/login`. Middleware konteks dan Inertia dipindah ke grup `web` agar sesi tersedia.
- [x] **Pemilih pimpinan** di sidebar (`KonteksPimpinan.vue`) membaca prop `konteks` dan menulis ke `POST /dashboard/konteks`; status kosong menampilkan "Belum ada penugasan role".
- [x] **Keluar** di `UserMenu` memanggil `POST /logout` (bukan lagi `keluarDemo()`), dan identitas menu memakai `auth.user`.
- [ ] Policy per domain (surat, kaderisasi, anggota) menyusul saat tabel domainnya tersedia; baru `OrganizationalUnitPolicy`.
- [ ] Route belum dibatasi per kemampuan (`can:`); baru login + policy unit.

- [x] Referensi wilayah, organisasi, pimpinan, periode, profil anggota, jenis jabatan, dan keanggotaan sudah dibangun (Sprint 1, 2a, 3a).
- [x] Role fungsional ditugaskan langsung per pimpinan lewat `organizational_unit_users`; capability matrix dan Admin Aplikasi ada di `config/access.php`. Relasi role ke jenis jabatan dibatalkan karena role kini fungsional, bukan jabatan (Sprint 3b).
- [x] Pilihan pimpinan dan jabatan aktif disimpan di sesi dan diperiksa ulang di server (`EnsureOrganizationalContext`, Sprint 3b).

**Status Tahap 1 — ditutup 13 Des 2026**

Selesai: lingkungan Docker/PostgreSQL, `files`, `addresses`, `organizations`, `organizational_units`, `position_types`, `roles` fungsional, `members`, `member_contacts`, `user_identities`, `contact_verifications`, `leadership_terms`, `memberships`, `organizational_unit_users`, auth manual (daftar/masuk/keluar/reset), konteks jabatan + validasi server, policy unit, proteksi dashboard, pemilih pimpinan.

Ditunda ke tahap lanjutan (tidak menghalangi Tahap 2):

- Aturan satu kursi Ketua/Sekretaris di level DB — menunggu UI keanggotaan.
- NIK terenkripsi (`national_id_ciphertext`/`national_id_lookup_hash`) — menunggu keputusan kunci dan normalisasi.
- Verifikasi kontak/OTP dan pengisian `member_contacts` — sesuai keputusan "opsional, tidak memblokir login".
- Reset kata sandi lewat WhatsApp — belum ada kanal pengiriman.
- Auto-assign jabatan Anggota default untuk PK/PR — menunggu UI keanggotaan.
- Constraint nilai `level` unit, selisih PK `char(26)` vs domain `varchar(26)`, dan peta ID `addr-*` → ULID.
- Policy per domain dan pembatasan route dengan `can:` — mengikuti modul Tahap 2.
- Feature test — ditunda sesuai Keputusan arsitektur.

Prasyarat dan temuan khusus Tahap 2 dicatat di bagian [Tahap 2](#tahap-2--persuratan-dan-arsip).


### Tahap 2 — Persuratan dan arsip

- [ ] Setelah fondasi siap, bangun katalog kode indeks IPNU, IPPNU, dan Surat Bersama. Hubungkan tiap template langsung ke satu kode indeks.
- [ ] Simpan isi template dan draf sebagai JSON. Draf menyalin isi template dan memakai ID surat yang sama sejak dibuat hingga terbit.
- [ ] Sambungkan penerbitan, nomor resmi, alokasi urut, PDF, dan pengarsipan. Arsip PDF yang sudah ada menyimpan nomor asli. Surat Bersama mencatat kedua alokasi dalam satu transaksi.
- [ ] Hubungkan pengirim serta penerima di `letter_parties`, dan arsip milik masing-masing pimpinan di `letter_archive_entries`.

**Prasyarat & temuan (dicatat 13 Des 2026)**

- [x] Fondasi FK siap: `users`, `organizational_units`, `files`, `leadership_terms`, `members`. **Tidak ada item Status Tahap 1 yang menjadi prasyarat Tahap 2.**
- [x] Data katalog kode indeks siap di `resources/js/data/kodeSurat.js`: IPNU/IPPNU (umum + khusus) dan `BERSAMA` (`SB`, `SKB`), cocok dengan CHECK `scope IN ('IPNU','IPPNU','JOINT')` dan `category`.
- [x] **Berkas PDF tidak butuh kolom baru.** Koreksi temuan 13 Des: desain sudah punya `letter_attachments (letter_id, file_id, role)` sebagai penghubung ke `files`. PDF final, pindaian surat masuk, dan lampiran dibedakan lewat `role` (`FINAL_PDF`, `SCAN`, `ATTACHMENT`) yang didefinisikan sebagai konstanta model pada 4c. Tidak ada perubahan SQL/DBML/ERD.
- [x] **Test vector penomoran** sudah diturunkan dari `penomoranSurat.js` ke `App\Support\LetterNumbering` dan diverifikasi: `001/PC/A/I/7354/XII/26` (IPNU), `001/PC/A/7455/I/XII/2026` (IPPNU), `001/PC/SB/I-I/XII/2026` (Bersama), plus cakupan COMBINED/CATEGORY/INDEX_CODE dan reset YEAR/TERM.
- [x] **Policy surat + `can:` selesai.** `LetterPolicy` (`view` lintas pimpinan terkait, `update`/`delete`/`issue` hanya draf pada unit pemilik, admin bypass) dan gate kasar `letters.view`/`letters.manage`/`letters.settings`. Route arsip, template, dan katalog dijaga `can:letters.view`; route penerbitan dijaga `can:letters.manage` + policy.

**Rencana sprint**

- [x] 4a. Migrasi `letter_index_codes` (unik `scope`+`code`, check scope/kategori dan pasangan `JOINT`) dan `letter_templates` (FK pemilik + kode indeks, check ADMIN/PRIVATE, unik parsial nama admin & nama privat per pemilik). Seed: 44 kode indeks (IPNU 18, IPPNU 24, JOINT 2) dan 1 template admin contoh terikat `IPNU:A`. Delapan skenario constraint diuji menolak.
- [x] 4b. Migrasi `letter_numbering_rules` (uniq `scope`+kode indeks+versi, check scope/cakupan/reset/digit/versi) dan `letter_number_sequences` (uniq unit+arah+reset+seri, check arah dan 0–999999). Seed: aturan IPNU, IPPNU, dan satu aturan Bersama per kode bersama. Service `LetterNumbering` (`preview`/`allocate`, angka Romawi, token format, kunci seri, reset) — `allocate` memakai transaksi + `lockForUpdate`; Surat Bersama menaikkan dua penghitung dan mengembalikan dua alokasi bernomor sama. Diuji: golden case, tiga cakupan seri, reset tahun vs periode, dan enam penolakan (tanggal di luar periode, Bersama tanpa pasangan, kode salah banom, format tanggal salah, urutan > 999999, tingkat Bersama berbeda).
- [x] 4c. Enam migrasi: `letters` (check bentuk DRAFT/ISSUED, idempotency key unik nullable, index draf aktif dan `full_number`), `letter_parties` (unik per surat+unit+peran), `letter_archive_entries` (unik per surat+unit+arah, inbox index), `letter_attachments` (peran FINAL_PDF/SCAN/ATTACHMENT), `letter_number_allocations` (unik seri+nomor), `registered_letter_numbers` (unik unit+arah+nomor). Model + factory untuk keenam tabel. `LetterIssuance` menerbitkan dalam satu transaksi: kunci draf, ambil nomor otomatis atau pakai nomor manual, catat alokasi, nomor terdaftar, entri arsip keluar, snapshot kode indeks, dan idempotency replay. Diuji: policy allow/deny, terbit otomatis `001/PC/A/I/7354/XII/26`, replay idempoten, Bersama `002/PC/SB/I-I/XII/2026` dengan 2 alokasi + 2 arsip, nomor manual tanpa alokasi, duplikat nomor manual ditolak, penerbit salah ditolak, draf tanpa perihal ditolak, dan empat check constraint DB.
- [x] 4d-1. Endpoint server: `LetterArchiveController` (arsip masuk/keluar per pimpinan yang boleh dilihat, maksimal 100 entri), `LetterTemplateController` (template admin + privat milik akun), `LetterIndexCodeController` (katalog 44 kode), dan `LetterIssueController` (`POST /dashboard/persuratan/{letter}/terbitkan` memakai `LetterIssuance`, publisher + pasangan Bersama divalidasi per kapabilitas). Halaman mengirim prop `entries`, `templates`, dan `indexCodes`.
- [x] 4d-2a. Halaman **Jenis Surat** selesai end-to-end: prop `indexCodes` + `is_used`, `KodeSuratSettings` memakai data server (fallback store mock), CRUD `POST/PATCH/DELETE /dashboard/jenis-surat` dijaga `can:letters.settings`, validasi kode/lingkup/kategori dan kunci kode yang sudah dipakai, akun demo diberi `database_admin`. Diuji: tambah/ubah/hapus, duplikat ditolak, pasangan JOINT salah ditolak, kode terpakai tidak bisa dihapus, akun tanpa `setting.manage` → 403.
- [x] 4d-2b. Halaman **Template Surat** selesai: prop `templates` + `indexCodes` + `canManageAdmin`, form modal buat template (admin/pribadi), `DaftarTemplateSurat` memakai data server (fallback mock), endpoint `POST/PATCH/DELETE /dashboard/persuratan/template-surat` dengan `can:letters.manage` + aturan admin template (`setting.manage`) dan kepemilikan privat. Diuji: daftar 1 template + 44 kode, buat privat/admin, duplikat nama ditolak (case-insensitive), ubah nama, arsip, staff tanpa `setting.manage` → 403 untuk template admin tapi boleh privat, mengubah template milik akun lain → 403, tamu → 302.
- [x] 4d-2c. Halaman **Persuratan** selesai untuk pencatatan: prop `entries` + `units` + `indexCodes`, daftar memakai data server (fallback mock), modal **Catat Surat Masuk/Keluar** (`ArsipSuratFormModal`), endpoint `POST /dashboard/persuratan/arsip` (surat + dua pihak + entri arsip + nomor terdaftar dalam satu transaksi) dan `DELETE …/arsip/{entry}` (arsip logis). Diuji: catat surat masuk, pihak dan kode indeks tampil benar, nomor duplikat ditolak tanpa baris baru, hapus menyembunyikan entri, unit tanpa `letter.manage` → 403, tamu → 302. Editor/tulis surat baru masih mock sehingga tombol editor disembunyikan saat mode server.
- [x] 4d-2d-1. **Bridge editor V2** selesai: `LetterDraftController` (`POST /dashboard/persuratan/draf` menyalin dokumen template, `PATCH …/draf/{letter}` dengan cek `updated_at`, `DELETE`, halaman editor memuat prop `letter`), `PersuratanTulisBaru.vue` tidak lagi memakai `localStorage` dan punya tombol **Simpan draf**, **Hapus draf**, **Terbitkan**; halaman arsip keluar mendapat tombol **Tulis Surat Baru** + modal `DrafSuratFormModal`. Diuji: buat draf dari template → editor 200 dengan prop benar → simpan → terbitkan `001/PC/A/I/7354/XII/26` + 1 entri arsip.
- [x] Daftar **draf belum terbit** di halaman Surat Keluar dengan visibilitas **per unit**: semua draf pada unit tempat akun punya `letter.manage` (maks 20, nama pembuat ditampilkan), tombol **Lanjutkan** dan **Hapus**; Admin Aplikasi dibatasi ke unit konteks aktif. Draf sengaja tidak masuk tabel arsip karena belum punya nomor/entri arsip. Diuji: staf unit melihat draf rekan (`creator_name`, `is_mine=false`) dan bisa menyimpannya, akun di luar unit melihat 0, admin tanpa konteks melihat semua draft unitnya dan dengan konteks hanya unit itu, hapus 302, arsip tetap terpisah.
- [x] 4d-2d-2. **Berkas & template selesai:** `LetterAttachmentController` (`POST …/{letter}/berkas` unggah PDF ≤10 MB ke disk `local`, `FINAL_PDF`/`ATTACHMENT`, ganti otomatis per peran; `GET …/{letter}/berkas/{attachment}` unduh dengan policy `view`), editor punya tombol **Unggah PDF** + tautan berkas, modal draf punya **pemilih template** yang menyalin dokumen & kode indeks, arsip menampilkan tautan PDF, dan route editor V1 `/dashboard/persuratan/tulis` diarahkan ke arsip keluar (V1 dibekukan). Diuji: unggah, ganti berkas (tetap 1 per peran), unduh `application/pdf`, file non-PDF ditolak, terbit setelah unggah, arsip memuat nama+URL berkas, draf dari template menyalin halaman & kode, V1 → 302. Bug ditemukan: entri arsip dibuat dengan `archived_at = now()` sehingga tidak muncul di daftar — diperbaiki di `LetterIssuance` dan `store` arsip.
- [x] 4d-2d-3. **Penyimpanan & pembersihan selesai:** disk lampiran lewat `config('filesystems.attachments_disk')` / `ATTACHMENTS_DISK` (default `local`, siap `s3`), berkas lama dihapus (baris `files` + objek) saat diganti dan tidak dipakai lampiran lain, `StoredFile::attachments()` ditambahkan, komponen V1 `SuratEditor.vue` beserta halaman `PersuratanTulis.vue` dihapus, route `/dashboard/persuratan/tulis` tetap ada sebagai pengalihan. Diuji: unggah/ganti tetap 1 berkas per peran, lampiran peran lain tidak terhapus, berkas tersimpan di disk kustom, tidak ada referensi V1 tersisa, semua halaman persuratan 200.

### Tahap 3 — Kaderisasi dan sertifikasi

- [x] Tahap 3 selesai: kegiatan, pendaftaran (termasuk publik), panitia/tim, materi, penilaian, administrasi, penomoran sertifikat, pengaturan global, dan scoping per unit tersambung ke server.
- [x] 5a. Skema kaderisasi: lima migrasi (`training_types`, `grade_bands`, `training_events`, `training_organizers`, `training_enrollments`) dengan check rentang predikat, durasi, jendela pendaftaran, dan status `OK` wajib `is_external`; model + factory untuk kelimanya (`TrainingOrganizer` memakai PK komposit dengan `assign()`/`revoke()`); seeder jenis (13 formal + 1 non-formal), 5 event contoh, 4 unit penyelenggara, dan 22 pendaftaran. Diuji: seeder idempoten, jumlah jenis/event/penyelenggara/peserta benar, constraint eksternal menolak status `OK` tanpa `is_external`, event LAKUT sedang membuka pendaftaran.
- [x] 5b. Halaman **Kaderisasi** memakai data server: `TrainingEventController@index` mengirim 5 event (kode/nama jenis, mulai, durasi, lokasi, penyelenggara, jumlah pendaftaran, jendela pendaftaran), statistik anggota unik per kelompok (MAKESTA/LAKMUD/Lainnya dari pendaftaran `OK`) dan total anggota, serta `canManage`; route dijaga gate baru `events.view`/`events.manage`. `Kaderisasi.vue` memakai data server bila prop tersedia (fallback store mock): mencari/memfilter/memindah halaman tetap di klien, tombol buat/ubah/hapus disembunyikan sampai endpoint tulis tersedia. Diuji: demo (database_admin) 200 dengan `canManage=false`, admin 200 dengan `canManage=true`, akun tanpa `event.view` → 403.
- [x] 5c. Halaman **detail event** memakai data server: `TrainingEventController@show` mengirim event (termasuk kuota terpakai internal/eksternal, snapshot predikat, jam mulai `HH:MM`) dan daftar peserta; route detail dijaga `events.view` dan id tak dikenal → 404. `KaderisasiDetail.vue` dual-mode: tab Kegiatan menampilkan ringkasan baca-saja, tab Peserta menampilkan tabel server (nama, status, klasifikasi), tab materi/nilai/administrasi/pengaturan disembunyikan sampai tabelnya ada, tautan pendaftaran dan aksi ubah/hapus disembunyikan di mode server. Diuji: MAKESTA 200 dengan 6 peserta + kuota 6/40 internal, id acak → 404, kedua SFC lolos kompilasi.
- [x] 5d. **Peserta event** dikelola dari server: `POST /dashboard/kaderisasi/{event}/peserta` (anggota aktif, status awal `SUBMITTED`, duplikat ditolak), `PATCH …/peserta/{enrollment}` (status + klasifikasi; `OK` wajib `is_external`, kuota internal/eksternal dicek per kategori dan status `REJECTED` tidak menghitung kuota), `DELETE …/peserta/{enrollment}`; ketiganya dijaga `events.manage` dan menolak pendaftaran event lain (404). `KaderisasiPesertaServer.vue` menampilkan tabel + modal tambah/ubah + konfirmasi lepas, memakai `memberOptions` dari server. Diuji: tambah → `SUBMITTED`, setujui tanpa klasifikasi ditolak (DB tetap), setujui internal tersimpan, hapus, kuota internal penuh ditolak, akun tanpa `events.manage` → 403.
- [x] 5e. **Skema materi dan penilaian**: lima migrasi (`training_materials`, `training_type_materials`, `assessment_schemas`, `training_material_assignments`, `material_scores`) dengan check tipe JSON, urutan materi, dan rentang nilai 0–100; model + factory kelimanya (`TrainingTypeMaterial` PK komposit) dan relasi `TrainingEvent::materialAssignments()` / `TrainingEnrollment::scores()`. Seeder: 4 materi katalog, pemetaan 13 jenis formal (MAT-01–03) + MAT-04 untuk LATIN 1/LATPEL 1, 15 skema (komponen `nilai` 100; MAT-04 memakai praktik 60 + refleksi 40), 3 penugasan MAKESTA dengan snapshot, dan 18 nilai contoh. Halaman detail mengirim `assignments` + `scores`; tab **Materi** dan **Nilai** aktif di mode server (tabel nilai read-only, rata-rata + predikat dari snapshot).
- [x] 5f. **Pengisian nilai**: `PUT /dashboard/kaderisasi/{event}/nilai/{enrollment}` (dijaga `events.manage`) memvalidasi peserta `OK`, materi milik event, komponen harus terisi penuh atau kosong semua, angka 0–`maxScore`, lalu menyimpan `component_scores` + `calculated_score` berbobot dalam transaksi; komponen kosong menghapus nilai materi itu. Modal **Isi Nilai** di tab Nilai mengirim seluruh materi sekaligus. Diuji: simpan tiga materi (nilai 91), kosongkan semua (baris terhapus), nilai 120 ditolak tanpa menulis, akun tanpa `events.manage` → 403, seeder nilai dipulihkan.
- [x] 5g. **CRUD event server**: `POST /dashboard/kaderisasi` (jenis formal memakai kode, non-formal membuat/mencari jenis dengan kode nama huruf besar), `PATCH /dashboard/kaderisasi/{event}`, `DELETE …/{event}` (hapus nilai → penugasan → peserta → penyelenggara → event dalam satu transaksi), semuanya dijaga `events.manage`. Form `KaderisasiEventForm` mendapat mode server (unit penyelenggara dari prop, logo disembunyikan, submit mengirim payload Inggris) dan `ProgramFormModal` meneruskannya; daftar memakai `units` + tombol buat/hapus untuk pengelola, detail menampilkan form hanya untuk `canManage`. Diuji: buat event + penyelenggara, ubah tanggal/durasi/kuota/penyelenggara, tolak tanpa penyelenggara, hapus, akun tanpa `events.manage` → 403.
- [x] 5h. **Penugasan materi server**: `PUT /dashboard/kaderisasi/{event}/materi` menyinkronkan daftar materi, menyalin snapshot katalog + skema (khusus materi memakai skema material, selain itu skema jenis), mempertahankan snapshot lama agar nilai tidak berubah, dan menolak melepas materi yang sudah bernilai. `KaderisasiMateriServerModal.vue` + prop `materialOptions`/`assignedMaterialIds` pada detail. Diuji: opsi MAKESTA 3 materi, tambah MAT-01+MAT-04 ke LATIN 1 (snapshot 2 komponen), lepas materi tanpa nilai, tolak lepas materi bernilai.
- [x] 5i. **Rentang predikat + Hitung Ulang**: `POST/PATCH/DELETE /dashboard/kaderisasi/{event}/predikat[/{band}]` mengelola `grade_bands` jenis event (validasi 0–100 dan min ≤ maks), `PUT …/predikat` menyalin rentang terbaru ke `grade_bands_snapshot` tanpa mengubah nilai tersimpan. `KaderisasiPredikatServerModal.vue` dan tombol **Atur Predikat** / **Hitung Ulang Predikat** di tab Nilai. Diuji: tambah 85–100 "Sangat Baik", ubah 80–100 "Lulus", hitung ulang menyalin snapshot, hapus rentang, snapshot event dikembalikan kosong.
- [x] 5j. **Biaya sertifikat dihapus** dari rancangan dan UI: tabel `certificate_fees` beserta FK-nya dihapus dari `DATABASE-SCHEMA.sql`, `DATABASE-SCHEMA.dbml`, `database/erd/training-certification.dbml`, `DATABASE-ERD.puml`, dan penjelasan `DATABASE-DESIGN.md`; state/fungsi mock (`pembayaran`, `simpanPembayaranSertifikat`, `buktiPembayaran`) serta form **Pembayaran Sertifikat** di `KaderisasiEventSettings.vue` dihapus. `membership_card_payments` (KTA) tidak berubah. Diuji: tidak ada referensi `certificate_fees`/pembayaran sertifikat di sumber, SFC dan store lolos pemeriksaan sintaks.
- [x] 5k. **Administrasi event (server)**: migrasi `training_checklist_items` (check jenis berkas + urutan) dan `training_attachments` (unik per event+jenis+kunci sesi); model + factory; seeder checklist 70 item (TOR, LPJ, Foto Pembukaan/Penutupan/Baiat untuk 14 jenis). `POST /dashboard/kaderisasi/{event}/berkas` mengunggah/mengganti berkas (foto hanya gambar ≤10 MB, dokumen ≤20 MB, disk `ATTACHMENTS_DISK`, kunci sesi = slug nama item), `DELETE …/berkas/{attachment}` membersihkan berkas fisik bila tak terpakai, `GET …/berkas/{attachment}` mengunduh dengan `events.view`. `KaderisasiAdministrasiServer.vue` menampilkan checklist + unggah/ganti/unduh/hapus; tab Administrasi aktif di mode server. Diuji: unggah TOR, unduh PDF, unggah foto sesi Pembukaan, ganti foto (tetap 1 baris + berkas lama terhapus), tolak foto tanpa sesi, akun tanpa hak → 403, hapus, dan pembersihan penyimpanan.
- [x] 5l. **Penomoran sertifikat**: migrasi `certificate_numbering_rules`, `certificate_number_sequences`, `certificate_numbers` (check pasangan seri/aturan, indeks unik nomor ternormalisasi, dan indeks unik parsial satu nomor aktif per pendaftaran); model + factory + seeder aturan IPNU/IPPNU (`{urut}/SERT/{kegiatan}/{banom}/{bulan_romawi}/{tahun}`, reset tahunan, 3 digit). Service `CertificateNumbering` menghitung pratinjau dan menerbitkan nomor dalam transaksi (kunci baris seri, token Romawi/bulan/tahun, seri per banom+jenis+tahun, tolak gender/penyelenggara/status/duplikat, nomor batal tetap tersimpan). `POST …/sertifikat/{enrollment}` dan `DELETE …/sertifikat/{enrollment}` dijaga `events.manage`; `KaderisasiSertifikatServer.vue` + tab **Sertifikat** di detail. Diuji: terbit `001`/`002`, batal lalu terbit ulang `002` (001 tetap batal), duplikat/gender/penyelenggara ditolak, demo 403, data uji dibersihkan.
- [x] 5m. **Pengaturan Nomor Sertifikat (server)**: `CertificateNumberingRuleController` mengirim versi terbaru aturan per banom dan menyimpan perubahan sebagai versi baru (versi lama tetap untuk nomor yang sudah terbit); validasi format memakai daftar token resmi, wajib `{urut}` + `{kegiatan}`, serta `{tahun}/{tahun_2}` untuk reset tahunan atau `{periode}` untuk reset periode; route dijaga gate baru `settings.manage` (kapabilitas `setting.manage`). `NomorSertifikatPengaturan.vue` + `PenomoranSuratSettings.vue` mendapat mode server (`rule` prop, emit submit, input dinonaktifkan tanpa hak), tetap menyimpan pratinjau format. Diuji: GET 2 aturan, ubah digit IPNU → versi 2, format tanpa `{kegiatan}` ditolak, akun tanpa kapabilitas → 403, versi uji dibersihkan.
- [x] 5n. **Tim pengkaderan (server)**: migrasi `training_staff` (PK komposit event+anggota+peran, check peran, indeks unik parsial satu `RESPONSIBLE` per event), model + factory dengan `assign()`/`revoke()`, relasi `TrainingEvent::staff()`. `PUT /dashboard/kaderisasi/{event}/tim` mengganti seluruh tim (instruktur boleh banyak, satu penanggung jawab) dan memvalidasi anggota; `KaderisasiTimServer.vue` mengisi form dari prop `staff` + `memberOptions`, tab **Pengaturan Event** aktif di mode server. Diuji: simpan 2 instruktur + 1 penanggung jawab, ganti penanggung jawab (baris lama terhapus), anggota tidak valid ditolak, akun tanpa `events.manage` → 403, data uji dibersihkan.
- [x] 5o. **Pendaftaran publik event**: route `GET /register` memakai `RegisterController@show` yang mengirim `trainingEvent` dari server (status buka/tutup, penyelenggara, jadwal); `POST /register` menerima `training_event_id`, menolak event tertutup, dan membuat akun + profil anggota + pendaftaran `SUBMITTED` dalam transaksi yang sama. `Auth/Register.vue` memakai ringkasan event server (fallback mock) dan mengirim id event saat submit. Diuji: event LAKUT (buka) → akun/anggota/pendaftaran dibuat, event MAKESTA (tutup) ditolak tanpa akun baru, props `trainingEvent` benar, data uji dibersihkan.
- [x] 5p. **Halaman daftar Nomor Sertifikat (server)**: `CertificateNumberController@index` mengirim event yang punya peserta `OK` beserta peserta, nomor aktif, dan banom penyelenggara; route dijaga `events.view`. `NomorSertifikat.vue` bercabang ke `NomorSertifikatServer.vue` (pilih kegiatan + tabel penerbitan/pembatalan memakai `KaderisasiSertifikatServer`) dan tetap memakai tampilan mock bila prop tidak ada. Diuji: demo 200 dengan 1 event/6 peserta `canManage=false`, admin 200 `canManage=true`.
- [x] 5q. **Pengaturan global kaderisasi (server)**: `KaderisasiSettingsController` mengirim katalog materi (kode, nama per gender, status, pemetaan jenis, jumlah penugasan), jenis formal beserta komponen skema dan rentang predikat; endpoint `POST/PATCH/DELETE …/pengaturan/materi` (materi yang sudah ditugaskan tidak bisa dihapus), `PUT …/pengaturan/skema/{jenis}` (validasi key unik, bobot total 100%), dan `PUT …/pengaturan/predikat/{jenis}` (validasi 0–100 dan tidak tumpang tindih). Halaman `KaderisasiPengaturan.vue` bercabang ke `KaderisasiKatalogServer.vue` dan `KaderisasiSkemaServer.vue`; tab administrasi global tetap mock dengan catatan. Route dijaga `settings.manage`, tombol Pengaturan di daftar hanya muncul untuk pemegang `setting.manage`. Diuji: GET 4 materi/14 jenis, tambah materi 2 jenis, ubah materi, skema bobot 80 ditolak, skema 100 tersimpan, 2 rentang predikat tersimpan, hapus materi, akun tanpa hak → 403.
- [x] 5r. **Scoping event per unit**: `Access::canViewEvent()`/`canManageEvent()` memeriksa kapabilitas pada unit penyelenggara (Admin Aplikasi tetap lintas unit). Daftar event, daftar nomor sertifikat, dan detail difilter/di-otorisasi per event; seluruh endpoint tulis (ubah/hapus event, peserta, nilai, materi, predikat, berkas, tim, sertifikat) memakai `authorizeEventManage`, unduhan berkas `authorizeEventView`, dan pembuatan event memerlukan `event.manage` pada salah satu penyelenggara. `canManage` di detail kini per event. Diuji: demo hanya 1 event (MAKESTA), detail PAC → 403, tulis → 403; cadre_admin PC hanya bisa ubah MAKESTA; admin tetap 5 event.
- [x] Simpan skema komponen pada snapshot materi dan rentang predikat pada `training_events.grade_bands_snapshot`. Perubahan rentang bawaan berlaku untuk kegiatan baru. Aksi **Hitung Ulang** menerapkan rentang terbaru ke kegiatan yang dipilih dengan tetap memakai angka nilai yang sudah tersimpan. Perubahan rentang bawaan berlaku untuk kegiatan baru. Aksi **Hitung Ulang** menerapkan rentang terbaru ke kegiatan yang dipilih dengan tetap memakai angka nilai yang sudah tersimpan.

### Tahap 6 — Penyambungan sisa frontend ke backend

- [x] 6a. **Data Anggota (server)**: `MemberController@index` mengirim 16 anggota aktif beserta NIA, banom, kecamatan, status keaktifan (punya keanggotaan pada periode aktif), statistik total/IPNU/IPPNU/belum aktif, dan opsi kecamatan; `Anggota.vue` ditulis ulang server-only (filter, pencarian, paginasi klien, ekspor CSV, tautan detail). Tambah/hapus anggota belum diserverkan.
- [x] 6b. **Pimpinan & Detail Pimpinan (server)**: `OrganizationalUnitController@index` memfilter di server (q/org/level/status) dengan paginasi 8 baris, mengirim ketua/sekretaris periode aktif, jumlah pengurus, status, dan statistik; `Pimpinan.vue` ditulis ulang server-only + `Pagination` server (query `page`). `show` mengirim profil unit, periode, seluruh keanggotaan, dan event yang diselenggarakan; `PimpinanProfil.vue` menampilkan tab Profil/Periode/Keanggotaan/Pengkaderan dengan paginasi lokal untuk tabel keanggotaan & kegiatan; id lama (`pim-07`) tetap fallback mock. Diuji: halaman 1 (8 baris, 23 total, 3 halaman), filter IPNU (12), level pc (2), detail ULID (1 periode/2 pengurus/1 event), legacy 200.
- [x] 6c. **Dashboard/Ringkasan (server)**: `DashboardController@index` menghitung surat masuk/keluar dari arsip, jumlah anggota + sebaran banom, 5 surat terbaru, agenda kegiatan mendatang, dan distribusi anggota per kecamatan (top 8); `Ringkasan.vue` ditulis ulang server-only (KPI, BarChart dengan judul prop, daftar surat/agenda, ekspor CSV dari data server). Diuji: 200 dengan 16 anggota (8/8), pengkaderan MAKESTA 6, 1 agenda, 8 kecamatan, tanggal server.
- [x] 6d-1. **Jenis Jabatan (server)**: `PositionTypeController` memfilter di server (q/banom/tipe/status) dengan paginasi 8 baris, statistik, dan `canManage`; CRUD dengan validasi kode unik per banom, kategori, tipe, hanya tipe Anggota boleh bawaan, jabatan bawaan/terpakai tidak bisa dihapus. `JenisJabatan.vue` ditulis ulang server-only + modal form + `Pagination` server. Diuji: 18 data/3 halaman, tambah, ubah, hapus, total kembali 18.
- [x] 6d-2. **Alamat (server)**: `/dashboard/alamat/data` kini membaca `addresses` (bukan fixture) dengan bentuk `id/parentId/kode/tingkat/nama/childCount` dan pencarian lintasan leluhur; `AddressController` menambah halaman + CRUD (kode unik, nama unik per induk, tingkat tidak boleh berubah, hapus ditolak bila punya turunan/dipakai anggota/pimpinan). `Alamat.vue` memakai statistik server, modal `server` mengirim payload, simpan/hapus lewat router; composable pohon tidak lagi memakai overlay store. Diuji: 53 alamat (1/4/19/27), tambah/ubah/hapus desa uji, hapus alamat terpakai ditolak, endpoint referensi 200 dengan childCount.
- [x] 6e. **Halaman publik (server)**: `PublicController@home` mengirim statistik anggota/pimpinan/PAC dan agenda kegiatan mendatang; `@statistics` menghitung ringkasan per tingkat, kelengkapan unit berperiode aktif, dan baris PAC (ketua periode aktif, jumlah pengurus, status, anak PR/PK); `LetterTemplateController@publicIndex` mengirim katalog template ADMIN. Halaman Beranda/Statistik/Template memakai props server dengan fallback fixture. Diuji: ketiganya 200; Beranda 16 anggota/23 pimpinan/8 PAC/1 agenda, Statistik PAC 4+4 & kelengkapan 26%, Template 1.
- [x] 6f-1. **Pengaturan nomor surat (server)**: `LetterNumberingRuleController` mengirim aturan terbaru per banom + Surat Bersama, dan `PUT /dashboard/persuratan/pengaturan/{banom}` menyimpan versi baru (validasi token, wajib `{urut}`/`{kode}`, tahun/periode sesuai reset, cakupan seri). `PersuratanPengaturan.vue` + `PenomoranSuratSettings` memakai mode server; pengaturan Surat Bersama tetap mock. Diuji: 4 aturan, ubah digit IPNU → versi 2, format tanpa `{kode}` ditolak, versi uji dihapus.
- [x] 6f-2. **Template editor (server)**: `LetterTemplateController@editor/publicEditor` memuat template dari database (publik hanya ADMIN) dan mengirim `templateData`; `updateDocument` menyimpan dokumen dengan cek `canManage`; route editor publik/dashboard memakai controller. `TemplateSuratEditor.vue` memakai data server untuk dokumen awal, nama, klasifikasi, dan simpan (salinan publik hanya untuk cetak/unduh, tidak menulis katalog). Diuji: editor publik & dashboard 200 dengan template admin, PATCH dokumen tersimpan, seeder memulihkan dokumen contoh.
- [x] 6g-1. **Pribadi beranda (server)**: `PribadiController@beranda` mengirim profil lengkap; `PribadiBeranda.vue` menampilkan hero + tautan jumlah pendidikan/pengkaderan/keanggotaan/KTA; route `/dashboard/pribadi` memakai controller.
- [x] 6g-2. **Pembersihan tautan/fallback**: tautan editor template (dashboard & publik) kini memuat data server; `AnggotaDetail` tetap memakai fallback mock hanya untuk id lama non-ULID; `Persuratan.vue` masih mempertahankan cabang mock sebagai kompatibilitas tetapi selalu memakai data server karena controller selalu mengirim `entries`.
- [x] 6i. **Paginasi server pada daftar**: `TrainingEventController@index`, `MemberController@index`, dan `LetterArchiveController@render` memfilter (q/tipe/banom/kecamatan/status/kode) dan mem-paginate 8 baris di server (`withQueryString`), mengirim paginator Inertia; halaman Kaderisasi, Data Anggota, dan Persuratan memakai `Pagination` server (`?page=`). Pimpinan dan Jenis Jabatan sudah server-side. Diuji: Anggota 8/16 halaman 1/2, Kaderisasi 5/5, Persuratan 0/0, filter status/kode ikut query server.
- [x] 6h. **Sinkronisasi (skema + halaman server)**: enam tabel sync + model provider/batch/item, seeder SISTA & Sirekan; `SyncController@index` mengirim provider dan riwayat batch (paginasi server 8, kosong sampai API tersedia). `Sinkronisasi.vue` ditulis ulang server-only dengan status “menunggu kredensial API”.
- [x] 6j. **Audit route 100% server**: `/dashboard/impersonate` dan `/dashboard/sinkronisasi` tidak lagi Inertia murni; `ImpersonateController` mengirim 17 pimpinan (PC/PAC/PK/PR + ketua aktif), `SyncController` provider/batch. Detail Anggota/Pimpinan hanya menerima ID ULID server (id lama 404); fallback mock dihapus; halaman publik memakai props server tanpa fallback fixture; editor template wajib `?template=` (tanpa itu redirect ke daftar). Tersisa route `/login` dan `/reset-pass` yang memang form statis tanpa data; import store yang tersisa adalah fallback mati/teks statis.
- [x] 6k. **Gabung dashboard organisasi & pribadi**: sesi menyimpan `dashboard_mode` (`ORGANIZATION`/`PERSONAL`). `/dashboard` memilih `Dashboard/Ringkasan` atau `Dashboard/PribadiData` (beranda) berdasarkan mode; `/dashboard/pribadi` kini hanya mengaktifkan mode pribadi lalu redirect ke `/dashboard`. Sidebar memakai tombol “Buka Ruang Pribadi/Pimpinan” yang POST `/dashboard/mode` (bukan tautan halaman terpisah); subhalaman pribadi (`/profil`, `/pendidikan`, dst.) tetap. Layout menandai mode pribadi dari komponen `Dashboard/PribadiData`. Diuji: sesi default → Ringkasan, mode `PERSONAL` → PribadiData, `/dashboard/pribadi` → 302 `/dashboard`.

### Tahap 4 — NIA, KTA, dan integrasi

- [x] 4a-1. Skema NIA: `member_numbers` (unik per banom, check sumber `MANUAL/IMPORT/SYNC`, indeks unik parsial satu nomor aktif per anggota), model + factory, seeder 16 NIA contoh. Constraint KTA/sync ditunda ke slice masing-masing.
- [x] 4a-2. Skema & model KTA: lima migrasi (`membership_cards`, `membership_card_requests`, `membership_card_batches`, `membership_card_batch_items`, `membership_card_payments`) dengan check status, versi kartu unik per NIA, slot unik per batch, amount ≥ 0; model + factory kelimanya.
- [ ] 4a-3. Skema & model sinkronisasi: `sync_providers`, `sync_batches`, `sync_items`, `sync_attempts`, `external_member_identities`, `external_training_identities` + seeder provider SISTA/Sirekan (eksekusi menunggu API).
- [x] 4b. NIA server: format `{tahun}.{kode banom}.{urut 5 digit}`, urutan per banom+tahun dalam transaksi, satu nomor aktif, pencabutan lewat `revoked_at` tanpa menghapus riwayat. `Access::canManageMember()` dipakai `MemberNumberController` (Admin Aplikasi atau `membership_admin` pada unit keanggotaan aktif). Endpoint `POST/DELETE /dashboard/anggota/{member}/nia`; halaman `/dashboard/kta` kini server-backed (`KtaController`) dengan daftar anggota, NIA, pratinjau, serta aksi **Terbitkan/Cabut NIA** sesuai hak per anggota; cetak memakai `window.print()`. Diuji: terbit `2026.01.00001`, duplikat ditolak, cabut lalu terbit ulang `…00002`, akun tanpa unit → 403, admin 16 anggota semua `can_manage`, demo hanya 2.
- [x] 4c. KTA: `MembershipCardIssuer` membuat kartu versi baru dari NIA aktif (snapshot nama/NIA/banom/kecamatan, kode verifikasi unik, status `ISSUED`), pengajuan anggota (`SUBMITTED`, satu pending) dan pemrosesan admin (`APPROVED` menerbitkan kartu / `REJECTED`). Endpoint `POST /dashboard/kta/{member}/kartu`, `POST /dashboard/kta/pengajuan`, `PATCH /dashboard/kta/pengajuan/{request}`; `/dashboard/kta` menampilkan kartu terbaru, status pengajuan, aksi terbitkan/ajukan, serta daftar pengajuan menunggu dengan Setujui/Tolak. Cetak memakai browser; pembayaran tetap ditunda. Diuji: terbit v1/v2, pengajuan demo → SUBMITTED, halaman admin menampilkan pengajuan, persetujuan menerbitkan kartu, halaman demo menandai `is_self` + kartu.
- [x] 4d. Batch cetak: `MembershipCardBatchController` membuat kode batch `BATCH-YYYYMMDD-NNN`, menambah kartu terbit ke slot berikutnya (validasi kartu terbit, tidak duplikat, status draft), dan menandai tercetak. `/dashboard/kta` menampilkan daftar batch, aksi tambah kartu terpilih, dan tandai tercetak. Diuji: kartu v1 → batch → item slot 1 → status `PRINTED` + `printed_at`, halaman admin memuat batch; data uji dibersihkan.
- [ ] 4e. Sinkronisasi: skema, provider seed, adapter + driver simulasi disiapkan, tetapi **eksekusi menunggu API nyata** SISTA/Sirekan. UI tetap mock sampai kredensial tersedia; pemetaan ID eksternal dan nomor historis disiapkan.
- [x] 4f-1. **Profil Saya server**: `PribadiController` mengirim anggota akun, NIA aktif, kartu terbit terbaru, dan riwayat pengkaderan (status, nomor sertifikat, berkas unduhan) untuk route `/dashboard/pribadi/kta` dan `/dashboard/pribadi/pengkaderan`; `PribadiData.vue` memakai data server pada tab KTA (pratinjau NIA + versi kartu) dan tab Pengkaderan (tabel riwayat + sertifikat), fallback mock hanya untuk bagian lain. Diuji: akun demo (Ahmad) menampilkan NIA dan 2 riwayat; kartu v1 muncul setelah terbit; akun admin tanpa profil anggota menampilkan state kosong.
- [x] 4f-2. **Detail Anggota server (baca)**: `MemberProfileController` mengirim biodata, NIA, kartu terbaru, rekam keanggotaan, riwayat pengkaderan + nomor sertifikat, dan `can_manage`; `AnggotaProfil.vue` menampilkan hero + tab Biodata/Keanggotaan/Pengkaderan/KTA dengan aksi Terbitkan/Cabut NIA dan Terbitkan Kartu. Route id non-ULID tetap memakai halaman mock (fallback untuk tautan data contoh lama). Relasi `Member::memberships()` ditambahkan. Diuji: profil Ahmad 200 dengan 2 keanggotaan + 2 riwayat; `/dashboard/anggota/a1` tetap 200 fallback.
- [x] 4f-3. **Form edit server**: migrasi + model `member_education_records` (soft delete); `MemberProfileController` menambah `PATCH …/biodata`, `PATCH …/kontak`, CRUD `…/pendidikan`, dan CRUD `…/keanggotaan` (khusus pengelola) dengan aturan gender terkunci setelah ada NIA/keanggotaan, normalisasi kontak, dan validasi periode/jabatan. `MemberProfile` memusatkan payload profil (kontak, pendidikan, opsi periode/jabatan); `AnggotaProfil.vue` menambah tab Pendidikan + modal edit biodata/kontak/pendidikan/keanggotaan; halaman `/dashboard/pribadi/profil|pendidikan|keanggotaan` memakai `PribadiController` + komponen server. Diuji: biodata, kontak, tambah/ubah/hapus pendidikan, tambah/hapus keanggotaan, tiga halaman pribadi 200, detail 200; data uji dibersihkan.
- [ ] 4g. QA & feature test Tahap 4: NIA terbit/cabut, versi kartu, batch, idempotensi sync, scoping unit; perbarui `RoutesTest` yang masih memakai id prototipe.

### Tahap 5 — QA akhir

Jalankan [QA akhir](#qa-akhir) setelah Tahap 1–4 selesai dan ada instruksi untuk menjalankan pengujian.

## Riwayat prototipe frontend EDO v2

Bagian berikut menyimpan batasan, progres, dan catatan QA dari pekerjaan prototipe. Urutan implementasi backend mengikuti tahap aktif di atas.

## Tujuan
Membangun frontend publik EDO v2 di project Laravel + Inertia + Vue yang sudah ada, mengikuti menu dan konten dari `v2.pelajartrenggalek.or.id`, dengan design system EDO yang sudah dipakai dashboard.

## Batasan
- Frontend saja. Tidak membuat model, controller, migration, atau API.
- Tidak menjalankan `npm run build` (dev server + HMR sudah berjalan via `composer run dev`).
- Tidak melakukan git operation.
- Data publik memakai dummy data frontend.
- Tidak menyalin persis styling situs lama; memakai design system EDO yang ada (Plus Jakarta Sans, biru, double-bezel, floating shell, dark mode).

## Inventaris menu dari situs acuan
| Menu | Perilaku situs | Rencana |
|---|---|---|
| Beranda | anchor `#home` | `/` → halaman publik |
| Fitur | anchor `#features` | `/#features` |
| Pengkaderan | anchor `#pengkaderan` | `/#pengkaderan` |
| Statistik Pimpinan | `/statistik/pimpinan/` | `/statistik/pimpinan` |
| Hubungi Kami | WhatsApp | link eksternal `wa.me/6282233441765` |
| Masuk | `/login/` | `/login` (perbarui view) |
| Buat Akun | `/register/` | `/register` |
| EDOPedia | wiki eksternal | `https://wiki.pelajartrenggalek.or.id` |

## Route target
```
/                       Public/Home
/statistik/pimpinan     Public/StatistikPimpinan
/login                  Auth/Login
/register               Auth/Register
/reset-pass             Auth/ResetPassword
/sh3d0w                Dashboard/Ringkasan
/sh3d0w/persuratan      Dashboard/Persuratan
/sh3d0w/anggota         Dashboard/Anggota
/sh3d0w/anggota/{id}    Dashboard/AnggotaDetail
/me                     Dashboard/PribadiData (Beranda Pribadi)
/me/{bagian}            Dashboard/PribadiData (Profil, Pendidikan, Pengkaderan, Keanggotaan, KTA)
/me/profil              Redirect kompatibilitas ke Data Saya
/sh3d0w/pimpinan        Dashboard/Pimpinan
/sh3d0w/pimpinan/{id}   Dashboard/PimpinanDetail
/sh3d0w/kaderisasi      Dashboard/Kaderisasi
/sh3d0w/kaderisasi/{id} Dashboard/KaderisasiDetail
/sh3d0w/kaderisasi/pengaturan Dashboard/KaderisasiPengaturan
/sh3d0w/impersonate     Dashboard/Impersonate
/sh3d0w/sinkronisasi    Dashboard/Sinkronisasi
/sh3d0w/kta             Dashboard/Kta
/sh3d0w/jenis-jabatan   Dashboard/JenisJabatan
/sh3d0w/alamat          Dashboard/Alamat
```

## Fase pekerjaan
1. **Dokumen & konten**
   - [x] Inventaris menu/konten situs acuan.
   - [x] `plan.md` + `spec.md`.
2. **Public shell**
   - [x] `PublicLayout.vue` (ambient, header, footer, toast).
   - [x] `PublicHeader.vue` (floating nav, mobile menu, auth, theme).
   - [x] `PublicFooter.vue` (nav, kontak, SHEDOW Security Hub).
3. **Halaman publik**
   - [x] Home: hero + EDOPedia banner + statistik singkat + pengkaderan + 6 fitur + quote + CTA.
   - [x] Statistik Pimpinan: ringkasan PAC/PK/PR, kelengkapan, checklist PAC expandable + filter.
4. **Auth**
   - [x] `AuthBrandHeader.vue`.
   - [x] Login: email/WhatsApp, Google demo, lupa sandi, daftar.
   - [x] Register: nama, email/WhatsApp, gender, password, persetujuan.
   - [x] Reset password.
5. **Integrasi route dashboard**
   - [x] Pindahkan dashboard ke `/dashboard/*`.
   - [x] Update sidebar, header title, search result routes, link internal.
6. **Dashboard layanan**
   - [x] Impersonate: daftar pimpinan PC/PAC/PK/PR + konfirmasi + banner demo.
   - [x] Sinkronisasi SISTA & Sirekan: status, metrik, aksi sinkron, log.
   - [x] Kartu Tanda Anggota: pemilih anggota, preview KTA, aksi cetak/unduh demo.
   - [x] Grup nav “Layanan” + tautan EDOPedia.
7. **QA**
   - [x] Desktop 1440, tablet, mobile 390.
   - [x] Dark/light.
   - [x] Keyboard/focus/ARIA.
   - [x] Tidak ada horizontal scroll halaman.
   - [x] Cek via dev server, **tanpa build**.

## File utama
```
resources/js/
├── Layouts/PublicLayout.vue
├── Components/Public/
│   ├── PublicHeader.vue
│   ├── PublicFooter.vue
│   ├── SectionHeading.vue
│   ├── FeatureCard.vue
│   ├── HeroPreview.vue
│   ├── QuoteCard.vue
│   ├── CompletenessRing.vue
│   └── PacChecklistRow.vue
├── Components/AuthBrandHeader.vue
├── Components/KeanggotaanFormModal.vue
├── Components/MasaKhidmatFormModal.vue
├── Components/MovePeriodeModal.vue
├── Components/JenisJabatanFormModal.vue
├── Components/AlamatFormModal.vue
├── Components/AlamatTreeNode.vue
├── Components/AnggotaBiodataForm.vue
├── Components/DateRangePicker.vue
├── Components/KaderisasiEventForm.vue
├── Components/KaderisasiMateriForm.vue
├── Components/KaderisasiNilaiForm.vue
├── Components/KaderisasiMateriModal.vue
├── Components/KaderisasiAdministrasiForm.vue
├── Pages/Public/
│   ├── Home.vue
│   └── StatistikPimpinan.vue
├── Pages/Dashboard/
│   ├── Impersonate.vue
│   ├── Sinkronisasi.vue
│   ├── Kta.vue
│   ├── PimpinanDetail.vue
│   ├── AnggotaDetail.vue
│   ├── Kaderisasi.vue
│   ├── KaderisasiDetail.vue
│   ├── JenisJabatan.vue
│   └── Alamat.vue
├── Pages/Auth/
│   ├── Login.vue (update)
│   ├── Register.vue
│   └── ResetPassword.vue
├── data/public.js
└── data/reference.js
```

## Deep CRUD & Relasi (bertahap)

### Fase 8 — Model data relasional
- [x] Tambah entitas `periode`, `jabatan`, `pendidikan`.
- [x] Relasi:
  - `periode` → `pimpinan`
  - `jabatan` → `anggota`, `pimpinan`, `periode`
  - `pendidikan` → `anggota`
  - `surat` / `program` → `pimpinan` (opsional)
- [x] Cascading delete entity editable: anggota → pendidikan/jabatan; pimpinan → periode/jabatan. Data referensi tidak punya tombol hapus sendiri; cascade hanya mengikuti entity induk.
- [x] Master options: alamat, institusi, jenjang pendidikan, jabatan, status.

### Fase 9 — Komponen pencarian relasi
- [x] `SearchSelect.vue`: searchable, keyboard, ARIA, teleported dropdown, clear.
- [x] `ConfirmModal.vue` untuk hapus dengan konfirmasi.
- [x] Pakai `SearchSelect` di form/filter: pimpinan induk, pimpinan terkait, PAC, alamat, filter pimpinan/anggota.

### Fase 10 — CRUD resource yang sudah ada
- [x] Surat: create/read/update/delete; relasi pimpinan opsional.
- [x] Anggota: tambah lewat modal; edit biodata inline di detail; read/delete; alamat; relasi pendidikan/jabatan.
- [x] Pimpinan: create/read/update/delete; parent pimpinan; alamat.
- [x] Program kaderisasi: tabel dengan pencarian/filter/paginasi; create/read/update/delete; relasi pimpinan opsional.

### Fase 11 — Halaman data referensi (dihapus)
- [x] Halaman **Periode**, **Penugasan**, dan **Pendidikan** dihapus dari Data Master.
- [x] Route, tautan sidebar, dan judul header untuk ketiga halaman dihapus.
- [x] Data periode/jabatan/pendidikan tetap tersedia sebagai relasi di detail pimpinan/anggota.
- [x] Grup Data Master kini hanya berisi **Jenis Jabatan** dan **Alamat**.

### Fase 12 — Halaman detail & sinkron
- [x] Detail pimpinan `/dashboard/pimpinan/:id`: hero + tab Biodata terkelompok (identitas/kontak & media sosial/alamat), tabel Periode, tabel Keanggotaan.
- [x] Detail anggota `/dashboard/anggota/:id`: hero + form biodata inline + pendidikan + keanggotaan + pimpinan terkait.
- [x] Nama dan tombol mata di list pimpinan/anggota membuka halaman detail.
- [x] Modal edit dihapus dari list Data Anggota; edit hanya lewat form inline Detail Anggota.
- [x] Sidebar tetap aktif dan judul header menyesuaikan halaman detail.
- [x] Profil saya di menu akun membuka detail anggota.
- [x] Riwayat sinkronisasi: hapus log / bersihkan.

### Fase 13 — QA relasi
- [x] Tambah anggota/pimpinan lewat form; master memakai data referensi read-only.
- [x] Edit surat/anggota/pimpinan/program lewat form.
- [x] Hapus dengan ConfirmModal; cascade pada store untuk anggota/pimpinan.
- [x] SearchSelect dipakai di form/filter relasi.
- [x] Mobile 390 tanpa overflow pada halaman utama, detail, dan form biodata dua kolom.
- [x] Uji keyboard penuh SearchSelect: buka dengan Enter, cari, ArrowDown, Enter, Escape/Tab di form anggota, pimpinan, surat, program, dan filter periode/jabatan/pendidikan.

### Fase 14 — Mekanisme keanggotaan & masa khidmat (paritas v2)
- [x] Attach keanggotaan dari detail anggota: pilih pimpinan, periode, jabatan, status.
- [x] Attach keanggotaan dari detail pimpinan: pilih anggota, periode, jabatan, status.
- [x] Detach keanggotaan dari kedua detail dengan konfirmasi.
- [x] Modifikasi keanggotaan: pimpinan/anggota, periode, jabatan, status.
- [x] Opsi “Sebagai anggota” hanya untuk PK & PR; filter banom IPNU/IPPNU.
- [x] Tambah/ubah/hapus masa khidmat dari tab Periode detail pimpinan.
- [x] Pindah periode massal dari tab Keanggotaan pimpinan.
- [x] Ubah data pimpinan dari detail; biodata anggota memakai form inline dua kolom di tab Biodata.
- [x] Halaman Periode/Penugasan/Pendidikan dihapus; data relasinya tetap dipakai di detail.
- [x] QA: attach/detach/edit, migrasi, modal, keyboard, mobile 390, axe tanpa violation.

### Fase 15 — Data Master: jenis jabatan & alamat
- [x] Halaman `/dashboard/jenis-jabatan`: CRUD referensi jenis jabatan.
- [x] Default **Anggota** wajib ada untuk IPNU & IPPNU; tidak dapat dihapus/dinonaktifkan/di-rename.
- [x] Aturan `hanyaPrPk`: Anggota hanya muncul untuk PK/PR; tipe Anggota otomatis terkunci.
- [x] Validasi kode/nama unik per organisasi; jenis yang sudah dipakai penugasan tidak dapat dihapus.
- [x] Rename jenis jabatan ikut memperbarui nama pada penugasan yang memakai referensi tersebut.
- [x] `KeanggotaanFormModal` membaca pilihan jabatan dari referensi jenis jabatan, bukan daftar statis.
- [x] Halaman `/dashboard/alamat`: CRUD wilayah bertingkat dengan tampilan **tree**.
- [x] Tambah provinsi, tambah turunan per baris, ubah, hapus; hapus ditolak bila masih ada turunan.
- [x] Pilihan alamat pada form anggota & pimpinan memakai store alamat yang sama.
- [x] Menu “Penugasan” dihapus bersama halaman relasinya; grup Data Master hanya Jenis Jabatan & Alamat.
- [x] QA mobile tree, dark mode, axe, console bersih.

### Fase 16 — Kaderisasi (paritas v2)
- [x] Tabel event: Nama, Pelaksana, Tanggal Pelaksanaan, Peserta, Pendaftaran, Aksi.
- [x] Form event: tipe Formal/Non-Formal, jenjang formal atau nama kegiatan, pelaksana internal/eksternal, tanggal mulai + durasi, tempat, logo.
- [x] Pendaftaran peserta: rentang tanggal, kuota internal/eksternal, paksa buka.
- [x] Status event diturunkan dari tanggal/rentang pendaftaran; tidak diedit manual.
- [x] Manajemen tabel: buat, buka detail, ubah, hapus.
- [x] Pencarian, filter tipe, paginasi.
- [x] Public home menyesuaikan field event baru.
- [x] Halaman detail event `/dashboard/kaderisasi/:id`: hero + link pendaftaran di cover kanan, kegiatan & pendaftaran (satu form), peserta, materi, nilai, administrasi.
- [x] Edit event, materi, nilai, administrasi, dan pengaturan dilakukan inline (tanpa modal), mengikuti pola form Data Anggota.
- [x] Tab Pengaturan digabung ke Kegiatan; pengaturan pendaftaran menjadi bagian dari form inline kegiatan.
- [x] Tab Materi & Nilai hanya menampilkan nilai; seluruh CRUD materi dipindah ke modal **Atur Materi**.
- [x] Nilai terkunci sampai materi tersedia; tombol Atur Materi tersedia di tab dan empty state.
- [x] Modal Atur Materi langsung tertutup setelah materi disimpan.
- [x] `DateRangePicker` reusable untuk rentang tanggal, tanggal tunggal, dan waktu.
- [x] Pencil pada tabel Kaderisasi membuka detail; modal hanya untuk pembuatan event baru.

### Fase 17 — QA ditunda (kaderisasi & layout)
Sesuai arahan, QA tidak dijalankan pada iterasi ini. Daftar berikut disimpan sebagai rencana:

- [ ] Regression `DateRangePicker`: rentang, tanggal tunggal, waktu, preset, keyboard, dan mobile.
- [ ] Regression merge **Kegiatan + Pendaftaran**: simpan event, status, tautan, dan kuota.
- [ ] Regression merge **Materi + Nilai**: tab hanya nilai, modal Atur Materi, unlock nilai, dan sinkronisasi tabel materi.
- [ ] Regression link pendaftaran di cover: tampilan buka/tutup dan salin tautan.
- [ ] Regression inline editor kegiatan/materi/nilai/administrasi.
- [ ] Regression layout Detail Pimpinan: tab Biodata, tabel Periode, tabel Keanggotaan, selection/pindah periode.
- [ ] Regression logo Pimpinan di hero: box putih 1:1, logo contained/tidak overflow, proporsi dan kontras aman.
- [ ] Cek ulang dark mode, axe, console, dan Vite overlay.
- [ ] Cek build production saat diizinkan.

### Fase 18 — Refactor pimpinan/periode (sebagian selesai; QA tersisa)

Status: **sebagian selesai** — item yang sudah terimplementasi dicentang; sisa item tetap unchecked sebagai antrean.

**A. Model & data**
- [x] Pastikan `pimpinan` tidak lagi mengekspos `ketua`, `sekretaris`, `members`, `sk`, atau `periode`; semua tampilan memakai helper derivasi.
- [x] Backfill periode: setiap pimpinan punya minimal satu periode; pimpinan tanpa data periode tidak menampilkan hero kosong.
- [x] Backfill Ketua/Sekretaris historis menjadi jabatan eksternal (`anggotaId: null`), tidak dihitung sebagai anggota, dan tidak dapat diedit.
- [x] SK lama pindah ke `skNomor`/`skTanggal`; periode baru memakai metadata kosong/`—`.
- [x] Cascade: hapus pimpinan menghapus periode + jabatan; hapus anggota menghapus jabatan internal.
- [x] Tidak ada duplikasi periode/jabatan saat HMR atau reload.

**B. List pimpinan**
- [x] Kolom Ketua, Periode, dan Pengurus konsisten dengan detail untuk semua baris.
- [x] Pengurus dihitung dari jabatan periode aktif, bukan field statis.
- [x] Filter/pencarian memakai Ketua hasil derivasi; CSV export memakai nilai yang sama.
- [x] Baris tanpa Ketua/Sekretaris menampilkan `—` tanpa error.

**C. Detail — Biodata**
- [x] Tidak ada section/field Pengurus Harian.
- [ ] Website, email, telepon, Instagram, Facebook, YouTube, dan TikTok tampil, tersimpan, dan bertahan setelah reload.
- [x] Validasi website/email menolak format salah dan menampilkan pesan.
- ~~Alamat dan pimpinan induk (SearchSelect) tetap berfungsi; simpan inline mempertahankan identitas.~~ **Superseded** — identitas struktural (alamat, pimpinan induk) read-only di detail, sesuai kontrak Tahap 2.
- [ ] Layout dua kolom, dark mode, mobile 390 tanpa overflow.

**D. Detail — Periode**
- [x] Tabel menampilkan Ketua/Sekretaris dari jabatan periode tersebut, bukan dari pimpinan.
- [x] Jumlah pengurus per periode = jumlah jabatan periode; berubah saat attach/detach.
- [ ] Tambah/ubah/hapus periode; SK nomor/tanggal/berkas tersimpan dan tampil.
- [x] Status Aktif memindahkan status periode lain; periode aktif menentukan hero dan statistik.
- [x] Hapus periode ditolak selama masih ada jabatan, termasuk pengurus eksternal.
- [ ] Periode pertama hasil create pimpinan tampil dan dapat diedit.

**E. Detail — Keanggotaan**
- [x] Pengurus eksternal read-only: tanpa checkbox, tanpa edit, tanpa pindah periode, dengan label jelas.
- [x] Attach pengurus internal menambah hitungan; detach mengurangi; pindah periode memindahkan baris.
- [x] Validasi satu Ketua dan satu Sekretaris per periode; duplikat menampilkan error yang menyebut pengisi lama.
- [x] Edit keanggotaan tidak dapat mengubah pengurus eksternal.
- [x] Selection massal hanya mencakup baris internal.

**F. Create pimpinan**
- ~~Form create memuat kontak & media sosial.~~ **Superseded** — kontak dan media sosial adalah kanal sekretariat/resmi yang dikelola terpisah dari profil pimpinan, sesuai kontrak Tahap 2.
- ~~Setelah simpan, periode pertama otomatis dibuat (`Dijadwalkan`, rentang tahun berjalan) dan detail dapat dibuka.~~ **Superseded** — periode dibuat eksplisit setelah pimpinan ada (lihat `data/relations.js`); create pimpinan sengaja tidak membuat periode.
- [x] Modal tertutup, toast muncul, dan list menampilkan baris baru.
- [x] Tidak ada tombol/modal “Ubah data” lama di list.

**G. Regression & non-fungsional**
- [ ] Semua route utama 200: dashboard, pimpinan, detail pimpinan IPNU & IPPNU, anggota, kaderisasi, impersonate, sinkronisasi, KTA, statistik.
- [x] SearchPalette dan Impersonate tidak memakai field legacy.
- [ ] Tidak ada Vite overlay/console error saat QA dijalankan.
- [ ] Dark/light, desktop 1440, tablet, mobile 390; tabel periode boleh scroll horizontal terkontrol tanpa memotong aksi.
- [ ] Regression trigger SearchSelect/DateRangePicker: ikon kanan (chevron/calendar) dan tombol hapus (x) tidak tumpang tindih; teks tidak bertabrakan saat kosong maupun terisi.
- [ ] DateRangePicker mobile: panel dan footer (Bersihkan/Batal/Terapkan) tetap berada di dalam viewport.
- [ ] `php artisan test` dan build production dijalankan hanya saat diizinkan.
- [ ] Bila infra tersedia, tambah unit test helper: `periodeAktif`, `ketuaPeriode`, `sekretarisPeriode`, `jumlahPengurusPeriode`, `ketuaPimpinan`, `jumlahPengurusPimpinan`.

### Fase 19 — Editor surat (Word-like)

- [x] Komponen `SuratEditor.vue`: kanvas kertas A4/F4/Letter/Legal, orientasi tegak/mendatar, margin preset/kustom, garis margin, dan zoom fit/manual.
- [x] Ruler horizontal dengan tick cm, penanda margin, dan handle drag untuk margin kiri/kanan dengan snap 0,1 cm; tahan Ctrl/⌘ saat menggeser untuk mematikan snap; klik ruler untuk menambah tab stop, penanda tab dapat digeser dengan garis bantu titik-titik vertikal, dan tombol Tab di dokumen melompat ke penanda tab berikutnya (Tab di tabel pindah sel).
- [x] Toolbar: undo/redo, font per teks terpilih, gaya paragraf, ukuran teks, spasi baris per paragraf, tebal/miring/garis bawah/coret, warna teks/sorot, perataan, daftar, indentasi, tautan, garis pemisah, page break, tanggal, dan hapus format.
- [x] Page break: tombol toolbar dan pintasan Ctrl/⌘+Enter menyisipkan penanda halaman baru; penanda terlihat di kanvas dan memaksa halaman baru saat cetak.
- [x] Header dan footer halaman: klik dua kali area header/footer atau tombol Edit header/footer untuk masuk mode edit; tidak ada selector perataan khusus header/footer—default mengikuti body (kiri) dan perataan memakai toolbar per paragraf. Header/footer kosong dibuat lewat klik dua kali area margin; toolbar format, tabel, gambar, dan tautan berlaku untuk header/footer; perataan teks di dalam sel tabel memakai jalur sel aktif yang sama dengan body; header, body, dan footer memakai alur flex tanpa gap tambahan di dalam margin kertas yang tetap mengikuti pengaturan; header/footer kosong tidak mengambil ruang sehingga body memenuhi batas margin; isi disimpan sebagai HTML, dan teks diulang pada setiap halaman saat dicetak serta disertakan pada ekspor HTML.
- [x] Pintasan keyboard editor: Ctrl/⌘+B/I/U, Ctrl/⌘+K tautan, Ctrl/⌘+Shift+X coret, Ctrl/⌘+Shift+7/8 daftar bernomor/butir, Ctrl/⌘+Shift+L/E/R/J perataan, Ctrl/⌘+\ hapus format, Ctrl/⌘+Z undo, Ctrl/⌘+Shift+Z atau Ctrl/⌘+Y redo, Ctrl/⌘+S simpan.
- [x] Spasi baris dan jarak paragraf dapat diatur per paragraf lewat toolbar (Spasi: Default, 1,0, 1,15, 1,5, 1,75, 2,0; Jarak: Default, 0, 0,25, 0,5, 0,75, 1,0 em), termasuk paragraf di dalam sel tabel body maupun header/footer. Nilai per paragraf disimpan sebagai inline style di HTML; sel tanpa `<p>` dibungkus menjadi paragraf sehingga pengaturan tidak mengenai seluruh `td`. Pengaturan **Spasi baris default** dan **Jarak paragraf** di panel samping hanya berlaku untuk paragraf yang belum punya pengaturan khusus.
- [x] Jarak paragraf default (tanpa pengaturan khusus) dapat diatur terpisah lewat panel samping (Tanpa jarak, 0,25em, 0,5em, 0,75em), memakai variabel CSS yang sama untuk tampilan kanvas dan cetak; nilai per paragraf lewat toolbar menimpa default tersebut.
- [x] Riwayat terpadu: snapshot HTML + setelan kertas/margin/ruler/tab stop, mencakup ketikan, format toolbar, sisip/hapus/resize/geser gambar, sisip/tambah/hapus tabel, margin ruler, tab stop, dan pengaturan halaman; tombol undo/redo serta Ctrl/⌘+Z, Ctrl/⌘+Shift+Z, Ctrl/⌘+Y.
- [x] Gambar: unggah gambar lokal, teks alternatif, ukuran asli, resize bebas lewat 8 handle (sudut menjaga rasio; sisi vertikal/horizontal bebas), serta mode wrap dalam teks/kiri/kanan/blok tengah/di belakang/di depan; gambar flow (dalam teks/kiri/kanan/blok tengah) dipindahkan dengan menentukan titik anchor teks—saat drag muncul garis caret, lalu gambar disisipkan di antara karakter/paragraf pada titik itu (bukan offset bebas). Mode di belakang/di depan tetap memakai posisi absolut. Gambar "di belakang teks" berada di bawah teks dan tabel, "di depan teks" di atas keduanya, konsisten di kanvas, cetak, dan ekspor HTML. Gambar terpilih dapat disalin/dipotong lewat Ctrl/Cmd+C, Ctrl/Cmd+X, menu klik kanan, atau tombol sidebar; clipboard berisi PNG + HTML gambar, dan Ctrl/Cmd+V dapat menempelkan gambar dari clipboard (HTML atau file gambar).
- [x] Halaman tulis surat memakai layout penuh tanpa sidebar/header aplikasi; tombol Kembali dan Simpan Draf ditempatkan di header editor.
- [x] Card editor mengisi tinggi layar; toolbar kontekstual (gambar/tabel/hint) dipindah ke atas Pengaturan Kertas di sidebar, dengan kontrol membungkus mengikuti lebar sidebar.
- [x] Gambar di belakang teks tetap dapat dipilih lewat **Alt+klik** (siklus bila beberapa gambar bertumpuk) dan item **Pilih gambar di belakang** pada menu klik kanan.
- [x] Font dokumen: Times New Roman, Arial, Georgia, Courier New, Plus Jakarta Sans, Averta, Trajan Pro, dan Arial Narrow dengan fallback sistem.
- [x] Color picker reusable dengan preset cepat, input hex, pemilih warna native, dan opsi **Transparan**; dipakai untuk warna teks, sorot teks, border tabel, dan isi sel.
- [x] Tabel: sisipkan tabel dengan jumlah baris/kolom dan header; toolbar kontekstual untuk menambah/menghapus baris, kolom, dan tabel; gabung sel dari blok seleksi; drag batas kolom/baris untuk resize; tinggi baris dapat dikembalikan ke otomatis lewat tombol **Tinggi otomatis** atau double-click handle baris; atur gaya, ketebalan, warna, dan sisi border (atas/kanan/bawah/kiri); atur padding sel dan spasi baris default sel (pengaturan spasi baris/jarak paragraf per paragraf lewat toolbar tetap menang); rata teks kiri/tengah/kanan diterapkan per paragraf di dalam sel (bukan `text-align` seluruh `td`)—toolbar mengikuti paragraf yang dipilih, scope Sel mengikuti paragraf aktif, scope Tabel meratakan semua paragraf di semua sel; vertical align atas/tengah/bawah per sel; cakupan pengaturan Sel atau Tabel, termasuk menerapkan format ke semua sel yang sedang diblok/dipilih; isi warna sel atau semua sel; klik kanan handle untuk hapus/warnai kolom atau baris.
- [x] Seleksi beberapa sel tabel: drag antar sel atau Shift+klik, dengan penanda biru, jumlah sel terpilih, dan format diterapkan ke seluruh sel tersebut.
- [x] Menu klik kanan pada handle gambar (ukuran asli, wrap depan/belakang, hapus) dan handle ruler (reset margin normal/sempit).
- [x] Menu klik kanan area kertas menyesuaikan konteks: teks (potong/salin/tempel/format/tautan), sel tabel (hapus baris/kolom, warnai sel/tabel), gambar, atau area kosong (sisip gambar/tabel/garis).
- [x] Statistik kata/karakter/perkiraan halaman, placeholder, paste teks biasa, dan Ctrl/⌘+S untuk memicu simpan.
- [x] Cetak dan ekspor HTML memakai ukuran kertas + margin yang sama dengan kanvas; header/footer cetak memakai lebar area konten (`left: 0; right: 0`) supaya tidak terindentasi dua kali, dan tabel di header/footer memakai font, line-height, padding, warna, border, dan whitespace yang sama dengan tabel body saat dicetak.
- [x] Halaman `/dashboard/persuratan/tulis`, tombol **Tulis Surat** di Persuratan, dan draf localStorage (HTML, judul, setelan kertas).
- [x] Ketikan tidak lagi terpecah menjadi paragraf baru per karakter saat caret berada di akar `contenteditable` (misalnya setelah klik area kosong): pembungkusan teks ke `<p>` memindahkan caret ke dalam paragraf hasil pembungkusan, bukan meninggalkannya di akar.
- [ ] QA queue: semua perintah toolbar, pintasan keyboard editor, menu klik kanan area kertas dan handle tabel/gambar/ruler, spasi baris per paragraf (satu paragraf, beberapa paragraf, daftar, sel tabel, konten yang diketik langsung tanpa blok, reset ke default), jarak paragraf, undo/redo seluruh aksi editor (teks, format, gambar, tabel, ruler, margin, tab stop, pengaturan halaman), kombinasi heading/list, ruler drag, tab stop + Tab di teks/tabel, persistensi kertas + margin + ruler + tab stop setelah reload, panel gambar/tabel tidak tertutup kanvas, unggah gambar dan semua mode wrap, resize gambar bebas dari 8 handle, edit/hapus gambar, resize kolom/baris tabel, border dan warna tabel, sisip/tambah/hapus tabel, jendela cetak, ekspor HTML, toolbar scroll di mobile, panel pengaturan mobile, dan keyboard/focus.

### Fase 20 — Audit & QA Editor Surat (queue)

Status: **queue** — temuan di bawah berasal dari pembacaan statis `resources/js/Components/SuratEditor.vue`; belum ada QA/build yang dijalankan.

**A. Integritas sisip elemen**
- [ ] Sisip gambar di tengah dokumen yang sudah punya gambar: gambar baru—bukan gambar terakhir—yang terpilih dan di-resize.
- [ ] Sisip tabel di tengah dokumen yang sudah punya tabel: tabel baru—bukan tabel terakhir—yang menerima fokus dan pembersihan paragraf.
- [ ] Paste gambar di tengah dokumen tidak mengubah ukuran/selection gambar lama.

**B. Header/footer**
- [ ] Single click pada body, margin, atau hit area saat band aktif tidak keluar dari mode header/footer dan tidak memindahkan fokus/edit ke body.
- [ ] Klik dua kali area dokumen di luar band aktif keluar dari mode header/footer; klik dua kali teks di band aktif tetap memilih kata.
- [ ] Klik dua kali band header/footer lain berpindah mode, bukan keluar tanpa sengaja.
- [ ] Escape dan tombol **Selesai** tetap menjadi jalur keluar alternatif.
- [ ] Resize gambar di header/footer memakai koordinat area header/footer, bukan body.
- [ ] Handle resize tabel di header/footer tampil dan bekerja pada posisi yang benar.
- [ ] Cut/paste teks dan gambar di header/footer tidak berpindah ke body.
- [ ] Placeholder header/footer dan tinggi band konsisten saat kosong, hanya `<br>`, atau berisi gambar/tabel.

**C. Perilaku editor**
- [ ] Enter pada paragraf kosong di sel tabel menyisipkan paragraf baru **di bawah** dan memindahkan caret ke paragraf baru; tinggi cell/row ikut bertambah tanpa perlu mengetik.
- [ ] Urutan a → Enter → b → Enter → c → Enter → d → Enter di sel header/footer menampilkan caret setinggi baris (bukan 0) di dalam cell dan tinggi baris bertambah konsisten.
- [ ] Caret/pointer tidak berada di luar garis margin kiri/atas/kanan/bawah pada body/header/footer, termasuk dokumen kosong, paragraf pertama, dan zoom berbeda.
- [ ] Inset 1px pada area editable tidak membuat tabel/print/ekspor bergeser dari margin kertas secara berarti.
- [ ] Tombol **Bersihkan** menampilkan konfirmasi; Batal tidak mengubah dokumen.
- [ ] Konfirmasi Bersihkan mengosongkan body, header, footer, dan judul, mempertahankan pengaturan kertas, serta dapat di-undo.
- [ ] Setelah Bersihkan, placeholder, hit area header/footer, statistik, dan riwayat kembali pada kondisi awal.
- [ ] Ctrl/⌘+A di dalam sel tabel hanya memilih isi sel aktif, bukan seluruh dokumen/editor; berlaku juga di header/footer dan tabel bersarang.
- [ ] Enter di sel tabel body/header/footer membuat `<p>` baru; Shift+Enter tetap menghasilkan `<br>` (soft break).
- [ ] Enter di sel dengan selection teks, di awal/akhir paragraf, atau di sel kosong tidak menghilangkan konten dan caret berpindah ke paragraf baru.
- [ ] Setiap paragraf hasil Enter di sel tabel dapat memiliki line-height sendiri tanpa mengubah paragraf lain di sel yang sama.
- [ ] Tab dengan teks terpilih tidak menghapus teks; Tab hanya menyisipkan tab stop saat caret collapsed.
- [ ] Placeholder tidak muncul di atas dokumen yang hanya berisi gambar/tabel/hr.
- [ ] Klik di luar panel tautan/gambar/tabel menutup panel; Escape menutup semua popover.
- [ ] Pointercancel dan unmount saat drag margin/tab/gambar/tabel tidak meninggalkan listener atau state menggantung.
- [ ] `measureCaretRect` tidak menggeser caret atau memecah text node saat menghitung posisi.
- [ ] Dokumen hanya `<hr>` atau tabel kosong tidak diganti `<p><br></p>` saat mount.

**D. Riwayat, persistensi, keamanan**
- [ ] Undo/redo tidak menambah snapshot baru akibat watcher `setup` saat `applySnapshot`.
- [ ] Riwayat 40 snapshot dengan gambar base64 tidak menyebabkan lag/memory leak.
- [ ] Draf localStorage menangani kuota terlampaui dan data korup tanpa kehilangan data diam-diam.
- [ ] Cetak/ekspor HTML membersihkan class selection dan menyaring HTML berbahaya dari `modelValue`, `paper.header`, dan `paper.footer`.
- [ ] `applyPaper` memvalidasi font, lineHeight, paragraphSpacing, dan margin maksimum dari draf tersimpan.

**E. Keselarasan fitur & aksesibilitas**
- [ ] Menu **Spacing** menggabungkan spasi baris dan aksi tambah/hapus jarak sebelum/sesudah paragraf; tidak ada kontrol Jarak terpisah di toolbar.
- [ ] Aksi jarak memakai langkah 0,25 em, tidak turun di bawah 0, dan hanya mengubah paragraf yang dipilih.
- [ ] Paragraf dengan line-height > normal menempel di atas, sisa leading berada di bawah, konsisten di body/header/footer/sel tabel/cetak.
- [ ] Teks dengan ascender atau aksen tidak terpotong oleh `text-box-trim`/`text-box-edge`.
- [ ] Browser tanpa dukungan `text-box-trim` tetap menampilkan line-height normal (fallback aman).
- [ ] Ada kontrol **Spasi baris default** di panel samping, atau plan/UI diselaraskan karena kontrol tersebut belum ada.
- [ ] Spasi baris per paragraf di sel tabel header/footer hanya mengubah paragraf yang dipilih, bukan seluruh sel/tabel.
- [ ] Label toolbar **Spasi baris** vs **Jarak paragraf** jelas dan tidak tertukar dengan **Spasi baris sel** di panel tabel.
- [ ] Spasi baris sel tetap menjadi default dan hanya berlaku untuk paragraf yang belum punya spasi baris individu.
- [ ] Toolbar memakai `aria-pressed` untuk tombol format; context menu dapat difokuskan dan dinavigasi keyboard.
- [ ] Perhitungan halaman akurat pada zoom, header/footer, dan page break, atau label tetap “perkiraan”.
- [ ] Cetak menunggu gambar selesai dimuat; popup yang diblokir memberi umpan balik.

**F. Page break & multi page**
- [ ] Tombol **Halaman baru** dan Ctrl/⌘+Enter menyisipkan page break; jumlah halaman, marker antarmuka, dan page break cetak bertambah.
- [ ] Page break mengisi sisa halaman, konten setelahnya mulai di area halaman baru, dan caret langsung berada di halaman baru.
- [ ] Setiap halaman memiliki tinggi kertas penuh dan tampil sebagai lembar kertas visual terpisah dengan gap; halaman baru tidak terpotong setelah konten.
- [ ] Tulisan yang melewati batas bawah konten otomatis dipindah ke halaman berikutnya; tidak ada teks yang menembus margin/gap halaman.
- [ ] Auto page break mempertahankan caret/ketikan, tidak membuat break berulang tanpa akhir, dan tidak memecah blok yang lebih tinggi dari satu halaman.
- [ ] Paragraf panjang tanpa Enter dipecah otomatis ke halaman berikutnya tanpa teks menembus gap.
- [ ] Jumlah halaman dihitung dari posisi konten aktual, bukan tinggi kertas kosong; tidak muncul halaman ekstra.
- [ ] Status dan tombol navigasi halaman mengikuti posisi viewport saat halaman baru ditampilkan.
- [ ] Gap antarhalaman bersih tanpa label “Halaman baru” atau marker teks; halaman tampil sebagai lembar kertas terpisah dan tidak ikut tercetak/ekspor HTML.
- [ ] Navigasi halaman sebelumnya/berikutnya menggulir ke halaman yang benar; nomor halaman mengikuti posisi scroll.
- [ ] Paragraf kosong setelah page break memakai caret normal dan tidak membuat tinggi halaman melompat.
- [ ] Tambah/hapus halaman, undo/redo, dan cetak multi-halaman konsisten.

### Fase 21 — Editor Surat Baru (standalone rewrite)

Implementasi: `/dashboard/persuratan/tulis-baru` menggunakan `SuratEditorV2.vue` + `SuratEditorPageSheet.vue`. Editor lama `/dashboard/persuratan/tulis` tidak dihapus atau diubah.

- [x] Route dan link **Editor Surat Baru** dari daftar Persuratan.
- [x] Halaman baru terpisah dengan layout kertas A4/F4/Letter/Legal, orientasi, margin, ruler, tab stop, zoom, lembar multi-halaman terpisah.
- [x] Toolbar format teks, warna/sorot, daftar, alignment, indentasi, tautan, tanggal, garis, dan spacing sebelum/sesudah paragraf.
- [x] Header/footer dipakai bersama pada semua lembar; masuk lewat double-click di atas garis margin atas atau di bawah garis margin bawah. Keluar lewat double-click di luar band/Escape/Selesai. Band kosong (termasuk sisa `<br>` atau spasi) tidak mengambil ruang body. Uji Chromium memverifikasi kedua area klik, tinggi body kembali normal, dan klik tunggal di body tidak menutup mode edit.
- [x] Gambar lokal/clipboard dengan alt text, wrap kiri/kanan/tengah/inline/depan/belakang, resize lebar, copy/cut/paste, dan hapus.
- [x] Tabel dengan header opsional, tambah/hapus row/column, merge cell lewat Shift+klik, border/fill per sisi, padding, vertical-align, dan cakupan cell/tabel.
- [x] Page break manual, auto pagination untuk blok/paragraph overflow, navigator halaman, undo/redo, print/export HTML, dan clear dengan konfirmasi.
- [x] Draf localStorage memakai key terpisah; tidak membaca/menimpa draf editor lama.
- [x] Kontrol lanjutan: drag rentang sel, resize baris/kolom, drag gambar ke anchor teks, delapan handle resize gambar, dan menu konteks teks/sel/gambar/dokumen/ruler. Ruler menampilkan garis bantu saat drag dan Ctrl/⌘ melewati snap 0,1 cm.
- [x] QA Chromium via Vite aktif (tanpa build): 40 cek parity, 15 cek alur, 19 cek editor dasar, dan 7 cek ruler/tabel header lulus. Cakupan termasuk drag rentang sel setelah Ctrl+A, resize baris/kolom, satu handle resize gambar, page break manual, paragraf panjang tanpa menyeberangi celah lembar, draf terpisah dan reload, serta tidak ada overflow horizontal tingkat halaman pada 390/768/1024/1440 px. Uji terpisah juga mengonfirmasi drag gambar ke paragraf tujuan, undo/redo, dan token tema gelap. Tidak ditemukan error console/page.
- [x] Regresi tabel header (2 kolom, 1 baris): `a → Enter → b → Enter → c → Enter → d → Enter` mempertahankan caret di sel dan menambah tinggi baris; teks tetap utuh setelah lanjut mengetik, simpan, dan reload.
- [x] Regresi fidelitas cetak Chromium: editor, cetak, dan ekspor berbagi CSS dokumen. Geometri enam mode wrap, baris teks, kop, dan footer cocok antara editor dan pratinjau dengan media print. Paragraf limpahan terbagi tanpa kehilangan teks; PDF uji menghasilkan 3 halaman, sama dengan editor.
- [x] Halaman kosong tanpa placeholder isi, garis bantu margin lebih kontras, dan aksi **Kosongkan halaman** di navigasi. Sesuai revisi, aksi ini mereset seluruh dokumen, format, dan pengaturan serta menghapus hanya draf editor baru. Chromium memverifikasi batal, pengaturan bawaan, draf lama tetap utuh, dan draf baru tidak kembali setelah reload.
- [x] Drag gambar sejajar menampilkan garis di titik sisip tanpa mengubah isi sebelum drop. Chromium memverifikasi posisi di antara karakter, drop pada titik yang ditandai, serta batal dengan Escape atau drop di luar body.
- [x] Penempatan gambar bergaya Word: sejajar, persegi (kiri/kanan), atas/bawah, depan, dan belakang. Opsi Rapat/Tembus dihapus; draf yang memakainya menjadi Persegi dengan sisi dan ukuran yang sama. Gambar sejajar bertumpu di bagian atas baris dan memanjang ke bawah. Bagian yang melewati tepi kertas dipotong tanpa mengubah ukuran sumber. QA Chromium memverifikasi migrasi, perataan, clipping editor/cetak, dan drag gambar ke margin.
- [x] Paste multiline dengan Ctrl+A masih aktif di satu lembar kini memakai jalur paragraf yang sama, bukan fallback browser. Chromium: ketik `a → Enter` 13 kali, Ctrl+A/C, lalu Ctrl+V 40 kali tanpa melepas seleksi pertama; 520 baris teks, satu paragraf akhir kosong, gaya paragraf konsisten, dan tidak ada overflow.
- [x] Paste teks multiline di paragraf body membentuk blok nyata sebelum pagination, tanpa bergantung pada markup baris buatan browser. Chromium memverifikasi Ctrl+A → cut pada 85 baris, lalu 12 paste berturut-turut maupun dalam satu burst: 1.020 baris pada 30 halaman tanpa overflow atau kehilangan teks. Gejala intermiten tidak muncul di fixture sebelum perubahan.
- [x] Regresi Ctrl+A → cut → paste: halaman otomatis yang seluruh isinya dipotong dibuang sebelum reflow dan caret kembali ke paragraf kosong. Uji Chromium mengetik `a → Enter` 85 kali, cut, lalu langsung paste: tiga lembar terisi 35/35/15 baris `a`, tanpa baris kosong tambahan atau overflow.
- [x] Paste di akhir lembar pertama: paginator mengukur baris yang melewati kotak paragraf dan meneruskan paragraf besar ke lembar berikutnya jika tidak ada satu baris pun yang muat. Chromium: salin multipage, tempel dua kali di akhir lembar pertama, serta kasus paragraf setinggi 925 px; isi dan urutan utuh, tanpa overflow teks.
- [x] Copy/paste lintas lembar: Ctrl+End menuju akhir dokumen, panah kanan menutup blok lintas lembar di ujung seleksi, dan paste memakai posisi kursor aktual. Chromium memverifikasi tempel ulang seluruh isi multipage di akhir serta paste untuk mengganti seleksi, tanpa kehilangan teks atau overflow.
- [x] Paste berulang tidak tertahan oleh blok nonteks yang lebih tinggi dari area isi; objek tetap dipotong di lembar asal, paragraf berikutnya dapat mengalir. Chromium memverifikasi 33 kali paste teks, 22 kali paste setelah gambar besar, isi utuh, dan caret mengikuti lembar terakhir.
- [x] Copy/paste isi surat menyimpan satu pemisah per paragraf dan mempertahankan baris kosong yang sengaja dibuat. Chromium memverifikasi `a → Enter` tiga kali, Ctrl+A/C/V di akhir, tanpa spasi tambahan.
- [x] Delete di ujung halaman melintasi batas otomatis: hapus karakter berikutnya jika masih satu paragraf, gabungkan jika bertemu pemisah paragraf. Pada page break manual, Delete menghapus pemisah tanpa menghapus huruf. Reflow mengisi ruang kembali; Chromium memverifikasi penghapusan karakter, undo, dan penghapusan page break manual.
- [x] Drag batas kolom berhenti sebelum mempersempit sel melebihi ukuran gambar dalam alur. Chromium memverifikasi kolom menyusut 299 → 188 px sementara gambar tetap 160 × 90 px, termasuk pratinjau cetak.
- [x] Resize kolom dengan drag membaca kisi seluruh tabel (termasuk sel gabungan), mengenali kedua sisi batas internal, dan mengubah lebar tabel bila menarik tepi luar kanan. Chromium mengukur pergeseran 45 px pada batas internal dan penyusutan 40 px di tepi luar, serta Escape dan Undo.
- [x] Sisip tabel: jumlah baris sudah termasuk header dan hanya menambahkan satu tempat mengetik jika tabel berada di akhir. Backspace tepat setelah tabel memindahkan caret ke sel terakhir tanpa menghapus tabel. Chromium memverifikasi jumlah baris, paragraf akhir, dan Backspace biasa.
- [x] Tab stop kiri: klik ruler untuk menambah, tarik mendatar untuk geser, tarik keluar untuk hapus (atau klik kanan/Delete). Tab di body memakai posisi nyata pada baris; tab yang sudah ada menyesuaikan saat stop dipindah/dihapus. Tekan-tahan di area kosong menampilkan penanda sementara; lepas untuk menyimpan di posisi akhir. Chromium memverifikasi dua target, buat sambil drag, pergeseran, dan penghapusan lewat drag.
- [x] Enter dan Shift+Enter membuat paragraf baru, tanpa `<br>` sebagai pemisah; dalam daftar tetap membuat item baru. Chromium memverifikasi body, header/footer, tabel, paste berulang, dan pagination.
- [x] Shortcut editor Ctrl/⌘ untuk simpan, cetak, undo/redo, format, alignment, tautan, dan spasi; Ctrl+R tidak memicu reload. Chromium memverifikasi S/P/Z/Shift+Z, B/I/U, L/E/R/J, K, dan 2.
- [x] Jarak paragraf global dihapus; paragraf normal mulai dari nol. Panel Spacing paragraf menyatukan preset dan Tambah/Hapus sebelum/sesudah untuk pilihan saja. Chromium memverifikasi paragraf lain tidak berubah dan geometri cetak konsisten.
- [x] Satu menu Spasi baris di samping Ukuran teks, tanpa menu default atau duplikat. Seleksi disimpan sebelum dropdown mengambil fokus. Chromium memverifikasi paragraf terpilih, batas seleksi, seleksi lintas halaman, dan shortcut spasi.
- [x] Toolbar font mengubah teks terpilih tanpa menimpa font default. Gaya, spasi baris, dan preset jarak sebelum/sesudah berlaku pada paragraf terpilih. Chromium memverifikasi font parsial, gaya satu paragraf, serta spasi dan jarak lintas lembar.
- [x] Ctrl/⌘+A dan blok teks dengan drag memilih body lintas lembar tanpa header/footer. Di tabel, Ctrl/⌘+A pertama memilih isi sel dan kedua memilih dokumen. Chromium memverifikasi seleksi lintas lembar, salin, tebal, hapus, undo penghapusan, dan mengganti isi dengan ketikan. Beberapa perintah struktural masih dibatasi ke satu halaman.
- [x] Scroll area kerja mengikuti caret saat baris/halaman baru atau perpindahan akibat reflow, menyisakan area pandang di bawahnya (hingga 160 px) tanpa memengaruhi tata letak cetak. Uji Chromium: Enter memberi jarak sekitar 158 px dari kondisi awal 30 px; page break dan limpahan otomatis juga menyisakan ruang, dan ketikan berikutnya masuk ke halaman 2.
- [x] Respons pagination: debounce tetap 180–220 ms diganti antrean per frame, ditahan saat komposisi IME. Lompat halaman memakai posisi lembar aktual; scroll mengikuti caret dan navigasi dengan animasi singkat (maksimum 190 ms), termasuk saat reduced motion aktif (sesuai permintaan, khusus scroll editor). Fixture Chromium 430 kata: limpahan mulai kembali sekitar 21 ms setelah perubahan spasi; regresi reflow, page break manual, navigasi, dan cetak lulus.
- [x] Pagination dua arah: tarik kembali blok/baris yang muat saat area isi membesar, sambung kembali potongan paragraf otomatis yang format bloknya sama, dan hapus halaman otomatis kosong. Page break manual baru disimpan di draf/riwayat dan tidak dilintasi reflow. Draf sebelum perubahan ini tidak punya metadata page break manual, jadi batas lama diperlakukan sebagai otomatis. Chromium memverifikasi pengurangan spasi dan margin, isi/format utuh, serta page break manual bertahan setelah reload.
- [x] Gambar depan/belakang teks dapat digeser melewati batas body. Chromium memverifikasi drag ke margin, koordinat tetap setelah draf dimuat ulang, dan posisi konsisten di pratinjau cetak. Cetak tetap memotong di tepi fisik kertas.
- [ ] QA lanjutan: uji ketujuh arah resize gambar lainnya, objek di footer, pointer cancel dan undo/redo per operasi, caret saat split/move, shortcut clipboard end-to-end, touch/mobile inspector, serta audit keyboard/fokus/aksesibilitas dan lintas browser. Printer fisik dan konfigurasi scaling driver belum diuji.
- [ ] Batas parity: beberapa perintah format masih memakai `document.execCommand`; blok nonteks yang lebih tinggi dari area isi belum bisa dipecah otomatis.

### Fase 22 — Fondasi dokumen bersama dan izin (usulan)

- [ ] Laravel menyimpan dokumen bersama, pemilik, dan keanggotaan per dokumen: Pemilik, Editor, Pembaca. Tautan membuka dokumen tetapi bukan pengganti izin. Pemilik dapat mencabut akses.
- [ ] Buat jalur eksperimen terpisah di balik feature flag. Editor dan draf lokal tetap berjalan; pengguna dapat membuat salinan bersama dari draf tanpa menghapus sumber.
- [ ] Gerbang: dua akun dapat membuka dokumen sesuai peran; akun tanpa izin ditolak dan draf lama tetap utuh.

### Fase 23 — Model dokumen dan pagination (usulan)

- [ ] Prototipe editor Vue berbasis model terstruktur dengan identitas blok stabil. Paragraf dan pemisah halaman manual adalah isi; halaman otomatis dihitung dari margin, font, dan ukuran kertas, tidak disimpan sebagai potongan HTML yang disinkronkan.
- [ ] Petakan posisi kursor/seleksi ke dokumen logis, termasuk saat satu paragraf melintasi dua lembar. Uji impor teks dan format dasar; laporkan fitur yang belum bisa diimpor, jangan membuangnya diam-diam.
- [ ] Gerbang: perubahan tata letak tidak mengubah urutan atau isi dokumen dan kursor tetap menunjuk posisi yang benar.

### Fase 24 — Kolaborasi langsung untuk teks (usulan)

- [ ] Sinkronkan operasi teks dan format dasar dengan Yjs lewat WebSocket. Laravel menerbitkan akses sesi berumur pendek; layanan WebSocket memvalidasi akses dokumen dan menolak penulisan dari Pembaca, termasuk setelah pencabutan akses.
- [ ] Simpan pembaruan dan snapshot berkala. Pisahkan kursor/kehadiran dari isi permanen. Tangani reconnect dan undo perubahan sendiri; beri status tersimpan atau belum tersinkron.
- [ ] Gerbang: dua akun mengetik di paragraf yang sama, mengubah margin saat akun lain mengetik, putus-sambung lalu reload, dan melihat hasil akhir yang sama tanpa kehilangan atau menggandakan isi.

### Fase 25 — Paritas fitur surat dan uji konflik (usulan)

- [ ] Tambahkan header/footer, tab stop, tabel, gambar, serta cetak/ekspor secara bertahap; uji edit serentak pada fitur yang dibuka. Gambar disimpan sebagai aset terpisah; dokumen bersama menyimpan referensi dan penempatannya.
- [ ] Tentukan perilaku untuk konflik struktural, misalnya satu orang menghapus baris saat orang lain mengetik di dalamnya. Fitur yang belum aman tetap dinonaktifkan di mode bersama.
- [ ] Gerbang: migrasi yang didukung tidak kehilangan isi atau format; cetak/ekspor menggunakan versi dokumen yang konsisten.

### Fase 26 — Pilot terbatas dan peluncuran bertahap (usulan)

- [ ] Uji akses dicabut saat sesi aktif, jaringan lambat, perubahan serentak, dokumen panjang, pemulihan snapshot, dan rollback. Pantau kegagalan sinkronisasi serta latensi tanpa mencatat isi surat di log.
- [ ] Mulai dengan pengguna terbatas. Perluas hanya setelah gerbang sebelumnya lulus; pertahankan editor lokal sebagai jalur cadangan.

### Fase 27 — Penyempurnaan lintas modul (Desember 2026)

- [x] **Prefix ruang pengguna:** seluruh ruang pribadi memakai `/me`, ruang organisasi memakai `/sh3d0w`; `/dashboard` dan `/dashboard/pribadi` dialihkan/dihapus dari navigasi. Komponen pribadi, sidebar, header, splash, dan test route diselaraskan.
- [x] **Pimpinan — Periode CRUD:** `LeadershipTermController` + route `POST/PUT|PATCH/DELETE /sh3d0w/pimpinan/{unit}/periode`, aktivasi `POST …/aktifkan`, unduh Surat Pengesahan `GET /surat-pengesahan-pimpinan/{unit}/{term}`. Validasi rentang/irisan, urutan 1–3999, duplikat, guard hapus periode yang masih memiliki anggota, dan aktivasi satu periode aktif dengan penyesuaian status anggota lama menjadi `ALUMNI`. Form `MasaKhidmatFormModal` dan tab Periode memakai tampilan baca dulu, tombol tambah/edit/hapus/aktifkan, serta label Masa Khidmat/Masa Bakti.
- [x] **Pimpinan — Keanggotaan Attach/Detach:** `PimpinanMembershipController` + route `POST/DELETE /sh3d0w/pimpinan/{unit}/keanggotaan`. Modal Attach memakai dropdown periode, pencarian anggota, tree jabatan, status; validasi banom, level, aktif, duplikat, restore soft-delete, dan tombol Detach dengan konfirmasi. Tab Keanggotaan selalu difilter periode lewat query `?periode=`/`?period=`, default periode aktif, dan tidak pernah menampilkan seluruh anggota lintas periode.
- [x] **Kaderisasi — Kegiatan dan Peserta:** tab Kegiatan menjadi mode baca dengan tombol **Edit Kegiatan**; form edit dapat dibatalkan. Tambah Peserta memakai komponen AJAX `AjaxSearchSelect` ke endpoint `GET /sh3d0w/kaderisasi/{event}/peserta/search` (query kosong `items: []`, mencari nama/NIA, mengecualikan peserta terdaftar), serta restore enrollment soft-delete saat ditambahkan ulang.
- [x] **Kaderisasi — Materi wajib/tambahan:** migrasi `2026_12_24_000001_add_required_flag_to_training_materials.php` menambahkan `is_required` pada `training_materials` dan `training_material_assignments`. Materi wajib mengikuti jenis pengkaderan dan otomatis ditugaskan saat event dibuat; materi tambahan dipilih manual per event lewat modal, endpoint `POST/DELETE /sh3d0w/kaderisasi/{event}/materi/tambahan`, dan `PUT /materi` dengan `additional_material_ids`. Materi wajib tidak dapat dilepas dan materi bernilai tidak dapat dihapus. Katalog menampilkan sifat Wajib/Tambahan.
- [x] **Kaderisasi — Penyelenggara otomatis:** saat daftar penyelenggara masih kosong dan memilih pimpinan, `OrganizerUnits::withCounterpart()`/form otomatis menambahkan banom pasangan dengan alamat yang sama (mis. PC IPNU Trenggalek → PC IPPNU Trenggalek), hanya untuk penambahan pertama; hasilnya tetap dapat dilepas/diubah.
- [x] **Kebersihan UI:** helper text/hint/subtitle yang redundan dihapus di seluruh komponen dan halaman; dipertahankan error validasi, label field, status kosong, metadata, dan pesan konfirmasi penting.
- [x] **Tree compact:** tree Alamat dan Jenis Jabatan dirapatkan (padding baris, tombol, badge, indentasi, dan nested card dihapus) agar hemat ruang.
- [x] **Jenis Jabatan — Tree dan multi-level:** migrasi `2026_12_25_000001_add_hierarchy_and_levels_to_position_types.php` menambahkan `position_types.parent_id` dan `allowed_levels`. Manajemen Jenis Jabatan menjadi tree Banom → Kategori → Jabatan → sub-jabatan rekursif dengan tambah sub-jabatan, edit, hapus ber-guard anak, pilihan induk bebas siklus, dan tampilan compact. `JabatanTreePicker` serta payload opsi keanggotaan ikut mendukung hierarki.
- [x] **Jenis Jabatan — Batas level:** `allowed_levels` mendukung PP, PW, PC, PCI, PAC, PK, PR; kosong berarti semua level. Anak mewarisi batas induk (termasuk turunan dalam), boleh lebih sempit tetapi tidak boleh melebihi induk; perubahan induk memvalidasi kompatibilitas turunan. Validasi anggota mandiri dan Attach Pimpinan memakai `PositionType::allowsUnitLevel()`; data lama bertanda PR/PK atau tipe Anggota tetap fallback PK/PR. Tree dan form menampilkan level efektif/mengikuti induk.
- [x] **Database dan dokumentasi:** `DATABASE-DESIGN.md`, `DATABASE-SCHEMA.sql`, `DATABASE-SCHEMA.dbml`, DBML domain, `DATABASE-ERD.puml`, dan `AGENTS.md` diselaraskan dengan kolom/relasi baru: soft delete relasi anggota, `is_required` materi, hierarki dan `allowed_levels` jabatan.
- [x] **Verifikasi:** test fitur baru `PimpinanPeriodCrudTest`, `PimpinanMembershipAttachTest`, `KaderisasiManagementTest`, `JenisJabatanTreeTest`, `TextNormalizationTest`, dan penyesuaian test soft-delete; semua SFC Vue terkompilasi, `pint`, dan `git diff --check` bersih.

### Fase 28 — Surat Rekomendasi dan Pengesahan Kepengurusan (rencana)

- [ ] **Konfirmasi aturan sebelum implementasi:** validasi checklist resmi IPNU/IPPNU, kewenangan wilayah PAC dan PC, serta siapa yang boleh memeriksa dan menerbitkan di masing-masing tingkat. Jadikan `../edo_lawas/mail` acuan alur dan checklist historis, bukan sumber aturan yang otomatis berlaku.
- [ ] **Gabungkan daftar, pisahkan detail:** tanpa submenu baru, tampilkan permohonan dan surat hasil di **Surat Masuk/Surat Keluar**. Saat dikirim, permohonan tampil di Surat Keluar pemohon dan Surat Masuk tujuan; saat terbit, surat hasil menjadi baris baru di Surat Keluar penerbit dan Surat Masuk pemohon. Tambahkan filter jenis dokumen dan **Perlu Ditindaklanjuti**. Detail permohonan memuat periode, checklist, catatan, dan riwayat revisi; detail surat hasil memuat nomor, tanggal, PDF, dan tautan ke permohonan serta periode. Status permohonan mengikuti proses, bukan aksi **Ubah Status** arsip biasa.
- [ ] **Checklist yang dapat diatur admin:** di **Pengaturan Persuratan**, atur syarat menurut jenis pengajuan (rekomendasi atau pengesahan), tingkat pemohon, dan banom. Tiap syarat punya nama, wajib/opsional, dan sumber yang diizinkan: unggah berkas, tautkan surat EDO, atau keduanya. Simpan versi checklist saat pengajuan pertama dikirim agar perubahan konfigurasi tidak mengubah syarat pengajuan berjalan atau riwayatnya.
- [ ] **Mulai dari periode kepengurusan:** sediakan **Minta Rekomendasi** untuk PR/PK dan **Ajukan Pengesahan** untuk PAC/PR/PK di tab **Periode**. Gunakan pimpinan dan periode yang dipilih, serta tentukan PAC atau PC yang berwenang menurut wilayah dan banom yang sama, bukan pilihan bebas. Batasi satu pengajuan berjalan per jenis dan periode.
- [ ] **Tautkan rekomendasi berjenjang:** PR/PK meminta rekomendasi ke PAC, lalu menautkan **surat rekomendasi yang sudah terbit**, bukan surat permohonannya, ketika mengajukan pengesahan ke PC. Tawarkan surat yang cocok agar pemohon cukup memilih **Gunakan Surat Ini**. Validasi penerbit yang berwenang, pimpinan penerima, banom, dan periode. Jika syarat mengizinkan unggah PDF, tandai **Dokumen Luar EDO** untuk pemeriksaan manual.
- [ ] **Pemeriksaan dan revisi:** `Draf → Diajukan → Sedang Diproses → Terbit`. Pemeriksa dapat meminta perbaikan dengan catatan wajib; pemohon mengirim ulang pengajuan yang sama dengan versi lampiran baru tanpa menimpa versi terdahulu. **Ditolak** menutup pengajuan dengan alasan. Catat pelaku, waktu, dan catatan tiap tindakan. Batasi akses dan unduhan kepada pihak terkait serta admin yang berwenang; PC hanya mendapat akses ke bukti rekomendasi yang ditautkan, bukan seluruh arsip PAC atau pemohon.
- [ ] **Penerbitan tahap pertama:** catat nomor dan tanggal terbit, unggah PDF yang sudah ditandatangani, dan gunakan registrasi nomor serta arsip surat EDO. Untuk Surat Pengesahan, tautkan hasil final ke periode tanpa mengaktifkannya otomatis; pertahankan unggah langsung pada periode untuk dokumen lama/luar EDO. Tunda penomoran otomatis, pembuatan PDF, dan tanda tangan elektronik untuk alur ini.
- [ ] **Kriteria penerimaan:** uji alur PR/PK → PAC → PC dan PAC → PC, baris masuk/keluar kedua pihak, revisi tanpa kehilangan versi, checklist lama tetap berlaku setelah konfigurasi berubah, penolakan surat rekomendasi lintas penerbit/banom/periode, batas akses lampiran, dan penerbitan tanpa duplikasi surat atau aktivasi periode.

## Penyelarasan struktur edo-mono → edov3

Cakupan terpisah dari editor surat. Acuan kontrak: [pemetaan edo-mono](edo-mono-mapping.md#kontrak-biodata-anggota-tahap-01). Tidak menjalankan build, tes, atau QA pada tahap awal ini.

- [x] **Tahap 0 — Kontrak:** pisahkan input biodata, field turunan, ID referensi, nomor anggota, dan status proses. Banom profil diturunkan dari `L`/`P`; banom pada entitas pimpinan tetap miliknya sendiri.
- [x] **Tahap 1 — Biodata:** Tambah Anggota dan detail memakai satu form. Domisili dipilih bertingkat dan disimpan dengan ID desa/kelurahan; data contoh yang baru diketahui sampai kecamatan boleh dipertahankan tanpa menebak desa. NIA dibaca dari record terpisah dan boleh belum tersedia; PAC, status keanggotaan, dan jenjang tidak diedit dari biodata. Koreksi jenis kelamin dari biodata dibatasi jika telah ada keanggotaan atau nomor anggota.
- [x] **Tahap 2 — Pimpinan/periode/keanggotaan (frontend):** buat pimpinan dari ID wilayah/instansi dan satu atau dua banom, tanpa membuat periode secara otomatis. Informasi sekretariat/kanal resmi terpisah. Periode yang dilihat disimpan di `?period=`; aktivasi dan unggah Surat Pengesahan adalah aksi tersendiri. Keanggotaan memakai `roleId`, status pengajuan/persetujuan, dan pindah periode dengan validasi semua baris sebelum perubahan apa pun. PP/PCI lama tetap data contoh karena belum punya node wilayah lokal. Tidak ada build/QA pada tahap ini.
- [x] **Tahap 3 — Kaderisasi (frontend):** satu form buat/ubah; penyelenggara bisa beberapa pimpinan atau satu nama eksternal. Pendaftaran peserta memiliki status, klasifikasi, dan sertifikat sendiri; kuota terpisah per kategori. Katalog terpisah dari snapshot penugasan; nilai milik pendaftaran × penugasan. TOR/LPJ/dokumentasi/berkas lain memakai `File` sesi lokal. Penghapusan event membersihkan relasi lokal; pimpinan yang dipakai dan peserta/anggota/materi yang masih bernilai dilindungi. Angka publik tetap cuplikan contoh; dashboard menghitung dari relasi lokal. Tidak ada build, tes, atau QA.
- [x] **Tahap 4 — Halaman turunan (frontend):** Detail Anggota/Profil Saya memuat CRUD Pendidikan, Keanggotaan, riwayat Pengkaderan/sertifikat, dan pratinjau KTA. Detail Pimpinan memuat event yang ditautkan sebagai penyelenggara. Profil membaca identitas/konteks jabatan demo, bukan URL anggota tetap; `/register?t=…` memakai event lokal dan status bukanya. Detail event memisahkan Materi, Nilai, Administrasi dan Pengaturan Event (tim); katalog, skema/predikat, dan template administrasi dikelola pada halaman global. Konteks tab memakai `?tab=`. Rincian PR/PK publik mengikuti struktur wilayah dan banom fixture; agregat contoh tidak diganti. Belum ada autentikasi/persistensi server, cetak KTA resmi, atau transaksi pembayaran. Tidak ada build, tes, atau QA.
- [x] **Data Master Alamat — AJAX baca:** provinsi dimuat terlebih dahulu; turunan dimuat per induk saat dibuka. Pencarian server memakai nama/kode dan mengembalikan jalur induk. Sumber tetap fixture; perubahan tambah/ubah/hapus tetap di sesi lokal. Tidak ada build, tes, atau QA.
- [ ] **Layanan/backend:** ikuti [urutan implementasi aktif](#urutan-implementasi-aktif).

## Risiko & keputusan

### Keputusan arsitektur (13 Des 2026)
- [x] **DB dev: PostgreSQL lokal** `next_edo` pada `127.0.0.1:5432` (user `postgres`), dipilih 13 Des 2026. `docker-compose.yml` (port 5433, database `edo`) tetap tersedia sebagai alternatif. SQLite hanya untuk test yang tidak menyentuh constraint Postgres.
- [x] **Auth: manual** (tanpa Breeze/Fortify): login, register, reset, verifikasi kontak, middleware konteks jabatan. Tidak ada dependency baru.
- [x] **Editor kanonik: `SuratEditorV2.vue`.** V1 dibekukan; draf `localStorage` lama butuh jalur impor sebelum dihapus.
- [x] **Migrasi UI: Inertia props + `useForm`.** Store `reactive` dihapus per domain; tidak memakai lapisan adapter perantara.
- [x] **Admin Aplikasi (dev):** satu akun terdaftar lewat ULID di `ADMIN_ULIDS`. Admin melihat semua unit (23) di pemilih pimpinan dan melewati policy; akun demo `test@example.com` bukan admin. Jika database di-reset, akun harus dibuat ulang dan ULID di `.env` diperbarui.
- [x] **Konvensi bahasa:** kode backend berbahasa Inggris — identifier, nama kelas, nama file (`Access`, `Contact`, `AddressReferenceController`, `config/access.php`), kode role (`correspondence_admin`, dst.), dan pesan respons (validasi, flash, abort). **Komentar dan docblock tetap bahasa Indonesia.** Copy UI Vue tetap Indonesia.

- **Route `/` sekarang publik**, ruang pribadi memakai `/me` dan ruang pimpinan memakai `/sh3d0w`; `/dashboard` lama tidak lagi dipakai di navigasi. Semua link internal mengikuti prefix baru.
- **Statistik Pimpinan** memakai data kurasi dari halaman publik acuan; angka tidak real-time.
- **Google login & Turnstile** hanya UI/prototipe; tidak ada integrasi.
- **Fitur dashboard** tersedia di grup nav Layanan (Impersonate, Sinkronisasi, KTA); kartu publik mengarah ke `/login`.
- **Quote** memakai carousel manual (bukan autoplay) agar aman untuk reduced motion.
- **Halaman Data Master:** hanya Jenis Jabatan dan Alamat. Halaman Periode/Penugasan/Pendidikan dihapus; data relasinya tetap dipakai di detail pimpinan/anggota.
- **Detail pimpinan/anggota memakai route dinamis** `/sh3d0w/pimpinan/{id}` dan `/sh3d0w/anggota/{id}` dengan data server melalui controller Inertia.
- **Pimpinan tidak menyimpan Ketua/Sekretaris/jumlah pengurus/SK.** Semuanya diturunkan dari `periode` + `jabatan`; SK adalah metadata per periode.
- **QA refactor pimpinan/periode masuk Fase 18** dan belum dijalankan sampai ada instruksi.
- **Mekanisme mengikuti source `../../edo-mono`:** dialog jabatan/keanggotaan, filter banom, is_anggota PK/PR, migrasi periode, dan pengelolaan masa khidmat di detail pimpinan.
- **Dev HMR** adalah satu-satunya verifikasi visual; tidak build.

## Definisi selesai
- Semua menu publik acuan tersedia dan bisa diakses.
- Halaman publik responsif, dark mode, dan konsisten dengan dashboard.
- Form login/register/reset tervalidasi dan memberi feedback.
- Dashboard tetap berfungsi di `/sh3d0w/*`; ruang pribadi memakai `/me/*`.
- Pimpinan/anggota punya halaman detail dengan biodata + relasi.
- Keanggotaan bisa ditambah, diubah, dilepas, dan dipindahkan periodenya.
- Masa khidmat bisa ditambah/diubah/dihapus dari detail pimpinan.
- Grup Data Master hanya Jenis Jabatan & Alamat.
- Tidak ada build/git yang dijalankan.

## QA akhir

- [ ] Terapkan migrasi pada database QA dan periksa relasi, pemetaan data impor, serta nomor historis yang perlu dipertahankan.
- [ ] Periksa akun tanpa profil anggota, beberapa role pada satu pimpinan, akses lintas pimpinan, dan pencabutan akses saat sesi masih aktif.
- [ ] Jalankan alur surat dari template dan dari awal, arsip PDF manual, Surat Bersama, serta satu dokumen yang tampil di inbox dan outbox pimpinan berbeda. Periksa juga penomoran serentak dan PDF final.
- [ ] Periksa perubahan rentang predikat untuk kegiatan baru dan aksi Hitung Ulang untuk kegiatan lama. Pastikan angka nilai peserta tetap sama.
- [ ] Periksa alur NIA dan KTA, sinkronisasi dan percobaan ulang, serta antrean regresi frontend dan editor yang tercatat di riwayat prototipe.
- [x] 5t. **Template administrasi global (server)**: `KaderisasiSettingsController` mengirim checklist per jenis dan `PUT …/pengaturan/administrasi/{jenis}` mengganti seluruh item (validasi jenis berkas, nama unik, wajib). `KaderisasiAdministrasiTemplate.vue` menggantikan komponen mock; tab Administrasi di pengaturan kini server. Diuji: GET 5 item MAKESTA, simpan 6 item, duplikat ditolak, data dikembalikan.
- [x] 5u. **Berkas sertifikat peserta**: `POST/DELETE/GET …/sertifikat/{enrollment}/berkas` mengunggah (PDF/JPG/PNG/WebP ≤10 MB), mengganti/menghapus dengan pembersihan berkas fisik, dan mengunduh dengan `events.view`; payload peserta memuat `certificate_file`. `KaderisasiSertifikat.vue` menambah kolom Berkas + modal unggah/ganti/hapus. Diuji: unggah PDF, unduh 200, ganti gambar (berkas lama terhapus), akun tanpa hak → 403, hapus bersih.
