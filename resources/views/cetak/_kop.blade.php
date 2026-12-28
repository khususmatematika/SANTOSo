@php
    $logo = $pengaturan->logo_kop_path ? \Illuminate\Support\Facades\Storage::disk('public')->path($pengaturan->logo_kop_path) : null;
    $ada = $logo && file_exists($logo);
    $gaya = $pengaturan->gayaKop();
    $baris = [$pengaturan->baris_pemerintah, $pengaturan->baris_dinas, $pengaturan->nama_sekolah, $pengaturan->alamat_sekolah, $pengaturan->kontak_sekolah];
@endphp
<table class="kop" style="width:100%;border-collapse:collapse;border-bottom:3px double #000;margin-bottom:10px;">
    <tr>
        <td style="width:{{ $ada ? '80px' : '0' }};vertical-align:middle;padding:0 0 6px 0;">
            @if($ada)<img src="{{ $logo }}" style="height:{{ $pengaturan->kop_tinggi_logo ?? 62 }}px;">@endif
        </td>
        <td style="text-align:center;vertical-align:middle;padding:0 {{ $ada ? '80px' : '0' }} 6px 0;">
            @foreach($baris as $i => $teks)
                @if(filled($teks))
                    <div style="font-size:{{ $gaya[$i]['ukuran'] }}px;font-weight:{{ $gaya[$i]['tebal'] ? 'bold' : 'normal' }};line-height:1.2;">{{ $teks }}</div>
                @endif
            @endforeach
        </td>
    </tr>
</table>
