<?php

namespace App\Services\Referensi;

use App\Models\Guru;
use App\Models\JadwalPelajaran;
use App\Models\KelasPilihan;
use App\Models\KelasReguler;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\TahunAjaran;
use App\Services\Jadwal\JadwalService;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Impor jadwal dari format grid "JADWAL KEGIATAN BELAJAR MENGAJAR":
 * kolom = kelas (X/XI/XII, rombel A..L), baris = jam pelajaran per hari,
 * isi sel = kode guru (angka) atau kode kelas pilihan (mis. "MAT 1").
 * Angka = kode guru (mapel umum); teks singkatan seperti "INF 1" = kelas mapel pilihan.
 * Kode guru diterjemahkan lewat daftar guru di berkas: sheet "Ia" (kolom DUK/Nama/NIP/Mata Pelajaran)
 * bila ada, selain itu tabel "Daftar Pendidik" di sheet jadwal.
 */
class ImportJadwalGridService
{
    private const ROMAWI = ['X' => '10', 'XI' => '11', 'XII' => '12'];

    /** Singkatan mapel pilihan => nama mapel (dipakai bila Data Mata Pelajaran belum memuatnya). */
    private const NAMA_PILIHAN = [
        'MAT' => 'Matematika', 'INF' => 'Informatika', 'BIO' => 'Biologi', 'KIM' => 'Kimia', 'FIS' => 'Fisika',
        'SEJ' => 'Sejarah', 'EKO' => 'Ekonomi', 'GEO' => 'Geografi', 'SOS' => 'Sosiologi', 'ANT' => 'Antropologi',
        'JEP' => 'Bahasa Jepang', 'JER' => 'Bahasa Jerman', 'MAN' => 'Bahasa Mandarin',
        'BIGL' => 'Bahasa Inggris Lanjut', 'BINL' => 'Bahasa Indonesia Lanjut',
    ];

    public function __construct(private readonly JadwalService $jadwalService)
    {
    }

    /**
     * Isi template impor jadwal: sama persis dengan susunan berkas jadwal sekolah
     * (sheet "Murid" = jadwal grid, sheet "Ia" = daftar guru ber-kode DUK).
     *
     * @return array<string, array<int, array<int, mixed>>> nama sheet => baris
     */
    public static function templateSheets(): array
    {
        $kosong = fn () => array_fill(0, 44, null);
        $baris = function (array $isi) use ($kosong) {
            $r = $kosong();
            foreach ($isi as $idx => $v) {
                $r[$idx] = $v;
            }

            return $r;
        };

        // Kolom: 4-15 = X A-L, 17-28 = XI A-L, 31-42 = XII A-L (kolom 29 & 43 = MP dilewati)
        $isiKelas = fn (array $kodeX, array $kodeXI = [], array $kodeXII = []) => $kodeX + $kodeXI + $kodeXII;

        $murid = [];
        $murid[] = $baris([0 => 'JADWAL KEGIATAN BELAJAR MENGAJAR SEMESTER GENAP']);
        $murid[] = $baris([0 => 'TAHUN AJARAN 2026/2027']);
        $murid[] = $baris([]);
        $murid[] = $baris([0 => 'JADWAL BERLAKU MULAI SENIN, 4 JANUARI 2027']);
        $murid[] = $baris([]);
        $murid[] = $baris([0 => 'HARI', 1 => 'JAM', 2 => 'WAKTU', 4 => 'KELAS X (ANGKATAN 2026)', 17 => 'KELAS XI (ANGKATAN 2025)', 31 => 'KELAS XII (ANGKATAN 2024)']);

        $huruf = [];
        foreach ([4, 17, 31] as $awal) {
            foreach (range('A', 'L') as $n => $h) {
                $huruf[$awal + $n] = $h;
            }
        }
        $huruf[29] = 'MP';
        $huruf[43] = 'MP';
        $murid[] = $baris($huruf);

        $murid[] = $baris([0 => 'SENIN', 2 => '06.30-08.00', 4 => 'UPACARA BENDERA/PEMBINAAN OLEH WALI KELAS', 17 => 'UPACARA BENDERA/PEMBINAAN OLEH WALI KELAS', 31 => 'UPACARA BENDERA/PEMBINAAN OLEH WALI KELAS']);
        // angka = KODE GURU (mapel umum, kelas reguler); teks seperti "INF 1" = kelas mapel pilihan
        $murid[] = $baris([1 => 1, 2 => '08.00-08.45', 4 => 1, 5 => 2, 6 => 3, 17 => 'MAT 1', 18 => 'BIO 1', 31 => 2, 32 => 3]);
        $murid[] = $baris([1 => 2, 2 => '08.45-09.30', 4 => 1, 5 => 2, 6 => 3, 31 => 2, 32 => 3]);
        $murid[] = $baris([2 => " 30' break", 4 => 'ISTIRAHAT', 17 => 'ISTIRAHAT', 31 => 'ISTIRAHAT']);
        $murid[] = $baris([1 => 3, 2 => '10.00-10.40', 4 => 2, 5 => 3, 6 => 1, 17 => 3, 18 => 1, 31 => 'INF 1', 32 => 'BIO 2']);
        $murid[] = $baris([0 => 'SELASA', 1 => 1, 2 => '06.30-07.10', 4 => 3, 5 => 1, 6 => 2, 17 => 1, 18 => 2, 31 => 3, 32 => 1]);
        $murid[] = $baris([1 => 2, 2 => '07.10-07.50', 4 => 3, 5 => 1, 6 => 2, 17 => 1, 18 => 2, 31 => 3, 32 => 1]);
        $murid[] = $baris([]);
        $murid[] = $baris([0 => 'JADWAL & DAFTAR GURU PENGAJAR MAPEL PILIHAN']);
        // kolom A = kode guru, kolom C dst = kelas pilihan yang diajar ("XI INF 1", "XII BIO 1-2", "XII BIO 1, 2, dan 6")
        $murid[] = $baris([0 => 1, 1 => 'Contoh Guru Satu', 2 => 'XI MAT 1', 3 => 'XII INF 1']);
        $murid[] = $baris([0 => 2, 1 => 'Contoh Guru Dua', 2 => 'XI BIO 1', 3 => 'XII BIO 2']);

        $ia = [];
        $ia[] = $baris([0 => 'Lampiran Ia', 2 => ': SK Kepala Sekolah']);
        $ia[] = $baris([0 => 'Perihal', 2 => ': Beban Kerja Guru dalam KBM']);
        $ia[] = $baris([0 => 'CONTOH - hapus baris contoh ini, isi daftar guru Anda mulai di bawah baris header DUK']);
        $ia[] = $baris([]);
        // baris header (kolom A "DUK", kolom B "Nama"); data dimulai tepat di bawahnya
        $ia[] = $baris([0 => 'DUK', 1 => 'Nama', 3 => 'GOLONGAN - NIP/NIPPPK', 5 => 'Nama', 6 => 'DUK', 7 => 'Mata Pelajaran']);
        $ia[] = $baris([0 => 1, 1 => 'Contoh Guru Satu, S.Pd.', 3 => 'IVa', 4 => '196801281998031004', 5 => 'Contoh Guru Satu, S.Pd.', 6 => 1, 7 => 'Matematika']);
        $ia[] = $baris([0 => 2, 1 => 'Contoh Guru Dua, S.Pd.', 3 => 'IIIb', 4 => '', 5 => 'Contoh Guru Dua, S.Pd.', 6 => 2, 7 => 'Biologi']);
        $ia[] = $baris([0 => 3, 1 => 'Contoh Guru Tiga, M.Pd.', 3 => 'IIIa', 4 => '', 5 => 'Contoh Guru Tiga, M.Pd.', 6 => 3, 7 => 'Bahasa Indonesia']);

        return ['Murid' => $murid, 'Ia' => $ia];
    }

