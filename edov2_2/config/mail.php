<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mailer Bawaan
    |--------------------------------------------------------------------------
    |
    | Opsi ini mengatur mailer bawaan yang dipakai untuk mengirim semua
    | pesan email kecuali mailer lain ditentukan secara eksplisit saat mengirim
    | pesan. Semua mailer tambahan dapat dikonfigurasi di dalam
    | array "mailers". Contoh setiap jenis mailer disediakan.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Mailer
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat mengonfigurasi semua mailer yang dipakai aplikasi serta
    | pengaturannya masing-masing. Beberapa contoh sudah dikonfigurasi untuk
    | Anda dan Anda bebas menambah milik sendiri sesuai kebutuhan aplikasi.
    |
    | Laravel mendukung berbagai driver "transport" mail yang dapat dipakai
    | saat mengirim email. Anda dapat menentukan mana yang dipakai untuk
    | mailer Anda di bawah. Anda juga dapat menambah mailer lain jika perlu.
    |
    | Didukung: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Alamat "From" Global
    |--------------------------------------------------------------------------
    |
    | Anda mungkin ingin semua email yang dikirim aplikasi berasal dari
    | alamat yang sama. Di sini Anda dapat menentukan nama dan alamat yang
    | dipakai secara global untuk semua email yang dikirim aplikasi.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],

];
