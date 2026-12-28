<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PengingatNilaiMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $namaGuru,
        public int $progress,
        public string $tahunAjaran
    ) {
    }

    public function build()
    {
        return $this->subject('Pengingat Pengisian Nilai - SANTOSO')
            ->view('emails.pengingat-nilai');
    }
}
