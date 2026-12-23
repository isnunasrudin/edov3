# Spec — EDO v2 Public Frontend

## 1. Konteks
Project: `edov2_2` — Laravel 13, Inertia 3, Vue 3.5, Tailwind CSS 4, Vite 8.
Frontend dashboard internal sudah ada. Sekarang menambahkan frontend publik lengkap berdasarkan menu dan konten `v2.pelajartrenggalek.or.id`, memakai design system EDO yang sudah ada.

## 2. Tujuan
1. Halaman publik yang lengkap: Beranda, Fitur, Pengkaderan, Statistik Pimpinan, Hubungi Kami, EDOPedia.
2. Auth publik: Masuk, Buat Akun, Lupa Sandi.
3. Statistik Pimpinan publik dengan ringkasan dan checklist kelengkapan PAC.
4. Integrasi navigasi ke dashboard internal (`/sh3d0w/*`).
5. Konsisten dengan design system: Plus Jakarta Sans, JetBrains Mono, palet biru, double-bezel card, floating header, motion spring, dark mode.

## 3. Di luar cakupan
- Autentikasi nyata, session guard, OAuth Google, Cloudflare Turnstile.
- API/model/controller/migration.
- Data real-time; semua data publik adalah contoh.
- Konten EDOPedia (hanya tautan ke wiki).
- Build production/git.

## 4. Peta halaman & konten

### 4.1 Public Home `/`
Section berurutan:
1. **Hero** (`#home`)
   - Banner EDOPedia: “EDOPedia: Ensiklopedia Digital IPNU & IPPNU Pertama” + tombol “Eksplorasi”.
   - Eyebrow: “Pengalaman Baru”.
   - H1: “Ekosistem Digital Organisasi (EDO)”.
   - Subjudul: “PC IPNU-IPPNU Trenggalek”.
   - Deskripsi singkat ekosistem.
   - CTA: “Buat Akun” → `/register`, “Masuk” → `/login`.
   - Visual: preview dashboard mengambang + logo EDO + orbit/glass.
2. **Statistik singkat**
   - Anggota 4.812 · Pimpinan 360 · PAC 21 (agregat contoh).
3. **Pengkaderan** (`#pengkaderan`)
   - Heading “Pengkaderan”.
   - Kartu agenda program (MAKESTA/PKLT) dari data dummy + CTA masuk untuk detail.
   - Catatan jadwal dapat berubah.
4. **Fitur** (`#features`)
   - Heading “Fitur Baru Tersedia” / “Dan akan terus bertambah…”.
   - 6 kartu:
     1. Impersonate — “Gunakan akun Anda untuk mewakili pimpinan Anda.”
     2. Kelola Pimpinan — “Atur administrasi dan masa khidmat/bakti pimpinan.”
     3. Data Keanggotaan — “Kelola data anggota/pengurus secara terstruktur.”
     4. Sinkronisasi SISTA & Sirekan — “Data anggota terintegrasi secara Nasional.”
     5. Kartu Tanda Anggota — “Miliki KTA bernomor induk anggota.”
     6. EDOPedia — “Akses berbagai informasi tentang IPNU & IPPNU.”
   - Bento asimetris; ikon pastel; tautan masuk untuk fitur internal, toast untuk fitur “segera”, tautan wiki untuk EDOPedia.
5. **Quote**
   - Carousel manual (prev/next, tanpa autoplay).
   - Tokoh: KH. Ahmad Mustofa Bisri, KH. M. Hasyim Asy’ari, dll.
6. **CTA akhir**
   - “Siap membangun organisasi yang lebih rapi?” + Buat Akun/Masuk.
7. **Footer**
   - Navigasi publik, akses, kontak WhatsApp, alamat sekretariat.
   - Badge **SHEDOW Security Hub** — “oleh PC IPNU-IPPNU Trenggalek”.
   - Copyright.

### 4.2 Statistik Pimpinan `/statistik/pimpinan`
1. Header: badge “Data Publik”, label “KAB. TRENGGALEK”, H1 “Statistik Pimpinan”, deskripsi.
2. Tiga kartu level:
   - PAC (IPNU 10 / IPPNU 11)
   - PK (IPNU 2 / IPPNU 2)
   - PR (IPNU 39 / IPPNU 38)
3. Card **Kelengkapan Pimpinan**:
   - Total 360, Lengkap 60, Perlu dilengkapi 300, Kelengkapan 17% (ring).
4. **Checklist kelengkapan**:
   - Legenda/filter status: Lengkap, Perlu dilengkapi, Masa Tenggang, Expired, Duplikat, Beririsan.
   - Pencarian pimpinan/ketua.
   - Tabel expandable per PAC: Pimpinan, Periode, Ketua, Kekurangan, Status, Persentase PR/PK.
   - Baris anak PR/PK ditentukan dari jalur alamat dan banom data contoh, bukan dibuat dari persentase atau nama PAC. Jika tidak ada relasi, tampilkan kondisi kosong. Ringkasan publik tetap cuplikan agregat lama.
   - Data 21 PAC (10 IPNU, 11 IPPNU).
5. Footer publik.

#### Template Surat publik `/template-surat`
Katalog dapat dicari dan dipakai tanpa login melalui menu publik. Ada satu contoh bawaan; **Pakai Template** membuka salinan (`/template-surat/tulis`) tanpa mengubah template dan tanpa mencatat arsip atau mengambil nomor surat.

### 4.3 Auth
- `/login`
  - Kredensial: Email / No. WhatsApp.
  - Kata sandi + show/hide.
  - Tetap masuk.
  - Lupa sandi → `/reset-pass`.
  - Masuk sebagai akun demo; membuka Beranda Pribadi, atau Ruang Pimpinan jika konteks jabatan demo aktif. Tautan `?t=` membuka Pengkaderan Saya. Isian kredensial hanya divalidasi di form, tidak disimpan atau dipakai sebagai autentikasi.
  - Lanjutkan dengan Google (demo toast).
  - “Belum punya akun? Buat akun” → `/register`.
