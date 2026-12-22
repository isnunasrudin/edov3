<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Support\Access;
use App\Support\MemberNumbering;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MemberNumberController extends Controller
{
    /**
     * Terbitkan NIA untuk anggota.
     */
    public function store(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeMemberManage($request, $member);

        $banom = Member::banomForGender($member->gender);

        if ($banom === null) {
            throw ValidationException::withMessages([
                'number' => 'Jenis kelamin anggota belum valid untuk penerbitan NIA.',
            ]);
        }

        try {
            app(MemberNumbering::class)->issue($member, $banom);
        } catch (DomainException $exception) {
            throw ValidationException::withMessages([
                'number' => $exception->getMessage(),
            ]);
        }

        return back();
    }

    /**
     * Cabut NIA aktif anggota.
     */
    public function destroy(Request $request, Member $member): RedirectResponse
    {
        $this->authorizeMemberManage($request, $member);

        $number = app(MemberNumbering::class)->activeFor($member);

        if ($number === null) {
            throw ValidationException::withMessages([
                'number' => 'Anggota belum memiliki nomor anggota aktif.',
            ]);
        }

        app(MemberNumbering::class)->revoke($number);

        return back();
    }

    /**
     * Admin Aplikasi atau `membership_admin` pada unit keanggotaan aktif.
     */
    private function authorizeMemberManage(Request $request, Member $member): void
    {
        abort_unless(app(Access::class)->canManageMember($request->user(), $member), 403);
    }
}
