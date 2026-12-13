<?php

namespace App\Models;

use Database\Factories\TrainingOrganizerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unit organisasi yang menyelenggarakan satu event pengkaderan.
 *
 * Tabel ini memakai PK komposit `(training_event_id, organizational_unit_id)`
 * sehingga tanpa kunci tunggal. Pakai `assign()` / `revoke()` untuk menulis.
 */
#[Fillable(['training_event_id', 'organizational_unit_id', 'created_at'])]
class TrainingOrganizer extends Model
{
    /** @use HasFactory<TrainingOrganizerFactory> */
    use HasFactory;

    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = null;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Event yang diselenggarakan.
     *
     * @return BelongsTo<TrainingEvent, $this>
     */
    public function trainingEvent(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class);
    }

    /**
     * Unit organisasi penyelenggara.
     *
     * @return BelongsTo<OrganizationalUnit, $this>
     */
    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    /**
     * Tautkan unit penyelenggara ke event (idempoten).
     */
    public static function assign(string $trainingEventId, string $organizationalUnitId): void
    {
        static::query()->updateOrInsert(
            [
                'training_event_id' => $trainingEventId,
                'organizational_unit_id' => $organizationalUnitId,
            ],
            ['created_at' => now()],
        );
    }

    /**
     * Lepas unit penyelenggara dari event.
     */
    public static function revoke(string $trainingEventId, string $organizationalUnitId): int
    {
        return static::query()
            ->where('training_event_id', $trainingEventId)
            ->where('organizational_unit_id', $organizationalUnitId)
            ->delete();
    }
}