- `/register`
  - Nama lengkap.
  - Email / No. WhatsApp.
  - Jenis kelamin (segmented Laki-laki/Perempuan).
  - Kata sandi + hint min. 8.
  - Persetujuan PD & PRT.
  - Buat Akun membuka `/me/profil` (atau Pengkaderan Saya jika mendaftar sebuah kegiatan) dan menyimpan identitas dasar di sesi demo saja. Email/WhatsApp dan sandi tidak disimpan.
  - `/register?t=…` menampilkan event yang tertaut. Event tidak ditemukan atau belum/tidak lagi buka tidak dapat didaftarkan. Saat buka, akun baru atau akun demo aktif dapat membuat pengajuan `SUBMITTED` yang belum terklasifikasi, sekali per akun/event.
- `/reset-pass`
  - Email / No. WhatsApp.
  - Kirim tautan reset (demo toast).
  - Kembali ke masuk.

### 4.4 Dashboard
Pindah ke:
```
/sh3d0w
/sh3d0w/persuratan
/sh3d0w/persuratan/surat-masuk
/sh3d0w/persuratan/surat-keluar
/sh3d0w/persuratan/template-surat
/sh3d0w/persuratan/template-surat/editor
/sh3d0w/persuratan/template-surat/tulis
/sh3d0w/persuratan/nomor-sertifikat
/sh3d0w/persuratan/nomor-sertifikat/pengaturan
/sh3d0w/persuratan/pengaturan
/sh3d0w/anggota
/sh3d0w/anggota/:id
/me
/me/profil
/me/pendidikan
/me/pengkaderan
/me/keanggotaan
/me/kta
/sh3d0w/pimpinan
/sh3d0w/pimpinan/:id
/sh3d0w/kaderisasi
/sh3d0w/kaderisasi/:id
/sh3d0w/kaderisasi/pengaturan
/sh3d0w/jenis-jabatan
/sh3d0w/jenis-surat
/sh3d0w/alamat
```
Semua link internal, search result, dan redirect login demo diperbarui. Nama pimpinan dan anggota di tabel menjadi tautan ke halaman detail; ikon mata juga membuka detail. Modal edit di list Data Anggota dihapus; edit biodata hanya lewat form inline Detail Anggota, sedangkan modal list hanya untuk tambah anggota.

Menu operasional lama berada di **Ruang Pimpinan** (`/sh3d0w`). Akun pribadi mewakili Pimpinan melalui konteks jabatan, bukan sebagai pemilik data organisasi. **Ruang Pribadi** (`/me`) memiliki sidebar Data Saya terpisah dan tidak menampilkan pencarian atau notifikasi organisasi. Pemisahan ini adalah navigasi demo, bukan izin server.

