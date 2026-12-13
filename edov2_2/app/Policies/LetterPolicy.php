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
        return $this->unitsFor($letter)->contains(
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
     * Pimpinan yang terkait dengan surat: pemilik draf, pihak, dan entri arsip.
     *
     * @return Collection<int, OrganizationalUnit>
     */
    private function unitsFor(Letter $letter): Collection
    {
        $unitIds = collect([$letter->draft_organizational_unit_id])
            ->merge($letter->parties()->whereNotNull('organizational_unit_id')->pluck('organizational_unit_id'))
            ->merge($letter->archiveEntries()->pluck('organizational_unit_id'))
            ->filter()
            ->unique()
            ->values();

        return OrganizationalUnit::query()
            ->whereIn('id', $unitIds)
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
