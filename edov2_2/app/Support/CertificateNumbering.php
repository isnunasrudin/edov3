<?php

namespace App\Support;

use App\Models\CertificateNumber;
use App\Models\CertificateNumberingRule;
use App\Models\CertificateNumberSequence;
use App\Models\LeadershipTerm;
use App\Models\OrganizationalUnit;
use App\Models\TrainingEnrollment;
use App\Models\TrainingEvent;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Penerbitan nomor sertifikat pengkaderan.
 *
 * Nomor unik per banom, dengan seri per jenis pengkaderan dan kunci reset
 * (tahun atau periode). Penghitung dinaikkan dalam transaksi dan nomor lama
 * yang dibatalkan tetap tersimpan.
 */
final class CertificateNumbering
{
    /**
     * Banom yang dapat menerbitkan nomor sertifikat.
     *
     * @var list<string>
     */
    public const BANOMS = ['IPNU', 'IPPNU'];

    /**
     * Tahun lahir organisasi untuk token `{tahun_lahir}`.
     *
     * @var array<string, string>
     */
    private const BIRTH_YEARS = ['IPNU' => '7354', 'IPPNU' => '7455'];

    /**
     * Angka Romawi untuk token `{bulan_romawi}`.
     *
     * @var list<string>
     */
    private const ROMAN_MONTHS = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    private const MAX_SEQUENCE = 999_999;

    private const MAX_LENGTH = 160;

    /**
     * Komponen format yang dikenali untuk nomor sertifikat.
     *
     * @var list<string>
     */
    public const TOKENS = [
        'urut', 'tingkat', 'periode', 'banom', 'tahun_lahir', 'bulan',
        'bulan_romawi', 'tahun', 'tahun_2', 'kegiatan', 'id_kegiatan',
    ];

    public function __construct(private readonly LetterNumbering $letters) {}

    /**
     * Validasi format nomor sertifikat.
     *
     * Mengembalikan pesan kesalahan, atau null bila format valid.
     */
    public function formatError(string $format, string $resetPolicy): ?string
    {
        $format = trim($format);

        if ($format === '' || mb_strlen($format) > self::MAX_LENGTH) {
            return 'Format nomor wajib diisi, maksimal 160 karakter.';
        }

        if (preg_match('/[\r\n\t]/', $format) === 1) {
            return 'Tulis format dalam satu baris.';
        }

        preg_match_all('/\{([^{}]+)\}/', $format, $matches);
        $tokens = $matches[1] ?? [];

        if (preg_match('/[{}]/', preg_replace('/\{[^{}]+\}/', '', $format) ?? '') === 1) {
            return 'Kurung kurawal tidak lengkap.';
        }

        foreach ($tokens as $token) {
            if (! in_array($token, self::TOKENS, true)) {
                return 'Komponen format tidak dikenal: {'.$token.'}.';
            }
        }

        if (count(array_keys($tokens, 'urut', true)) !== 1) {
            return 'Sertakan tepat satu komponen {urut}.';
        }

        if (! in_array('kegiatan', $tokens, true)) {
            return 'Sertakan {kegiatan} untuk membedakan seri tiap jenis pengkaderan.';
        }

        if ($resetPolicy === CertificateNumberingRule::RESET_YEAR
            && ! in_array('tahun', $tokens, true)
            && ! in_array('tahun_2', $tokens, true)) {
            return 'Reset tahunan membutuhkan {tahun} atau {tahun_2} di dalam format.';
        }

        if ($resetPolicy === CertificateNumberingRule::RESET_TERM
            && ! in_array('periode', $tokens, true)) {
            return 'Reset per periode membutuhkan {periode} di dalam format.';
        }

        return null;
    }

    /**
     * Hitung nomor berikutnya tanpa menyimpan perubahan.
     *
     * @return array{number: string, rule: CertificateNumberingRule}
     */
    public function preview(TrainingEvent $event, TrainingEnrollment $enrollment, string $banom, string $issueDate): array
    {
        [$number, $rule] = $this->resolve($event, $enrollment, $banom, $issueDate, false);

        return ['number' => $number, 'rule' => $rule];
    }

    /**
     * Terbitkan nomor sertifikat dan simpan kenaikan penghitung.
     */
    public function issue(TrainingEvent $event, TrainingEnrollment $enrollment, string $banom, string $issueDate): CertificateNumber
    {
        return DB::transaction(function () use ($event, $enrollment, $banom, $issueDate): CertificateNumber {
            [$number, $rule, $sequence, $next] = $this->resolve($event, $enrollment, $banom, $issueDate, true);

            $sequence->update(['last_sequence_number' => $next]);

            return CertificateNumber::query()->create([
                'enrollment_id' => $enrollment->getKey(),
                'organization_code' => $banom,
                'numbering_rule_id' => $rule->getKey(),
                'number_sequence_id' => $sequence->getKey(),
                'number' => $number,
                'issue_date' => $issueDate,
                'sequence_number' => $next,
            ]);
        });
    }

    /**
     * Batalkan nomor aktif tanpa menghapus riwayatnya.
     */
    public function void(CertificateNumber $number): void
    {
        if ($number->voided_at !== null) {
            return;
        }

        $number->update(['voided_at' => now()]);
    }

    /**
     * Nomor aktif milik satu pendaftaran.
     */
    public function activeFor(TrainingEnrollment $enrollment): ?CertificateNumber
    {
        return CertificateNumber::query()
            ->active()
            ->where('enrollment_id', $enrollment->getKey())
            ->first();
    }