Dashboard **Persuratan**:
- Submenu: **Surat Masuk**, **Surat Keluar**, **Template Surat**, dan **Nomor Sertifikat**. URL lama `/sh3d0w/persuratan` tetap membuka arsip masuk (atau keluar dengan `?jenis=keluar`); kedua editor dan namespace draf tetap independen. Splash berada di shell Blade, bukan di dalam editor. Tombol Editor menampilkannya sebelum kunjungan Inertia, dan akses URL langsung menampilkannya sejak HTML awal. Indikator berulang selama pemuatan; splash memudar setelah editor selesai inisialisasi dan durasi minimal 3 detik terpenuhi. Draf tetap dimuat di balik splash dan splash tidak masuk hasil cetak.
- **Template Surat** memakai satu katalog publik tanpa pemilik atau pemilih Pimpinan. **Admin Demo** saja dapat membuat, mengubah, dan menghapus template dari Ruang Pimpinan. Nama wajib dan unik dalam katalog; dokumen menyimpan isi, kop/header, footer, format, pengaturan kertas, dan pemisah halaman. Halaman publik tidak menampilkan aksi pengelolaan. Salinan dan draf sesi terpisah per template dan akun demo/tamu, serta tidak memakai kedua namespace draf editor biasa. Menghapus template juga menghapus draf sesi yang bersumber darinya dengan konfirmasi. Perubahan admin terlihat pada katalog sesi yang sama hingga halaman dimuat ulang, bukan publikasi lintas pengguna atau perangkat. Penjagaan admin masih prototipe frontend, bukan otorisasi server.
- Arsip mengacu pada sumber `/srv/edo-old/mail`: `NomorSurat.code` adalah nomor surat lengkap, dengan klasifikasi lama A/B/C. Label lama dipertahankan; arsip baru dapat memilih kode indeks dari katalog IPNU atau IPPNU. Jalur manual menerima nomor lengkap sebagaimana tertulis di dokumen dan tidak menggunakan seri otomatis. Catat perihal, tanggal surat, tanggal diterima/dikirim, kop dan keterangan opsional, serta PDF asli (maks. 10 MB untuk sesi demo). Data contoh lama tanpa PDF boleh tetap tanpa berkas. Halaman tidak mengirim surat.
- **Data Master → Pengaturan Persuratan** dibuka dari sidebar untuk mengatur format dan urutan nomor. Kode indeks dikelola di **Data Master → Jenis Surat**.
- **Struktur & Urutan** menyimpan susunan komponen dan pemisah, digit minimum, seri gabungan/per kelompok/per kode indeks, serta reset tahunan/per masa khidmat atau bakti. `{periode}` memakai urutan kepengurusan penerbit dalam angka Romawi (misalnya 20 → `XX`), bukan rentang tahun. Isinya diatur di Detail Pimpinan → Periode. Jika format memakai `{periode}` dan urutan belum diisi, penomoran otomatis ditolak tanpa menebak urutan dari tanggal atau data contoh. Reset per periode tetap mengikuti ID periode yang mencakup tanggal surat. Untuk Surat Keluar baru, pilih nomor manual, otomatis satu penerbit, atau otomatis bersama. Seri terpisah tiap penerbit; tahun/periode mengikuti tanggal surat, bukan tanggal pencatatan. Nomor hanya dialokasikan saat simpan berhasil. Perubahan aturan atau penghapusan arsip tidak menulis ulang atau menggunakan kembali nomor otomatis lama. Hitungan otomatis hanya dari sesi demo dan tidak diambil dari arsip contoh atau nomor manual.
- **Surat Bersama** (`SB`, berbeda dari `SKB`) memakai katalog lintas banom dan format yang dapat diatur per kode pada lingkup Bersama di Pengaturan Persuratan. Pilih satu pengirim IPNU dan satu pengirim IPPNU setingkat serta sewilayah/seinstansi. Format bawaan `001-002/PC/SB/VII-VIII/IX/2026` menempatkan urutan dan periode IPNU dahulu. Jika kedua urutan sama, `{urut_bersama}` hanya menampilkan satu nilai (mis. `001`, bukan `001-001`), tetapi dua alokasi tetap dicatat pada satu arsip. Masing-masing mengikuti aturan seri/reset penerbit dan periode yang mencakup tanggal surat. Pratinjau tidak mengambil nomor; kedua alokasi baru dicatat bersama setelah validasi simpan berhasil. Jalur manual tetap tersedia.
- Pengirim Surat Keluar dan penerima Surat Masuk wajib Pimpinan terdaftar. Form baru mengisi default dari konteks jabatan; jika belum dipilih tetapi akun hanya punya satu Pimpinan dari jabatan aktif, gunakan Pimpinan itu tanpa mengganti konteks sesi. Jika tidak ada pilihan yang jelas, pilih Pimpinan di form. Pihak lawan tetap bisa memilih Pimpinan atau nama manual tanpa membuat record master. Saat edit, pengaturan default tidak menimpa arsip lama dan isian manual historis boleh dipertahankan. Relasi dari kedua sisi melindungi Pimpinan dari penghapusan. Nilai contoh lama yang tidak diketahui tidak ditebak. Pencarian, filter kode/status, detail, unduhan, dan ekspor CSV bekerja per daftar.
- Tab **IPNU** dan **IPPNU** hanya ada di Nomor Sertifikat (`?tab=ippnu` untuk IPPNU, `?jenis=` memilih jenis pengkaderan; tautan lama `?event=` membuka jenis event tersebut). Kegiatan harus punya penyelenggara yang semuanya PAC/PR/PK di bawah Cabang Trenggalek, dengan minimal satu dari banom tab. Kegiatan Cabang sendiri, eksternal, dan di luar wilayah tidak dapat dipilih.
- Pilih jenis pengkaderan untuk melihat daftar pendaftaran gabungan dari semua kegiatan sejenis, lengkap dengan penyelenggara, tanggal kegiatan, dan progres penomoran. Pencatatan masih memakai pendaftaran peserta pada kegiatan asalnya. Nomor otomatis atau manual dicatat setelah pendaftaran `OK`, bukan berdasarkan jumlah kuota. Satu pendaftaran hanya dapat memiliki satu nomor, termasuk pada kegiatan bersama IPNU–IPPNU; tab menentukan banom penomoran, bukan banom peserta. Nomor unik dalam banom yang mencatatnya. Perubahan status tidak membuang nomor yang sudah tercatat.
- **Pengaturan Nomor Sertifikat** dibuka dari Nomor Sertifikat dan terpisah dari aturan surat. Atur format, digit minimum, dan reset tahunan/per masa khidmat/bakti berdasarkan tanggal terbit. Seri wajib per banom dan jenis pengkaderan (jenjang formal atau nama jenis nonformal); MAKESTA dari penyelenggara berbeda melanjutkan hitungan yang sama selama cakupan resetnya sama. Jenis dicatat saat nomor diterbitkan. Reset per periode memakai periode PC Trenggalek sesuai banom; `{periode}` memakai urutan kepengurusan PC dalam angka Romawi. Format membutuhkan `{kegiatan}` sebagai penanda jenis; `{id_kegiatan}` opsional dan tidak memisahkan seri. Pratinjau tidak mengalokasikan nomor; nomor otomatis baru dicatat saat simpan, tidak ditulis ulang, dan tetap dicadangkan bila catatan dihapus. Nomor manual tidak menambah urutan otomatis, tetapi nomor lengkap yang sedang dicatat tidak boleh dipakai ulang.
- Penghapusan peserta, anggota, event, dan perubahan penyelenggara yang memutus cakupan ditolak selama masih ada nomor terkait. Menghapus nomor tidak menghapus peserta atau berkas sertifikat. Pencatatan ini tidak menerbitkan sertifikat dan hanya tersimpan di sesi demo.

Dashboard **Kaderisasi** `/sh3d0w/kaderisasi`:
- Satu baris statistik: **MAKESTA**, **LAKMUD**, **Lainnya**, dan **Jumlah Anggota**. Di layar sempit baris dapat digeser mendatar tanpa melebarkan halaman.
- Tiga kartu pengkaderan menghitung anggota unik per kelompok di antara pendaftaran `OK`; tidak menyatakan kelulusan atau kelas anggota. Jumlah Anggota mempertahankan total contoh yang sama dengan beranda.
- Tabel **Event Pengkaderan**: pencarian (termasuk seluruh penyelenggara), filter tipe, paginasi; aksi buat, buka detail, ubah, dan hapus.
- **Buat Event** dan edit inline memakai `KaderisasiEventForm`: pilih jenjang formal atau masukkan nama non-formal; tautkan satu atau lebih pimpinan, atau isi nama penyelenggara eksternal. Jika daftar penyelenggara masih kosong, memilih pimpinan otomatis menambahkan banom pasangan dengan alamat yang sama dan keduanya tetap dapat diubah/dilepas. Isi tanggal/jam, durasi, tempat, logo, dan pengaturan pendaftaran. Tipe/nama panjang ditampilkan dari referensi jenjang, bukan field duplikat.
- Pendaftaran membutuhkan kedua tanggal yang berurutan, kecuali dibuka paksa. Kuota internal dan eksternal terpisah; kosong berarti tanpa batas. Pendaftaran tak terklasifikasi dan peserta ditolak tidak mengisi kuota.

