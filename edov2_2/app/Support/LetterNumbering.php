<?php

namespace App\Support;

use App\Models\LeadershipTerm;
use App\Models\LetterIndexCode;
use App\Models\LetterNumberingRule;
use App\Models\LetterNumberSequence;
use App\Models\OrganizationalUnit;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Penomoran surat resmi.
 *
 * Perilakunya mengikuti `penomoranSurat.js`: seri dihitung per unit penerbit
 * dan arah surat, di-reset per tahun atau per periode, lalu dipetakan ke
 * cakupan gabungan, kategori, atau kode indeks. Surat Bersama memakai dua
 * penghitung (IPNU dan IPPNU) dalam satu transaksi dan satu nomor.
 */
final class LetterNumbering
{
    /**
     * Arah surat yang memakai penghitung ini.
     */
    private const DIRECTION = 'OUTGOING';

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
     * Hitung nomor berikutnya tanpa menyimpan perubahan.
     *
     * @return array{number: string, rule: LetterNumberingRule, allocations: list<array<string, mixed>>}
     */
    public function preview(
        OrganizationalUnit $publisher,
        LetterIndexCode $indexCode,
        string $letterDate,
        ?int $manualSequence = null,
        ?OrganizationalUnit $jointPartner = null,
    ): array {
        return $this->resolve($publisher, $indexCode, $letterDate, $manualSequence, $jointPartner, false);
    }

    /**
     * Ambil nomor resmi dan simpan kenaikan penghitung dalam satu transaksi.
     *
     * @return array{number: string, rule: LetterNumberingRule, allocations: list<array<string, mixed>>}
     */
    public function allocate(
        OrganizationalUnit $publisher,
        LetterIndexCode $indexCode,
        string $letterDate,
        ?int $manualSequence = null,
        ?OrganizationalUnit $jointPartner = null,
    ): array {
        return DB::transaction(fn (): array => $this->resolve($publisher, $indexCode, $letterDate, $manualSequence, $jointPartner, true));
    }

    /**
     * Angka Romawi 1–3999 untuk urutan kepengurusan.
     */
    public function roman(int|string|null $value): string
    {
        $number = is_numeric($value) ? (int) $value : 0;

        if ($number < 1 || $number > 3999) {
            return '';
        }

        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];

        $result = '';

        foreach ($map as $amount => $symbol) {
            while ($number >= $amount) {
                $result .= $symbol;
                $number -= $amount;
            }
        }

