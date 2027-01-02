<?php

namespace App\Support;

use App\Models\PengaturanCetak;
use Illuminate\Support\Facades\Storage;

/** Data kop surat untuk cetakan sisi browser (daftar/slip). */
class KopCetak
{
    public static function data(): array
    {
        $p = PengaturanCetak::instance();
        $gaya = $p->gayaKop();
        $baris = [];

        foreach ([$p->baris_pemerintah, $p->baris_dinas, $p->nama_sekolah, $p->alamat_sekolah, $p->kontak_sekolah] as $i => $teks) {
            if (filled($teks)) {
                $baris[] = ['teks' => $teks, 'ukuran' => $gaya[$i]['ukuran'], 'tebal' => $gaya[$i]['tebal']];
            }
        }

        $logo = null;
        if ($p->logo_kop_path && Storage::disk('public')->exists($p->logo_kop_path)) {
            $path = Storage::disk('public')->path($p->logo_kop_path);
            $mime = function_exists('mime_content_type') ? (mime_content_type($path) ?: 'image/png') : 'image/png';
            $logo = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($path));
        }

        return ['baris' => $baris, 'logo' => $logo, 'tinggi' => (int) ($p->kop_tinggi_logo ?? 62), 'sekolah' => $p->nama_sekolah];
    }
}
