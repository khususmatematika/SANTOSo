<?php

declare(strict_types=1);

namespace App\BankSoal\Services\Export;

use App\BankSoal\Services\Documents\DocxBuilder;
use App\BankSoal\Support\Settings;

/**
 * Kop surat dokumen DOCX: logo mengambang di kiri, baris atas, nama sekolah, alamat, lalu garis ganda.
 */
final class KopHeader
{
    /**
     * Baris kop mengikuti menu "Kop Surat" SANTOSO (teks, ukuran pt, dan tebal per baris).
     * Bila pengaturan itu tidak terbaca, dipakai pengaturan lama modul.
     *
     * @param  array<string, mixed>  $format  hasil ExportFormat::get()
     * @return list<array{text: string, size: int, bold?: bool}>
     */
    public static function lines(array $format): array
    {
        try {
            $kop = \App\Models\PengaturanCetak::instance();
            $gaya = $kop->gayaKop();
            $baris = [$kop->baris_pemerintah, $kop->baris_dinas, $kop->nama_sekolah, $kop->alamat_sekolah, $kop->kontak_sekolah];
            $lines = [];

            foreach ($baris as $i => $teks) {
                if (trim((string) $teks) !== '') {
                    $lines[] = ['text' => trim((string) $teks), 'size' => (int) $gaya[$i]['ukuran'], 'bold' => (bool) $gaya[$i]['tebal']];
                }
            }

            if ($lines !== []) {
                return $lines;
            }
        } catch (\Throwable) {
            // pakai pengaturan lama di bawah
        }

        $size = (int) $format['font_size'];
        $lines = [];

        foreach (array_filter(array_map('trim', explode("\n", (string) $format['kop_top']))) as $line) {
            $lines[] = ['text' => mb_strtoupper($line), 'size' => $size + 4, 'bold' => true];
        }

        $lines[] = ['text' => mb_strtoupper((string) Settings::get('school_name')), 'size' => $size + 8, 'bold' => true];

        foreach (array_filter(array_map('trim', explode("\n", (string) $format['kop_extra']))) as $line) {
            $lines[] = ['text' => $line, 'size' => max(8, $size - 1)];
        }

        return $lines;
    }

    /**
     * Berkas logo kop: utama dari menu Kop Surat SANTOSO, cadangan berkas bawaan modul.
     * Hanya png/jpg/gif yang bisa ditanam ke DOCX.
     */
    public static function logoPath(): ?string
    {
        try {
            $path = \App\Models\PengaturanCetak::instance()->logo_kop_path;
            $disk = \Illuminate\Support\Facades\Storage::disk('public');

            if ($path && $disk->exists($path) && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'gif'], true)) {
                return $disk->path($path);
            }
        } catch (\Throwable) {
            // lanjut ke logo cadangan
        }

        $cadangan = resource_path('images/kop-logo.png');

        return is_file($cadangan) ? $cadangan : null;
    }

    public static function logoExt(): string
    {
        $path = self::logoPath();

        return $path === null ? 'png' : strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    /** Isi berkas logo bila logo diaktifkan dan berkasnya ada. */
    public static function logo(array $format): ?string
    {
        $path = self::logoPath();

        return ($format['show_logo'] ?? true) && $path !== null ? (string) file_get_contents($path) : null;
    }

    /**
     * @param  array<string, mixed>  $format
     */
    public static function apply(DocxBuilder $doc, array $format): void
    {
        $doc->kop(self::logo($format), self::logoExt(), self::lines($format));
    }
}
