# Desain database EDO v3

Dokumen ini merancang skema target aplikasi `edov2_2`. Migrasi yang ada saat ini menyediakan tabel infrastruktur Laravel untuk akun, sesi, cache, dan antrean. Data bisnis di bawah berpijak pada perilaku store Vue, [spesifikasi aplikasi](spec.md), dan [pemetaan edo-mono](edo-mono-mapping.md). Fitur seperti versi kartu dan sinkronisasi persisten adalah rancangan target untuk mengembangkan layanan demo.

ERD dibagi berdasarkan domain. Nama entitas yang sama di beberapa diagram menunjuk ke tabel yang sama. `PK` adalah primary key, `FK` adalah foreign key, dan `UK` adalah unique key. Kunci gabungan serta aturan yang melibatkan beberapa tabel dijelaskan setelah diagram.

## Konvensi penamaan dan identitas

Nama tabel memakai kata benda jamak dalam bahasa Inggris, seperti `leadership_terms` dan `letter_templates`. Nama kolom, constraint, serta kunci data yang disimpan memakai `snake_case`. Gunakan akhiran `_date` untuk tanggal bisnis, `_at` untuk waktu kejadian, `_id` untuk FK, dan nama predikat seperti `is_active` untuk boolean. IPNU, IPPNU, kode wilayah, dan kode indeks resmi tetap disimpan sebagaimana ditetapkan oleh organisasi. Nilai kategori yang ditentukan aplikasi memakai bahasa Inggris, misalnya `INCOMING` dan `OUTGOING` untuk arah surat, `SENDER` dan `RECIPIENT` untuk pihak surat, serta `GENERAL`, `SPECIAL`, dan `JOINT` untuk klasifikasi. Petakan status lama saat impor. Label yang dilihat pengguna tetap dapat diterjemahkan ke bahasa Indonesia.

| Jenis tabel | Keputusan identitas |
|---|---|
| `users` | Pertahankan PK `id` bertipe bigint dan FK yang sudah ada. Tambahkan `ulid` unik sebagai identitas akun pada URL, API, dan integrasi. Isi ULID pengguna yang sudah ada sebelum menerapkan `NOT NULL`. |
| Tabel bisnis dengan identitas sendiri | Gunakan ULID sebagai PK `id`, termasuk pada anggota, pimpinan, kegiatan, template, draf, arsip surat, dan batch sinkronisasi. Karena `id` sudah ULID, kolom `ulid` kedua tidak diperlukan. |
| Tabel penghubung | Gunakan PK gabungan, misalnya `(training_event_id, organizational_unit_id)` untuk `training_organizers`. |
| Referensi dan infrastruktur | `organizations.code` adalah PK teks untuk kode resmi yang stabil. Pilihan konteks pimpinan disimpan sebagai data dalam sesi login. Tabel cache, antrean, dan token mengikuti skema Laravel yang sudah ada. |

Semua FK mengikuti tipe PK tujuan. ULID dapat menjadi ID publik, tetapi akses ke suatu data tetap ditentukan oleh otorisasi akun dan lingkup organisasi.

## Timestamp dan siklus hidup

| Kolom | Pemakaian |
|---|---|
| `created_at` dan `updated_at` | Untuk tabel yang isinya dapat berubah, seperti anggota, pimpinan, pendaftaran, skor, surat, template, draf, dan batch sinkronisasi. `updated_at` mencatat perubahan terakhir pada baris. |
| `created_at` saja | Untuk versi aturan penomoran, registrasi nomor, alokasi, audit, percobaan sinkronisasi, dan tabel penghubung sederhana. Jika tabel punya status waktu khusus, seperti `notifications.read_at` atau `contact_verifications.consumed_at`, gunakan timestamp khusus tersebut. |
| `deleted_at` | Untuk penghapusan logis yang bisa dipulihkan pada `users`, `member_contacts`, `memberships`, `training_enrollments`, `membership_card_requests`, `member_education_records`, dan surat berstatus `DRAFT`. Simpan NULL selama aktif. Kontak aktif unik lewat indeks parsial `member_contacts_active_unique (channel, normalized_value) WHERE deleted_at IS NULL`. |
| `archived_at`, `voided_at`, dan `revoked_at` | `archived_at` menandai arsip anggota, pimpinan, surat, atau template. `voided_at` membatalkan nomor sertifikat. `revoked_at` mencabut nomor anggota. Nomor dan alokasi resmi tetap disimpan dan tetap dihitung dalam aturan keunikan. |

Timestamp kejadian disimpan dalam UTC. Kolom tanggal bisnis memakai `DATE`, dengan zona waktu organisasi untuk menentukan tanggal, bulan, atau tahun penomoran. Pemulihan data memastikan pengenal unik tetap valid. Email akun, pengenal eksternal, dan nomor resmi yang telah dipakai tetap dicadangkan selama riwayatnya dipertahankan.

## Peta domain

```mermaid
flowchart LR
    Auth[Akun, izin, dan audit] --> Anggota[Anggota dan kontak]
    Wilayah[Alamat dan instansi] --> Org[Pimpinan, periode, dan jabatan]
    Anggota --> Org
    Org --> Kader[Kaderisasi dan penilaian]
    Anggota --> Kader
    Kader --> Cert[Nomor sertifikat]
    Org --> Cert
    Anggota --> KTA[Nomor anggota dan KTA]
    Org --> Surat[Arsip surat dan penomoran]
    Template[Template dan draf editor] --> Surat
    Org --> Template
    Sync[Sinkronisasi SISTA dan Sirekan] --> Anggota
    Sync --> Kader
    Org --> Stats[Statistik publik dan dashboard]
    Kader --> Stats
```

## 1. Identitas, wilayah, dan organisasi

Pisahkan akun login dari profil anggota. Pengurus yang dimasukkan admin dapat memiliki profil sebelum memiliki akun. Model `users` Laravel tetap menjadi identitas autentikasi. Email atau WhatsApp untuk login menggunakan data kontak yang dinormalisasi dan diverifikasi. Jika kolom email bawaan Laravel dipertahankan selama transisi, tetapkan satu jalur tulis untuk mencegah dua sumber kebenaran.