        return $result;
    }

    /**
     * @return array{number: string, rule: LetterNumberingRule, allocations: list<array<string, mixed>>}
     */
    private function resolve(
        OrganizationalUnit $publisher,
        LetterIndexCode $indexCode,
        string $letterDate,
        ?int $manualSequence,
        ?OrganizationalUnit $jointPartner,
        bool $persist,
    ): array {
        $date = $this->parseDate($letterDate);

        if ($jointPartner !== null) {
            return $this->resolveJoint($publisher, $jointPartner, $indexCode, $date, $manualSequence, $persist);
        }

        return $this->resolveSingle($publisher, $indexCode, $date, $manualSequence, $persist);
    }

    /**
     * @return array{number: string, rule: LetterNumberingRule, allocations: list<array<string, mixed>>}
     */
    private function resolveSingle(
        OrganizationalUnit $publisher,
        LetterIndexCode $indexCode,
        CarbonImmutable $date,
        ?int $manualSequence,
        bool $persist,
    ): array {
        $banom = $publisher->organization_code;

        if ($indexCode->scope === 'JOINT') {
            throw new DomainException('Joint index codes require a joint partner unit.');
        }

        if ($indexCode->scope !== $banom) {
            throw new DomainException('Index code scope does not match the publishing unit organization.');
        }

        $rule = $this->ruleForBanom($banom);
        $term = $this->termFor($publisher, $date);
        $resetKey = $this->resetKey($rule, $term, $date);
        $sequence = $this->sequence($publisher, $resetKey, $this->sequenceKey($rule, $indexCode), $term, $persist);
        $next = $this->nextNumber($sequence->last_sequence_number, $manualSequence);

        $tokens = $this->tokens($rule, $publisher, $indexCode, $date, $next, $term);
        $this->assertTermTokens($rule->number_format, ['periode' => $term]);
        $number = $this->format($rule->number_format, $tokens);

        if ($persist) {
            $sequence->update(['last_sequence_number' => $next]);
        }

        return [
            'number' => $number,
            'rule' => $rule,
            'allocations' => [[
                'organizational_unit_id' => $publisher->getKey(),
                'sequence_id' => $sequence->getKey(),
                'reset_key' => $resetKey,
                'sequence_key' => $sequence->sequence_key,
                'sequence_number' => $next,
            ]],
        ];
    }

    /**
     * @return array{number: string, rule: LetterNumberingRule, allocations: list<array<string, mixed>>}
     */
    private function resolveJoint(
        OrganizationalUnit $publisher,
        OrganizationalUnit $partner,
        LetterIndexCode $indexCode,
        CarbonImmutable $date,
        ?int $manualSequence,
        bool $persist,
    ): array {
        if ($indexCode->scope !== 'JOINT') {
            throw new DomainException('Joint letters require a JOIN scale index code.');
        }

        $units = [$publisher, $partner];

        usort($units, fn (OrganizationalUnit $a, OrganizationalUnit $b): int => $a->organization_code <=> $b->organization_code);

        $byBanom = [];

        foreach ($units as $unit) {
            $byBanom[$unit->organization_code] = $unit;
        }

        if (! isset($byBanom['IPNU'], $byBanom['IPPNU'])) {
            throw new DomainException('Joint letters require one IPNU and one IPPNU publishing unit.');
        }

        $ipnu = $byBanom['IPNU'];
        $ippnu = $byBanom['IPPNU'];

        if ($ipnu->level !== $ippnu->level) {
            throw new DomainException('Joint publishing units must have the same level.');
        }

        if ($ipnu->address_id === null || $ipnu->address_id !== $ippnu->address_id) {
            throw new DomainException('Joint publishing units must share the same address node.');
        }

        $rule = $this->ruleForJoint($indexCode);
        $terms = [
            'IPNU' => $this->termFor($ipnu, $date),
            'IPPNU' => $this->termFor($ippnu, $date),
        ];
        $rules = [
            'IPNU' => $this->ruleForBanom('IPNU'),
            'IPPNU' => $this->ruleForBanom('IPPNU'),
        ];

        $sequences = [];

        foreach (['IPNU', 'IPPNU'] as $banom) {
            $resetKey = $this->resetKey($rules[$banom], $terms[$banom], $date);
            $sequences[$banom] = $this->sequence(
                $byBanom[$banom],
                $resetKey,
                $this->sequenceKey($rules[$banom], $indexCode),
                $terms[$banom],
                $persist,
            );
        }

        $last = max($sequences['IPNU']->last_sequence_number, $sequences['IPPNU']->last_sequence_number);
        $next = $this->nextNumber($last, $manualSequence);

        $tokens = [
            'urut_bersama' => str_pad((string) $next, $rules['IPNU']->minimum_digits, '0', STR_PAD_LEFT),
            'tingkat' => mb_strtoupper((string) $ipnu->level),
            'kode' => $indexCode->code,
            'periode_ipnu' => $this->roman($terms['IPNU']?->term_number),
            'periode_ippnu' => $this->roman($terms['IPPNU']?->term_number),
            'bulan' => $date->format('m'),
            'bulan_romawi' => self::ROMAN_MONTHS[$date->month - 1],
            'tahun' => $date->format('Y'),
            'tahun_2' => $date->format('y'),
        ];

        $this->assertTermTokens($rule->number_format, [
            'periode_ipnu' => $terms['IPNU'],
            'periode_ippnu' => $terms['IPPNU'],
        ]);
        $number = $this->format($rule->number_format, $tokens);

        if ($persist) {
            foreach (['IPNU', 'IPPNU'] as $banom) {
                $sequences[$banom]->update(['last_sequence_number' => $next]);
            }
        }

        return [
            'number' => $number,
            'rule' => $rule,
            'allocations' => [
                [
                    'organizational_unit_id' => $ipnu->getKey(),
                    'sequence_id' => $sequences['IPNU']->getKey(),
                    'reset_key' => $sequences['IPNU']->reset_key,
                    'sequence_key' => $sequences['IPNU']->sequence_key,
                    'sequence_number' => $next,
                ],
                [
                    'organizational_unit_id' => $ippnu->getKey(),
                    'sequence_id' => $sequences['IPPNU']->getKey(),
                    'reset_key' => $sequences['IPPNU']->reset_key,
                    'sequence_key' => $sequences['IPPNU']->sequence_key,
                    'sequence_number' => $next,
                ],
            ],
        ];
    }

    /**
     * Pastikan tanggal surat punya periode bernomor bila format memakai token periode.
     *
     * @param  array<string, LeadershipTerm|null>  $terms
     */
    private function assertTermTokens(string $format, array $terms): void
    {
        foreach ($terms as $token => $term) {
            if (! str_contains($format, '{'.$token.'}')) {
                continue;
            }

            if ($term === null || $this->roman($term->term_number) === '') {
                throw new DomainException('The letter date must fall inside a leadership term with a term number.');
            }
        }
    }

    private function parseDate(string $letterDate): CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $letterDate);
        } catch (Throwable) {
            throw new DomainException('Letter date must use the Y-m-d format.');
        }

        if ($date === false || $date->format('Y-m-d') !== $letterDate) {
            throw new DomainException('Letter date must use the Y-m-d format.');
        }

        return $date;
    }

    private function ruleForBanom(string $banom): LetterNumberingRule
    {
        $rule = LetterNumberingRule::query()->forBanom($banom)->orderByDesc('version')->first();

        if ($rule === null) {
            throw new DomainException("Numbering rule for {$banom} is not configured.");
        }

        return $rule;
    }

    private function ruleForJoint(LetterIndexCode $indexCode): LetterNumberingRule
    {
        $rule = LetterNumberingRule::query()
            ->where('scope', 'JOINT')
            ->where('index_code_id', $indexCode->getKey())
            ->orderByDesc('version')
            ->first();

        if ($rule === null) {
            throw new DomainException('Numbering rule for this joint index code is not configured.');
        }

        return $rule;
    }

    private function termFor(OrganizationalUnit $unit, CarbonImmutable $date): ?LeadershipTerm
    {
        return LeadershipTerm::query()
            ->where('organizational_unit_id', $unit->getKey())
            ->where('start_date', '<=', $date->toDateString())
            ->where('end_date', '>=', $date->toDateString())
            ->orderByDesc('start_date')
            ->first();
    }

    private function resetKey(LetterNumberingRule $rule, ?LeadershipTerm $term, CarbonImmutable $date): string
    {
        if ($rule->reset_policy === 'YEAR') {
            return $date->format('Y');
        }

        if ($term === null) {
            throw new DomainException('The letter date is outside the active leadership term.');
        }

        return $term->getKey();
    }

    private function sequenceKey(LetterNumberingRule $rule, LetterIndexCode $indexCode): string
    {
        return match ($rule->sequence_scope) {
            'CATEGORY' => $indexCode->category,
            'INDEX_CODE' => $indexCode->getKey(),
            default => 'COMBINED',
        };
    }

    private function sequence(
        OrganizationalUnit $unit,
        string $resetKey,
        string $sequenceKey,
        ?LeadershipTerm $term,
        bool $persist,
    ): LetterNumberSequence {
        $sequence = LetterNumberSequence::query()->firstOrCreate(
            [
                'organizational_unit_id' => $unit->getKey(),
                'direction' => self::DIRECTION,
                'reset_key' => $resetKey,
                'sequence_key' => $sequenceKey,
            ],
            [
                'leadership_term_id' => $term?->getKey(),
                'last_sequence_number' => 0,
            ],
        );

        if (! $persist) {
            return $sequence;
        }

        return LetterNumberSequence::query()->whereKey($sequence->getKey())->lockForUpdate()->firstOrFail();
    }

    private function nextNumber(int $last, ?int $manual): int
    {
        $next = $manual ?? $last + 1;

        if ($next < 1 || $next > self::MAX_SEQUENCE) {
            throw new DomainException('Sequence number must be between 1 and 999999.');
        }

        return $next;
    }

    /**
     * @return array<string, string>
     */
    private function tokens(
        LetterNumberingRule $rule,
        OrganizationalUnit $publisher,
        LetterIndexCode $indexCode,
        CarbonImmutable $date,
        int $sequence,
        ?LeadershipTerm $term,
    ): array {
        return [
            'urut' => str_pad((string) $sequence, $rule->minimum_digits, '0', STR_PAD_LEFT),
            'tingkat' => mb_strtoupper((string) $publisher->level),
            'kode' => $indexCode->code,
            'periode' => $this->roman($term?->term_number),
            'banom' => $publisher->organization_code,
            'tahun_lahir' => self::BIRTH_YEARS[$publisher->organization_code] ?? '',
            'bulan' => $date->format('m'),
            'bulan_romawi' => self::ROMAN_MONTHS[$date->month - 1],
            'tahun' => $date->format('Y'),
            'tahun_2' => $date->format('y'),
        ];
    }

    /**
     * @param  array<string, string>  $tokens
     */
    private function format(string $template, array $tokens): string
    {
        $number = preg_replace_callback(
            '/\{([^{}]+)\}/',
            fn (array $match): string => $tokens[$match[1]] ?? '',
            $template,
        );

        if (! is_string($number) || $number === '' || mb_strlen($number) > self::MAX_LENGTH) {
            throw new DomainException('Number format produced an empty or too long letter number.');
        }

        return $number;
    }
}
