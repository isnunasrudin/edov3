<?php

namespace App\Support;

/**
 * Normalisasi teks input pengguna menjadi Pascal Case dan RT/RW dua digit.
 */
final class TextNormalizer
{
    /**
     * Singkatan yang dipertahankan kapitalisasinya saat normalisasi.
     *
     * @var array<string, string>
     */
    private const ACRONYMS = [
        'ipnu' => 'IPNU',
        'ippnu' => 'IPPNU',
        'nu' => 'NU',
        'pc' => 'PC',
        'pac' => 'PAC',
        'pk' => 'PK',
        'pr' => 'PR',
        'pw' => 'PW',
        'pp' => 'PP',
        'pci' => 'PCI',
        'sk' => 'SK',
        'sb' => 'SB',
        'skb' => 'SKB',
        'kta' => 'KTA',
        'nia' => 'NIA',
        'nik' => 'NIK',
        'rt' => 'RT',
        'rw' => 'RW',
        'sd' => 'SD',
        'smp' => 'SMP',
        'sma' => 'SMA',
        'smk' => 'SMK',
        'smkn' => 'SMKN',
        'sman' => 'SMAN',
        'mi' => 'MI',
        'mts' => 'MTs',
        'ma' => 'MA',
        'makesta' => 'MAKESTA',
        'lakmud' => 'LAKMUD',
        'lakut' => 'LAKUT',
        'latin' => 'LATIN',
        'latinas' => 'LATINAS',
        'latpel' => 'LATPEL',
        'latpelnas' => 'LATPELNAS',
        'osis' => 'OSIS',
        'pkk' => 'PKK',
        'bkk' => 'BKK',
        'bem' => 'BEM',
        'hmi' => 'HMI',
        'pmii' => 'PMII',
    ];

    /**
     * Rapikan teks menjadi Pascal Case (kapital di awal setiap kata).
     */
    public static function pascal(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', $value));

        if ($text === '') {
            return '';
        }

        return (string) preg_replace_callback(
            "/[\\p{L}\\p{N}]+(?:['’\\-][\\p{L}\\p{N}]+)*/u",
            static function (array $match): string {
                $word = $match[0];
                $lower = mb_strtolower($word, 'UTF-8');

                if (isset(self::ACRONYMS[$lower])) {
                    return self::ACRONYMS[$lower];
                }

                return mb_convert_case($word, MB_CASE_TITLE, 'UTF-8');
            },
            $text,
        );
    }

    /**
     * Pastikan RT/RW yang valid (1–2 digit) menjadi dua digit, mis. 1 → 01.
     */
    public static function rtRw(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim($value);

        if ($text === '') {
            return null;
        }

        return preg_match('/^\d{1,2}$/', $text) === 1
            ? str_pad($text, 2, '0', STR_PAD_LEFT)
            : $text;
    }
}
