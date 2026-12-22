<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\OrganizationalUnit;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Memilih konteks jabatan aktif yang disimpan di sesi login.
 */
class OrganizationalContextController extends Controller
{
    public function __construct(private Access $access) {}

    /**
     * Simpan unit organisasi terpilih dan, jika ada, jabatan aktif.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'organizational_unit_id' => ['required', 'string', 'max:26'],
            'membership_id' => ['nullable', 'string', 'max:26'],
        ]);

        $user = $request->user();
        $unit = OrganizationalUnit::query()->active()->find($data['organizational_unit_id']);

        abort_if($unit === null, 404);
        abort_if($this->access->capabilities($user, $unit) === [], 403, 'This account has no access to the selected organizational unit.');

        $membershipId = $data['membership_id'] ?? null;

        if (is_string($membershipId) && $membershipId !== '') {
            $membership = Membership::query()->with('leadershipTerm')->find($membershipId);

            $owned = $membership !== null
                && $membership->status === 'OK'
                && $membership->member_id !== null
                && $membership->member_id === $user->member?->getKey()
                && $membership->leadershipTerm?->organizational_unit_id === $unit->getKey();

            abort_if(! $owned, 403, 'That position does not apply to the selected organizational unit.');
        } else {
            $membershipId = null;
        }

        $request->session()->put([
            'active_organizational_unit_id' => $unit->getKey(),
            'active_membership_id' => $membershipId,
            // Memilih pimpinan berarti masuk kembali ke ruang organisasi.
            'dashboard_mode' => 'ORGANIZATION',
        ]);

        return redirect()->route('dashboard')->with('status', 'Organizational context updated.');
    }

    /**
     * Hapus konteks jabatan.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget(['active_organizational_unit_id', 'active_membership_id']);
        $request->session()->put('dashboard_mode', 'PERSONAL');

        return redirect()->route('pribadi.beranda')->with('status', 'Organizational context cleared.');
    }
}