```mermaid
erDiagram
    USERS |o--o| MEMBERS : profile
    USERS ||--o{ USER_IDENTITIES : authenticates
    MEMBERS ||--o{ MEMBER_CONTACTS : has
    MEMBER_CONTACTS ||--o{ CONTACT_VERIFICATIONS : verifies
    ADDRESSES |o--o{ ADDRESSES : parent
    ADDRESSES |o--o{ MEMBERS : resides_at
    MEMBERS ||--o{ MEMBER_EDUCATION_RECORDS : records
    ADDRESSES |o--o{ ORGANIZATIONAL_UNITS : located_at
    ORGANIZATIONAL_UNITS |o--o{ ORGANIZATIONAL_UNITS : parent
    ORGANIZATIONS ||--o{ ORGANIZATIONAL_UNITS : belongs_to
    ORGANIZATIONS ||--o{ POSITION_TYPES : defines
    POSITION_TYPES |o--o{ POSITION_TYPES : parent
    ORGANIZATIONAL_UNITS ||--o{ LEADERSHIP_TERMS : has
    LEADERSHIP_TERMS ||--o{ MEMBERSHIPS : covers
    MEMBERS |o--o{ MEMBERSHIPS : holds
    POSITION_TYPES ||--o{ MEMBERSHIPS : assigns
    ROLES |o--o{ POSITION_TYPES : grants
    USERS ||--o{ ORGANIZATIONAL_UNIT_USERS : receives
    ORGANIZATIONAL_UNITS ||--o{ ORGANIZATIONAL_UNIT_USERS : scopes
    ROLES ||--o{ ORGANIZATIONAL_UNIT_USERS : grants

    USERS {
        bigint id PK
        ulid ulid UK
        string name
        string email UK
        datetime email_verified_at
        string password
        datetime deleted_at
        datetime created_at
        datetime updated_at
    }
    ROLES {
        ulid id PK
        string code UK
        string name
        datetime created_at
        datetime updated_at
    }
    MEMBERS {
        ulid id PK
        bigint user_id FK,UK
        ulid address_id FK
        ulid photo_file_id FK
        string name
        string national_id_ciphertext
        string national_id_lookup_hash
        string gender
        string birth_place
        date birth_date
        int joined_year
        string neighborhood_unit_code
        string community_unit_code
        string hamlet
        string hobbies
        string marital_status
        string occupation
        datetime archived_at
        datetime created_at
        datetime updated_at
    }
    USER_IDENTITIES {
        ulid id PK
        bigint user_id FK
        string provider
        string subject
        datetime created_at
        datetime updated_at
    }
    MEMBER_CONTACTS {
        ulid id PK
        ulid member_id FK
        string channel
        string normalized_value
        datetime verified_at
        datetime deleted_at
        datetime created_at
        datetime updated_at
    }
    CONTACT_VERIFICATIONS {
        ulid id PK
        ulid contact_id FK
        string destination_snapshot
        string token_hash
        int attempt_count
        datetime expires_at
        datetime consumed_at
        datetime created_at
    }
    ADDRESSES {
        ulid id PK
        ulid parent_id FK
        string code UK
        string name
        string level
        datetime created_at
        datetime updated_at
    }
    MEMBER_EDUCATION_RECORDS {
        ulid id PK
        ulid member_id FK
        string level
        string institution_name
        string field_of_study
        int start_year
        int end_year
        string status
        datetime created_at
        datetime updated_at
        datetime deleted_at
    }
    ORGANIZATIONS {
        string code PK
        string name
        datetime created_at
        datetime updated_at
    }
    ORGANIZATIONAL_UNITS {
        ulid id PK
        ulid address_id FK
        ulid parent_id FK
        string organization_code FK
        string level
        string legacy_name
        string secretariat_address
        ulid logo_file_id FK
        json official_channels
        datetime archived_at
        datetime created_at
        datetime updated_at
    }
    LEADERSHIP_TERMS {
        ulid id PK
        ulid organizational_unit_id FK
        date start_date
        date end_date
        int term_number
        boolean is_active
        string approval_letter_number
        ulid approval_letter_file_id FK
        datetime created_at
        datetime updated_at
    }
    ORGANIZATIONAL_UNIT_USERS {
        bigint user_id PK,FK
        ulid organizational_unit_id PK,FK
        ulid role_id PK,FK
        datetime created_at
    }
    POSITION_TYPES {
        ulid id PK
        ulid parent_id FK
        ulid role_id FK
        string organization_code FK
        string code
        string name
        string category
        string type
        boolean allows_multiple_holders
        boolean restricted_to_village_or_institution_units
        json allowed_levels
        boolean is_active
        datetime created_at
        datetime updated_at
    }
    MEMBERSHIPS {
        ulid id PK
        ulid leadership_term_id FK
        ulid member_id FK
        ulid position_type_id FK
        string historical_name
        string status
        datetime deleted_at
        datetime created_at
        datetime updated_at
    }
```

| Aturan | Rancangan |
|---|---|
| Identitas | `members.user_id` nullable dan unik. `user_identities` unik per `(provider, subject)`. Kontak unik per kanal dan nilai normal untuk nilai yang dipakai login. Satu kontak utama per `(member_id, channel)`. Ganti kontak lewat verifikasi nilai baru sebelum menjadikannya kredensial aktif. |
| Wilayah | `addresses.parent_id` membentuk pohon bebas siklus. Komisariat memakai node instansi. Induk pimpinan yang tersimpan harus kompatibel dengan banom dan rantai alamat. Lokasi boleh kosong bagi data historis PP/PCI. |
| Pimpinan | Identitas lokal unik per `(address_id, organization_code)`. Nama biasa diturunkan dari struktur. Gunakan `legacy_name` untuk data yang tidak dapat diturunkan. |
| Periode | Satu aktif per pimpinan. Rentang satu pimpinan tidak beririsan. `term_number` unik per pimpinan bila terisi, bernilai 1–3999. Aktivasi dan perubahan status alumni dijalankan dalam satu transaksi. |
| Keanggotaan | Unik per `(leadership_term_id, member_id)` untuk anggota yang tertaut. Jabatan satu kursi tidak boleh ganda di periode yang sama. Banom jabatan, anggota, dan pimpinan harus cocok. Anggota biasa hanya untuk PR/PK. Riwayat tanpa profil menyimpan nama historis dalam mode baca saja. |
| Akses | `roles.code` unik dan merepresentasikan **role fungsional** (mis. Admin Persuratan, Admin Database), bukan jabatan. Role ditugaskan langsung pada satu pimpinan; jenis jabatan tidak memberi akses aplikasi. Identitas dan kemampuan Admin Aplikasi didefinisikan di konfigurasi dan kode aplikasi. |

