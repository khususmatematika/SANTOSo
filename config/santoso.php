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
    'akun_siswa_domain' => 'siswa.santoso.local',
    'akun_ortu_domain' => 'ortu.santoso.local',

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
    ],

    /*
    |--------------------------------------------------------------------------
    | Jam pelajaran per hari (dipakai Piket KBM, tampilan "Per Jam Pelajaran")
    |--------------------------------------------------------------------------
    | Format: [nomor jam ke- (null = kegiatan pagi tanpa nomor), mulai, selesai].
    | Jeda antar baris otomatis ditampilkan sebagai istirahat.
    | Kunci hari: 1=Senin ... 5=Jumat. Rabu & Kamis sama dengan Selasa.
    */
    // Pelanggaran yang sama ke-N (dan seterusnya) menunggu konfirmasi tatib untuk poinnya; sebelum itu pembinaan.
    'ambang_poin_berulang' => 3,

    // Ketidakhadiran siswa yang belum dikonfirmasi tatib lebih dari N hari otomatis menjadi alpa.
    'batas_konfirmasi_hari' => 3,
    // Izin sakit berlaku N hari (mis. dijemput pulang karena sakit, besoknya belum masuk).
    'izin_sakit_hari' => 2,

    'jam_pelajaran' => (function () {
        $selasa = [
            [1, '06:30', '07:15'], [2, '07:15', '08:00'], [3, '08:00', '08:45'], [4, '08:45', '09:30'],
            [5, '10:00', '10:40'], [6, '10:40', '11:20'], [7, '11:20', '12:00'],
            [8, '13:00', '13:40'], [9, '13:40', '14:20'], [10, '14:20', '15:00'],
        ];

        return [
            1 => [
                [null, '06:30', '08:00'], [1, '08:00', '08:45'], [2, '08:45', '09:30'],
                [3, '10:00', '10:40'], [4, '10:40', '11:20'], [5, '11:20', '12:00'],
                [6, '13:00', '13:40'], [7, '13:40', '14:20'], [8, '14:20', '15:00'],
            ],
            2 => $selasa,
            3 => $selasa,
            4 => $selasa,
            5 => [
                [1, '06:30', '07:10'], [2, '07:10', '07:50'], [3, '07:50', '08:30'], [4, '08:30', '09:10'],
                [5, '09:30', '10:10'], [6, '10:10', '10:50'], [7, '10:50', '11:30'],
            ],
        ];
    })(),
];
