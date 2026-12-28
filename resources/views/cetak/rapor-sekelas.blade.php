<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        .halaman { page-break-after: always; }
        .halaman:last-child { page-break-after: auto; }
        .kop-wrap { position: relative; border-bottom: 3px double #000; padding-bottom: 6px; margin-bottom: 10px; min-height: 65px; }
        .kop-wrap img { position: absolute; top: 0; left: 0; height: 60px; }
        .kop-text { text-align: center; width: 100%; }
        .kop-text .baris-atas { font-size: 13px; font-weight: bold; }
        .kop-text .nama-sekolah { font-size: 18px; font-weight: bold; }
        .kop-text .alamat { font-size: 10px; }
        .judul { text-align: center; }
        .identitas { margin-bottom: 10px; width: 100%; }
        .identitas td { padding: 2px 8px 2px 0; }
        table.mapel-block { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.mapel-block td { border: 1px solid #333; padding: 4px 6px; }
        .mapel-header td { font-weight: bold; background: #eee; }
        .mapel-header .kol-nilai { width: 60px; text-align: center; }
        .tp-row .kol-tp { width: auto; padding-left: 16px; font-size: 10px; }
        .tp-row .kol-nilai { width: 60px; text-align: center; font-size: 10px; }
        .capaian-row td { font-size: 10px; font-style: italic; }
        .keep { page-break-inside: avoid; }
        .ttd-table { width: 100%; margin-top: 20px; page-break-inside: avoid; }
        .ttd-table td { width: 33%; text-align: center; vertical-align: top; padding-top: 2px; }
    </style>
</head>
<body>
    @foreach($rapors as $r)
    <div class="halaman">
        @include('cetak._kop')

        <h3 class="judul">LAPORAN HASIL BELAJAR (RAPOR)</h3>

        <table class="identitas">
            <tr>
                <td>Nama Siswa</td><td>: {{ $r['siswa']->nama }}</td>
                <td style="padding-left: 30px;">Kelas</td><td>: {{ $kelasReguler->nama_kelas }}</td>
            </tr>
            <tr>
                <td>NIS / NISN</td><td>: {{ $r['siswa']->nis }} / {{ $r['siswa']->nisn }}</td>
                <td style="padding-left: 30px;">Tahun Ajaran</td><td>: {{ $tahunAjaranAktif->nama ?? '-' }}</td>
            </tr>
        </table>

        @foreach($r['nilaiList'] as $i => $n)
        @if($loop->last)<div class="keep">@endif
        <table class="mapel-block">
            <tr class="mapel-header">
                <td>{{ $i + 1 }}. {{ $n['mapel'] }}</td>
                <td class="kol-nilai">{{ $n['nilai_akhir'] ?? '-' }}</td>
            </tr>
            @foreach($n['tp_list'] as $j => $tp)
            <tr class="tp-row">
                <td class="kol-tp">TP {{ $j + 1 }}: {{ $tp['deskripsi'] }}</td>
                <td class="kol-nilai">{{ $tp['nilai'] ?? '-' }}</td>
            </tr>
            @endforeach
            @if($n['deskripsi'])
            <tr class="capaian-row">
                <td colspan="2">Capaian: {{ $n['deskripsi'] }}</td>
            </tr>
            @endif
        </table>
        @endforeach

        <table class="ttd-table">
            <tr>
                <td></td>
                <td></td>
                <td>{{ $pengaturan->kota_penerbitan ?? '' }}, {{ $tanggalRapor }}</td>
            </tr>
            <tr>
                <td>Orang Tua / Wali,</td>
                <td>{{ $pengaturan->jabatan_penandatangan ?? 'Kepala Sekolah' }},</td>
                <td>Wali Kelas,</td>
            </tr>
            <tr>
                <td colspan="3" style="height: 40px;"></td>
            </tr>
            <tr>
                <td><strong>..........................</strong></td>
                <td>
                    <strong>{{ $pengaturan->nama_penandatangan ?? '..........................' }}</strong><br>
                    NIP. {{ $pengaturan->nip_kepala_sekolah ?? '-' }}
                </td>
                <td>
                    <strong>{{ $kelasReguler->waliKelas->user->nama ?? '..........................' }}</strong><br>
                    NIP. {{ $kelasReguler->waliKelas->nip ?? '-' }}
                </td>
            </tr>
        </table>
        @if(count($r['nilaiList']))</div>@endif
    </div>
    @endforeach
</body>
</html>
