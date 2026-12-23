<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['leadership_term_id', 'applicant_id', 'authority_id', 'kind', 'status', 'term_start', 'term_end', 'checklist', 'request_letter_id', 'result_letter_id', 'recommendation_request_letter_id', 'recommendation_result_letter_id'])]
class LeadershipApplication extends Model
{
    use HasUlids;

    public const LEVELS = ['RECOMMENDATION' => ['pr', 'pk'], 'RATIFICATION' => ['pac', 'pr', 'pk']];

    public const STATUS_LABELS = [
        'DRAFT' => 'Draf', 'SUBMITTED' => 'Diajukan', 'REVISION' => 'Perlu Perbaikan',
        'PROCESSING' => 'Sedang Diproses', 'REJECTED' => 'Ditolak', 'ISSUED' => 'Terbit',
    ];

    protected function casts(): array
    {
        return ['checklist' => 'array', 'term_start' => 'date', 'term_end' => 'date'];
    }

    public function statusLabel(): string
    {
        if ($this->status === 'ISSUED') {
            return $this->kind === 'RECOMMENDATION' ? 'Rekomendasi Diterbitkan' : 'Pengesahan Diterbitkan';
        }

        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(LeadershipTerm::class, 'leadership_term_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'applicant_id');
    }

    public function authority(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class, 'authority_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LeadershipApplicationEvent::class);
    }

    public function requestLetter(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'request_letter_id');
    }

    public function resultLetter(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'result_letter_id');
    }

    public function recommendationRequestLetter(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'recommendation_request_letter_id');
    }

    public function recommendationResultLetter(): BelongsTo
    {
        return $this->belongsTo(Letter::class, 'recommendation_result_letter_id');
    }
}
