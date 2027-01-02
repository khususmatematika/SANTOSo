<?php

namespace App\Services\Jurnal;

use App\Models\IzinSiswa;
use App\Models\PresensiEkstraSiswa;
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

        return Str::limit($isi.($i->keterangan ? ': '.$i->keterangan : '').($i->jam_mulai ? ' (dijemput '.substr($i->jam_mulai, 0, 5).')' : ' (buku tamu)'), 250, '');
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
    public function untukTanggal(array $siswaIds, Carbon $tanggal, ?string $jamSesi = null): Collection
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
            // Izin dari penjemputan hanya berlaku untuk sesi yang mulai pada/setelah jam jemput (hari pertama izin).
            ->filter(fn (IzinSiswa $i) => ! $i->jam_mulai || ! $jamSesi || $i->tanggal_mulai->toDateString() !== $tanggal->toDateString() || substr($jamSesi, 0, 5) >= substr($i->jam_mulai, 0, 5))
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

    /** Nilai kolom presensi Ekstra/BI untuk siswa yang punya izin. */
    public static function nilaiEkstra(IzinSiswa $i): array
    {
        return collect(self::nilai($i))->except('dispensasi_id')->all();
    }

    /** Terapkan izin ke jurnal yang sudah terisi. @return int jumlah baris presensi yang diperbarui */
    public function terapkan(IzinSiswa $i): int
    {
        $baris = PresensiSiswa::where('siswa_id', $i->siswa_id)
            ->whereHas('jurnal', fn ($q) => $q->whereDate('tanggal', '>=', $i->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $i->tanggal_selesai->toDateString()))
            ->with('jurnal')
            ->get()
            ->filter(fn (PresensiSiswa $b) => ! $i->jam_mulai || ! $b->jurnal
                || $b->jurnal->tanggal->toDateString() !== $i->tanggal_mulai->toDateString()
                || substr($b->jurnal->jam_mulai, 0, 5) >= substr($i->jam_mulai, 0, 5));

        foreach ($baris as $b) {
            $b->update(self::nilai($i));
        }

        // Jurnal Ekstra/BI pada rentang tanggal izin ikut diperbarui (kecuali yang sudah ditetapkan manual oleh tatib).
        $ekstra = PresensiEkstraSiswa::where('siswa_id', $i->siswa_id)
            ->whereHas('presensi', fn ($q) => $q->whereDate('tanggal', '>=', $i->tanggal_mulai->toDateString())
                ->whereDate('tanggal', '<=', $i->tanggal_selesai->toDateString()))
            ->get()
            ->filter(fn (PresensiEkstraSiswa $b) => $b->izin_id || ! $b->diverifikasi_at);

        foreach ($ekstra as $b) {
            $b->update(self::nilaiEkstra($i));
        }

        return $baris->count() + $ekstra->count();
    }

    /** Batalkan izin: kembalikan presensi yang berasal darinya menjadi hadir. */
    public function cabut(IzinSiswa $i): void
    {
        PresensiEkstraSiswa::where('izin_id', $i->id)->get()->each(
            fn (PresensiEkstraSiswa $b) => $b->update([
                'status' => 'hadir',
                'status_awal' => 'hadir',
                'keterangan' => null,
                'catatan_tatib' => null,
                'izin_id' => null,
                'diverifikasi_oleh' => null,
                'diverifikasi_at' => null,
            ])
        );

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
