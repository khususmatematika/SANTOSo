<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 36px; }
        body { font-family: sans-serif; font-size: 10px; color: #111; }
        h2 { font-size: 13px; text-align: center; margin: 10px 0 0; text-decoration: underline; }
        .sub { text-align: center; margin: 2px 0 10px; }
        .meta td { padding: 1px 12px 1px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data tr { page-break-inside: avoid; }
        table.data th, table.data td { border: 1px solid #777; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #f3f4f6; text-align: center; }
        .c { text-align: center; }
        .keep { page-break-inside: avoid; }
        .ttd { width: 100%; margin-top: 26px; }
        .ttd td { width: 50%; text-align: center; vertical-align: top; }
    </style>
</head>
<body>
    @include('cetak._kop')
    <h2>JURNAL PEMBINAAN WALI KELAS</h2>
    <p class="sub">Bulan {{ $bulanLabel }}</p>
    <table class="meta">
        <tr><td>Wali Kelas</td><td>: {{ $guru }}</td></tr>
        <tr><td>Kelas</td><td>: {{ $kelas }}</td></tr>
    </table>

    @php
        $ekor = min(2, $baris->count());
        $utama = $baris->slice(0, $baris->count() - $ekor);
        $akhir = $baris->slice($baris->count() - $ekor);
        $kepala = '<thead><tr><th style="width:20px;">No</th><th style="width:62px;">Tanggal</th><th style="width:90px;">Sasaran</th><th style="width:70px;">Bidang</th><th style="width:110px;">Topik</th><th>Pembinaan yang Dilakukan</th><th style="width:110px;">Tindak Lanjut</th><th style="width:50px;">Status</th></tr></thead>';
    @endphp

    @if($baris->isEmpty())
        <p class="c" style="margin-top:20px;">Belum ada jurnal pembinaan pada bulan ini.</p>
        <div class="keep">@include('cetak._ttd-pembinaan')</div>
    @else
        @if($utama->isNotEmpty())
        <table class="data">
            {!! $kepala !!}
            <tbody>
                @foreach($utama as $r)
                <tr>
                    <td class="c">{{ $r['no'] }}</td><td class="c">{{ $r['tanggal'] }}</td><td>{{ $r['sasaran'] }}</td>
                    <td>{{ $r['bidang'] }}</td><td>{{ $r['topik'] }}</td><td>{{ $r['tindakan'] }}</td>
                    <td>{{ $r['tindak_lanjut'] }}</td><td class="c">{{ $r['status'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        <div class="keep">
            <table class="data" @if($utama->isNotEmpty()) style="margin-top:-1px;" @endif>
                @if($utama->isEmpty()) {!! $kepala !!} @endif
                <tbody>
                    @foreach($akhir as $r)
                    <tr>
                        <td class="c" style="width:20px;">{{ $r['no'] }}</td><td class="c" style="width:62px;">{{ $r['tanggal'] }}</td><td style="width:90px;">{{ $r['sasaran'] }}</td>
                        <td style="width:70px;">{{ $r['bidang'] }}</td><td style="width:110px;">{{ $r['topik'] }}</td><td>{{ $r['tindakan'] }}</td>
                        <td style="width:110px;">{{ $r['tindak_lanjut'] }}</td><td class="c" style="width:50px;">{{ $r['status'] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @include('cetak._ttd-pembinaan')
        </div>
    @endif
</body>
</html>
