<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DashboardModeController extends Controller
{
    /**
     * Ubah mode dashboard antara ruang organisasi dan ruang pribadi.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in(['ORGANIZATION', 'PERSONAL'])],
        ]);

        $request->session()->put('dashboard_mode', $data['mode']);

        if ($data['mode'] === 'PERSONAL') {
            // Buka Ruang Pribadi sekaligus keluar dari konteks pimpinan.
            $request->session()->forget(['active_organizational_unit_id', 'active_membership_id']);

            return redirect()->route('pribadi.beranda');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Buka ruang pribadi lewat /me.
     */
    public function personal(Request $request): RedirectResponse
    {
        $request->session()->put('dashboard_mode', 'PERSONAL');

        return redirect()->route('pribadi.beranda');
    }
}
