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

        return redirect()->route('dashboard');
    }

    /**
     * Buka ruang pribadi lewat /dashboard/pribadi.
     */
    public function personal(Request $request): RedirectResponse
    {
        $request->session()->put('dashboard_mode', 'PERSONAL');

        return redirect()->route('dashboard');
    }
}
