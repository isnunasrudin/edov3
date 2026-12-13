<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Bawaan Autentikasi
    |--------------------------------------------------------------------------
    |
    | Opsi ini menentukan "guard" autentikasi bawaan dan
    | "broker" reset kata sandi aplikasi Anda. Anda dapat mengubah nilai ini
    | sesuai kebutuhan, tetapi ini titik awal yang pas untuk sebagian besar aplikasi.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Guard Autentikasi
    |--------------------------------------------------------------------------
    |
    | Berikutnya, Anda dapat menentukan setiap guard autentikasi aplikasi.
    | Tentu saja, konfigurasi bawaan yang baik sudah ditentukan untuk Anda
    | yang memakai penyimpanan sesi plus penyedia pengguna Eloquent.
    |
    | Semua guard autentikasi punya penyedia pengguna, yang menentukan bagaimana
    | pengguna benar-benar diambil dari database atau penyimpanan lain
    | yang dipakai aplikasi. Biasanya, Eloquent yang digunakan.
    |
    | Didukung: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Penyedia Pengguna
    |--------------------------------------------------------------------------
    |
    | Semua guard autentikasi punya penyedia pengguna, yang menentukan bagaimana
    | pengguna benar-benar diambil dari database atau penyimpanan lain
    | yang dipakai aplikasi. Biasanya, Eloquent yang digunakan.
    |
    | Jika Anda punya beberapa tabel atau model pengguna, Anda dapat mengonfigurasi beberapa
    | penyedia untuk mewakili model / tabel. Penyedia ini kemudian dapat
    | ditugaskan ke guard autentikasi tambahan yang Anda tentukan.
    |
    | Didukung: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reset Kata Sandi
    |--------------------------------------------------------------------------
    |
    | Opsi konfigurasi ini menentukan perilaku
    | fungsi reset kata sandi Laravel, termasuk tabel penyimpanan token
    | dan penyedia pengguna yang dipanggil untuk benar-benar mengambil pengguna.
    |
    | Waktu kedaluwarsa adalah jumlah menit setiap token reset
    | dianggap valid. Fitur keamanan ini menjaga token berumur pendek
    | sehingga lebih sedikit waktu untuk ditebak. Anda dapat mengubahnya sesuai kebutuhan.
    |
    | Pengaturan throttle adalah jumlah detik pengguna harus menunggu sebelum
    | membuat token reset kata sandi lagi. Ini mencegah pengguna
    | dengan cepat membuat token reset kata sandi dalam jumlah sangat besar.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Konfirmasi Kata Sandi
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan jumlah detik sebelum jendela konfirmasi kata sandi
    | kedaluwarsa dan pengguna diminta memasukkan ulang kata sandi lewat
    | layar konfirmasi. Secara bawaan, batas waktunya tiga jam.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
