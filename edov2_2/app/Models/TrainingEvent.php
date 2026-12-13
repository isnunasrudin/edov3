<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\TrainingEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Event pengkaderan beserta kuota dan jadwal pendaftarannya.
 *
 * `grade_bands_snapshot` disalin dari jenis pengkaderan saat event dibuat dan
 * hanya boleh berubah lewat aksi Hitung Ulang.
 */
#[Fillable([
    'training_type_id',
    'start_date',
    'start_time',
    'duration_days',
    'location',
    'logo_file_id',
    'external_organizer_name',
    'registration_start_date',
    'registration_end_date',
    'force_registration_open',
    'internal_capacity',
    'external_capacity',
    'grade_bands_snapshot',
])]
class TrainingEvent extends Model
{
    /** @use HasFactory<TrainingEventFactory> */
    use HasFactory, HasUlids;

    /**
     * Atribut yang perlu di-cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'registration_start_date' => 'date',
            'registration_end_date' => 'date',
            'duration_days' => 'integer',
            'force_registration_open' => 'boolean',
            'internal_capacity' => 'integer',
            'external_capacity' => 'integer',
            'grade_bands_snapshot' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Jenis pengkaderan event ini.
     *
     * @return BelongsTo<TrainingType, $this>
     */
    public function trainingType(): BelongsTo
    {
        return $this->belongsTo(TrainingType::class);
    }

    /**
     * Logo event, jika diunggah.
     *
     * @return BelongsTo<StoredFile, $this>
     */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'logo_file_id');
    }

    /**
     * Unit organisasi penyelenggara event.
     *
     * @return BelongsToMany<OrganizationalUnit, $this>
     */
    public function organizationalUnits(): BelongsToMany
    {
        return $this->belongsToMany(
            OrganizationalUnit::class,
            'training_organizers',
            'training_event_id',
            'organizational_unit_id',
        )->withPivot('created_at');
    }

    /**
     * Pendaftaran peserta pada event ini.
     *
     * @return HasMany<TrainingEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(TrainingEnrollment::class);
    }

    /**
     * Tim pengkaderan (instruktur dan penanggung jawab).
     *
     * @return HasMany<TrainingStaff, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(TrainingStaff::class);
    }

    /**
     * Berkas administrasi event.
     *
     * @return HasMany<TrainingAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TrainingAttachment::class);
    }

    /**
     * Materi yang ditugaskan pada event ini.
     *
     * @return HasMany<TrainingMaterialAssignment, $this>
     */
    public function materialAssignments(): HasMany
    {
        return $this->hasMany(TrainingMaterialAssignment::class);
    }

    /**
     * Tanggal terakhir pelaksanaan, dihitung dari durasi.
     */
    public function endDate(): ?CarbonInterface
    {
        if ($this->start_date === null) {
            return null;
        }

        return $this->start_date->copy()->addDays(max($this->duration_days ?? 1, 1) - 1);
    }

    /**
     * Apakah pendaftaran sedang dibuka.
     *
     * Penyelenggara dapat memaksa pendaftaran tetap terbuka lewat
     * `force_registration_open`; tanpa itu jadwal pendaftaran yang menentukan.
     */
    public function isRegistrationOpen(): bool
    {
        if ($this->force_registration_open) {
            return true;
        }

        if ($this->registration_start_date === null || $this->registration_end_date === null) {
            return false;
        }

        $today = now()->startOfDay();

        return $this->registration_start_date->lessThanOrEqualTo($today)
            && $this->registration_end_date->greaterThanOrEqualTo($today);
    }

    /**
     * Batasi query ke event yang belum selesai.
     *
     * @param  Builder<TrainingEvent>  $query
     * @return Builder<TrainingEvent>
     */
    public function scopeOngoingOrUpcoming(Builder $query): Builder
    {
        return $query->whereDate('start_date', '>=', now()->toDateString());
    }
}
