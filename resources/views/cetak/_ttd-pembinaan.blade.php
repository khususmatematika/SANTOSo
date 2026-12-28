<table class="ttd">
    <tr>
        <td>
            Mengetahui,<br>{{ $pengaturan->jabatan_penandatangan ?? 'Kepala Sekolah' }}
            <br><br><br><br>
            <strong><u>{{ $pengaturan->nama_penandatangan ?? '................' }}</u></strong><br>
            NIP {{ $pengaturan->nip_kepala_sekolah ?? '-' }}
        </td>
        <td>
            {{ $pengaturan->kota_penerbitan ?? 'Turen' }}, {{ $tanggalCetak }}<br>Wali Kelas {{ $kelas }}
            <br><br><br><br>
            <strong><u>{{ $guru }}</u></strong><br>
            NIP {{ $nip ?? '-' }}
        </td>
    </tr>
</table>