    public static function adalahFormatGrid(array $baris): bool
    {
        foreach ($baris as $r) {
            if (strtoupper(trim((string) ($r[0] ?? ''))) === 'HARI' && str_contains(strtoupper((string) ($r[4] ?? '')), 'KELAS')) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, array<int, array<int, mixed>>> nama sheet => baris */
    public static int $jumlahMerge = 0;

    /** @var array<int, int> kode guru berkas => id guru (dipakai membuat/memperbaiki kelas pilihan) */
    private array $petaGuruKini = [];

    /**
     * Pembaca XLSX ringan (ZipArchive + XMLReader) yang mempertahankan nomor baris asli Excel
     * dan langsung menerapkan sel gabungan. Tidak bergantung pada versi pustaka OpenSpout.
     *
     * @return array<string, array<int, array<int, mixed>>> nama sheet => baris
     */
    public static function bacaXlsxSendiri(string $path): array
    {
        $zip = new \ZipArchive();

        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Berkas XLSX tidak dapat dibuka.');
        }

        try {
            $muat = function (string $nama) use ($zip): ?\DOMDocument {
                $isi = $zip->getFromName($nama);

                if ($isi === false) {
                    return null;
                }

                $dom = new \DOMDocument();

                return @$dom->loadXML($isi, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE) ? $dom : null;
            };

            $teksBersama = [];

            if ($ss = $muat('xl/sharedStrings.xml')) {
                foreach ($ss->getElementsByTagName('si') as $si) {
                    $t = '';

                    foreach ($si->getElementsByTagName('t') as $node) {
                        if ($node->parentNode && $node->parentNode->nodeName === 'rPh') {
                            continue; // teks fonetik (furigana) dilewati
                        }

                        $t .= $node->textContent;
                    }

                    $teksBersama[] = $t;
                }
            }

            $wb = $muat('xl/workbook.xml');
            $rel = $muat('xl/_rels/workbook.xml.rels');

            if (! $wb || ! $rel) {
                throw new \RuntimeException('Struktur XLSX tidak dikenali.');
            }

            $target = [];

            foreach ($rel->getElementsByTagName('Relationship') as $r) {
                $target[$r->getAttribute('Id')] = ltrim((string) $r->getAttribute('Target'), '/');
            }

            $merge = self::bacaMerge($path);
            $hasil = [];
            self::$jumlahMerge = 0;

            foreach ($wb->getElementsByTagName('sheet') as $sh) {
                $rid = $sh->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                $file = $target[$rid] ?? null;
                $nama = (string) $sh->getAttribute('name');

                if (! $file) {
                    continue;
                }

                $file = str_starts_with($file, 'xl/') ? $file : 'xl/'.$file;
                $isi = $zip->getFromName($file);

                if ($isi === false) {
                    continue;
                }

                $baris = self::uraikanSheet($isi, $teksBersama);
                $daftarMerge = $merge[$nama] ?? [];
                self::$jumlahMerge += count($daftarMerge);
                $hasil[$nama] = self::terapkanMerge($baris, $daftarMerge);
            }

            return $hasil;
        } finally {
            $zip->close();
        }
    }

    /** @param array<int, string> $teksBersama */
    private static function uraikanSheet(string $xml, array $teksBersama): array
    {
        $x = new \XMLReader();
        $x->XML($xml, null, LIBXML_NONET | LIBXML_PARSEHUGE);

        $baris = [];
        $terakhir = 0; // nomor baris (1-based) terakhir yang sudah ditulis

        while ($x->read()) {
            if ($x->nodeType !== \XMLReader::ELEMENT || $x->name !== 'row') {
                continue;
            }

            $nomor = (int) ($x->getAttribute('r') ?: $terakhir + 1);
            $sel = [];
            $maks = -1;
            $dalam = $x->readOuterXml();

            if ($dalam !== '') {
                $dom = new \DOMDocument();

                if (@$dom->loadXML($dalam, LIBXML_NONET | LIBXML_PARSEHUGE)) {
                    $urut = 0;

                    foreach ($dom->documentElement->childNodes as $c) {
                        if (! $c instanceof \DOMElement || $c->nodeName !== 'c') {
                            continue;
                        }

                        $ref = $c->getAttribute('r');
                        $kol = preg_match('/^([A-Z]+)\d+$/', $ref, $m) ? self::indeksKolom($m[1]) : $urut;
                        $urut = $kol + 1;
                        $tipe = $c->getAttribute('t');
                        $v = null;

                        foreach ($c->childNodes as $anak) {
                            if (! $anak instanceof \DOMElement) {
                                continue;
                            }

                            if ($anak->nodeName === 'v') {
                                $v = $anak->textContent;
                            } elseif ($anak->nodeName === 'is') {
                                $v = '';

                                foreach ($anak->getElementsByTagName('t') as $t) {
                                    $v .= $t->textContent;
                                }

                                $tipe = 'inlineStr';
                            }
                        }

                        if ($v === null || $v === '') {
                            continue;
                        }

                        $nilai = match ($tipe) {
                            's' => $teksBersama[(int) $v] ?? '',
                            'str', 'inlineStr' => (string) $v,
                            'b' => $v === '1',
                            'e' => null,
                            default => is_numeric($v) ? (str_contains($v, '.') || stripos($v, 'e') !== false ? self::angkaPecahan((float) $v) : (int) $v) : (string) $v,
                        };

                        $sel[$kol] = $nilai;
                        $maks = max($maks, $kol);
                    }
                }
            }

            $baris[$nomor - 1] = [];

            for ($k = 0; $k <= $maks; $k++) {
                $baris[$nomor - 1][$k] = $sel[$k] ?? null;
            }

            $terakhir = $nomor;
        }

        $x->close();

        if ($baris === []) {
            return [];
        }

        // Isi baris kosong di antara baris yang ada (nomor baris = indeks + 1), batasi agar memori aman.
        $maksBaris = min(max(array_keys($baris)), 5000);
        $hasil = [];

        for ($i = 0; $i <= $maksBaris; $i++) {
            $hasil[$i] = $baris[$i] ?? [];
        }

        return $hasil;
    }

    /** Pecahan 0..1 (format jam di Excel) menjadi "HH:MM"; selain itu tetap angka. */
    private static function angkaPecahan(float $f): float|int|string
    {
        if ($f > 0 && $f < 1) {
            $menit = (int) round($f * 1440);

            return sprintf('%02d:%02d', intdiv($menit, 60) % 24, $menit % 60);
        }

        return $f == (int) $f ? (int) $f : $f;
    }

    public static function bacaSemuaSheet(string $path): array
    {
        self::$jumlahMerge = 0;

        try {
            $sendiri = self::bacaXlsxSendiri($path);

            if ($sendiri !== []) {
                return $sendiri;
            }
        } catch (\Throwable) {
            // jatuh ke pembaca OpenSpout di bawah
        }

        // Baris kosong dipertahankan supaya nomor baris sama dengan nomor baris di Excel (dibutuhkan untuk sel gabungan).
        // Bila pustaka tidak mendukung, kembali ke cara lama (tanpa sel gabungan) agar impor tidak gagal.
        $simpanKosong = false;
        $reader = null;

        try {
            if (class_exists(\OpenSpout\Reader\XLSX\Options::class)) {
                $opsi = new \OpenSpout\Reader\XLSX\Options();
                $opsi->SHOULD_PRESERVE_EMPTY_ROWS = true;
                $reader = new Reader($opsi);
                $simpanKosong = true;
            }
        } catch (\Throwable) {
            $reader = null;
            $simpanKosong = false;
        }

        $reader ??= new Reader();
        $reader->open($path);
        $hasil = [];

        try {
            $merge = $simpanKosong ? self::bacaMerge($path) : [];
            self::$jumlahMerge = array_sum(array_map('count', $merge));
        } catch (\Throwable) {
            $merge = [];
        }

        foreach ($reader->getSheetIterator() as $sheet) {
            $baris = [];
            $kosongBerturut = 0;

            foreach ($sheet->getRowIterator() as $row) {
                $isi = array_map(
                    fn ($c) => $c instanceof \DateTimeInterface ? $c->format('H:i') : $c,
                    $row->toArray()
                );

                // Berkas Excel sekolah sering punya ribuan baris kosong berformat di bawah: hentikan bila terlalu panjang.
                $kosongBerturut = count(array_filter($isi, fn ($v) => $v !== null && $v !== '')) === 0 ? $kosongBerturut + 1 : 0;

                if ($kosongBerturut > 100) {
                    break;
                }

                $baris[] = $isi;
            }

            try {
                $baris = self::terapkanMerge($baris, $merge[$sheet->getName()] ?? []);
            } catch (\Throwable) {
                // lanjut tanpa sel gabungan
            }

            $hasil[$sheet->getName()] = $baris;
        }

        $reader->close();

        return $hasil;
    }

    /**
     * Sel gabungan (merge) di Excel: pembaca hanya memberi nilai pada sel kiri-atas, sel lain kosong.
     * Mapel pilihan 2-3 jam pelajaran biasanya digabung vertikal, sehingga harus diisi ke seluruh baris jam.
     *
     * @return array<string, array<int, array{0:int,1:int,2:int,3:int}>> nama sheet => [[baris1, kolom1, baris2, kolom2]] (indeks 0)
     */
    public static function bacaMerge(string $path): array
    {
        $hasil = [];
        $zip = new \ZipArchive();

        if ($zip->open($path) !== true) {
            return $hasil;
        }

        try {
            $baca = function (string $nama) use ($zip) {
                $isi = $zip->getFromName($nama);

                if ($isi === false) {
                    return null;
                }

                $dom = new \DOMDocument();

                return @$dom->loadXML($isi, LIBXML_NONET) ? $dom : null;
            };

            $wb = $baca('xl/workbook.xml');
            $rel = $baca('xl/_rels/workbook.xml.rels');

            if (! $wb || ! $rel) {
                return $hasil;
            }

            $target = [];

            foreach ($rel->getElementsByTagName('Relationship') as $r) {
                $target[$r->getAttribute('Id')] = ltrim((string) $r->getAttribute('Target'), '/');
            }

            foreach ($wb->getElementsByTagName('sheet') as $sh) {
                $rid = $sh->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                $file = $target[$rid] ?? null;

                if (! $file) {
                    continue;
                }

                $file = str_starts_with($file, 'xl/') ? $file : 'xl/'.$file;
                $xml = $baca($file);

                if (! $xml) {
                    continue;
                }

                foreach ($xml->getElementsByTagName('mergeCell') as $mc) {
                    if (! preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', (string) $mc->getAttribute('ref'), $m)) {
                        continue;
                    }

                    $hasil[$sh->getAttribute('name')][] = [(int) $m[2] - 1, self::indeksKolom($m[1]), (int) $m[4] - 1, self::indeksKolom($m[3])];
                }
            }
        } finally {
            $zip->close();
        }

        return $hasil;
    }

    private static function indeksKolom(string $huruf): int
    {
        $n = 0;

        foreach (str_split($huruf) as $c) {
            $n = $n * 26 + (ord($c) - 64);
        }

        return $n - 1;
    }

    /**
     * Isi sel gabungan vertikal di area jadwal (kolom kelas, baris yang punya jam "07.00-07.45")
     * dengan nilai sel kiri-atasnya, sehingga mapel 2-3 jam terbaca di tiap jam pelajarannya.
     *
     * @param array<int, array<int, mixed>> $baris
     * @param array<int, array{0:int,1:int,2:int,3:int}> $merges
     * @return array<int, array<int, mixed>>
     */
    public static function terapkanMerge(array $baris, array $merges): array
    {
        foreach ($merges as [$r1, $c1, $r2, $c2]) {
            if (($r2 <= $r1 && $c2 <= $c1) || $c2 < 4 || ! isset($baris[$r1])) {
                continue;
            }

            $kolAwal = max($c1, 4);
            // Nilai sel gabungan = nilai sel kiri-atas. Sel lain di dalam gabungan sering menyimpan nilai tersembunyi
            // (mis. kode guru di bawah nama kelas pilihan) yang TIDAK tampil di Excel dan harus diabaikan.
            $nilai = $c1 >= 4 ? ($baris[$r1][$c1] ?? null) : ($baris[$r1][4] ?? null);
            $nilai = $nilai === '' ? null : $nilai;

            for ($r = $r1; $r <= $r2; $r++) {
                $waktu = trim((string) ($baris[$r][2] ?? ''));

                if (! isset($baris[$r]) || ! preg_match('/^\d{1,2}[.:]\d{2}\s*-\s*\d{1,2}[.:]\d{2}$/', $waktu)) {
                    continue; // hanya baris jam pelajaran (istirahat/upacara tidak disentuh)
                }

                for ($c = $kolAwal; $c <= $c2; $c++) {
                    if ($r === $r1 && $c === $c1) {
                        continue;
                    }

                    for ($k = 0; $k < $c; $k++) {
                        $baris[$r][$k] ??= null;
                    }

                    $baris[$r][$c] = $nilai;
                }

                ksort($baris[$r]);
            }
        }

        return $baris;
    }

    /**
     * @param array<int, array<int, mixed>> $baris
     * @return array{sukses: int, gagal: array<int, string>}
     */
    public function import(array $baris, array $semuaSheet = []): array
    {
        $ta = TahunAjaran::aktif();

        if (! $ta) {
            return ['sukses' => 0, 'gagal' => ['Belum ada tahun ajaran aktif.']];
        }

        $gagal = [];
        $baru = ['pembelajaran' => 0, 'mapel' => [], 'kelas' => 0, 'pilihan_mapel' => [], 'ganda' => [], 'kelas_reguler' => []];
        $catat = function (string $pesan) use (&$gagal) {
            $gagal[$pesan] = ($gagal[$pesan] ?? 0) + 1;
        };

        $kodeGuru = $this->bacaDaftarDuk($semuaSheet) ?: $this->bacaDaftarPendidik($baris);
        $guruPilihan = $this->bacaGuruPilihan($baris);
        $petaMapel = null; // dimuat saat dibutuhkan
        $infoKode = 0;
        $petaGuru = $this->petakanGuru($kodeGuru, $infoKode);
        $this->petaGuruKini = $petaGuru;
        $guruDikoreksi = [];

        $reguler = KelasReguler::where('tahun_ajaran_id', $ta->id)->get();
        $pilihan = KelasPilihan::where('tahun_ajaran_id', $ta->id)->get();
        $pembelajaran = Pembelajaran::with('mataPelajaran')
            ->where('tahun_ajaran_id', $ta->id)
            ->where('semester', $ta->semester_aktif)
            ->get();

        // 1. Kumpulkan slot: [kunci pembelajaran] => [hari => [[idxBaris, mulai, selesai], ...]]
        $slot = [];
        $kolom = [];
        $hari = null;
        $akhirBlokJam = null;
        $totalBaris = count($baris);

        for ($i = 0; $i < $totalBaris; $i++) {
            $r = $baris[$i];
            $a = strtoupper(trim((string) ($r[0] ?? '')));

            if (str_starts_with(strtoupper(trim((string) ($baris[$i][0] ?? ''))), 'DAFTAR PENDIDIK')) {
                break;
            }

            if ($a === 'HARI') {
                $kolom = $this->petakanKolom($baris[$i], $baris[$i + 1] ?? []);
                $i++;
                $hari = null;
                continue;
            }

            if ($kolom === []) {
                continue;
            }

            if ($a !== '' && ($h = $this->jadwalService->parseHari($a))) {
                $hari = $h;
            }

            if (! $hari) {
                continue;
            }

            $waktu = trim((string) ($r[2] ?? ''));

            if (! preg_match('/^(\d{1,2})[.:](\d{2})\s*-\s*(\d{1,2})[.:](\d{2})$/', $waktu, $m)) {
                $akhirBlokJam = null; // istirahat / upacara memutus blok jam
                continue;
            }

            $mulai = sprintf('%02d:%02d', $m[1], $m[2]);
            $selesai = sprintf('%02d:%02d', $m[3], $m[4]);

            foreach ($kolom as $idx => [$tingkat, $huruf]) {
                $isi = $r[$idx] ?? null;
                $isi = is_string($isi) ? trim($isi) : $isi;

                if ($isi === null || $isi === '') {
                    continue;
                }

                if (is_numeric($isi)) {
                    $kode = (int) $isi;
                    $guruId = $petaGuru[$kode] ?? null;

                    if (! $guruId) {
                        $catat("Kode guru {$kode} belum terdaftar di Data Guru (isi kolom Kode di menu Data Guru) (dipakai di kelas {$tingkat}-{$huruf}).");
                        continue;
                    }

                    $kelas = $this->cariReguler($reguler, $tingkat, $huruf);

                    if (! $kelas) {
                        // Kelas mengikuti jadwal: dibuat otomatis bila belum ada (nama mis. "XI-L").
                        $kelas = $this->buatKelasReguler($tingkat, $huruf, $ta, $reguler, $baru);
                    }

                    $cocok = $pembelajaran->where('kelas_type', 'reguler')->where('kelas_id', $kelas->id)->where('guru_id', $guruId);

                    if ($cocok->isEmpty()) {
                        // Data Pembelajaran mengikuti jadwal: dibuat otomatis dari mapel guru di "Daftar Pendidik".
                        $dibuat = $this->buatPembelajaran($kodeGuru[$kode]['mapel'] ?? '', $guruId, $kelas, $ta, $pembelajaran, $baru, $petaMapel);

                        if (! $dibuat) {
                            $namaGuru = $kodeGuru[$kode]['nama'] ?? "kode {$kode}";
                            $catat("Pembelajaran {$namaGuru} di {$kelas->nama_kelas} tidak dapat dibuat otomatis (mapel \"".($kodeGuru[$kode]['mapel'] ?? '').'" tidak dikenali atau sudah diampu guru lain).');
                            continue;
                        }

                        $cocok = collect([$dibuat]);
                    }

                    if ($cocok->count() !== 1) {
                        $namaGuru = $kodeGuru[$kode]['nama'] ?? "kode {$kode}";
                        $catat("{$namaGuru} mengajar lebih dari satu mapel di {$kelas->nama_kelas}; tidak bisa ditentukan otomatis.");
                        continue;
                    }

                    $p = $cocok->first();
                    $slot[$p->id][$hari][] = [$i, $mulai, $selesai];
                } else {
                    // Teks yang bukan kode kelas pilihan (UPACARA..., ISTIRAHAT, keterangan lain) dilewati.
                    if (! preg_match('/^[A-Za-z]{2,6}\s*\d{0,2}$/', (string) $isi)) {
                        continue;
                    }

                    $kelas = $this->cariPilihan($pilihan, $tingkat, (string) $isi);

                    if (! $kelas) {
                        $kelas = $this->buatKelasPilihan((string) $isi, $tingkat, $guruPilihan, $ta, $pilihan, $baru);
                    }

                    if (! $kelas) {
                        $catat("Kelas pilihan \"{$isi}\" tidak ditemukan dan tidak dapat dibuat otomatis (guru pengajarnya tidak ada di daftar mapel pilihan berkas).");
                        continue;
                    }

                    // Berkas adalah acuan: guru pengajar kelas pilihan dikoreksi bila di database berbeda (mis. sisa impor lama).
                    [$sing, $nomorP] = $this->pecahKodePilihan((string) $isi);
                    $kodeGuruBerkas = $guruPilihan[$tingkat.'|'.$sing.'|'.$nomorP] ?? null;
                    $guruBerkas = $kodeGuruBerkas ? ($petaGuru[(int) $kodeGuruBerkas] ?? null) : null;

                    if ($guruBerkas && (int) $kelas->guru_pengajar_id !== (int) $guruBerkas) {
                        $kelas->update(['guru_pengajar_id' => $guruBerkas]);
                        Pembelajaran::where('kelas_type', 'pilihan')->where('kelas_id', $kelas->id)->update(['guru_id' => $guruBerkas]);

                        foreach ($pembelajaran->where('kelas_type', 'pilihan')->where('kelas_id', $kelas->id) as $pm) {
                            $pm->guru_id = $guruBerkas;
                        }

                        $guruDikoreksi[$kelas->nama_kelas] = true;
                    }

                    $cocok = $pembelajaran->where('kelas_type', 'pilihan')->where('kelas_id', $kelas->id);

                    if ($cocok->isEmpty()) {
                        $dibuat = $this->buatPembelajaranPilihan((string) $isi, $kelas, $ta, $pembelajaran, $baru, $petaMapel);

                        if (! $dibuat) {
                            $catat("Pembelajaran kelas pilihan {$kelas->nama_kelas} tidak dapat dibuat otomatis (guru pengajar belum ditetapkan).");
                            continue;
                        }

                        $cocok = collect([$dibuat]);
                    }

                    if ($cocok->count() !== 1) {
                        $catat("Pembelajaran untuk kelas pilihan {$kelas->nama_kelas} ambigu di Data Pembelajaran.");
                        continue;
                    }

                    $p = $cocok->first();
                    $slot[$p->id][$hari][$i] = [$i, $mulai, $selesai]; // dedupe antar kolom
                }
            }
        }

        // 2. Gabungkan jam berurutan (baris berdekatan tanpa istirahat) lalu simpan
        $sukses = 0;
        $dipakaiId = [];
        $pembelajaranById = $pembelajaran->keyBy('id');

        foreach ($slot as $pid => $perHari) {
            foreach ($perHari as $h => $daftar) {
                $daftar = array_values(collect($daftar)->unique(fn ($s) => $s[0])->sortBy(0)->all());
                $blok = [];

                foreach ($daftar as [$idxBaris, $mulai, $selesai]) {
                    $akhir = count($blok) - 1;

                    if ($akhir >= 0 && $blok[$akhir]['selesai'] === $mulai && $blok[$akhir]['idx'] === $idxBaris - 1) {
                        $blok[$akhir]['selesai'] = $selesai;
                        $blok[$akhir]['idx'] = $idxBaris;
                    } else {
                        $blok[] = ['mulai' => $mulai, 'selesai' => $selesai, 'idx' => $idxBaris];
                    }
                }

                foreach ($blok as $b) {
                    $p = $pembelajaranById[$pid];

                    $sudah = JadwalPelajaran::where('pembelajaran_id', $pid)->where('hari', $h)
                        ->where('jam_mulai', $b['mulai'].':00')->where('jam_selesai', $b['selesai'].':00')->first();

                    if ($sudah) {
                        $dipakaiId[] = $sudah->id;
                        continue;
                    }

                    // Jadwal lama mapel ini yang beririsan (mis. 1 jam, dipertahankan karena sudah punya jurnal)
                    // disesuaikan menjadi blok baru (2-3 jam) agar jurnalnya tidak hilang.
                    $lama = JadwalPelajaran::where('pembelajaran_id', $pid)->where('hari', $h)
                        ->where('jam_mulai', '<', $b['selesai'].':00')->where('jam_selesai', '>', $b['mulai'].':00')
                        ->orderBy('jam_mulai')->get();

                    if ($lama->isNotEmpty()) {
                        $utama = $lama->first();

                        foreach ($lama->skip(1) as $sisa) {
                            if (! \App\Models\JurnalMengajar::where('jadwal_pelajaran_id', $sisa->id)->exists()) {
                                $sisa->delete();
                            }
                        }

                        $bentrokLain = $this->jadwalService->cekBentrok($p, $h, $b['mulai'], $b['selesai'], $utama->id);

                        if ($bentrokLain) {
                            $catat($bentrokLain.' ('.(config('santoso.hari')[$h] ?? 'hari '.$h).')');
                            continue;
                        }

                        $utama->update(['jam_mulai' => $b['mulai'].':00', 'jam_selesai' => $b['selesai'].':00']);
                        $dipakaiId[] = $utama->id;

                        $sukses++;
                        continue;
                    }

                    $bentrok = $this->jadwalService->cekBentrok($p, $h, $b['mulai'], $b['selesai']);

                    if ($bentrok) {
                        $catat($bentrok.' ('.(config('santoso.hari')[$h] ?? 'hari '.$h).')');
                        continue;
                    }

                    $baruJadwal = JadwalPelajaran::create([
                        'tahun_ajaran_id' => $ta->id,
                        'semester' => $ta->semester_aktif,
                        'pembelajaran_id' => $pid,
                        'hari' => $h,
                        'jam_mulai' => $b['mulai'].':00',
                        'jam_selesai' => $b['selesai'].':00',
                        'ruang' => null,
                    ]);

                    $dipakaiId[] = $baruJadwal->id;
                    $sukses++;
                }
            }
        }

        // Jadwal lama yang tidak ada di berkas ini (mis. dipertahankan karena sudah punya jurnal) dilaporkan agar bisa dibereskan.
        $basi = JadwalPelajaran::with(['pembelajaran.mataPelajaran', 'pembelajaran.guru.user', 'pembelajaran.kelas'])
            ->where('tahun_ajaran_id', $ta->id)->where('semester', $ta->semester_aktif)
            ->whereNotIn('id', array_unique($dipakaiId))->get();

        $pesan = [];

        foreach ($gagal as $teks => $jumlah) {
            $pesan[] = $jumlah > 1 ? "{$teks} ({$jumlah}x)" : $teks;
        }

        $info = [];

        if ($baru['pembelajaran'] > 0) {
            $info[] = "{$baru['pembelajaran']} data pembelajaran baru dibuat otomatis mengikuti jadwal.";
        }

        if (! empty($baru['kelas_reguler'])) {
            $info[] = 'Kelas reguler baru dibuat otomatis: '.implode(', ', array_unique($baru['kelas_reguler'])).' (wali kelas belum diisi).';
        }

        if (! empty($baru['ganda'])) {
            $info[] = 'Mapel dengan lebih dari satu guru dalam satu kelas: '.implode(', ', array_map(fn ($m, $n) => "{$m} ({$n} kelas-guru)", array_keys($baru['ganda']), $baru['ganda'])).'.';
        }

        if ($baru['kelas'] > 0) {
            $info[] = "{$baru['kelas']} kelas mapel pilihan baru dibuat otomatis.";
        }

        if ($baru['pilihan_mapel']) {
            $info[] = 'Mapel pilihan: '.implode(', ', array_unique($baru['pilihan_mapel'])).'.';
        }

        $info[] = self::$jumlahMerge > 0 ? 'Sel gabungan di Excel terbaca: '.self::$jumlahMerge.' (jam pelajaran 2-3 jam mengikuti penggabungan).' : 'Tidak ada sel gabungan yang terbaca dari berkas (mapel 2-3 jam hanya terbaca bila selnya digabung di Excel).';

        if ($guruDikoreksi) {
            $info[] = count($guruDikoreksi).' kelas mapel pilihan dikoreksi gurunya mengikuti berkas: '.implode(', ', array_keys($guruDikoreksi)).'.';
        }

        if ($basi->isNotEmpty()) {
            $contoh = $basi->take(8)->map(fn ($j) => ($j->pembelajaran?->guru?->user?->nama ?? '?').' - '.($j->pembelajaran?->kelas?->nama_kelas ?? '?').' '.(config('santoso.hari')[$j->hari] ?? '').' '.substr($j->jam_mulai, 0, 5).'-'.substr($j->jam_selesai, 0, 5))->implode('; ');
            $info[] = "{$basi->count()} jadwal lama TIDAK ada di berkas ini dan tidak diubah (kemungkinan sisa impor sebelumnya yang sudah punya jurnal). Contoh: {$contoh}. Periksa di menu Jadwal.";
        }

        if ($infoKode > 0) {
            $info[] = "Kode {$infoKode} guru disesuaikan dengan daftar guru pada berkas.";
        }

        if ($baru['mapel']) {
            $info[] = 'Mata pelajaran baru dibuat: '.implode(', ', array_unique($baru['mapel'])).'.';
        }

        return ['sukses' => $sukses, 'gagal' => $pesan, 'info' => $info];
    }

    /**
     * @return array<int, array{0: string, 1: string}> indeks kolom => [tingkat '10'|'11'|'12', huruf rombel]
     */
    private function petakanKolom(array $header, array $huruf): array
    {
        $awal = [];

        foreach ($header as $idx => $v) {
            if (preg_match('/^\s*KELAS\s+(XII|XI|X)\b/i', (string) $v, $m)) {
                $awal[$idx] = self::ROMAWI[strtoupper($m[1])];
            }
        }

        $peta = [];
        ksort($awal);
        $tingkat = null;

        foreach ($huruf as $idx => $v) {
            if (isset($awal[$idx])) {
                $tingkat = $awal[$idx];
            }

            $v = strtoupper(trim((string) $v));

            if ($tingkat === null || $v === '' || $v === 'MP' || ! preg_match('/^[A-Z]$/', $v)) {
                if ($v === '' && ! isset($awal[$idx])) {
                    // celah antar blok: tingkat berikutnya menetapkan ulang
                }
                continue;
            }

            $peta[$idx] = [$tingkat, $v];
        }

        return $peta;
    }

    /** @return array<int, array{nama: string, mapel: string}> kode => data */
    private function bacaDaftarPendidik(array $baris): array
    {
        $hasil = [];
        $mulai = null;

        foreach ($baris as $i => $r) {
            if (str_starts_with(strtoupper(trim((string) ($r[0] ?? ''))), 'DAFTAR PENDIDIK')) {
                $mulai = $i + 1;
                break;
            }
        }

        if ($mulai === null) {
            return $hasil;
        }

        for ($i = $mulai; $i < count($baris); $i++) {
            $r = $baris[$i];

            if (str_contains(strtoupper((string) ($r[0] ?? '')), 'JADWAL')) {
                break;
            }

            // Grup kolom: (nomor, nama) berurutan, mis. A/B, M/N, AB/AC
            foreach ($r as $idx => $v) {
                if (is_numeric($v) && is_string($r[$idx + 1] ?? null) && trim($r[$idx + 1]) !== '' && ! is_numeric($r[$idx + 1])) {
                    $mapel = '';

                    // Mapel = sel teks berikutnya setelah nama, sebelum nomor guru berikutnya pada baris yang sama.
                    for ($j = $idx + 2; $j < count($r); $j++) {
                        if (is_numeric($r[$j]) && $r[$j] !== '') {
                            break;
                        }

                        if (is_string($r[$j]) && trim($r[$j]) !== '') {
                            $mapel = trim($r[$j]);
                            break;
                        }
                    }

                    $hasil[(int) $v] = ['nama' => trim($r[$idx + 1]), 'mapel' => $mapel];
                }
            }
        }

        return $hasil;
    }

    /**
     * kode => guru_id. Daftar guru pada berkas diutamakan (NIP/username, lalu nama); kode di Data Guru
     * disesuaikan dengan berkas. Kode yang tidak ada di berkas memakai kode yang tersimpan di Data Guru.
     *
     * @param array<int, array{nama: string, mapel: string, nip?: ?string}> $kodeGuru
     * @return array<int, int>
     */
    private function petakanGuru(array $kodeGuru, int &$jumlahKodeDiubah): array
    {
        $semuaGuru = Guru::with('user')->get();
        $peta = [];
        $berdasarkanKode = [];

        foreach ($semuaGuru as $g) {
            if ($g->kode) {
                $berdasarkanKode[(int) $g->kode] = $g->id;
            }
        }

        $gurus = $semuaGuru->map(fn (Guru $g) => [
            'model' => $g,
            'kunci' => $this->kunciNama($g->user?->nama ?? ''),
            'nip' => trim((string) ($g->nip ?: $g->user?->username)),
        ])->filter(fn ($g) => $g['kunci'] !== '' || $g['nip'] !== '');

        $kodeBaru = []; // guru_id => kode dari berkas

        foreach ($kodeGuru as $kode => $d) {
            $cocok = null;
            $nip = trim((string) ($d['nip'] ?? ''));

            if ($nip !== '' && ctype_digit($nip)) {
                $cocok = $gurus->first(fn ($g) => $g['nip'] === $nip);
            }

            if (! $cocok) {
                $kunci = $this->kunciNama($d['nama']);
                $cocok = $gurus->firstWhere('kunci', $kunci);

                if (! $cocok) {
                    $terbaik = null;
                    $skor = 0;

                    foreach ($gurus as $g) {
                        similar_text($kunci, $g['kunci'], $pct);

                        if ($pct > $skor) {
                            $skor = $pct;
                            $terbaik = $g;
                        }
                    }

                    $cocok = $skor >= 88 ? $terbaik : null;
                }
            }

            if (! $cocok) {
                continue;
            }

            /** @var Guru $guru */
            $guru = $cocok['model'];
            $peta[$kode] = $guru->id;
            $kodeBaru[$guru->id] ??= $kode;
        }

        // Sesuaikan kolom kode di Data Guru dengan berkas (dua tahap agar tidak bentrok unik).
        $perubahan = [];

        foreach ($kodeBaru as $guruId => $kode) {
            $lama = $semuaGuru->firstWhere('id', $guruId)?->kode;

            if ((int) $lama !== (int) $kode) {
                $perubahan[$guruId] = $kode;
            }
        }

        if ($perubahan) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($perubahan) {
                Guru::whereIn('id', array_keys($perubahan))->orWhereIn('kode', array_values($perubahan))->update(['kode' => null]);

                foreach ($perubahan as $guruId => $kode) {
                    Guru::where('id', $guruId)->update(['kode' => $kode]);
                }
            });

            $jumlahKodeDiubah = count($perubahan);
        }

