<?php

namespace App\Services\Jurnal;

use App\Models\DispensasiSiswa;
use App\Models\PresensiSiswa;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menghubungkan dispensasi siswa dengan jurnal mengajar:
 * - saat guru mengisi jurnal, siswa yang sedang didispensasi otomatis berstatus dispen;
 * - saat dispensasi dibuat, jurnal yang sudah terisi ikut diperbarui;
 * - saat dispensasi dibatalkan, status dispen yang berasal darinya dikembalikan ke hadir.
 * Baris presensi yang sudah diverifikasi tatib tidak pernah diubah.
 */
class DispensasiService
{
    public static function keterangan(DispensasiSiswa $d): string
    {
        return Str::limit('Dispensasi: '.$d->alasan, 250, '');
    }

    /**
     * Dispensasi yang berlaku untuk sesi tertentu, per siswa.
     *
     * @param  array<int, int>  $siswaIds
     * @return Collection<int, DispensasiSiswa> dikunci siswa_id
     */
    public function untukSesi(array $siswaIds, Carbon $tanggal, string $jamMulai, string $jamSelesai): Collection
    {
        if (! $siswaIds) {
            return collect();
        }

        return DispensasiSiswa::with('pembuat')
            ->whereIn('siswa_id', $siswaIds)
            ->whereDate('tanggal_mulai', '<=', $tanggal->toDateString())
            ->whereDate('tanggal_selesai', '>=', $tanggal->toDateString())
            ->where(fn ($q) => $q->whereNull('jam_mulai')
                ->orWhere(fn ($w) => $w->where('jam_mulai', '<', $jamSelesai)->where('jam_selesai', '>', $jamMulai)))
            ->orderBy('id')
            ->get()
            ->unique('siswa_id')
            ->keyBy('siswa_id');
    }

    /** Terapkan dispensasi ke jurnal yang sudah terisi. @return int jumlah baris presensi yang diperbarui */
    public function terapkan(DispensasiSiswa $d): int
    {
        $baris = PresensiSiswa::where('siswa_id', $d->siswa_id)
            ->whereNull('diverifikasi_at')
            ->whereHas('jurnal', function ($q) use ($d) {
                $q->whereDate('tanggal', '>=', $d->tanggal_mulai->toDateString())
                    ->whereDate('tanggal', '<=', $d->tanggal_selesai->toDateString());

                if ($d->jam_mulai) {
                    $q->where('jam_mulai', '<', $d->jam_selesai)->where('jam_selesai', '>', $d->jam_mulai);
                }
            })
            ->get();

        foreach ($baris as $b) {
            $b->update([
                'status' => 'dispen',
                'status_awal' => 'dispen',
                'keterangan' => self::keterangan($d),
                'dispensasi_id' => $d->id,
            ]);
        }

        return $baris->count();
    }

    /** Batalkan dispensasi: kembalikan presensi yang berasal darinya menjadi hadir. */
    public function cabut(DispensasiSiswa $d): void
    {
        PresensiSiswa::where('dispensasi_id', $d->id)->whereNull('diverifikasi_at')->get()->each(
            fn (PresensiSiswa $b) => $b->update([
                'status' => 'hadir',
                'status_awal' => 'hadir',
                'keterangan' => null,
                'dispensasi_id' => null,
            ])
        );
    }
}