### Jalur akses dan konteks sesi

- **Penugasan langsung.** `organizational_unit_users` menghubungkan akun, pimpinan, dan role dengan PK gabungan `(user_id, organizational_unit_id, role_id)`. Satu akun boleh memegang beberapa role berbeda di satu pimpinan dan tidak memerlukan profil anggota. Indeks PK mendukung pencarian akses per akun dan pimpinan. Indeks `(organizational_unit_id, user_id)` mendukung daftar akun yang ditugaskan pada pimpinan.
- **Jabatan aktif.** `position_types.role_id` disediakan untuk kompatibilitas skema, tetapi tidak dipakai: jabatan kepengurusan tidak memberi akses aplikasi. Akses hanya berasal dari penugasan role fungsional pada `organizational_unit_users`.
- **Hierarki dan level jabatan.** `position_types.parent_id` membentuk hierarki jabatan multi-level (self-FK RESTRICT, `parent_id <> id`). `allowed_levels` menyimpan daftar level pimpinan yang diizinkan (`pp`, `pw`, `pc`, `pci`, `pac`, `pk`, `pr`); `NULL`/kosong berarti semua level. Anak mewarisi batas level induk, boleh lebih sempit, tetapi tidak boleh melebihi induk. Data lama dengan `restricted_to_village_or_institution_units = true` atau tipe Anggota tetap dibatasi PK/PR. Batas level divalidasi di backend untuk keanggotaan dan attach pimpinan.
- **Jabatan anggota default.** Setiap banom punya tepat satu jenis jabatan bertipe `Anggota` dengan `is_default = true`, dijaga check constraint dan unique index parsial. Jabatan ini hanya berlaku pada PR/PK (`restricted_to_village_or_institution_units`), dipakai untuk mengisi jabatan anggota secara otomatis, dan tidak ditampilkan sebagai kursi jabatan. `sort_order` mengatur urutan tampil pada Data Master.
- **Izin dalam kode.** Tindakan yang dapat dilakukan ditetapkan melalui pemetaan `roles.code` ke kemampuan di aplikasi. Gabungkan kemampuan dari role yang sah dalam pimpinan yang sedang diakses. Role yang tidak dikenal tidak memberi akses. Admin Aplikasi ditentukan menggunakan daftar ULID akun dari konfigurasi deployment yang dibaca dan diperiksa oleh kode. Penugasan role di pimpinan tidak dapat memberi hak tingkat aplikasi.
- **Konteks sesi.** Simpan `active_organizational_unit_id` dan, bila pengguna memilih bertindak lewat jabatan tertentu, `active_membership_id` di data sesi login. Backend memeriksa kepemilikan jabatan, status periode, dan penugasan langsung yang masih berlaku saat mengakses data. Pilihan sesi tidak memberi izin tersendiri. Catat perubahan penugasan dan perpindahan konteks yang perlu dilacak di audit.

## 2. Kaderisasi dan nomor sertifikat

