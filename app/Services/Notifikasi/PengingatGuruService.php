<?php

namespace App\Services\Notifikasi;

use App\Mail\PengingatNilaiMail;
use App\Models\Guru;
use App\Models\NotifikasiLog;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Mail;

class PengingatGuruService
{
    public function kirim(Guru $guru, int $progress): void
    {
        $tahunAjaranAktif = TahunAjaran::aktif();
        $status = 'sukses';

        try {
            Mail::to($guru->user->email)->queue(
                new PengingatNilaiMail($guru->user->nama, $progress, $tahunAjaranAktif->nama ?? '-')
            );
        } catch (\Throwable $e) {
            $status = 'gagal';
        }

        app(\App\Services\Push\PushService::class)->kirimKeUser(
            $guru->user_id ?? $guru->user?->id,
            'Pengingat pengisian nilai',
            "Progress input nilai Anda baru {$progress}%. Mohon segera dilengkapi.",
            '/dashboard',
            'pengingat-nilai'
        );

        NotifikasiLog::create([
            'guru_id' => $guru->id,
            'tahun_ajaran_id' => $tahunAjaranAktif->id,
            'pesan' => "Pengingat pengisian nilai dikirim. Progress saat pengiriman: {$progress}%.",
            'dikirim_pada' => now(),
            'status_kirim' => $status,
        ]);
    }
}
