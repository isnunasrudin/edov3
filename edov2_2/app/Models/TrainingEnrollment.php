<?php

namespace App\Models;

use Database\Factories\TrainingEnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pendaftaran seorang anggota pada satu event pengkaderan.
 *
 * Status `OK` berarti pendaftaran diterima; saat itu `is_external` wajib
 * terisi untuk membedakan peserta internal dan eksternal (dijaga constraint DB).
 */
#[Fillable([
    'training_event_id',
    'member_id',
    'status',
    'is_external',
    'certificate_file_id',
])]
class TrainingEnrollment extends Model
{
    /** @use HasFactory<TrainingEnrollmentFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /** Pendaftaran masuk, menunggu keputusan. */
    public const STATUS_SUBMITTED = 'SUBMITTED';

    /** Pendaftaran diterima sebagai peserta. */
    public const STATUS_OK = 'OK';

    /** Pendaftaran ditolak. */
    public const STATUS_REJECTED = 'REJECTED';

    /**
     * Status pendaftaran yang dikenali aplikasi.
     *
     * @var list<string>
     */
    public const STATUSES = [self::STATUS_SUBMITTED, self::STATUS_OK, self::STATUS_REJECTED];

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_external' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Event yang diikuti.
     *
     * @return BelongsTo<TrainingEvent, $this>
     */
    public function trainingEvent(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class);
    }

    /**
     * Anggota yang mendaftar.
     *
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * Berkas sertifikat, jika sudah diterbitkan.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function certificate(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'certificate_file_id');
    }

    /**
     * Nilai materi milik pendaftaran ini.
     *
     * @return HasMany<MaterialScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(MaterialScore::class, 'enrollment_id');
    }

    /** @return HasMany<CertificateNumber, $this> */
    public function certificateNumbers(): HasMany
    {
        return $this->hasMany(CertificateNumber::class, 'enrollment_id');
    }

    /**
     * Batasi query ke pendaftaran yang sudah diterima.
     *
     * @param  Builder<TrainingEnrollment>  $query
     * @return Builder<TrainingEnrollment>
     */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OK);
    }
}