```mermaid
erDiagram
    TRAINING_TYPES ||--o{ TRAINING_EVENTS : classifies
    TRAINING_EVENTS ||--o{ TRAINING_ORGANIZERS : has_organizers
    ORGANIZATIONAL_UNITS ||--o{ TRAINING_ORGANIZERS : organizes
    TRAINING_EVENTS ||--o{ TRAINING_STAFF : staffed_by
    MEMBERS ||--o{ TRAINING_STAFF : serves
    TRAINING_EVENTS ||--o{ TRAINING_ENROLLMENTS : has_enrollments
    MEMBERS ||--o{ TRAINING_ENROLLMENTS : enrolls
    TRAINING_TYPES ||--o{ TRAINING_TYPE_MATERIALS : uses
    TRAINING_MATERIALS ||--o{ TRAINING_TYPE_MATERIALS : applies_to
    TRAINING_TYPES ||--o{ ASSESSMENT_SCHEMAS : defines
    TRAINING_MATERIALS |o--o{ ASSESSMENT_SCHEMAS : overrides
    TRAINING_TYPES ||--o{ GRADE_BANDS : defines
    TRAINING_EVENTS ||--o{ TRAINING_MATERIAL_ASSIGNMENTS : assigns
    TRAINING_MATERIALS ||--o{ TRAINING_MATERIAL_ASSIGNMENTS : source
    TRAINING_ENROLLMENTS ||--o{ MATERIAL_SCORES : receives
    TRAINING_MATERIAL_ASSIGNMENTS ||--o{ MATERIAL_SCORES : scored_on
    TRAINING_TYPES ||--o{ TRAINING_CHECKLIST_ITEMS : defines
    TRAINING_EVENTS ||--o{ TRAINING_ATTACHMENTS : attaches
    TRAINING_EVENTS ||--o| CERTIFICATE_FEES : sets
    MEMBERS ||--o{ CERTIFICATE_FEES : receives
    TRAINING_ENROLLMENTS ||--o{ CERTIFICATE_NUMBERS : issuance_history
    ORGANIZATIONS ||--o{ CERTIFICATE_NUMBERING_RULES : sets
    CERTIFICATE_NUMBERING_RULES |o--o{ CERTIFICATE_NUMBERS : formats
    TRAINING_TYPES ||--o{ CERTIFICATE_NUMBER_SEQUENCES : covers
    ORGANIZATIONS ||--o{ CERTIFICATE_NUMBER_SEQUENCES : covers
    LEADERSHIP_TERMS |o--o{ CERTIFICATE_NUMBER_SEQUENCES : resets_by
    CERTIFICATE_NUMBER_SEQUENCES |o--o{ CERTIFICATE_NUMBERS : allocates

    TRAINING_TYPES {
        ulid id PK
        string code UK
        string type
        string name
        datetime created_at
        datetime updated_at
    }
    TRAINING_EVENTS {
        ulid id PK
        ulid training_type_id FK
        date start_date
        time start_time
        int duration_days
        string location
        ulid logo_file_id FK
        string external_organizer_name
        date registration_start_date
        date registration_end_date
        boolean force_registration_open
        int internal_capacity
        int external_capacity
        json grade_bands_snapshot
        datetime created_at
        datetime updated_at
    }
    TRAINING_STAFF {
        ulid training_event_id PK,FK
        ulid member_id PK,FK
        string role PK
        datetime created_at
    }
    TRAINING_ORGANIZERS {
        ulid training_event_id PK,FK
        ulid organizational_unit_id PK,FK
        datetime created_at
    }
    TRAINING_ENROLLMENTS {
        ulid id PK
        ulid training_event_id FK
        ulid member_id FK
        string status
        boolean is_external
        ulid certificate_file_id FK
        datetime deleted_at
        datetime created_at
        datetime updated_at
    }
    TRAINING_TYPE_MATERIALS {
        ulid training_type_id PK,FK
        ulid training_material_id PK,FK
        datetime created_at
    }
    TRAINING_MATERIALS {
        ulid id PK
        string code UK
        string name
        json names_by_gender
        boolean is_active
        boolean is_required
        datetime created_at
        datetime updated_at
    }
    ASSESSMENT_SCHEMAS {
        ulid id PK
        ulid training_type_id FK
        ulid training_material_id FK
        json components
        datetime created_at
        datetime updated_at
    }
    TRAINING_MATERIAL_ASSIGNMENTS {
        ulid id PK
        ulid training_event_id FK
        ulid training_material_id FK
        int sort_order
        json material_snapshot
        boolean is_required
        datetime created_at
        datetime updated_at
    }
    GRADE_BANDS {
        ulid id PK
        ulid training_type_id FK
        decimal minimum_score
        decimal maximum_score
        string name
        datetime created_at
        datetime updated_at
    }
    MATERIAL_SCORES {
        ulid id PK
        ulid training_event_id FK
        ulid enrollment_id FK
        ulid material_assignment_id FK
        json component_scores
        decimal calculated_score
        datetime created_at
        datetime updated_at
    }
    TRAINING_CHECKLIST_ITEMS {
        ulid id PK
        ulid training_type_id FK
        string attachment_type
        string item_name
        boolean is_required
        int sort_order
        datetime created_at
        datetime updated_at
    }
    TRAINING_ATTACHMENTS {
        ulid id PK
        ulid training_event_id FK
        ulid file_id FK
        string attachment_type
        string session_key
        datetime created_at
        datetime updated_at
    }
    CERTIFICATE_FEES {
        ulid training_event_id PK,FK
        ulid recipient_member_id FK
        ulid receipt_file_id FK
        bigint amount_idr
        datetime created_at
        datetime updated_at
    }
    CERTIFICATE_NUMBERING_RULES {
        ulid id PK
        string organization_code FK
        int version
        string number_format
        string reset_policy
        int minimum_digits
        datetime created_at
    }
    CERTIFICATE_NUMBER_SEQUENCES {
        ulid id PK
        string organization_code FK
        ulid training_type_id FK
        ulid leadership_term_id FK
        string reset_key
        int last_sequence_number
        datetime created_at
        datetime updated_at
    }
    CERTIFICATE_NUMBERS {
        ulid id PK
        ulid enrollment_id FK
        string organization_code FK
        ulid numbering_rule_id FK
        ulid number_sequence_id FK
        string number
        date issue_date
        int sequence_number
        datetime voided_at
        datetime created_at
        datetime updated_at
    }
```

- Penyelenggara harus satu atau lebih pimpinan yang sah, atau satu nama penyelenggara eksternal. Relasi event tidak bergantung pada periode pimpinan. Satu penanggung jawab per kegiatan.
- Pendaftaran unik per `(training_event_id, member_id)`. Mulai `SUBMITTED` dengan klasifikasi kosong. Persetujuan `OK` memerlukan klasifikasi. Kuota internal dan eksternal diperiksa dalam transaksi ketika klasifikasi berubah. `NULL` berarti tanpa batas, sedangkan kuota eksternal nol berarti tertutup.
- Materi katalog memiliki `is_required`: materi wajib mengikuti jenis pengkaderan dan otomatis ditugaskan saat event dibuat, sedangkan materi tambahan dapat dipilih manual per event. `training_material_assignments.is_required` dan snapshot menyimpan klasifikasi tersebut; materi wajib tidak dapat dilepas.
- Penugasan unik per `(training_event_id, training_material_id)`. Snapshot memuat kode, nama, komponen, batas nilai, bobot, dan `is_required`. Pertahankan snapshot materi setelah ada nilai. Skor unik per `(enrollment_id, material_assignment_id)`. Gunakan FK komposit terhadap `training_event_id` pada kedua referensi skor untuk mencegah pencampuran event. Skor akhir diturunkan setelah semua materi yang berlaku lengkap. Pendaftaran yang dihapus memakai `deleted_at` dan dipulihkan saat anggota didaftarkan kembali pada event yang sama.
- Saat kegiatan dibuat, salin paket `grade_bands` untuk jenis kaderisasi ke `training_events.grade_bands_snapshot`. Setiap entri menyimpan `minimum_score`, `maximum_score`, dan `name`. Simpan array kosong jika jenis kaderisasi belum memiliki rentang. Aplikasi memvalidasi format, batas, dan rentang yang tumpang tindih sebelum snapshot disimpan. Gunakan satu aturan batas yang konsisten agar setiap nilai mendapat paling banyak satu predikat.
- Perubahan pada `grade_bands` hanya menjadi bawaan untuk kegiatan baru. Untuk kegiatan lama, **Hitung Ulang** adalah tindakan eksplisit yang mengganti snapshot dengan paket terbaru dan menghitung kembali predikat semua peserta berdasarkan nilai yang sudah tersimpan. Jalankan dalam satu transaksi dan jangan ubah angka nilai peserta. Jika paket baru tidak valid, pertahankan snapshot lama.
- Berkas event unik per `(training_event_id, attachment_type, session_key)`. TOR/LPJ memakai kunci sesi tetap (kosong). Foto atau berkas lain memakai kunci sesi turunan slug `item_name` pada `training_checklist_items`, sehingga setiap item checklist punya satu slot unggahan.
- Satu nomor sertifikat aktif per pendaftaran, termasuk pada kegiatan bersama. Nomor baru hanya untuk peserta `OK` dan event yang memenuhi cakupan penyelenggara di bawah Cabang Trenggalek. Unik per banom dengan perbandingan nomor yang dinormalisasi. Nomor terbit yang dibatalkan tetap tersimpan.
- Seri sertifikat unik per `(organization_code, training_type_id, reset_key)`. Reset mengikuti tanggal terbit menurut tahun atau periode Cabang. Seri dikelompokkan per jenis kegiatan, bukan per event. Nomor manual tidak menggerakkan penghitung seri.