Detail event `/sh3d0w/kaderisasi/:id` (tab melalui `?tab=`):
- Hero: identitas, logo, penyelenggara, jadwal, status kegiatan, jumlah relasi peserta, dan sisa kuota per kategori. Tautan `/register?t=…` tersedia ketika dibuka dan membaca event yang tersedia di sesi prototipe.
- Tab **Kegiatan**: tampilan baca terlebih dahulu dengan tombol **Edit Kegiatan**; form edit dapat dibatalkan. Aturannya sama seperti pembuatan. Event yang masih terkait Nomor Sertifikat tidak dapat dihapus. Jika tidak dirujuk, menghapus event juga menghapus pendaftaran, penugasan, nilai, tim, dan berkas event, bukan akun anggota atau referensi global.
- Tab **Peserta**: tambah peserta memakai search dropdown AJAX ke data anggota aktif (query kosong tidak menampilkan hasil, pencarian nama/NIA, mengecualikan peserta terdaftar). Satu akun per event; relasi baru `SUBMITTED` dan belum terklasifikasi. Edit status `SUBMITTED/INVITED/OK/REJECTED`, klasifikasi internal/eksternal, dan sertifikat opsional. Persetujuan perlu klasifikasi. Status tetap dapat diubah tanpa menghapus nilai atau nomor sertifikat. Pendaftaran yang memiliki nilai atau nomor sertifikat tidak bisa dilepas sebelum referensi tersebut dihapus.
- Tab **Materi**: materi dibedakan menjadi **Materi Wajib** (otomatis dari jenis pengkaderan, tidak dapat dilepas) dan **Materi Tambahan** (dipilih manual per event). Penugasan menyalin snapshot kode, nama, komponen, dan status wajib; penugasan yang sudah dinilai tidak dapat dilepas.
- Tab **Nilai**: matriks peserta `OK`, editor komponen, nilai akhir saat semua materi terisi, dan predikat bila ada rentang yang disalin ke event. Salinan predikat tidak berubah karena edit global; dapat disalin ulang sebelum ada nilai.
- Tab **Administrasi**: checklist dari template global, termasuk item per materi. Simpan, unduh, ganti, atau hapus berkas event. Berkas yang tidak lagi masuk checklist tetap tersedia.
- Tab **Pengaturan Event**: daftar instruktur/pelatih, maksimal satu penanggung jawab, serta biaya sertifikat, penerima, dan bukti opsional. Tidak memberikan hak akses atau memproses uang.
- `DateRangePicker` reusable dipakai pada tanggal kegiatan dan rentang pendaftaran. Tidak ada persistensi, policy server, atau integrasi impor/ekspor pada tahap prototipe ini.

Pengaturan global `/sh3d0w/kaderisasi/pengaturan`:
- **Katalog Materi**: kode unik, nama (termasuk variasi opsional), deskripsi, tujuan jenjang, skema komponen, urutan dan status aktif. Materi yang sedang digunakan tidak dapat dihapus; nonaktifkan agar tidak dapat ditugaskan ulang.
- **Penilaian**: skema default per jenjang dengan bobot total 100%, serta rentang predikat 0–100 tanpa celah/tumpang tindih apabila digunakan. Mengubah referensi tidak menulis ulang snapshot penugasan atau nilai.
- **Template Administrasi**: konfigurasi checklist per jenjang/nama kegiatan. Checklist tidak memiliki berkas; unggahan disimpan per event, terpisah dari bukti pembayaran.

### 4.5 Detail pimpinan & anggota
#### 4.5.1 Pimpinan `/sh3d0w/pimpinan/:id`
- **Tambah Pimpinan**: pilih master wilayah dan satu atau dua banom, atau pilih Komisariat serta isi nama instansi. Nama/tingkat diturunkan dan pasangan wilayah–banom tidak boleh ganda. Pimpinan baru tidak mendapat periode otomatis.
- Hero: logo pimpinan (fallback EDO), nama/tingkat/banom, wilayah, periode aktif, dan pilihan **Periode yang dilihat** (`?period=`).
- Tab **Informasi**: wilayah induk dan identitas baca-saja; alamat sekretariat, logo, kontak, dan kanal resmi dapat diedit.
- Tab **Periode**: CRUD periode (tambah, ubah, hapus) dengan tanggal mulai/sampai, nomor SK, Surat Pengesahan PDF/JPG/PNG, urutan kepengurusan, dan aksi **Aktifkan** terpisah. Tolak periode ganda/beririsan, urutan duplikat, dan penghapusan jika masih berisi keanggotaan; aktivasi mengubah keanggotaan periode lebih lama menjadi `ALUMNI`.
- Tab **Keanggotaan**: tabel selalu difilter periode lewat dropdown (default periode aktif; tidak pernah menampilkan seluruh periode sekaligus). Tersedia **Attach** anggota dengan pilihan periode, pencarian anggota, tree jabatan, dan status, serta **Detach** dengan konfirmasi. Data historis tanpa akun bersifat baca-saja.
- Tab **Pengkaderan**: event yang merujuk pimpinan sebagai penyelenggara. Tidak dibatasi oleh periode yang dilihat.
- Empty state “Pimpinan tidak ditemukan” + tautan kembali.

