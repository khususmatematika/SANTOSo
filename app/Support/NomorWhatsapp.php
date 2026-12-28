<?php

namespace App\Support;

class NomorWhatsapp
{
    public const POLA = '/^(\+?62|0)8[0-9]{7,13}$/';

    /** "0812-3456-7890" / "+62 812..." => "6281234567890" (hanya digit, awalan 62). Null jika tidak valid. */
    public static function normalisasi(?string $nomor): ?string
    {
        $bersih = preg_replace('/[\s\-().]/', '', (string) $nomor);

        if (! preg_match(self::POLA, $bersih)) {
            return null;
        }

        $digit = ltrim($bersih, '+');

        return str_starts_with($digit, '0') ? '62'.substr($digit, 1) : $digit;
    }
}