### Contoh komponen penilaian per materi

Satu materi dapat dinilai berdasarkan pengetahuan (**kognitif**), sikap (**afektif**), dan keterampilan praktik (**psikomotorik**). Tentukan komponen, batas nilai, dan bobot di `assessment_schemas.components`, lalu salin skema yang dipakai ke `training_material_assignments.material_snapshot`.

| Komponen | Kunci | Bobot contoh | Nilai peserta dari 100 |
|---|---|---:|---:|
| Kognitif | `cognitive` | 40% | 90 |
| Afektif | `affective` | 30% | 80 |
| Psikomotorik | `psychomotor` | 30% | 85 |

Nilai mentah peserta disimpan di `material_scores.component_scores`. Dalam contoh ini, `material_scores.calculated_score` untuk materi tersebut adalah **85,5**, dari (90 × 40%) + (80 × 30%) + (85 × 30%). Setelah semua materi dinilai, nilai akhir kegiatan dipetakan ke predikat melalui `training_events.grade_bands_snapshot`. **Hitung Ulang Predikat** memakai rentang predikat terbaru dengan angka nilai dan bobot materi yang sudah tersimpan.

## 3. Persuratan, template, draf, dan alokasi nomor

```mermaid
erDiagram
    LETTER_INDEX_CODES ||--o{ LETTER_TEMPLATES : classifies
    USERS |o--o{ LETTER_TEMPLATES : owns
    LETTER_TEMPLATES |o--o{ LETTERS : source
    USERS |o--o{ LETTERS : created
    ORGANIZATIONAL_UNITS |o--o{ LETTERS : context
    LETTERS ||--o{ LETTER_ARCHIVE_ENTRIES : archived_as
    ORGANIZATIONAL_UNITS ||--o{ LETTER_ARCHIVE_ENTRIES : owns
    LETTERS ||--o{ LETTER_PARTIES : has_parties
    ORGANIZATIONAL_UNITS |o--o{ LETTER_PARTIES : defines
    LETTERS ||--o{ LETTER_ATTACHMENTS : attaches
    LETTER_INDEX_CODES |o--o{ LETTERS : classifies
    LETTER_INDEX_CODES |o--o{ LETTER_NUMBERING_RULES : overrides_format
    LETTER_NUMBERING_RULES ||--o{ LETTER_NUMBER_ALLOCATIONS : uses_rule
    ORGANIZATIONAL_UNITS ||--o{ LETTER_NUMBER_SEQUENCES : has
    LEADERSHIP_TERMS |o--o{ LETTER_NUMBER_SEQUENCES : resets_by
    LETTER_NUMBER_SEQUENCES ||--o{ LETTER_NUMBER_ALLOCATIONS : allocates
    LETTERS ||--o{ LETTER_NUMBER_ALLOCATIONS : uses
    LETTERS ||--o{ REGISTERED_LETTER_NUMBERS : registers
    ORGANIZATIONAL_UNITS ||--o{ REGISTERED_LETTER_NUMBERS : issuer_scope

    LETTER_INDEX_CODES {
        ulid id PK
        string code
        string category
        string scope
        string name
        boolean is_active
        datetime created_at
        datetime updated_at
    }
    LETTER_TEMPLATES {
        ulid id PK
        bigint owner_user_id FK
        ulid index_code_id FK
        string scope
        string name
        string normalized_name
        json document
        datetime archived_at
        datetime created_at
        datetime updated_at
    }
    LETTERS {
        ulid id PK
        ulid template_id FK
        bigint created_by_user_id FK
        ulid draft_organizational_unit_id FK
        string status
        json document
        json draft_form_data
        string number_override
        int sequence_number_override
        datetime issued_at
        datetime deleted_at
        ulid index_code_id FK
        string number_source
        string issuance_idempotency_key UK
        string full_number
        json index_code_snapshot
        string subject
        date letter_date
        string letterhead
        datetime created_at
        datetime updated_at
    }
    LETTER_ARCHIVE_ENTRIES {
        ulid id PK
        ulid letter_id FK
        ulid organizational_unit_id FK
        string direction
        date sent_or_received_date
        string status
        string local_reference_number
        text notes
        datetime archived_at
        datetime created_at
        datetime updated_at
    }
    LETTER_PARTIES {
        ulid id PK
        ulid letter_id FK
        ulid organizational_unit_id FK
        string party_role
        string name_snapshot
        datetime created_at
        datetime updated_at
    }
    LETTER_ATTACHMENTS {
        ulid id PK
        ulid letter_id FK
        ulid file_id FK
        string role
        datetime created_at
        datetime updated_at
    }
    LETTER_NUMBERING_RULES {
        ulid id PK
        ulid index_code_id FK
        string scope
        string number_format
        string sequence_scope
        string reset_policy
        int minimum_digits
        int version
        datetime created_at
    }
    LETTER_NUMBER_SEQUENCES {
        ulid id PK
        ulid organizational_unit_id FK
        ulid leadership_term_id FK
        string direction
        string reset_key
        string sequence_key
        int last_sequence_number
        datetime created_at
        datetime updated_at
    }
    REGISTERED_LETTER_NUMBERS {
        ulid id PK
        ulid letter_id FK
        ulid organizational_unit_id FK
        string direction
        string normalized_number
        datetime created_at
    }
    LETTER_NUMBER_ALLOCATIONS {
        ulid id PK
        ulid letter_id FK
        ulid number_sequence_id FK
        ulid numbering_rule_id FK
        int sequence_number
        string full_number_snapshot
        datetime created_at
    }
```