    /**
     * @return array{0: string, 1: CertificateNumberingRule, 2: CertificateNumberSequence, 3: int}
     */
    private function resolve(
        TrainingEvent $event,
        TrainingEnrollment $enrollment,
        string $banom,
        string $issueDate,
        bool $persist,
    ): array {
        if (! in_array($banom, self::BANOMS, true)) {
            throw new DomainException('Unknown organization for certificate numbering.');
        }

        if ($enrollment->training_event_id !== $event->getKey()) {
            throw new DomainException('Enrollment does not belong to this event.');
        }

        if ($enrollment->status !== TrainingEnrollment::STATUS_OK) {
            throw new DomainException('Only accepted participants can receive a certificate number.');
        }

        $gender = $enrollment->member?->gender;
        $expected = $gender === 'L' ? 'IPNU' : ($gender === 'P' ? 'IPPNU' : null);

        if ($expected !== $banom) {
            throw new DomainException('Certificate number does not match the participant gender.');
        }

        if ($this->activeFor($enrollment) !== null) {
            throw new DomainException('Participant already has an active certificate number.');
        }

        $organizer = $event->organizationalUnits()
            ->where('organization_code', $banom)
            ->first();

        if ($organizer === null) {
            throw new DomainException('Event is not organized by this organization.');
        }

        $rule = CertificateNumberingRule::query()
            ->where('organization_code', $banom)
            ->orderByDesc('version')
            ->first();

        if ($rule === null) {
            throw new DomainException('Certificate numbering rule is not configured.');
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $issueDate);

        if ($date === false) {
            throw new DomainException('Invalid certificate issue date.');
        }

        $term = $this->termFor($banom, $issueDate, $rule);
        $resetKey = $rule->reset_policy === CertificateNumberingRule::RESET_YEAR
            ? 'YEAR:'.$date->format('Y')
            : 'TERM:'.($term?->getKey() ?? '');

        $sequence = CertificateNumberSequence::query()->firstOrCreate(
            [
                'organization_code' => $banom,
                'training_type_id' => $event->training_type_id,
                'reset_key' => $resetKey,
            ],
            [
                'leadership_term_id' => $term?->getKey(),
                'last_sequence_number' => 0,
            ],
        );

        if ($persist) {
            $sequence = CertificateNumberSequence::query()
                ->whereKey($sequence->getKey())
                ->lockForUpdate()
                ->firstOrFail();
        }

        $next = $sequence->last_sequence_number;

        do {
            $next++;

            if ($next > self::MAX_SEQUENCE) {
                throw new DomainException('Certificate sequence for this scope is exhausted.');
            }

            $number = $this->format($rule, $event, $organizer, $date, $next, $term);
        } while ($this->numberExists($banom, $number));

        if (mb_strlen($number) > self::MAX_LENGTH) {
            throw new DomainException('Certificate number exceeds the maximum length.');
        }

        return [$number, $rule, $sequence, $next];
    }

    /**
     * Periode kepengurusan Cabang yang berlaku pada tanggal terbit.
     */
    private function termFor(string $banom, string $issueDate, CertificateNumberingRule $rule): ?LeadershipTerm
    {
        $usesTerm = $rule->reset_policy === CertificateNumberingRule::RESET_TERM
            || Str::contains($rule->number_format, '{periode}');

        if (! $usesTerm) {
            return null;
        }

        $unit = OrganizationalUnit::query()
            ->where('organization_code', $banom)
            ->where('level', 'pc')
            ->active()
            ->first();

        $term = $unit === null ? null : LeadershipTerm::query()
            ->where('organizational_unit_id', $unit->getKey())
            ->whereDate('start_date', '<=', $issueDate)
            ->whereDate('end_date', '>=', $issueDate)
            ->first();

        if ($term === null) {
            throw new DomainException('Certificate issue date must fall within the organization term.');
        }

        return $term;
    }

    private function format(
        CertificateNumberingRule $rule,
        TrainingEvent $event,
        OrganizationalUnit $organizer,
        CarbonImmutable $date,
        int $sequence,
        ?LeadershipTerm $term,
    ): string {
        $activity = preg_replace('/[\/\s]+/', '-', (string) $event->trainingType?->code) ?? '';

        $tokens = [
            'urut' => str_pad((string) $sequence, $rule->minimum_digits, '0', STR_PAD_LEFT),
            'tingkat' => mb_strtoupper((string) $organizer->level),
            'periode' => $this->letters->roman($term?->term_number),
            'banom' => $organizer->organization_code,
            'tahun_lahir' => self::BIRTH_YEARS[$organizer->organization_code] ?? '',
            'bulan' => $date->format('m'),
            'bulan_romawi' => self::ROMAN_MONTHS[$date->month - 1],
            'tahun' => $date->format('Y'),
            'tahun_2' => $date->format('y'),
            'kegiatan' => $activity,
            'id_kegiatan' => $event->getKey(),
        ];

        return preg_replace_callback(
            '/\{([^{}]+)\}/',
            fn (array $match): string => $tokens[$match[1]] ?? '',
            $rule->number_format,
        ) ?? '';
    }

    /**
     * Cek bentrok nomor setelah dinormalisasi (tanpa peduli spasi dan kapital).
     */
    private function numberExists(string $banom, string $number): bool
    {
        return CertificateNumber::query()
            ->where('organization_code', $banom)
            ->whereRaw('lower(trim(number)) = ?', [mb_strtolower(trim($number))])
            ->exists();
    }
}
