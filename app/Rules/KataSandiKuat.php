<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Minimal 8 karakter, ada huruf dan angka, bukan sandi umum, dan tidak sama dengan username. */
class KataSandiKuat implements ValidationRule
{
    private const UMUM = [
        'password', 'password1', 'password123', 'passw0rd', '12345678', '123456789', '1234567890', '11111111', '00000000',
        'qwerty123', 'qwertyui', 'abc12345', 'admin123', 'admin1234', 'santoso123', 'sekolah123', 'smanegeri1turen', 'turen12345',
        'iloveyou1', 'welcome123', 'indonesia1', 'indonesia123',
    ];

    public function __construct(private readonly ?string $username = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = (string) $value;
        $kecil = mb_strtolower($v);

        if (mb_strlen($v) < 8) {
            $fail('Kata sandi minimal 8 karakter.');
        } elseif (! preg_match('/\p{L}/u', $v) || ! preg_match('/\d/', $v)) {
            $fail('Kata sandi harus memuat huruf dan angka.');
        } elseif (in_array($kecil, self::UMUM, true) || preg_match('/^(.)\1+$/u', $v)) {
            $fail('Kata sandi terlalu umum dan mudah ditebak. Gunakan kombinasi lain.');
        } elseif ($this->username && $kecil === mb_strtolower($this->username)) {
            $fail('Kata sandi tidak boleh sama dengan username.');
        }
    }
}
