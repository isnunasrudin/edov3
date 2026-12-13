<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nama Aplikasi
    |--------------------------------------------------------------------------
    |
    | Nilai ini adalah nama aplikasi Anda, yang akan dipakai saat
    | framework perlu menempatkan nama aplikasi dalam notifikasi atau
    | elemen UI lain tempat nama aplikasi perlu ditampilkan.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Lingkungan Aplikasi
    |--------------------------------------------------------------------------
    |
    | Nilai ini menentukan "environment" tempat aplikasi Anda
    | berjalan. Ini dapat menentukan cara Anda mengonfigurasi berbagai
    | layanan yang dipakai aplikasi. Atur di berkas ".env" Anda.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Mode Debug Aplikasi
    |--------------------------------------------------------------------------
    |
    | Saat aplikasi dalam mode debug, pesan galat terperinci dengan
    | stack trace akan ditampilkan pada setiap galat yang terjadi di dalam
    | aplikasi. Jika dinonaktifkan, halaman galat generik sederhana ditampilkan.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | URL Aplikasi
    |--------------------------------------------------------------------------
    |
    | URL ini dipakai konsol untuk menghasilkan URL dengan benar saat memakai
    | alat baris perintah Artisan. Atur ini ke root
    | aplikasi agar tersedia di dalam perintah Artisan.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Zona Waktu Aplikasi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan zona waktu bawaan aplikasi, yang
    | dipakai fungsi tanggal dan tanggal-waktu PHP. Zona waktu
    | diatur ke "UTC" secara bawaan karena cocok untuk sebagian besar kasus.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Locale Aplikasi
    |--------------------------------------------------------------------------
    |
    | Locale aplikasi menentukan locale bawaan yang akan dipakai
    | oleh metode terjemahan / lokalisasi Laravel. Opsi ini dapat
    | diatur ke locale apa pun yang Anda rencanakan punya string terjemahan.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Kunci Enkripsi
    |--------------------------------------------------------------------------
    |
    | Kunci ini dipakai layanan enkripsi Laravel dan harus diatur
    | ke string acak 32 karakter agar semua nilai terenkripsi
    | aman. Lakukan ini sebelum men-deploy aplikasi.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Driver Mode Pemeliharaan
    |--------------------------------------------------------------------------
    |
    | Opsi konfigurasi ini menentukan driver untuk menentukan dan
    | mengelola status "maintenance mode" Laravel. Driver "cache" akan
    | memungkinkan mode pemeliharaan dikendalikan di banyak mesin.
    |
    | Driver yang didukung: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