#### 4.5.2 Anggota `/sh3d0w/anggota/:id`
- Hero: foto/inisial, nama, panggilan turunan dari nama, banom turunan dari jenis kelamin, NIA dari relasi nomor anggota jika ada, serta kecamatan domisili.
- Ringkasan: pendidikan, jabatan, pimpinan terkait, dan tahun masuk.
- Tab **Biodata** berupa **form inline dua kolom**, dengan komponen dan aturan simpan yang sama dengan dialog **Tambah Anggota**:
  - Identitas: nama, jenis kelamin (`L`/`P`), NIK (masked + toggle), tahun masuk opsional, tempat/tanggal lahir, status pernikahan, pekerjaan, dan hobi. Banom IPNU/IPPNU ditampilkan otomatis, bukan input. Jenis kelamin tidak diubah dari biodata bila sudah ada nomor anggota atau keanggotaan.
  - Domisili & foto: pilih provinsi → kabupaten/kota → kecamatan → desa/kelurahan; simpan ID wilayah, bukan nama. Fixture lama yang hanya punya kecamatan dapat dipertahankan. RT/RW/dusun dan foto profil tetap milik biodata.
  - NIA, PAC organisasi, status keanggotaan, dan jenjang bukan field yang dapat diedit dari biodata. Akun baru tidak otomatis mendapat NIA atau keanggotaan.
  - Validasi inline, ringkasan kesalahan, fokus ke field pertama yang salah, status dirty, dan tombol **Batalkan/Simpan Biodata**. Foto profil dapat dipotong 1:1 dan diputar sebelum disimpan di sesi lokal (hasil maks. 512 px dan 2 MB).
  - **Kontak & Verifikasi** di Profil Saya menyimpan email dan/atau No. WhatsApp secara opsional dan terpisah dari biodata lain. Di ruang Pimpinan kontak disamarkan dan hanya bisa dilihat. Email boleh disimpan sebelum diverifikasi; mengubah email yang tersimpan memerlukan verifikasi ulang.
  - **Email:** sistem mengirim OTP enam digit ke **Kotak Masuk Demo** di modal. Pengguna memasukkan kode; kode yang salah tidak mengubah kontak dan kirim ulang membatalkan kode lama. **WhatsApp:** tidak ada input nomor. Pengguna mengirim pesan yang disiapkan lewat **Kirim Pesan Demo**; sistem mencocokkan tujuan dan isi lalu mencatat nomor fiktif dari metadata pengirim. Keduanya berlaku 5 menit dan hasilnya berlabel **Terverifikasi (demo)**. Tidak ada email/WA sungguhan, webhook, perubahan login, atau penyimpanan lintas sesi.
- Tab **Pendidikan**: tambah, ubah, hapus per akun. Input: tingkat, institusi, jurusan (wajib di D1–D4 dan S1–S3), tahun mulai dan selesai yang berurutan. Pesantren lama boleh dipertahankan sebagai tingkat fixture; alamat/status lama hanya metadata contoh.
- Tab **Keanggotaan**: jabatan, pimpinan, periode, dan status; tombol **Tambah**, ubah, lepas, serta tautan ke pimpinan pada periode tersebut. Tidak ada tab Pimpinan terpisah.
- Dialog keanggotaan: pilih pimpinan dengan banom yang sesuai, periode miliknya, dan ID jabatan. Opsi **Sebagai anggota** hanya untuk PK/PR. Status bukan input; pengajuan baru menunggu konfirmasi dari detail pimpinan.
- Tab **Pengkaderan**: riwayat pendaftaran, klasifikasi, nilai jika disetujui, dan unduhan sertifikat jika tersedia.
- Tab **KTA**: pratinjau dari NIA dan tautan ke layanan KTA dengan `?anggota=…`. NIA tidak berarti KTA resmi sudah terbit.
- Detail Anggota memakai `?tab=`. Data yang tidak tersedia menampilkan kondisi kosong dan tautan kembali.

#### 4.5.3 Ruang Pribadi (`/me`)
- Mengacu pada `edo-mono` (`fe/layouts/menu.js`, dashboard `Personal`, halaman `/y`, dan `be/routes/me.php`): Beranda Pribadi menampilkan ringkasan akun dan aksi **Gunakan Jabatan** dari keanggotaan `OK` yang periodenya aktif. Ini membuka Ruang Pimpinan tanpa mengganti identitas atau mengubah izin. Impersonate tetap terpisah.
- Menu **Data Saya** mengikuti akun demo aktif, bukan ID dari URL. **Profil Saya** dan **Pendidikan Saya** memakai form biodata/pendidikan yang sama dengan data anggota. **Pengkaderan Saya** menampilkan riwayat, nomor dan berkas sertifikat bila tersedia, serta dapat mendaftar kegiatan terbuka. Tautan `?t=` menunjuk kegiatan dari halaman publik. **Keanggotaan Saya** menerima pengajuan baru (`SUBMITTED`) tanpa aksi admin untuk mengubah jabatan atau menyetujui. Pendaftaran dan pengajuan yang masih menunggu boleh ditarik sesuai penjagaan relasi. **KTA Saya** hanya menampilkan pratinjau dari NIA sendiri; pengajuan dan penerbitan resmi belum tersambung.
- `/me/profil` lama mengarah ke halaman Data Saya yang sesuai, termasuk parameter `?tab=pengkaderan&t=…`.
- Perpindahan **Pribadi ↔ Pimpinan** memakai splash yang sama dengan editor, dengan judul sesuai ruang tujuan. Splash ruang menunggu navigasi selesai dan tampil minimal 700 ms; editor tetap minimal 3 detik dan menunggu inisialisasi. Pindah menu atau filter dalam ruang yang sama tidak memakai splash ruang.

