<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoutesTest extends TestCase
{
    /**
     * Semua halaman prototipe harus dapat dirender tanpa error.
     */
    public function test_all_pages_render_successfully(): void
    {
        $this->withoutVite();

        $routes = [
            '/',
            '/statistik/pimpinan',
            '/login',
            '/register',
            '/reset-pass',
            '/dashboard',
            '/dashboard/persuratan',
            '/dashboard/anggota',
            '/dashboard/anggota/a1',
            '/dashboard/pimpinan',
            '/dashboard/pimpinan/pim-07',
            '/dashboard/kaderisasi',
            '/dashboard/kaderisasi/p1',
            '/dashboard/impersonate',
            '/dashboard/sinkronisasi',
            '/dashboard/kta',
            '/dashboard/jenis-jabatan',
            '/dashboard/alamat',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    /**
     * Route detail harus mengirim id sebagai prop Inertia, bukan dibaca dari URL.
     */
    public function test_detail_routes_pass_id_prop(): void
    {
        $this->withoutVite();

        $cases = [
            '/dashboard/anggota/a1' => 'Dashboard/AnggotaDetail',
            '/dashboard/pimpinan/pim-07' => 'Dashboard/PimpinanDetail',
            '/dashboard/kaderisasi/p1' => 'Dashboard/KaderisasiDetail',
        ];

        foreach ($cases as $uri => $component) {
            $id = basename($uri);

            $this->get($uri)->assertInertia(
                fn (Assert $page) => $page
                    ->component($component, false)
                    ->where('id', $id),
            );
        }
    }
}
