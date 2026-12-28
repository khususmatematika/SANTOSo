<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 10px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #333; padding: 4px; text-align: center; }
        table.data th { background: #eee; }
        table.data { table-layout: fixed; }
        .keep { page-break-inside: avoid; }
    </style>
</head>
<body>
    @include('cetak._kop')
    <div style="text-align:center;margin-bottom:8px;">
        <div style="font-size:13px;font-weight:bold;text-decoration:underline;">LEGER NILAI</div>
        <div>Kelas {{ $kelasReguler->nama_kelas }} - Tahun Ajaran {{ $tahunAjaranAktif->nama ?? '-' }}</div>
    </div>

    @php
        $jml = count($mappingList);
        $lebar = $jml ? round(62 / $jml, 2) : 62;
        $semua = collect($nilaiMatrix)->values();
        $ekor = $semua->count() > 3 ? 3 : $semua->count();
        $utama = $semua->slice(0, $semua->count() - $ekor);
        $akhir = $semua->slice($semua->count() - $ekor);
        $kolom = '<colgroup><col style="width:4%"><col style="width:10%"><col style="width:24%">'.str_repeat('<col style="width:'.$lebar.'%">', $jml).'</colgroup>';
    @endphp

    @if($utama->isNotEmpty())
    <table class="data">
        {!! $kolom !!}
        <thead>
            <tr>
                <th>No</th><th>NIS</th><th>Nama</th>
                @foreach($mappingList as $mapping)
                    <th>{{ $mapping->mataPelajaran->nama_singkat ?? $mapping->mataPelajaran->nama }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($utama as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['siswa']->nis }}</td>
                    <td style="text-align:left">{{ $row['siswa']->nama }}</td>
                    @foreach($row['nilai'] as $nilai)<td>{{ $nilai ?? '-' }}</td>@endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- Baris terakhir + tanda tangan satu blok agar tanda tangan tidak sendirian di halaman baru --}}
    <div class="keep">
        <table class="data" style="{{ $utama->isNotEmpty() ? 'margin-top:-1px;' : '' }}">
            {!! $kolom !!}
            @if($utama->isEmpty())
            <thead>
                <tr>
                    <th>No</th><th>NIS</th><th>Nama</th>
                    @foreach($mappingList as $mapping)
                        <th>{{ $mapping->mataPelajaran->nama_singkat ?? $mapping->mataPelajaran->nama }}</th>
                    @endforeach
                </tr>
            </thead>
            @endif
            <tbody>
                @foreach($akhir as $k => $row)
                    <tr>
                        <td>{{ $utama->count() + $k + 1 }}</td>
                        <td>{{ $row['siswa']->nis }}</td>
                        <td style="text-align:left">{{ $row['siswa']->nama }}</td>
                        @foreach($row['nilai'] as $nilai)<td>{{ $nilai ?? '-' }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table style="width:100%;margin-top:24px;">
            <tr>
                <td></td>
                <td style="width:250px;text-align:center;">
                    Mengetahui,<br>{{ $pengaturan->jabatan_penandatangan ?? 'Kepala Sekolah' }}
                    <br><br><br><br>
                    <strong>{{ $pengaturan->nama_penandatangan ?? '..........................' }}</strong><br>
                    NIP. {{ $pengaturan->nip_kepala_sekolah ?? '-' }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