        // Kode yang tidak ada di berkas: pakai kode tersimpan di Data Guru.
        foreach ($berdasarkanKode as $kode => $guruId) {
            $peta[$kode] ??= $guruId;
        }

        return $peta;
    }

    /** @return array<int, array{nama: string, mapel: string, nip: ?string}> kode (DUK) => data, dari sheet "Ia" */
    private function bacaDaftarDuk(array $semuaSheet): array
    {
        foreach ($semuaSheet as $baris) {
            $mulai = null;

            foreach ($baris as $i => $r) {
                if (strtoupper(trim((string) ($r[0] ?? ''))) === 'DUK' && strtoupper(trim((string) ($r[1] ?? ''))) === 'NAMA') {
                    $mulai = $i + 1;
                    break;
                }
            }

            if ($mulai === null) {
                continue;
            }

            $hasil = [];
            $terakhir = null;

            for ($i = $mulai; $i < count($baris); $i++) {
                $r = $baris[$i];
                $kode = $r[0] ?? null;

                if (is_numeric($kode) && trim((string) ($r[1] ?? '')) !== '') {
                    $terakhir = (int) $kode;
                    $nip = preg_replace('/\D/', '', (string) ($r[4] ?? ''));
                    $hasil[$terakhir] = [
                        'nama' => trim((string) $r[1]),
                        'mapel' => trim((string) ($r[7] ?? '')),
                        'nip' => $nip !== '' ? $nip : null,
                    ];
                } elseif ($terakhir !== null && ($kode === null || $kode === '') && trim((string) ($r[7] ?? '')) !== '' && trim((string) ($r[5] ?? '')) === $hasil[$terakhir]['nama']) {
                    // baris tambahan: guru yang sama mengampu mapel kedua
                    $hasil[$terakhir]['mapel'] .= '/'.trim((string) $r[7]);
                }
            }

            if ($hasil) {
                return $hasil;
            }
        }

        return [];
    }

    /**
     * Guru pengajar tiap kelas mapel pilihan, dari tabel "JADWAL & DAFTAR GURU PENGAJAR MAPEL PILIHAN".
     * Contoh sel: "XI KIM 1", "XI BIO 1-2", "XII BIO 1, 2, dan 6", "XII MAT".
     *
     * @return array<string, int> kunci "11|INF|1" => kode guru
     */
    private function bacaGuruPilihan(array $baris): array
    {
        $hasil = [];
        $mulai = null;

        foreach ($baris as $i => $r) {
            if (str_contains(strtoupper((string) ($r[0] ?? '')), 'MAPEL PILIHAN')) {
                $mulai = $i + 1;
                break;
            }
        }

        if ($mulai === null) {
            return $hasil;
        }

        for ($i = $mulai; $i < count($baris); $i++) {
            $r = $baris[$i];

            if (! is_numeric($r[0] ?? null)) {
                continue;
            }

            foreach ($r as $idx => $v) {
                if ($idx < 2 || $idx > 16 || ! is_string($v)) {
                    continue;
                }

                if (! preg_match('/^\s*(XII|XI)\s+([A-Za-z]+)\s*(.*)$/', $v, $m)) {
                    continue;
                }

                $tingkat = self::ROMAWI[strtoupper($m[1])];

                foreach ($this->uraikanNomor($m[3]) as $no) {
                    $hasil[$tingkat.'|'.strtoupper($m[2]).'|'.$no] = (int) $r[0];
                }
            }
        }

        return $hasil;
    }

    /** "1-2" => [1,2]; "1, 2, dan 6" => [1,2,6]; "" => [""] (kelas tanpa nomor). @return array<int, string> */
    private function uraikanNomor(string $teks): array
    {
        $teks = trim($teks);

        if ($teks === '') {
            return [''];
        }

        $hasil = [];

        foreach (preg_split('/\s*(?:,|dan|&)\s*/i', $teks) as $bagian) {
            if (preg_match('/^(\d+)\s*-\s*(\d+)$/', trim($bagian), $m)) {
                foreach (range((int) $m[1], (int) $m[2]) as $n) {
                    $hasil[] = (string) $n;
                }
            } elseif (preg_match('/^\d+$/', trim($bagian))) {
                $hasil[] = trim($bagian);
            }
        }

        return $hasil;
    }

    /** "INF 1" + tingkat => [singkatan, nomor] */
    private function pecahKodePilihan(string $kode): array
    {
        if (preg_match('/^\s*([A-Za-z]+)\s*(\d*)\s*$/', $kode, $m)) {
            return [strtoupper($m[1]), $m[2]];
        }

        return [strtoupper(trim($kode)), ''];
    }

    private function buatKelasPilihan(string $kode, string $tingkat, array $guruPilihan, TahunAjaran $ta, $daftarPilihan, array &$baru): ?KelasPilihan
    {
        [$singkat, $no] = $this->pecahKodePilihan($kode);
        $kodeGuru = $guruPilihan[$tingkat.'|'.$singkat.'|'.$no] ?? null;
        $guruId = $kodeGuru ? ($this->petaGuruKini[(int) $kodeGuru] ?? Guru::where('kode', $kodeGuru)->value('id')) : null;

        if (! $guruId) {
            return null;
        }

        $jenis = \App\Models\JenisRombel::where('tipe', 'pilihan')->first() ?? \App\Models\JenisRombel::first();

        if (! $jenis) {
            return null;
        }

        $romawi = array_search($tingkat, self::ROMAWI, true);
        $nama = trim($romawi.' '.$singkat.' '.$no);

        $kelas = KelasPilihan::firstOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama_kelas' => $nama],
            ['jenis_rombel_id' => $jenis->id, 'tingkat' => $tingkat, 'guru_pengajar_id' => $guruId]
        );

        if ($kelas->wasRecentlyCreated) {
            $baru['kelas']++;
        }

        $daftarPilihan->push($kelas);

        return $kelas;
    }

    /** Pembelajaran kelas pilihan: mapel dari singkatan (nama_singkat), guru dari guru pengajar kelas. */
    private function buatPembelajaranPilihan(string $kode, KelasPilihan $kelas, TahunAjaran $ta, $pembelajaran, array &$baru, ?array &$petaMapel): ?Pembelajaran
    {
        if (! $kelas->guru_pengajar_id) {
            return null;
        }

        [$singkat] = $this->pecahKodePilihan($kode);

        $mapel = MataPelajaran::whereRaw('UPPER(nama_singkat) = ?', [$singkat])->first();

        if (! $mapel) {
            $petaMapel ??= $this->muatPetaMapel();
            $kunciSingkat = $this->kunciMapel($singkat);
            $namaKamus = self::NAMA_PILIHAN[$singkat] ?? null;
            $mapel = ($namaKamus ? ($petaMapel[$this->kunciMapel($namaKamus)] ?? null) : null)
                ?? collect($petaMapel)->first(fn ($m, $k) => strlen($kunciSingkat) >= 3 && str_starts_with($k, $kunciSingkat));

            if (! $mapel) {
                $mapel = MataPelajaran::create(['nama' => $namaKamus ?? $singkat, 'nama_singkat' => $singkat]);
                $petaMapel[$this->kunciMapel($mapel->nama)] = $mapel;
                $baru['mapel'][] = $mapel->nama;
            }
        }

        $baru['pilihan_mapel'][] = $singkat.' = '.$mapel->nama;

        $p = Pembelajaran::firstOrCreate(
            [
                'tahun_ajaran_id' => $ta->id,
                'mata_pelajaran_id' => $mapel->id,
                'kelas_type' => 'pilihan',
                'kelas_id' => $kelas->id,
                'semester' => $ta->semester_aktif,
            ],
            ['guru_id' => $kelas->guru_pengajar_id]
        );
        $p->setRelation('mataPelajaran', $mapel);

        if ($p->wasRecentlyCreated) {
            $baru['pembelajaran']++;
        }

        $pembelajaran->push($p);

        return $p;
    }

    private function muatPetaMapel(): array
    {
        return MataPelajaran::all()->mapWithKeys(fn (MataPelajaran $m) => [
            $this->kunciMapel($m->nama) => $m,
            $this->kunciMapel($m->nama_singkat) => $m,
        ])->all();
    }

    /**
     * Buat pembelajaran reguler (kelas + guru + mapel) bila belum ada.
     * Mapel diambil dari teks mapel guru; teks "A/B" mencoba A lalu B (yang belum terpakai di kelas itu).
     */
    private function buatPembelajaran(string $teksMapel, int $guruId, KelasReguler $kelas, TahunAjaran $ta, $pembelajaran, array &$baru, ?array &$petaMapel): ?Pembelajaran
    {
        $teksMapel = trim($teksMapel);

        if ($teksMapel === '' || preg_match('/^(bk|bimbingan konseling)$/i', $teksMapel)) {
            return null;
        }

        $petaMapel ??= $this->muatPetaMapel();

        $terpakai = $pembelajaran->where('kelas_type', 'reguler')->where('kelas_id', $kelas->id)->pluck('mata_pelajaran_id')->all();

        $alternatif = array_values(array_filter(array_map('trim', explode('/', $teksMapel))));
        $pertama = null;

        // Putaran 1: pilih mapel yang belum diampu siapa pun di kelas ini.
        // Putaran 2: jika semua sudah terpakai, mapel pertama dipakai lagi (satu mapel boleh diampu beberapa guru).
        foreach ([false, true] as $izinkanGanda) {
            foreach ($alternatif as $urutan => $alt) {
                $kunci = $this->kunciMapel($alt);
                $mapel = $petaMapel[$kunci] ?? collect($petaMapel)->first(fn ($m, $k) => strlen($k) >= 4 && strlen($kunci) >= 4 && (str_starts_with($k, $kunci) || str_starts_with($kunci, $k)));

                // Mapel baru hanya dibuat dari alternatif pertama; alternatif lain dipakai bila sudah ada.
                if (! $mapel && $urutan > 0) {
                    continue;
                }

                if (! $mapel) {
                    $mapel = MataPelajaran::create(['nama' => $alt, 'nama_singkat' => $this->singkat($alt)]);
                    $petaMapel[$kunci] = $mapel;
                    $baru['mapel'][] = $alt;
                }

                if (! $izinkanGanda && in_array($mapel->id, $terpakai, true)) {
                    continue;
                }

                if ($izinkanGanda && $urutan > 0) {
                    continue;
                }

                $p = Pembelajaran::firstOrCreate([
                    'tahun_ajaran_id' => $ta->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'kelas_type' => 'reguler',
                    'kelas_id' => $kelas->id,
                    'guru_id' => $guruId,
                    'semester' => $ta->semester_aktif,
                ]);
                $p->setRelation('mataPelajaran', $mapel);
                $pembelajaran->push($p);
                $baru['pembelajaran']++;

                if ($izinkanGanda) {
                    $baru['ganda'][$mapel->nama] = ($baru['ganda'][$mapel->nama] ?? 0) + 1;
                }

                return $p;
            }
        }

        return null;
    }

    private function kunciMapel(string $nama): string
    {
        $nama = strtolower(trim($nama));
        $nama = preg_replace('/\bbhs\.?\b/', 'bahasa', $nama);
        $nama = preg_replace('/\bpapb\b/', 'pabp', $nama); // salah ketik umum "PAPB"

        return preg_replace('/[^a-z0-9]/', '', $nama);
    }

    private function singkat(string $nama): string
    {
        $kata = preg_split('/[\s\/]+/', trim($nama));
        $singkat = count($kata) > 1
            ? strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), $kata)))
            : strtoupper(mb_substr($nama, 0, 4));

        return mb_substr($singkat, 0, 20);
    }

    /** Nama tanpa gelar: "Dra. Fiva Tri Wahyuni" / "Fery Irawan, S.Pd." => "fivatriwahyuni" / "feryirawan" */
    private function kunciNama(string $nama): string
    {
        $nama = preg_replace('/,.*$/', '', $nama);
        $nama = preg_replace('/\b(Dra|Drs|Dr|Prof|Ir|H|Hj)\b\.?/i', '', $nama);
        $nama = preg_replace('/\s+[A-Z]\.[A-Za-z.\s]*$/', '', $nama); // "Rizka ... . S.Pd."

        return strtolower(preg_replace('/[^A-Za-z]/', '', $nama));
    }

    private function buatKelasReguler(string $tingkat, string $huruf, TahunAjaran $ta, $daftar, array &$baru): KelasReguler
    {
        $romawi = array_search($tingkat, self::ROMAWI, true);
        $jenis = \App\Models\JenisRombel::firstOrCreate(['tipe' => 'reguler'], ['nama' => 'Reguler']);

        $kelas = KelasReguler::firstOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama_kelas' => "{$romawi}-{$huruf}"],
            ['jenis_rombel_id' => $jenis->id, 'tingkat' => $tingkat]
        );

        $daftar->push($kelas);
        $baru['kelas_reguler'][] = $kelas->nama_kelas;

        return $kelas;
    }

    private function cariReguler($daftar, string $tingkat, string $huruf): ?KelasReguler
    {
        $romawi = array_search($tingkat, self::ROMAWI, true);

        return $daftar->first(function (KelasReguler $k) use ($tingkat, $huruf, $romawi) {
            if ((string) $k->tingkat !== $tingkat) {
                return false;
            }

            $norm = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $k->nama_kelas));
            $token = strtoupper(preg_split('/[\s\-._]+/', trim($k->nama_kelas))[count(preg_split('/[\s\-._]+/', trim($k->nama_kelas))) - 1] ?? '');

            return $token === $huruf || $norm === $romawi.$huruf || $norm === $tingkat.$huruf;
        });
    }

    private function cariPilihan($daftar, string $tingkat, string $kode): ?KelasPilihan
    {
        $romawi = array_search($tingkat, self::ROMAWI, true);
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kode));

        return $daftar->first(function (KelasPilihan $k) use ($tingkat, $kode, $romawi) {
            if ((string) $k->tingkat !== $tingkat) {
                return false;
            }

            $norm = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $k->nama_kelas));

            return $norm === $kode || $norm === $romawi.$kode || $norm === $tingkat.$kode;
        });
    }
}
