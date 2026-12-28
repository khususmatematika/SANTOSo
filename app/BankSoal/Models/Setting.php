<?php

declare(strict_types=1);

namespace App\BankSoal\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'bs_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @var list<string>
     */
    protected $fillable = ['key', 'value'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
