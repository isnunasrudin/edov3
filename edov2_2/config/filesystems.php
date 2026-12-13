<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Disk Filesystem Bawaan
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan disk filesystem bawaan yang harus dipakai
    | oleh framework. Disk "local", serta berbagai disk cloud
    | berbasis cloud tersedia untuk aplikasi Anda untuk penyimpanan berkas.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Disk Berkas Surat
    |--------------------------------------------------------------------------
    |
    | Disk khusus PDF final dan lampiran surat. Gunakan "local" untuk
    | pengembangan dan "s3" (atau disk privat lain) untuk produksi.
    |
    */

    'attachments_disk' => env('ATTACHMENTS_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Disk Filesystem
    |--------------------------------------------------------------------------
    |
    | Di bawah Anda dapat mengonfigurasi sebanyak disk filesystem yang perlu, dan Anda
    | bahkan dapat mengonfigurasi beberapa disk untuk driver yang sama. Contoh untuk
    | sebagian besar driver penyimpanan yang didukung dikonfigurasi di sini sebagai referensi.
    |
    | Driver yang didukung: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Tautan Simbolik
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mengonfigurasi tautan simbolik yang akan dibuat saat
    | perintah Artisan `storage:link` dijalankan. Kunci array harus
    | lokasi tautan dan nilainya harus menjadi targetnya.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
