<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga konsistensi mode dashboard dengan sesi.
 *
 * Mode `PERSONAL` menutup area organisasi (redirect ke ruang pribadi);
 * membuka halaman pribadi dari mode organisasi otomatis keluar dari konteks
 * pimpinan dan mengaktifkan mode pribadi. Ruang pribadi berawalan `/me`,
 * ruang pimpinan berawalan `/sh3d0w`. Akun tanpa profil anggota hanya
 * boleh membuka beranda pribadi (selector pimpinan); halaman data pribadi
 * lainnya dialihkan ke beranda pribadi. Area organisasi juga ditutup sampai
 * ada pimpinan aktif yang dipilih di sesi.
 */
class EnsureDashboardMode
{
    /**
     * Path yang tidak dibatasi oleh mode.
     *
     * @var list<string>
     */
    private const NEUTRAL = ['sh3d0w', 'sh3d0w/mode', 'sh3d0w/konteks', 'sh3d0w/profil'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $mode = (string) $request->session()->get('dashboard_mode', 'ORGANIZATION');

        if (in_array($path, self::NEUTRAL, true)
            || (! str_starts_with($path, 'sh3d0w') && $path !== 'me' && ! str_starts_with($path, 'me/'))) {
            return $next($request);
        }

        if ($path === 'me' || str_starts_with($path, 'me/')) {
            $hasProfile = $request->user()->member()->exists();

            // Tanpa profil anggota, hanya beranda (selector pimpinan) yang tersedia.
            if (! $hasProfile && $path !== 'me') {
                return redirect()->route('pribadi.beranda');
            }

            if ($mode !== 'PERSONAL') {
                $request->session()->put('dashboard_mode', 'PERSONAL');
                $request->session()->forget(['active_organizational_unit_id', 'active_membership_id']);
            }

            return $next($request);
        }

        if ($mode === 'PERSONAL') {
            return redirect()->route('pribadi.beranda');
        }

        // Area organisasi hanya dibuka setelah pimpinan dipilih.
        if (! $request->session()->has('active_organizational_unit_id')) {
            return redirect()->route('pribadi.beranda');
        }

        return $next($request);
    }
}