### 4.6 Dashboard data master
- **Jenis Jabatan** `/sh3d0w/jenis-jabatan`
  - CRUD referensi jenis jabatan IPNU & IPPNU dalam tampilan **tree** Banom → Kategori → Jabatan → sub-jabatan bertingkat (tampilan compact).
  - Field: organisasi, induk jabatan, kode, nama, kategori, tipe (Pengurus/Anggota), level pimpinan yang diizinkan (PP/PW/PC/PCI/PAC/PK/PR), aktif, urutan.
  - **Anggota default wajib ada** per organisasi; tidak dapat dihapus, dinonaktifkan, atau diubah nama/tipe/organisasinya.
  - Tipe Anggota dan data lama bertanda PR/PK otomatis **hanya untuk PK/PR**; batas level baru mengikuti `allowed_levels` dan diwarisi turunan dari induknya.
  - Kode dan nama unik per organisasi; jenis yang sudah dipakai penugasan tidak dapat dihapus.
  - Penugasan menyimpan ID jenis jabatan sehingga perubahan label tidak mengubah relasi. Identitas (kode, banom, tipe, dan batas tingkat) jenis yang sudah dipakai dikunci.
- **Jenis Surat** `/sh3d0w/jenis-surat`
  - Satu katalog kode indeks untuk Surat Masuk dan Surat Keluar, dengan lingkup IPNU, IPPNU, dan Bersama (IPNU–IPPNU), serta kelompok Umum, Khusus, dan Bersama (PA IPNU Konbes 2023 Pasal 12; PA IPPNU Konbes 2024 Pasal 22–23).
  - Kelola nama, kode yang peka kapitalisasi, kelompok, dan status aktif. Kode yang dirujuk tidak dapat dihapus atau diubah identitasnya; arsip menyimpan cuplikan saat dicatat. Perubahan hanya tersimpan di sesi demo.
- **Alamat** `/sh3d0w/alamat`
  - Pohon wilayah bertampilan **compact** memakai AJAX baca-saja (`GET /sh3d0w/alamat/data`). Awalnya hanya provinsi; membuka cabang mengambil anak langsung dengan `parentId`. Cabang yang berhasil dimuat disimpan selama halaman terbuka; tersedia status memuat dan coba lagi saat gagal.
  - Pencarian nama/kode via `q` mencakup cabang yang belum dibuka dan menampilkan hasil beserta jalur induknya. Server membatasi 50 kecocokan langsung per pencarian.
  - Tambah, ubah, dan hapus tetap di store demo. Perubahan sesi digabung dengan hasil baca server dan ikut terlihat pada form Anggota dan Pimpinan. Node yang masih punya turunan atau dipakai tidak bisa dihapus. Komisariat tetap dikelola dari Tambah Pimpinan dan bukan pilihan domisili anggota.
- **Periode, Penugasan, dan Pendidikan tidak memiliki halaman master terpisah.**
  - Halaman `/sh3d0w/periode`, `/sh3d0w/jabatan`, dan `/sh3d0w/pendidikan` dihapus.
  - Data relasinya tetap tersedia di detail pimpinan dan detail anggota.
- **SearchSelect** dipakai pada form relasi surat/anggota/pimpinan/program dan filter anggota/pimpinan.
- **ConfirmModal** untuk semua aksi hapus/lepas: surat, anggota, pimpinan, program, periode, keanggotaan, jenis jabatan, dan alamat.
- Cascading delete untuk entity editable:
  - anggota → pendidikan + jabatan
  - pimpinan → periode + jabatan
- Data periode/jabatan/pendidikan tidak memiliki halaman master; cascade tetap mengikuti entity induk (anggota/pimpinan).
- Pengelolaan kontekstual dari detail pimpinan: tambah/ubah/hapus periode dan pindah periode anggota.
- Pengelolaan kontekstual dari detail anggota/pimpinan: attach, detach, dan modifikasi keanggotaan.

### 4.7 Dashboard layanan
- **Impersonate** `/sh3d0w/impersonate`
  - Daftar pimpinan PC/PAC/PK/PR; pencarian; filter organisasi.
  - Konfirmasi modal “Masuk sebagai pimpinan?”.
  - Banner mode impersonate demo + tombol keluar.
- **Sinkronisasi SISTA & Sirekan** `/sh3d0w/sinkronisasi`
  - Metrik total/cocok/perlu verifikasi/terakhir sinkron.
  - Kartu sumber SISTA & Sirekan; aksi sinkron (demo), status, record.
  - Tabel riwayat sinkronisasi.
- **Kartu Tanda Anggota** `/sh3d0w/kta`
  - Pemilih anggota (cari/filter), preview KTA digital dengan QR/barcode.
  - Aksi cetak/unduh demo.
- **EDOPedia** — tautan eksternal di grup nav “Layanan”.
- Nav sidebar: grup **Layanan** berisi Impersonate, Sinkronisasi, Kartu Anggota, EDOPedia.

