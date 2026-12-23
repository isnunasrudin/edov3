<?php

namespace App\Models;

use Database\Factories\LetterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'template_id',
    'created_by_user_id',
    'draft_organizational_unit_id',
    'status',
    'document',
    'draft_form_data',
    'number_override',
    'sequence_number_override',
    'issued_at',
    'deleted_at',
    'index_code_id',
    'number_source',
    'issuance_idempotency_key',
    'full_number',
    'index_code_snapshot',
    'subject',
    'letter_date',
    'letterhead',
])]
class Letter extends Model
{
    /** @use HasFactory<LetterFactory> */
    use HasFactory, HasUlids;

    /**
     * Draf dan surat terbit memakai baris yang sama.
     *
     * @var list<string>
     */
    public const STATUSES = ['DRAFT', 'ISSUED'];

    /**
     * Asal nomor resmi: seri otomatis atau nomor manual dari dokumen.
     *
     * @var list<string>
     */
    public const NUMBER_SOURCES = ['AUTO', 'MANUAL'];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document' => 'array',
            'draft_form_data' => 'array',
            'index_code_snapshot' => 'array',
            'issued_at' => 'datetime',
            'deleted_at' => 'datetime',
            'letter_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Template asal surat, bila dibuat dari template.
     *
     * @return BelongsTo<LetterTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class);
    }

    /**
     * Akun pembuat draf.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * Pimpinan pemilik draf.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function draftUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'draft_organizational_unit_id');
    }

    /**
     * Kode indeks yang dipakai saat menerbitkan nomor.
     *
     * @return BelongsTo<LetterIndexCode, $this>
     */
    public function indexCode(): BelongsTo
    {
        return $this->belongsTo(LetterIndexCode::class);
    }

    /**
     * Pengirim dan penerima surat.
     *
     * @return HasMany<LetterParty, $this>
     */
    public function parties(): HasMany
    {
        return $this->hasMany(LetterParty::class);
    }

    /**
     * Entri arsip milik pimpinan.
     *
     * @return HasMany<LetterArchiveEntry, $this>
     */
    public function archiveEntries(): HasMany
    {
        return $this->hasMany(LetterArchiveEntry::class);
    }

    public function applicationRequest(): HasOne
    {
        return $this->hasOne(LeadershipApplication::class, 'request_letter_id');
    }

    public function applicationResult(): HasOne
    {
        return $this->hasOne(LeadershipApplication::class, 'result_letter_id');
    }

    public function isApplicationLetter(): bool
    {
        return $this->applicationRequest()->exists() || $this->applicationResult()->exists();
    }

    public function fillPartyMailboxes(string $date): void
    {
        $parties = $this->parties()->whereNotNull('organizational_unit_id')->get();
        foreach ($parties as $party) {
            $isSender = $party->party_role === 'SENDER';
            $this->archiveEntries()->firstOrCreate([
                'organizational_unit_id' => $party->organizational_unit_id,
                'direction' => $isSender ? 'OUTGOING' : 'INCOMING',
            ], [
                'sent_or_received_date' => $date,
                'status' => $isSender ? 'ISSUED' : 'PENDING',
            ]);
        }
    }

    /**
     * Berkas PDF final, pindaian, dan lampiran.
     *
     * @return HasMany<LetterAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(LetterAttachment::class);
    }

    /**
     * Nomor resmi yang sudah diambil dari seri.
     *
     * @return HasMany<LetterNumberAllocation, $this>
     */
    public function numberAllocations(): HasMany
    {
        return $this->hasMany(LetterNumberAllocation::class);
    }

    /**
     * Nomor yang tercatat per pimpinan untuk deteksi duplikat.
     *
     * @return HasMany<RegisteredLetterNumber, $this>
     */
    public function registeredNumbers(): HasMany
    {
        return $this->hasMany(RegisteredLetterNumber::class);
    }

    /**
     * Batasi kueri ke draf aktif.
     */
    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', 'DRAFT')->whereNull('deleted_at');
    }

    /**
     * Batasi kueri ke surat terbit.
     */
    public function scopeIssued(Builder $query): Builder
    {
        return $query->where('status', 'ISSUED');
    }

    /**
     * Batasi kueri ke baris yang belum dihapus.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Apakah baris ini masih draf.
     */
    public function isDraft(): bool
    {
        return $this->status === 'DRAFT';
    }
}
