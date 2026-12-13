<?php

namespace App\Support;

/**
 * Menormalisasi dan mengenali kanal kontak.
 *
 * Aturannya cocok dengan `normalisasiKontak()` di
 * `resources/js/utils/kontakAnggota.js` agar identitas login yang dibuat
 * oleh backend identik dengan yang divalidasi frontend.
 */
final class Contact
{
    public const EMAIL = 'email';

    public const WHATSAPP = 'whatsapp';

    /**
     * Ubah satu input (email atau nomor telepon) menjadi pasangan provider + subject.
     *
     * @return array{provider: string, subject: string}|null
     */
    public static function normalize(string $identifier): ?array
    {
        $value = trim($identifier);

        if ($value === '') {
            return null;
        }

        if (str_contains($value, '@')) {
            $email = mb_strtolower($value);

            $valid = mb_strlen($email) <= 254
                && preg_match('/^[^\s@<>]+@[^\s@<>]+\.[^\s@<>]+$/', $email) === 1;

            return $valid ? ['provider' => self::EMAIL, 'subject' => $email] : null;
        }

        $phone = (string) preg_replace('/[\s()\-]/', '', $value);

        $phone = match (true) {
            str_starts_with($phone, '0') => '+62'.substr($phone, 1),
            str_starts_with($phone, '62') => '+'.$phone,
            default => $phone,
        };

        $valid = preg_match('/^\+[1-9]\d{7,14}$/', $phone) === 1
            && ! str_starts_with($phone, '+620');

        return $valid ? ['provider' => self::WHATSAPP, 'subject' => $phone] : null;
    }

    /**
     * Samarkan nilai kontak untuk tampilan (mis. `a•••@contoh.id`).
     */
    public static function mask(string $provider, string $value): string
    {
        if ($provider === self::EMAIL) {
            [$local, $domain] = explode('@', $value, 2);

            return mb_substr($local, 0, 1).'•••@'.$domain;
        }

        return '•••• '.mb_substr($value, -4);
    }
}