### Klasifikasi, cakupan, dan arsip

- Setiap template menunjuk langsung ke satu kode di `letter_index_codes`. Saat menentukan nomor, kode harus aktif dan sesuai dengan lingkup penerbit. Katalog dibedakan dengan `scope` bernilai `IPNU`, `IPPNU`, atau `JOINT`. Kode unik per `(scope, code)` dan peka kapitalisasi. `category` menyimpan kelompok penomoran. SK IPNU dan SK IPPNU merupakan entri dan template yang berbeda. Template undangan bersama memilih kode seperti `SB` di katalog `JOINT`, dengan penerbit IPNU dan IPPNU yang memenuhi aturan Surat Bersama. Nonaktifkan kode yang sudah dirujuk dan pertahankan snapshot pada arsip.
- `letter_templates.scope` bernilai `ADMIN` atau `PRIVATE`. Template admin tidak membutuhkan pemilik pribadi dan dapat tersedia di katalog publik. Template pribadi wajib memiliki pemilik dan hanya ditampilkan kepada pemilik tersebut. Nama normal unik dalam cakupan dan pemiliknya. Isi terbaru disimpan di `letter_templates.document`.
- Draf dan surat terbit memakai baris `letters` yang sama. Saat membuat draf dari template, salin `letter_templates.document` ke `letters.document` dan ambil kode indeks awal. `template_id` opsional untuk menunjukkan asalnya. Perubahan pada template tidak mengubah draf. JSON menyimpan halaman, HTML, pemisah halaman, kop, footer, dan pengaturan kertas. Sanitasi HTML dan validasi format serta ukuran saat menyimpan.
- `letters.status` membedakan `DRAFT` dan `ISSUED`. Draf wajib memiliki akun pembuat dan JSON dokumen. Akses draf mengikuti pembuat dan lingkup pimpinan. `updated_at` dapat dipakai untuk menolak simpanan yang sudah kedaluwarsa tanpa menyimpan versi dokumen. Draf belum punya nomor resmi, alokasi, atau entri arsip.
- Penerbitan mengunci baris draf, menetapkan nomor dan waktu terbit, mengaitkan PDF final, mencatat alokasi serta entri arsip, dan memperbarui status pada baris yang sama dalam satu transaksi database. Kosongkan input form sementara saat terbit. Surat terbit dikunci dari edit biasa. Surat yang dicatat dari PDF dapat langsung berstatus `ISSUED` tanpa JSON dokumen.
- Kepemilikan arsip adalah many-to-many melalui `letter_archive_entries`. Satu surat dapat dicatat oleh banyak pimpinan, dan satu pimpinan dapat mencatat banyak surat. Gunakan `UNIQUE(letter_id, organizational_unit_id, direction)` agar satu pimpinan memiliki maksimal satu entri per arah untuk surat yang sama. Arah, tanggal kirim/terima, status, catatan, nomor referensi lokal, dan waktu arsip milik entri masing-masing. Perihal, tanggal surat, nomor resmi surat, serta berkas surat tetap dapat dibagi melalui `letters`.
- Contoh, satu surat dari PC IPNU ke PAC IPNU menghasilkan satu baris `letters`, satu entri `OUTGOING` milik PC dan satu entri `INCOMING` milik PAC. Perubahan status atau pengarsipan logis oleh PAC hanya berlaku pada entri PAC. Hak baca dan kelola arsip diperiksa pada entri dalam lingkup pimpinan pengguna. Perubahan data surat bersama memerlukan izin tersendiri.
- Pihak surat disimpan terpisah melalui `letter_parties`. Pihak bernama manual memiliki `organizational_unit_id = NULL` dengan nama pada `name_snapshot`. Untuk pencatatan baru melalui form, pimpinan aktif yang diisi otomatis harus ada pada sisi yang sesuai dengan arah entri awal. Cegah pelepasan pihak wajib selama ada entri yang mewajibkannya. Menambahkan entri arsip tidak otomatis menambah pengirim atau penerima.
- Arsip Surat Keluar yang ditambahkan dari PDF menyimpan nomor lengkap dari dokumen dengan `number_source = MANUAL`. Jalur ini tidak menyentuh penghitung seri. Bila diperlukan seri otomatis khusus Surat Masuk, hasilnya menjadi `letter_archive_entries.local_reference_number` pada entri penerima. Nomor lokal tidak menimpa `letters.full_number`, yaitu nomor resmi dari pengirim. Surat historis yang tidak punya tanggal surat, pihak lengkap, atau PDF dapat diimpor dengan nilai kosong dan penanda asal migrasi.

### Penomoran dan konkurensi

