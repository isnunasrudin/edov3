<?php

namespace App\Models;

use Database\Factories\TrainingStaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Penugasan tim pengkaderan pada satu event.
 *
 * PK komposit `(training_event_id, member_id, role)`; gunakan `assign()` dan
 * `revoke()`. Satu anggota boleh menjadi instruktur sekaligus penanggung jawab.
 */
#[Fillable(['training_event_id', 'member_id', 'role', 'created_at'])]
class TrainingStaff extends Model
{
    /** @use HasFactory<TrainingStaffFactory> */
    use HasFactory;

    /** Instruktur atau pelatih. */
    public const ROLE_TRAINER = 'TRAINER';

    /** Penanggung jawab kegiatan (maksimal satu per event). */
    public const ROLE_RESPONSIBLE = 'RESPONSIBLE';

    /**
     * Peran tim yang dikenali aplikasi.
     *
     * @var list<string>
     */
    public const ROLES = [self::ROLE_TRAINER, self::ROLE_RESPONSIBLE];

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
     * Event tempat penugasan.
     *
     * @return BelongsTo<TrainingEvent, $this>
     */
    public function trainingEvent(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class);
    }

    /**
     * Anggota yang ditugaskan.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Tugaskan anggota pada event (idempoten).
     */
    public static function assign(string $trainingEventId, string $memberId, string $role): void
    {
        static::query()->updateOrInsert(
            [
                'training_event_id' => $trainingEventId,
                'member_id' => $memberId,
                'role' => $role,
            ],
            ['created_at' => now()],
        );
    }

    /**
     * Lepas penugasan anggota dari event.
     */
    public static function revoke(string $trainingEventId, string $memberId, string $role): int
    {
        return static::query()
            ->where('training_event_id', $trainingEventId)
            ->where('member_id', $memberId)
            ->where('role', $role)
            ->delete();
    }
}
