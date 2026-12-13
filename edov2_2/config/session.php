<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Driver Sesi Bawaan
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan driver sesi bawaan yang dipakai untuk
    | request masuk. Laravel mendukung berbagai opsi penyimpanan untuk
    | menyimpan data sesi. Penyimpanan database adalah pilihan bawaan yang baik.
    |
    | Didukung: "file", "cookie", "database", "memcached",
    |            "redis", "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Masa Hidup Sesi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan jumlah menit sesi
    | dibiarkan idle sebelum kedaluwarsa. Jika Anda ingin
    | langsung kedaluwarsa saat browser ditutup, Anda dapat
    | menandainya lewat opsi konfigurasi expire_on_close.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Enkripsi Sesi
    |--------------------------------------------------------------------------
    |
    | Opsi ini memungkinkan Anda dengan mudah menentukan bahwa semua data sesi
    | harus dienkripsi sebelum disimpan. Semua enkripsi dilakukan
    | otomatis oleh Laravel dan Anda dapat memakai sesi seperti biasa.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Lokasi Berkas Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai driver sesi "file", berkas sesi ditempatkan
    | di disk. Lokasi penyimpanan bawaan ditentukan di sini; namun, Anda
    | bebas menyediakan lokasi lain untuk menyimpannya.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Koneksi Database Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai driver sesi "database" atau "redis", Anda dapat menentukan
    | koneksi yang harus dipakai untuk mengelola sesi ini. Ini harus
    | sesuai dengan koneksi pada opsi konfigurasi database Anda.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Tabel Database Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai driver sesi "database", Anda dapat menentukan tabel
    | untuk menyimpan sesi. Tentu saja, bawaan yang wajar sudah ditentukan
    | untuk Anda; namun, Anda boleh mengubahnya ke tabel lain.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Store Cache Sesi
    |--------------------------------------------------------------------------
    |
    | Saat memakai salah satu backend sesi berbasis cache framework, Anda dapat
    | menentukan store cache yang harus dipakai untuk menyimpan data sesi
    | antar request. Ini harus cocok dengan salah satu store cache yang Anda tentukan.
    |
    | Berpengaruh pada: "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Lotre Penyapuan Sesi
    |--------------------------------------------------------------------------
    |
    | Beberapa driver sesi harus menyapu lokasi penyimpanannya secara manual untuk
    | membuang sesi lama dari penyimpanan. Berikut peluang
    | kejadiannya pada request tertentu. Secara bawaan, peluangnya 2 dari 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Nama Cookie Sesi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mengubah nama cookie sesi yang dibuat oleh
    | framework. Biasanya, Anda tidak perlu mengubah nilai ini
    | karena melakukannya tidak memberi peningkatan keamanan berarti.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Path Cookie Sesi
    |--------------------------------------------------------------------------
    |
    | Path cookie sesi menentukan path tempat cookie
    | dianggap tersedia. Biasanya, ini adalah path root
    | aplikasi Anda, tetapi Anda bebas mengubahnya bila perlu.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Domain Cookie Sesi
    |--------------------------------------------------------------------------
    |
    | Nilai ini menentukan domain dan subdomain yang tersedia untuk
    | cookie sesi. Secara bawaan, cookie tersedia untuk
    | domain root tanpa subdomain. Biasanya, ini tidak perlu diubah.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | Cookie Hanya HTTPS
    |--------------------------------------------------------------------------
    |
    | Dengan mengatur opsi ini ke true, cookie sesi hanya dikirim kembali
    | ke server jika browser punya koneksi HTTPS. Ini menjaga
    | cookie tidak terkirim saat tidak bisa dilakukan dengan aman.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | Hanya Akses HTTP
    |--------------------------------------------------------------------------
    |
    | Mengatur nilai ini ke true akan mencegah JavaScript mengakses
    | nilai cookie dan cookie hanya dapat diakses melalui
    | protokol HTTP. Kemungkinan besar Anda tidak perlu menonaktifkan opsi ini.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Cookie Same-Site
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan perilaku cookie saat request lintas situs
    | terjadi, dan dapat dipakai untuk mengurangi serangan CSRF. Secara bawaan, kami
    | mengatur nilai ini ke "lax" untuk mengizinkan request lintas situs yang aman.
    |
    | See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Didukung: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Cookie Terpartisi
    |--------------------------------------------------------------------------
    |
    | Mengatur nilai ini ke true akan mengikat cookie ke situs tingkat atas untuk
    | konteks lintas situs. Cookie terpartisi diterima browser
    | saat ditandai "secure" dan atribut Same-Site diatur ke "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

    /*
    |--------------------------------------------------------------------------
    | Serialisasi Sesi
    |--------------------------------------------------------------------------
    |
    | Nilai ini mengatur strategi serialisasi data sesi, yang
    | secara bawaan JSON. Mengatur ini ke "php" memungkinkan penyimpanan
    | objek PHP di sesi tetapi dapat membuat aplikasi rentan terhadap
    | serangan serialisasi "gadget chain" jika APP_KEY bocor.
    |
    | Didukung: "json", "php"
    |
    */

    'serialization' => 'json',

];