| Tahap | Operasi database |
|---|---|
| Isi form | Pilih kode dari template atau aturan pihak surat. Perubahan kode indeks, tanggal, penerbit, dan nomor urut menghitung ulang usulan langsung di kolom nomor lengkap. Nomor lengkap yang ditimpa pengguna disimpan terpisah dari nilai usulan. |
| Simpan draf | Simpan dokumen dan pilihan penomoran tanpa mengambil nomor resmi. Draf dapat menampilkan usulan yang sama dengan draf lain. PDF yang sudah dicetak masih memakai nomor yang ada dalam dokumen saat dicetak. |
| Catat atau terbitkan | Nomor sistem diperiksa ulang di server. Gunakan transaksi, kunci baris seri, cek ketersediaan, terbitkan baris surat yang sama bila berasal dari draf, catat alokasi, dan perbarui penghitung. Bila usulan sudah terpakai, kembalikan konflik beserta usulan baru agar pengguna dapat menyesuaikan dokumen sebelum finalisasi. |
| Surat Bersama | Penerbit IPNU dan IPPNU harus setingkat dan sewilayah atau seinstansi. Kunci kedua seri dengan urutan ID yang tetap. Catat kedua alokasi dalam transaksi yang sama. Tampilan nomor dapat menggabungkan urutan yang sama menjadi satu nilai. |
| Koreksi dan pembatalan | Nomor yang resmi tercatat dipertahankan sebagai riwayat. Koreksi administratif dicatat dengan alasan dan audit. Penghapusan arsip tidak melepaskan alokasi yang telah digunakan. |

Kunci unik seri surat menggunakan `(organizational_unit_id, direction, reset_key, sequence_key)`. `reset_key` bertipe wajib dan bernilai seperti `year:2026` atau `term:<id>`. `sequence_key` menyatakan gabungan, kelompok, atau kode. Pertahankan `UNIQUE(number_sequence_id, sequence_number)`. Tabel `registered_letter_numbers` memakai `UNIQUE(organizational_unit_id, direction, normalized_number)` untuk mencegah benturan nomor lengkap antara jalur manual dan otomatis. Catat satu baris per penerbit yang relevan dalam transaksi yang sama dengan arsip. Untuk referensi lokal Surat Masuk otomatis, lingkup register adalah pimpinan penerima. Menambahkan entri penerima untuk surat yang sudah terbit tidak mengambil nomor resmi baru. Arsip historis dengan nomor duplikat yang telah terjadi harus dipertahankan dan ditandai untuk rekonsiliasi saat impor, bukan ditimpa. Gunakan kunci idempotensi pada permintaan penerbitan agar pengiriman ulang tidak mencatat surat kedua. Nomor urut manual yang tetap mengikuti format sistem masuk jalur alokasi resmi. Nomor lengkap yang diganti manual masuk jalur nomor manual. Simpan versi aturan dan snapshot nomor pada saat terbit. Terapkan kunci idempotensi unik pada `letters.issuance_idempotency_key` untuk penerbitan yang membutuhkannya.

## 4. Nomor anggota dan KTA

```mermaid
erDiagram
    MEMBERS ||--o{ MEMBER_NUMBERS : number_history
    ORGANIZATIONS ||--o{ MEMBER_NUMBERS : identifies
    MEMBER_NUMBERS ||--o{ MEMBERSHIP_CARDS : versions
    MEMBERS ||--o{ MEMBERSHIP_CARD_REQUESTS : requests
    MEMBERSHIP_CARDS |o--o{ MEMBERSHIP_CARD_REQUESTS : produces
    MEMBERSHIP_CARD_BATCHES ||--o{ MEMBERSHIP_CARD_BATCH_ITEMS : batches
    MEMBERSHIP_CARDS ||--o{ MEMBERSHIP_CARD_BATCH_ITEMS : included_in
    MEMBERSHIP_CARD_REQUESTS ||--o{ MEMBERSHIP_CARD_PAYMENTS : records

    MEMBER_NUMBERS {
        ulid id PK
        ulid member_id FK
        string organization_code FK
        string number
        string source
        datetime issued_at
        datetime revoked_at
        datetime created_at
    }
    MEMBERSHIP_CARDS {
        ulid id PK
        ulid member_number_id FK
        int version
        string status
        string verification_code UK
        json display_snapshot
        ulid file_id FK
        datetime issued_at
        datetime created_at
        datetime updated_at
    }
    MEMBERSHIP_CARD_REQUESTS {
        ulid id PK
        ulid member_id FK
        ulid membership_card_id FK
        string status
        datetime submitted_at
        datetime processed_at
        datetime deleted_at
        datetime created_at
        datetime updated_at
    }
    MEMBERSHIP_CARD_BATCHES {
        ulid id PK
        string code UK
        string status
        datetime printed_at
        datetime created_at
        datetime updated_at
    }
    MEMBERSHIP_CARD_BATCH_ITEMS {
        ulid batch_id PK,FK
        ulid membership_card_id PK,FK
        int slot
        datetime created_at
    }
    MEMBERSHIP_CARD_PAYMENTS {
        ulid id PK
        ulid membership_card_request_id FK
        bigint amount_idr
        string status
        ulid receipt_file_id FK
        datetime created_at
        datetime updated_at
    }
```

NIA unik per banom dan tidak boleh digunakan kembali setelah koreksi. Batasi satu NIA aktif per anggota. Versi kartu unik per `(member_number_id, version)`. Batch mempunyai slot unik per batch. Pratinjau KTA dibentuk dari data profil dan NIA. Kartu terbit menyimpan snapshot data yang digunakan sehingga pembaruan profil tidak mengubah kartu versi lama.

## 5. Sinkronisasi, berkas, notifikasi, dan audit

