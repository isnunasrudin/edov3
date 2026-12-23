<?php

namespace App\Models;

use Database\Factories\OrganizationalUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

#[Fillable([
    'address_id',
    'parent_id',
    'organization_code',
    'level',
    'legacy_name',
    'secretariat_address',
    'logo_file_id',
    'official_channels',
    'archived_at',
])]
class OrganizationalUnit extends Model
{
    /** @use HasFactory<OrganizationalUnitFactory> */
    use HasFactory, HasUlids;

    /**
     * Tingkat unit organisasi yang dikenali aplikasi, dari tertinggi ke terendah.
     *
     * @var list<string>
     */
    public const LEVELS = ['pp', 'pw', 'pc', 'pci', 'pac', 'pk', 'pr'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'official_channels' => 'array',
            'archived_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Badan otonom pemilik unit (IPNU/IPPNU).
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_code', 'code');
    }

    /**
     * Node wilayah unit; null untuk PP/PCI lama.
     *
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Unit induk dalam struktur organisasi.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Unit anak langsung.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Logo resmi unit.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'logo_file_id');
    }

    /**
     * Batasi query ke unit yang tidak diarsipkan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Periode kepengurusan unit, terbaru lebih dulu.
     *
     * @return HasMany<LeadershipTerm, $this>
     */
    public function leadershipTerms(): HasMany
    {
        return $this->hasMany(LeadershipTerm::class)->latest('start_date');
    }

    /**
     * Periode yang berlaku pada tanggal tertentu.
     */
    public function currentTerm(?string $date = null): ?LeadershipTerm
    {
        $date ??= now()->toDateString();

        return $this->leadershipTerms()
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();
    }

    /**
     * Jadikan satu periode aktif dan sesuaikan status kepengurusan.
     */
    public function setActiveTerm(LeadershipTerm $term): void
    {
        if ($term->organizational_unit_id !== $this->getKey()) {
            throw new InvalidArgumentException('Periode tidak tersedia untuk pimpinan ini.');
        }

        LeadershipTerm::query()
            ->where('organizational_unit_id', $this->getKey())
            ->whereKeyNot($term->getKey())
            ->update(['is_active' => false]);

        $memberships = Membership::query()
            ->whereHas('leadershipTerm', fn (Builder $query) => $query->where('organizational_unit_id', $this->getKey()))
            ->with('leadershipTerm:id,start_date')
            ->get();

        foreach ($memberships as $membership) {
            if ($membership->status === 'OK'
                && $membership->leadershipTerm?->start_date?->lt($term->start_date)) {
                $membership->update(['status' => 'ALUMNI']);
            } elseif ($membership->status === 'ALUMNI'
                && $membership->leadership_term_id === $term->getKey()) {
                $membership->update(['status' => 'OK']);
            }
        }

        $term->update(['is_active' => true]);
    }
}
