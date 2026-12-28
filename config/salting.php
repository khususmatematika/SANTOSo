<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas pengisian jurnal mundur (hari)
    |--------------------------------------------------------------------------
    | Guru hanya boleh mengisi/mengubah jurnal & kehadiran untuk tanggal
    | hari ini sampai N hari ke belakang. Tanggal masa depan selalu ditolak.
    */
    'batas_isi_jurnal_hari' => 7,

    /*
    |--------------------------------------------------------------------------
    | Domain email otomatis untuk akun yang digenerate massal
    |--------------------------------------------------------------------------
    */
    'akun_siswa_domain' => 'siswa.salting.local',
    'akun_ortu_domain' => 'ortu.salting.local',

    /*
    |--------------------------------------------------------------------------
    | Interval refresh otomatis halaman Panggilan (detik)
    |--------------------------------------------------------------------------
    */
    'polling_panggilan_detik' => 15,

    /*
    |--------------------------------------------------------------------------
    | Hari sekolah (ISO: 1 = Senin ... 6 = Sabtu)
    |--------------------------------------------------------------------------
    */
    'hari' => [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ],
];
