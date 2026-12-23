<?php

namespace App\Policies;

use App\Models\Letter;
use App\Models\OrganizationalUnit;
use App\Models\User;
use App\Support\Access;
use Illuminate\Support\Collection;

class LetterPolicy
{
    public function __construct(private Access $access) {}

    /**
     * Admin Aplikasi lolos semua pemeriksaan.
     */
    public function before(User $user, string $ability): ?bool
    {
        return $this->access->isAdmin($user) ? true : null;
    }

    /**
     * Melihat surat yang terkait dengan pimpinan tempat akun punya akses.
     */
    public function view(User $user, Letter $letter): bool
    {
        if ($letter->isDraft()) {
            $unit = $letter->draftUnit;

            return $unit !== null && $this->access->can($user, $unit, 'letter.view');
        }

        return $this->archiveUnitsFor($letter)->contains(
            fn (OrganizationalUnit $unit): bool => $this->access->can($user, $unit, 'letter.view'),
        );
    }

    /**
     * Mengubah draf surat.
     */
    public function update(User $user, Letter $letter): bool
    {
        return $this->canManageDraft($user, $letter);
    }

    public function revise(User $user, Letter $letter): bool
    {
        if ($letter->status !== 'ISSUED' || $letter->deleted_at !== null) {
            return false;
        }

        $senders = $letter->archiveEntries()->unarchived()->where('direction', 'OUTGOING')->with('organizationalUnit')->get();
        if (! $senders->contains(fn ($entry): bool => $entry->organizationalUnit?->archived_at === null
            && $entry->organizationalUnit !== null && $this->access->can($user, $entry->organizationalUnit, 'letter.manage'))) {
            return false;
        }

        return ! $letter->archiveEntries()->where('direction', 'INCOMING')
            ->where(fn ($query) => $query->whereNotNull('first_received_at')->orWhere('status', '!=', 'PENDING'))
            ->exists();
    }

    /**
     * Menghapus draf surat.
     */
    public function delete(User $user, Letter $letter): bool
    {
        return $this->canManageDraft($user, $letter);
    }

    /**
     * Menerbitkan draf menjadi surat bernomor.
     */
    public function issue(User $user, Letter $letter): bool
    {
        return $this->canManageDraft($user, $letter);
    }

    /**
     * Pihak yang disebut di surat tidak memperoleh akses tanpa entri arsip.
     *
     * @return Collection<int, OrganizationalUnit>
     */
    private function archiveUnitsFor(Letter $letter): Collection
    {
        return OrganizationalUnit::query()
            ->whereIn('id', $letter->archiveEntries()->unarchived()->select('organizational_unit_id'))
            ->active()
            ->get();
    }

    /**
     * Draf hanya boleh diubah oleh pengelola surat pada pimpinan pemiliknya.
     */
    private function canManageDraft(User $user, Letter $letter): bool
    {
        if (! $letter->isDraft()) {
            return false;
        }

        $unit = $letter->draftUnit;

        return $unit !== null && $this->access->can($user, $unit, 'letter.manage');
    }
}
