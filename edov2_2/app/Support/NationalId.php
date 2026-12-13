<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

/**
 * Enkripsi dan pencarian NIK tanpa menyimpan nilai mentah.
 *
 * NIK disimpan sebagai ciphertext dan hash HMAC untuk pengecekan duplikat.
 */
final class NationalId
{
    /**
     * Normalisasi NIK menjadi 16 digit angka.
     */
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        return strlen($digits) === 16 ? $digits : null;
    }

    /**
     * Enkripsi NIK dengan APP_KEY.
     */
    public static function encrypt(string $nationalId): string
    {
        return Crypt::encryptString($nationalId);
    }

    /**
     * Hash pencarian untuk pengecekan duplikat.
     */
    public static function hash(string $nationalId): string
    {
        return hash_hmac('sha256', $nationalId, (string) config('app.key'));
    }

    /**
     * Ambil empat digit terakhir tanpa mengekspos NIK lengkap.
     */
    public static function last4(?string $ciphertext): ?string
    {
        if ($ciphertext === null || $ciphertext === '') {
            return null;
        }

        try {
            $plain = Crypt::decryptString($ciphertext);
        } catch (\Throwable) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $plain) ?? '';

        return strlen($digits) >= 4 ? substr($digits, -4) : null;
    }
}
