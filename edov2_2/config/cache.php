<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Store Cache Bawaan
    |--------------------------------------------------------------------------
    |
    | Opsi ini mengatur store cache bawaan yang akan dipakai
    | framework. Koneksi ini dipakai jika tidak ada yang
    | ditentukan saat menjalankan operasi cache di dalam aplikasi.
    |
    */

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Store Cache
    |--------------------------------------------------------------------------
    |
    | Di sini Anda dapat menentukan semua "store" cache untuk aplikasi Anda
    | beserta drivernya. Anda bahkan dapat menentukan beberapa store untuk
    | driver cache yang sama untuk mengelompokkan jenis item di cache Anda.
    |
    | Driver yang didukung: "array", "database", "file", "memcached",
    |                    "redis", "dynamodb", "storage", "octane",
    |                    "session", "failover", "null"
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/locks'),
        ],

        'storage' => [
            'driver' => 'storage',
            'disk' => env('CACHE_STORAGE_DISK'),
            'path' => env('CACHE_STORAGE_PATH', 'framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

        'failover' => [
            'driver' => 'failover',
            'stores' => [
                'database',
                'array',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Prefiks Kunci Cache
    |--------------------------------------------------------------------------
    |
    | Saat memakai cache APC, database, memcached, Redis, dan DynamoDB
    | store, bisa ada aplikasi lain yang memakai cache yang sama. Untuk
    | itu, Anda dapat memberi prefiks pada setiap kunci cache agar tidak bentrok.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),

    /*
    |--------------------------------------------------------------------------
    | Kelas yang Dapat Diserialisasi
    |--------------------------------------------------------------------------
    |
    | Nilai ini menentukan kelas yang dapat di-unserialize dari
    | penyimpanan cache. Secara bawaan, tidak ada kelas PHP yang di-unserialize dari
    | cache Anda untuk mencegah serangan gadget chain jika APP_KEY bocor.
    |
    */

    'serializable_classes' => false,

];
