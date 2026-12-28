<?php

declare(strict_types=1);

namespace App\BankSoal\Concerns;

use App\BankSoal\Enums\RoleName;
use App\BankSoal\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tambahan pada model User SANTOSO untuk modul Bank Soal.
 * Kolom `name`, `is_active`, dan `nip` pada tabel users adalah kolom virtual (lihat migrasi) yang
 * mengikuti `nama`, `status`, dan `username`.
 */
trait BankSoalUser
{
    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'teacher_id');
    }

    /**
     * Akun guru atau validator soal.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeTeachers(Builder $query): Builder
    {
        return $query->whereHas(
            'roles',
            static fn (Builder $roles) => $roles->whereIn('name', [RoleName::Teacher->value, RoleName::Validator->value]),
        );
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleName::Admin->value) && $this->adalahAdminUtama();
    }

    public function isValidator(): bool
    {
        return $this->hasRole(RoleName::Validator->value);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->nama)) ?: [];
        $letters = array_map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters);
    }
}
