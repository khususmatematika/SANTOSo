<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    use HasFactory;

    protected $table = 'guru';

    protected $fillable = ['user_id', 'nip', 'kode'];

    protected static function booted(): void
    {
        static::creating(function (Guru $guru) {
            $guru->nip = self::nipDariUsername($guru->user?->username ?? User::find($guru->user_id)?->username);
        });
    }

    /** NIP = username bila username berupa angka; jika username berupa nama, NIP dikosongkan. */
    public static function nipDariUsername(?string $username): ?string
    {
        $username = trim((string) $username);

        return $username !== '' && ctype_digit($username) ? $username : null;
    }

    /** Samakan NIP dengan username akun (dipanggil saat username berubah atau data lama dirapikan). */
    public function sinkronNip(): void
    {
        $nip = self::nipDariUsername($this->user?->username);

        if ($this->nip !== $nip) {
            $this->forceFill(['nip' => $nip])->save();
        }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function koordinatorMapel(): HasMany
    {
        return $this->hasMany(KoordinatorMapel::class);
    }
}
