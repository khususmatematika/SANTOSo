<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, LogsActivity;
    use \App\BankSoal\Concerns\BankSoalUser;

    protected $fillable = [
        'username',
        'nama',
        'email',
        'password',
        'must_change_password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_admin_utama' => 'boolean',
        ];
    }

    /** Admin utama: satu-satunya admin yang boleh memakai fitur Beralih Akun. */
    public function adalahAdminUtama(): bool
    {
        return (bool) $this->is_admin_utama && $this->hasRole('admin');
    }

    public function adalahAdminKurikulum(): bool
    {
        return $this->hasRole('admin_kurikulum');
    }

    public function adalahAdminKesiswaan(): bool
    {
        return $this->hasRole('admin_kesiswaan');
    }

    /** Admin Utama atau Admin Kurikulum: jadwal, pembelajaran, rombel, penilaian. */
    public function bisaKurikulum(): bool
    {
        return $this->hasAnyRole(['admin', 'admin_kurikulum']);
    }

    /** Admin Utama atau Admin Kesiswaan: tatib, aturan poin, ekstra dan BI. */
    public function bisaKesiswaan(): bool
    {
        return $this->hasAnyRole(['admin', 'admin_kesiswaan']);
    }

    /** Admin Bank Soal: Admin Utama dan Admin Kurikulum. */
    public function adalahAdminBankSoal(): bool
    {
        return $this->adalahAdminUtama() || $this->adalahAdminKurikulum();
    }

    protected static function booted(): void
    {
        // Username berubah => NIP guru ikut disesuaikan (angka = NIP, nama = kosong).
        static::saved(function (User $user) {
            if ($user->wasChanged('username') && $user->guru) {
                $user->guru->sinkronNip();
            }
        });
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class);
    }

    /** Akun siswa (role siswa) -> data siswa miliknya. */
    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class);
    }

    /** Akun orang tua (role orang_tua) -> daftar anak. */
    public function anak(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'orang_tua_siswa', 'user_id', 'siswa_id')
            ->withPivot('hubungan')
            ->withTimestamps();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['username', 'nama', 'email', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
