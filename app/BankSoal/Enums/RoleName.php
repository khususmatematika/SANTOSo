<?php

declare(strict_types=1);

namespace App\BankSoal\Enums;

/**
 * Peran Bank Soal dipetakan ke peran SANTOSO (Spatie): admin, guru, dan validator_soal.
 * Nilai enum = nama peran Spatie; key() = kunci peran yang dipakai antarmuka modul.
 */
enum RoleName: string
{
    case Admin = 'admin';
    case Validator = 'validator_soal';
    case Teacher = 'guru';

    public function key(): string
    {
        return match ($this) {
            self::Admin => 'admin',
            self::Validator => 'validator',
            self::Teacher => 'teacher',
        };
    }

    public static function fromKey(string $key): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->key() === $key) {
                return $case;
            }
        }

        return null;
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Validator => 'Validator Soal',
            self::Teacher => 'Guru',
        };
    }

    /**
     * Urutan prioritas peran aktif bawaan.
     *
     * @return list<self>
     */
    public static function priority(): array
    {
        return [self::Admin, self::Validator, self::Teacher];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
