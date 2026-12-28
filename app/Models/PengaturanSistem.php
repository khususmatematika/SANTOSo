<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanSistem extends Model
{
    protected $table = 'pengaturan_sistem';

    protected $fillable = ['boleh_lihat_nilai_guru_lain'];

    protected function casts(): array
    {
        return [
            'boleh_lihat_nilai_guru_lain' => 'boolean',
        ];
    }

    /**
     * Pengaturan sistem bersifat singleton (hanya 1 baris).
     */
    public static function instance(): self
    {
        return static::firstOrCreate(['id' => 1]);
    }
}