## 5. Komponen
| Komponen | Fungsi |
|---|---|
| `PublicLayout.vue` | Ambient, header, main, footer, toast, skip link |
| `PublicHeader.vue` | Floating nav, mobile menu, auth, theme |
| `PublicFooter.vue` | Navigasi, kontak, SHEDOW badge |
| `SectionHeading.vue` | Eyebrow/judul/deskripsi/actions |
| `FeatureCard.vue` | Kartu fitur dengan tone ikon |
| `HeroPreview.vue` | Mockup dashboard untuk hero |
| `QuoteCard.vue` | Quote + navigasi manual |
| `CompletenessRing.vue` | Ring persentase conic-gradient |
| `PacChecklistRow.vue` | Baris PAC expandable + child rows |
| `AuthBrandHeader.vue` | Brand header untuk halaman auth |
| `Register.vue`, `ResetPassword.vue` | Halaman auth baru |
| `Login.vue` | Update kredensial, Google, link |
| `Dashboard/Impersonate.vue` | Simulasi mewakili pimpinan |
| `Dashboard/Sinkronisasi.vue` | Status & aksi sinkron SISTA/Sirekan |
| `Dashboard/Kta.vue` | Pemilih anggota + preview KTA digital |
| `SearchSelect.vue` | Combobox searchable untuk relasi |
| `ConfirmModal.vue` | Konfirmasi hapus/lepas data |
| `Dashboard/PimpinanDetail.vue` | Detail pimpinan: informasi, periode, keanggotaan, pengkaderan |
| `Dashboard/AnggotaDetail.vue` | Detail Anggota dan Profil Saya: biodata, pendidikan, keanggotaan, pengkaderan, KTA |
| `Dashboard/KaderisasiPengaturan.vue` | Referensi global: katalog, skema/predikat, template administrasi |
| `KaderisasiEventSettings.vue` | Tim dan pengaturan pembayaran sertifikat per event |
| `KtaPreview.vue` | Pratinjau KTA demo berdasarkan NIA; dipakai ulang oleh detail dan layanan KTA |
| `Dashboard/Kaderisasi.vue` | Ringkasan pengkaderan dan jumlah anggota + tabel event |
| `Dashboard/KaderisasiDetail.vue` | Detail event: hero + link pendaftaran, tabs, peserta, materi, nilai, administrasi |
| `DateRangePicker.vue` | Date picker reusable: rentang, tanggal tunggal, waktu opsional |
| `ImageCropDialog.vue` | Editor lokal JPG/PNG/WebP: area potong, rotasi ±90°, reset; dipakai untuk foto profil, logo, dan lampiran gambar. Lampiran boleh memakai berkas asli. PDF dan editor surat tidak berubah. |
| `KaderisasiEventForm.vue` | Form bersama untuk buat/ubah kegiatan, penyelenggara, dan pendaftaran |
| `KaderisasiPeserta.vue` | Daftar dan form pendaftaran, status, klasifikasi, sertifikat |
| `KaderisasiMateriForm.vue` | Pilih dan urutkan penugasan materi dari katalog |
| `KaderisasiNilaiForm.vue` | Matriks peserta × penugasan dan editor nilai komponen per peserta |
| `KaderisasiMateriModal.vue` | Modal penugasan materi; nilai terkunci sampai materi tersedia |
| `KaderisasiAdministrasiForm.vue` | Form berkas administrasi dan daftar unduh/hapus |
| `ProgramFormModal.vue` | Dialog Buat Event dengan form yang sama seperti detail |
| `AnggotaBiodataForm.vue` | Form biodata inline dua kolom, foto, validasi, dirty state |
| `AnggotaKontak.vue`, `VerifikasiKontakModal.vue` | Kontak opsional; OTP email demo dan verifikasi balik WhatsApp tanpa input nomor |
| `KeanggotaanFormModal.vue` | Attach/ubah keanggotaan; pimpinan, periode, jabatan dari referensi |
| `MasaKhidmatFormModal.vue` | Tambah/ubah masa khidmat dari detail pimpinan |
| `MovePeriodeModal.vue` | Pindah periode massal pengurus terpilih |
| `JenisJabatanFormModal.vue` | CRUD referensi jenis jabatan + aturan PR/PK |
| `AlamatFormModal.vue` | Tambah/ubah node alamat bertingkat |
| `AlamatTreeNode.vue` | Render tree alamat rekursif |
| `Dashboard/JenisJabatan.vue` | CRUD jenis jabatan |
| `Dashboard/Alamat.vue` | CRUD alamat berbentuk tree |

## 6. Data frontend (`data/public.js`)
- `publicFeatures` — 6 fitur.
- `publicQuotes` — minimal 3 quote.
- `publicLevelSummary` — PAC/PK/PR + IPNU/IPPNU.
- `publicCompleteness` — 360/60/300/17%.
- `pacStats` — 21 baris PAC:
  ```ts
  {
    id, org: 'IPNU'|'IPPNU', nama, periode, ketua,
    status: 'Lengkap'|'Perlu dilengkapi'|'Masa Tenggang'|'Expired'|'Duplikat'|'Beririsan',
    percent, complete, total, shortages: string[],
    children: { id, level:'PR'|'PK', nama, periode, ketua }[]
  }
  ```
- `publicStats` — angka hero/stats strip.
- `data/master.js` — opsi institusi, jenjang pendidikan, status.
- `data/reference.js` — seed jenis jabatan, tingkat alamat, dan referensi pengkaderan formal. `resources/data/alamat.json` adalah fixture yang dipakai oleh endpoint baca alamat dan store prototipe untuk mempertahankan ID dan relasi yang sama.
- `data/kaderisasi.js` — event, relasi penyelenggara dan peserta, katalog, penugasan, nilai, serta agregat acara contoh yang terpisah.
- `data/relations.js` — seed periode, keanggotaan, dan pendidikan.
- Store `dashboard` — data anggota, pendidikan, organisasi, dan surat. Store `kaderisasi` — event dan data per event; `kaderisasiReferensi` — pengaturan lintas event. `sessionDemo` hanya mengikat UI ke akun dan konteks jabatan demo.
- Store relasi: `simpanKeanggotaan`, `ubahStatusKeanggotaan`, `pindahKeanggotaan`, `detachJabatan`, `simpanPeriode`, `aktifkanPeriode`, `detachPeriode`.
- Store referensi: CRUD `jenisJabatan`, CRUD `alamat`, `alamatPath`, `addressOptions`; `deleteJenisJabatan` melindungi default dan referensi yang sudah dipakai.
- Biodata anggota menyimpan `gender`, `addressId`, `joined`, identitas, dan rincian profil. `seedNomorAnggota` menyimpan nomor contoh terpisah dengan `anggotaId` dan tipe; banom serta domisili tampilan dihitung, bukan field yang diedit. Status lama hanya metadata contoh, bukan status keanggotaan. Tidak ada klasifikasi anggota berdasarkan jenjang pengkaderan pada biodata, daftar, ekspor, atau pratinjau KTA.
- Master reference data tidak memiliki tombol CRUD di halaman master; pengelolaan periode/keanggotaan dilakukan dari detail.