```mermaid
erDiagram
    SYNC_PROVIDERS ||--o{ SYNC_BATCHES : runs
    USERS |o--o{ SYNC_BATCHES : starts
    SYNC_BATCHES ||--o{ SYNC_ITEMS : includes
    MEMBERS |o--o{ SYNC_ITEMS : targets_member
    TRAINING_EVENTS |o--o{ SYNC_ITEMS : targets_event
    SYNC_ITEMS ||--o{ SYNC_ATTEMPTS : records
    SYNC_PROVIDERS ||--o{ EXTERNAL_MEMBER_IDENTITIES : maps
    MEMBERS ||--o{ EXTERNAL_MEMBER_IDENTITIES : identified_by
    SYNC_PROVIDERS ||--o{ EXTERNAL_TRAINING_IDENTITIES : maps
    TRAINING_EVENTS ||--o{ EXTERNAL_TRAINING_IDENTITIES : identified_by
    USERS |o--o{ FILES : uploads
    USERS ||--o{ NOTIFICATIONS : receives
    USERS |o--o{ AUDIT_LOGS : acts
    ORGANIZATIONAL_UNITS |o--o{ AUDIT_LOGS : scopes

    SYNC_PROVIDERS {
        ulid id PK
        string code UK
        boolean is_active
        datetime created_at
        datetime updated_at
    }
    SYNC_BATCHES {
        ulid id PK
        ulid provider_id FK
        bigint actor_user_id FK
        string direction
        string status
        datetime started_at
        datetime finished_at
        datetime created_at
        datetime updated_at
    }
    SYNC_ITEMS {
        ulid id PK
        ulid batch_id FK
        string entity_type
        string external_id
        string status
        string idempotency_key UK
        ulid member_id FK
        ulid training_event_id FK
        json selected_data
        datetime created_at
        datetime updated_at
    }
    SYNC_ATTEMPTS {
        ulid id PK
        ulid item_id FK
        int attempt_number
        string status
        string error_code
        datetime attempted_at
        datetime created_at
    }
    EXTERNAL_MEMBER_IDENTITIES {
        ulid id PK
        ulid provider_id FK
        ulid member_id FK
        string external_id
        datetime created_at
        datetime updated_at
    }
    EXTERNAL_TRAINING_IDENTITIES {
        ulid id PK
        ulid provider_id FK
        ulid training_event_id FK
        string external_id
        datetime created_at
        datetime updated_at
    }
    FILES {
        ulid id PK
        bigint uploader_user_id FK
        string disk
        string storage_key
        string original_name
        string mime
        bigint size_bytes
        string checksum
        string visibility
        datetime created_at
    }
    NOTIFICATIONS {
        ulid id PK
        bigint user_id FK
        string type
        json data
        datetime read_at
        datetime created_at
    }
    AUDIT_LOGS {
        ulid id PK
        bigint actor_user_id FK
        ulid organizational_unit_id FK
        string action
        string entity_type
        string record_id
        json changes
        datetime created_at
    }
```

- Tabel identitas eksternal menyimpan FK provider, FK entitas lokal, dan ID eksternal. Unik per `(provider_id, external_id)` untuk masing-masing tipe entitas. Bedakan ID sumber dari ID lokal. Untuk item sync, target lokal boleh kosong sebelum pencocokan dan maksimal satu FK target terisi. Retry menambah baris percobaan tanpa menggandakan efek yang sudah diterapkan.
- `files` menyimpan metadata dan referensi object storage. Pasangan `(disk, storage_key)` harus unik. Semua `file_id`, `*_file_id`, `photo_file_id`, `logo_file_id`, `certificate_file_id`, dan `approval_letter_file_id` pada diagram lain merupakan FK ke tabel ini. Akses unduhan mengikuti hak akses entitas pemilik. Simpan payload integrasi minimum dan jangan menaruh sandi, OTP, atau NIK mentah di audit.
- Statistik beranda, checklist kelengkapan, agenda, ketua/sekretaris, jumlah pengurus, dan status tanggal kegiatan dibentuk dari query atau view. Tambahkan materialized view jika pembacaan perlu dipercepat. Data contoh agregat tidak diimpor sebagai catatan bisnis. EDOPedia tetap berupa tautan eksternal.

## 6. Keputusan implementasi database

- Simpan NIK, kode wilayah, dan nomor surat sebagai teks untuk mempertahankan nol di depan dan pemisah.
- Tambahkan indeks untuk `addresses(parent_id, code)`, `organizational_units(organization_code, address_id)`, `leadership_terms(organizational_unit_id, start_date, end_date)`, `memberships(member_id, status)`, `training_enrollments(training_event_id, status, is_external)`, `letter_archive_entries(organizational_unit_id, direction, sent_or_received_date)`, `letters(full_number)`, dan `sync_items(batch_id, status)`.
- Pakai `RESTRICT` untuk data referensi yang sudah dipakai arsip, nilai, atau penerbitan. Gunakan arsip logis untuk anggota, pimpinan, dan arsip surat yang perlu ditelusuri. `CASCADE` cocok untuk tabel penghubung atau data draf yang tidak mempunyai riwayat resmi.
- Gunakan constraint unik dan FK sebagai lapisan utama. Pemeriksaan kuota, periode beririsan, kursi tunggal yang bergantung pada jenis jabatan, dan penerbit Surat Bersama melibatkan beberapa baris. Jalankan aturan ini dalam transaksi dengan kunci pada baris induk. Indeks unik bersyarat dapat dipakai jika mesin database mendukungnya.

### Urutan implementasi dan migrasi

1. **Fondasi identitas, akses, organisasi, dan berkas.** Pertahankan tabel akun dan sesi yang sudah ada. Siapkan `files` setelah `users`, lalu buat tabel anggota, alamat, pimpinan, periode, jabatan, dan penugasan role. Ambil definisi lengkap `files` dari domain sinkronisasi tanpa harus membangun alur sinkronisasinya pada tahap ini.
2. **Persuratan dan arsip.** Setelah fondasi tersedia, buat kode indeks, template, draf, penerbitan, penomoran, lampiran, dan entri Surat Masuk atau Surat Keluar per pimpinan.
3. **Kaderisasi dan sertifikasi.** Mulai setelah Persuratan. Buat kegiatan, pendaftaran, materi, penilaian dengan snapshot predikat, administrasi, dan nomor sertifikat.
4. **Nomor anggota, KTA, dan integrasi.** Lanjutkan pengelolaan NIA dan kartu, lalu sinkronisasi data yang merujuk anggota atau kegiatan.

Saat impor, gunakan tabel pemetaan ID sumber, laporkan relasi yang belum cocok, dan pertahankan nomor historis. Data fixture dipakai untuk pengembangan saja.
