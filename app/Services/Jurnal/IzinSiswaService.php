<?php

namespace App\Services\Jurnal;

use App\Models\IzinSiswa;
use App\Models\PresensiSiswa;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menghubungkan buku tamu perizinan dengan jurnal guru dan verifikasi kehadiran:
 * - saat guru mengisi jurnal, siswa yang punya izin pada tanggal itu otomatis berstatus sakit/izin (terkunci);
 * - saat izin dicatat, jurnal yang sudah terisi pada rentang tanggal izin ikut diperbarui;
 * - saat izin dihapus, status yang berasal darinya dikembalikan ke hadir.
 */
class IzinSiswaService
{
    public static function keterangan(IzinSiswa $i): string
    {
        $isi = $i->jenis === 'sakit' ? 'Sakit' : 'Izin';

        return Str::limit($isi.($i->keterangan ? ': '.$i->keterangan : '').' (buku tamu)', 250, '');
    }

    public static function catatan(IzinSiswa $i): string
    {
        $status = IzinSiswa::STATUS_TAMU[$i->status_tamu] ?? $i->status_tamu;

        return Str::limit("Buku tamu perizinan: {$i->nama_tamu} ({$status})", 250, '');
    }

    /**
     * @param  array<int, int>  $siswaIds
     * @return Collection<int, IzinSiswa> dikunci siswa_id
     */
    public function untukTanggal(array $siswaIds, Carbon $tanggal): Collection
    {
        if (! $siswaIds) {
            return collect();
        }

        return IzinSiswa::with('pencatat')
            ->whereIn('siswa_id', $siswaIds)
            ->whereDate('tanggal_mulai', '<=', $tanggal->toDateString())
            ->whereDate('tanggal_selesai', '>=', $tanggal->toDateString())
            ->orderByDesc('id')
            ->get()
            ->unique('siswa_id')
            ->keyBy('siswa_id');
    }

    /** Nilai kolom presensi untuk siswa yang punya izin. */
    public static function nilai(IzinSiswa $i): array
    {
        return [
            'status' => $i->jenis === 'sakit' ? 'sakit' : 'izin',
            'status_awal' => 'tidak_masuk',
            'keterangan' => self::keterangan($i),
            'catatan_tatib' => self::catatan($i),
            'izin_id' => $i->id,
            'dispensasi_id' => null,
            'diverifikasi_oleh' => $i->dicatat_oleh,
            'diverifikasi_at' => $i->created_at ?? now(),
        ];
    }

    /** Terapkan izin ke jurnal yang sudah terisi. @return int jumlah baris presensi yang diperbarui */
    public function terapkan(IzinSiswa $i): int
    {
        $baris = PresensiSiswa::where('siswa_id', $i->siswa_id)
            ->whereHas('jurnal', fn ($q) => $q->whereDate('tanggal', '>=', $i->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $i->tanggal_selesai->toDateString()))
            ->get();

        foreach ($baris as $b) {
            $b->update(self::nilai($i));
        }

        return $baris->count();
    }

    /** Batalkan izin: kembalikan presensi yang berasal darinya menjadi hadir. */
    public function cabut(IzinSiswa $i): void
    {
        PresensiSiswa::where('izin_id', $i->id)->get()->each(
            fn (PresensiSiswa $b) => $b->update([
                'status' => 'hadir',
                'status_awal' => 'hadir',
                'keterangan' => null,
                'catatan_tatib' => null,
                'izin_id' => null,
                'diverifikasi_oleh' => null,
                'diverifikasi_at' => null,
            ])
        );
    }
}