## 7. Design & UX
- Layout publik maksimum `max-w-7xl` dengan padding `px-4 sm:px-6 lg:px-8`.
- Header publik berupa floating pill (`sticky top-3`, `rounded-full`, blur) seperti dashboard.
- Card double-bezel; radius 1.5rem.
- Tombol pill + nested trailing icon untuk CTA utama.
- Section spacing `py-16 sm:py-24`.
- Dark mode memakai token yang sama; kontras AA.
- Reveal `v-reveal`; stagger; hover lift.
- Tidak ada autoplay carousel.
- Mobile-first; navigasi mobile berupa panel di bawah header.
- Semua target sentuh ≥44px.
- Tabel statistik: `overflow-x-auto`, caption sr-only.
- Halaman detail memakai hero gradient, stat tile, tab, dan kartu relasi; judul entitas memakai `h2` agar tetap satu `h1` per halaman.
- Form biodata anggota memakai layout dua kolom (identitas / domisili & profil) dengan separator vertikal di desktop, satu kolom di mobile, dan action bar di bawah form.
- Halaman data referensi memakai badge “Referensi”, tanpa tombol tambah/ubah/hapus.
- Aksi keanggotaan memakai ikon ubah/lepas, checkbox seleksi, dialog konfirmasi, dan toast.
- Masa khidmat memakai label dinamis: **Masa Khidmat** (IPNU) / **Masa Bakti** (IPPNU).
- Alamat memakai tree rekursif dengan indentasi, badge tingkat, kode wilayah, jumlah turunan, dan aksi tambah/ubah/hapus.
- Jenis Jabatan memakai badge Default/Hanya PR/PK dan proteksi hapus pada data default.

## 8. Aksesibilitas
- Satu `h1` per halaman.
- Label form terlihat; error inline + ringkasan error fokus.
- `aria-expanded` untuk menu mobile & baris checklist.
- `aria-pressed` untuk gender/status filter.
- `aria-live` untuk toast/hasil.
- Fokus ring terlihat; skip link.
- Animasi tetap aktif; `prefers-reduced-motion` sengaja diabaikan.
- Link eksternal memakai `target="_blank"` + `rel="noopener noreferrer"`.

## 9. Kriteria penerimaan
- [x] `/` menampilkan home publik lengkap.
- [x] Nav Beranda/Fitur/Pengkaderan scroll ke section yang benar.
- [x] `/statistik/pimpinan` menampilkan ringkasan + checklist + expand.
- [x] `/login`, `/register`, `/reset-pass` berfungsi sebagai UI dengan validasi.
- [x] Login demo mengarah ke `/sh3d0w`.
- [x] Dashboard lama tetap berfungsi di `/sh3d0w/*`.
- [x] Halaman Impersonate, Sinkronisasi, dan KTA dapat diakses dari sidebar Layanan.
- [x] Halaman Jenis Jabatan dan Alamat tersedia di grup Data Master dengan CRUD.
- [x] Default Anggota wajib ada dan aturan hanya PR/PK diterapkan pada form keanggotaan.
- [x] Alamat ditampilkan sebagai tree dan CRUD menjaga integritas parent/child.
- [x] Halaman Periode, Penugasan, dan Pendidikan dihapus dari Data Master; data relasinya tetap dipakai di detail.
- [x] Event kaderisasi ditampilkan sebagai tabel dengan pencarian, filter tipe, paginasi, dan aksi buka detail/ubah/hapus.
- [x] Detail event pengkaderan memiliki hero dengan link pendaftaran di kanan, tab kegiatan/peserta/materi/nilai/administrasi; timeline dan penyelenggara dihapus.
- [x] Edit event, materi, nilai, administrasi, dan pengaturan dilakukan inline seperti Data Anggota, bukan modal.
- [x] Pengaturan pendaftaran digabung ke tab Kegiatan agar lebih ringkas.
- [x] DateRangePicker reusable tersedia untuk rentang tanggal, tanggal tunggal, dan waktu.
- [x] Materi dan Nilai digabung dalam satu tab; tab hanya menampilkan nilai, sedangkan seluruh manajemen materi ada di modal Atur Materi.
- [x] Form event memakai field v2: tipe, jenjang/kegiatan, pelaksana, tanggal + durasi, logo, dan pengaturan pendaftaran.
- [x] Detail pimpinan menampilkan biodata terkelompok, tabel periode, dan tabel keanggotaan.
- [x] Detail anggota menampilkan form biodata inline dua kolom, pendidikan, keanggotaan, dan pimpinan terkait.
- [x] Modal edit di list Data Anggota dihapus; list hanya menyediakan tambah, detail, dan hapus.
- [x] Keanggotaan dapat ditambah, diubah, dilepas, dan dipindahkan periodenya.
- [x] Masa khidmat dapat ditambah, diubah, dan dihapus dari detail pimpinan.
- [x] Nama/ikon mata di list pimpinan dan anggota membuka halaman detail.
- [x] CRUD surat/anggota/pimpinan/program mendukung edit dan hapus.
- [x] SearchSelect dipakai pada form relasi dan filter anggota/pimpinan.
- [x] Keyboard SearchSelect diuji: Enter membuka, pencarian, ArrowDown, Enter memilih, Escape/Tab menutup.
- [x] Dark mode, mobile 390px, tanpa horizontal scroll halaman.
- [x] Tidak ada build/git dijalankan.
