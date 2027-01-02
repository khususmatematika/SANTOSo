<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 36px; }
        body { font-family: sans-serif; font-size: 10px; color: #111; }
        .kop-wrap { position: relative; border-bottom: 3px double #000; padding-bottom: 6px; margin-bottom: 12px; min-height: 65px; }
        .kop-wrap img { position: absolute; top: 0; left: 0; height: 62px; }
        .kop-text { text-align: center; width: 100%; }
        .kop-text .baris-atas { font-size: 12px; font-weight: bold; }
        .kop-text .nama-sekolah { font-size: 18px; font-weight: bold; }
        .kop-text .alamat { font-size: 9px; }
        h2 { font-size: 13px; text-align: center; margin: 10px 0 0; text-decoration: underline; }
        .sub { text-align: center; margin: 2px 0 12px; font-size: 10px; }
        .meta td { padding: 1px 12px 1px 0; }
        .kelas { background: #eceef1; border-left: 4px solid #1f2d4d; padding: 5px 8px; font-weight: bold; font-size: 11px; margin: 14px 0 5px; }
        table.data { width: 100%; border-collapse: collapse; page-break-inside: auto; }
        table.data tr { page-break-inside: avoid; }
        table.data th, table.data td { border: 1px solid #777; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #f3f4f6; text-align: center; font-size: 9.5px; }
        .c { text-align: center; }
        .keep { page-break-inside: avoid; }
        .ttd { width: 100%; margin-top: 26px; page-break-inside: avoid; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    @include('cetak._kop')

    <h2>JURNAL MENGAJAR</h2>
    <p class="sub">Bulan {{ $bulanLabel }} &mdash; {{ $cakupan }}</p>

    <table class="meta">
        <tr><td>Nama Guru</td><td>: {{ $guru }}</td></tr>
    </table>

    @forelse($perKelas as $kelas => $baris)
        @php
            $akhirKelas = $loop->last;
            $ekor = $akhirKelas ? min(2, $baris->count()) : 0;
            $utama = $baris->slice(0, $baris->count() - $ekor);
            $akhir = $baris->slice($baris->count() - $ekor);
            $kepala = '<thead><tr><th style="width:22px;">No</th><th style="width:72px;">Tanggal</th><th style="width:120px;">Materi</th><th style="width:100px;">Kegiatan</th><th>Siswa Tidak Hadir</th></tr></thead>';
        @endphp
        <div class="kelas">Kelas {{ $kelas }}</div>
        @if($utama->isNotEmpty() || ! $akhirKelas)
        <table class="data">
            {!! $kepala !!}
            <tbody>
                @foreach(($akhirKelas ? $utama : $baris) as $r)
                    <tr>
                        <td class="c">{{ $r['no'] }}</td>
                        <td class="c">{{ $r['tanggal'] }}</td>
                        <td>{{ $r['materi'] }}</td>
                        <td>{{ $r['kegiatan'] }}</td>
                        <td>{!! nl2br(e($r['absen'])) !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        @if($akhirKelas)
        <div class="keep">
            <table class="data" @if($utama->isNotEmpty()) style="margin-top:-1px;" @endif>
                @if($utama->isEmpty()) {!! $kepala !!} @endif
                <tbody>
                    @foreach($akhir as $r)
                        <tr>
                            <td class="c" style="width:22px;">{{ $r['no'] }}</td>
                            <td class="c" style="width:72px;">{{ $r['tanggal'] }}</td>
                            <td style="width:120px;">{{ $r['materi'] }}</td>
                            <td style="width:100px;">{{ $r['kegiatan'] }}</td>
                            <td>{!! nl2br(e($r['absen'])) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('cetak._ttd-jurnal')
        </div>
        @endif
    @empty
        <p class="c" style="margin-top: 20px;">Belum ada jurnal pada bulan ini.</p>
        @include('cetak._ttd-jurnal')
    @endforelse
</body>
</html>
