<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjaga konsistensi mode dashboard dengan sesi.
 *
 * Mode `PERSONAL` menutup area organisasi (redirect ke dashboard pribadi);
 * membuka halaman pribadi dari mode organisasi otomatis keluar dari konteks
 * pimpinan dan mengaktifkan mode pribadi. Akun tanpa profil anggota hanya
 * boleh membuka beranda pribadi (selector pimpinan); halaman data pribadi
 * lainnya dialihkan ke dashboard. Area organisasi juga ditutup sampai ada
 * pimpinan aktif yang dipilih di sesi.
 */
class EnsureDashboardMode
{
    /**
     * Path yang tidak dibatasi oleh mode.
     *
     * @var list<string>
     */
    private const NEUTRAL = ['dashboard', 'dashboard/mode', 'dashboard/konteks', 'dashboard/profil'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $path = trim($request->path(), '/');
        $mode = (string) $request->session()->get('dashboard_mode', 'ORGANIZATION');

        if (in_array($path, self::NEUTRAL, true) || ! str_starts_with($path, 'dashboard')) {
            return $next($request);
        }

        if (str_starts_with($path, 'dashboard/pribadi')) {
            $hasProfile = $request->user()->member()->exists();

            // Tanpa profil anggota, hanya beranda (selector pimpinan) yang tersedia.
            if (! $hasProfile && $path !== 'dashboard/pribadi') {
                return redirect()->route('dashboard');
            }

            if ($mode !== 'PERSONAL') {
                $request->session()->put('dashboard_mode', 'PERSONAL');
                $request->session()->forget(['active_organizational_unit_id', 'active_membership_id']);
            }

            return $next($request);
        }

        if ($mode === 'PERSONAL') {
            return redirect()->route('dashboard');
        }

        // Area organisasi hanya dibuka setelah pimpinan dipilih.
        if (! $request->session()->has('active_organizational_unit_id')) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
