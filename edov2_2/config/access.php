<?php

/**
 * Matriks akses aplikasi.
 *
 * `roles.code` pada tabel `roles` menyimpan **peran fungsional** (mis. Admin
 * Persuratan, Admin Database), bukan jabatan kepemimpinan. Peran ditugaskan
 * langsung per unit organisasi lewat `organizational_unit_users`;
 * jenis jabatan tidak memberi akses aplikasi.
 *
 * Peran yang tidak terdaftar di sini tidak memberi kapabilitas apa pun, dan
 * penugasan pada unit tidak bisa memberi hak tingkat aplikasi. Application
 * Admin hanya ditentukan oleh daftar ULID akun di
 * konfigurasi (`ADMIN_ULIDS`, dipisah koma).
 */
return [

    'admin_ulids' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_ULIDS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Daftar kapabilitas
    |--------------------------------------------------------------------------
    |
    | Inti setiap modul: lihat dan kelola.
    |
    */
    'capabilities' => [
        'unit.view',
        'unit.manage',
        'member.view',
        'member.manage',
        'letter.view',
        'letter.manage',
        'event.view',
        'event.manage',
        'setting.manage',
        'report.view',
    ],

    /*
    |--------------------------------------------------------------------------
    | Kapabilitas per peran fungsional
    |--------------------------------------------------------------------------
    |
    | Setiap peran dibatasi pada satu unit organisasi. Untuk lintas unit
    | gunakan `ADMIN_ULIDS` (Application Admin).
    |
    */
    'roles' => [
        'correspondence_admin' => [
            'unit.view',
            'member.view',
            'letter.view',
            'letter.manage',
            'report.view',
        ],
        'cadre_admin' => [
            'unit.view',
            'member.view',
            'event.view',
            'event.manage',
            'report.view',
        ],
        'membership_admin' => [
            'unit.view',
            'member.view',
            'member.manage',
            'report.view',
        ],
        'organization_admin' => [
            'unit.view',
            'unit.manage',
            'member.view',
            'report.view',
        ],
        'database_admin' => [
            'unit.view',
            'member.view',
            'letter.view',
            'event.view',
            'setting.manage',
            'report.view',
        ],
    ],
];
