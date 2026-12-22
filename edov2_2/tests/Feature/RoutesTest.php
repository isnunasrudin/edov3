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
            '/sh3d0w',
            '/sh3d0w/persuratan',
            '/sh3d0w/anggota',
            '/sh3d0w/anggota/a1',
            '/sh3d0w/pimpinan',
            '/sh3d0w/pimpinan/pim-07',
            '/sh3d0w/kaderisasi',
            '/sh3d0w/kaderisasi/p1',
            '/sh3d0w/impersonate',
            '/sh3d0w/sinkronisasi',
            '/sh3d0w/kta',
            '/sh3d0w/jenis-jabatan',
            '/sh3d0w/alamat',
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
            '/sh3d0w/anggota/a1' => 'Dashboard/AnggotaDetail',
            '/sh3d0w/pimpinan/pim-07' => 'Dashboard/PimpinanDetail',
            '/sh3d0w/kaderisasi/p1' => 'Dashboard/KaderisasiDetail',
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
