<?php

use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\KoordinatorMapelController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\KelasPilihanController;
use App\Http\Controllers\Admin\KelasRegulerController;
use App\Http\Controllers\Admin\MappingPembelajaranController;
use App\Http\Controllers\Admin\PembelajaranController;
use App\Http\Controllers\Guru\TujuanPembelajaranController;
use App\Http\Controllers\Guru\MateriPembelajaranController;
use App\Http\Controllers\Guru\RppController;
use App\Http\Controllers\Guru\PembinaanWaliController;
use App\Http\Controllers\Bersama\PembinaanWaliController as BersamaPembinaanWaliController;
use App\Http\Controllers\Bk\RujukanController;
use App\Http\Controllers\Guru\PrestasiWaliController;
use App\Http\Controllers\Tatib\PrestasiController as TatibPrestasiController;
use App\Http\Controllers\Guru\InputNilaiController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Bersama\StatusPenilaianController as BersamaStatusPenilaianController;
use App\Http\Controllers\Guru\StatusPenilaianController as GuruStatusPenilaianController;
use App\Http\Controllers\Admin\CetakController;
use App\Http\Controllers\Admin\PengaturanCetakController;
use App\Http\Controllers\Admin\KopSuratController;
use App\Http\Controllers\Admin\RppController as AdminRppController;
use App\Http\Controllers\Admin\AuditTrailController;
use App\Http\Controllers\Admin\NotifikasiController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\JurnalMonitoringController;
use App\Http\Controllers\Admin\AkunSiswaController;
use App\Http\Controllers\Guru\JurnalController as GuruJurnalController;
use App\Http\Controllers\Tatib\DashboardController as TatibDashboardController;
use App\Http\Controllers\Tatib\KehadiranController as TatibKehadiranController;
use App\Http\Controllers\Tatib\AturanPoinController;
use App\Http\Controllers\Tatib\PelanggaranController;
use App\Http\Controllers\Tatib\BukuTamuController;
use App\Http\Controllers\Bk\DashboardController as BkDashboardController;
use App\Http\Controllers\Piket\PiketController;
use App\Http\Controllers\Bersama\KelasSiswaController;
use App\Http\Controllers\Bersama\PanggilanController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Admin\BeralihAkunController;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    // Notifikasi HP (Web Push)
    Route::get('/push/kunci', [\App\Http\Controllers\Bersama\PushController::class, 'kunci'])->name('push.kunci');
    Route::post('/push/langganan', [\App\Http\Controllers\Bersama\PushController::class, 'simpan'])->name('push.simpan');
    Route::delete('/push/langganan', [\App\Http\Controllers\Bersama\PushController::class, 'hapus'])->name('push.hapus');
    Route::post('/push/uji', [\App\Http\Controllers\Bersama\PushController::class, 'uji'])->name('push.uji');

    // Kembali dari mode beralih akun (boleh diakses akun yang sedang disamarkan)
    Route::post('/beralih-akun/kembali', [BeralihAkunController::class, 'kembali'])->name('beralih-akun.kembali');

    Route::get('/dashboard', function () {
        $user = auth()->user();

        return match (true) {
            // Guru didahulukan: akun guru + peran lain (admin, tatib, dst.) mendarat sebagai guru.
            $user->hasRole('guru') => redirect()->route('guru.dashboard'),
            $user->hasRole('admin') => redirect()->route('admin.dashboard'),
            $user->hasRole('tatib') => redirect()->route('tatib.dashboard'),
            $user->hasRole('bk') => redirect()->route('bk.dashboard'),
            $user->hasRole('piket') => redirect()->route('piket.dashboard'),
            $user->hasRole('kepala_sekolah') => redirect()->route('bersama.status-penilaian'),
            $user->hasAnyRole(['siswa', 'orang_tua']) => redirect()->route('portal.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---- Grup Admin ----
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('nilai-lama', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'index'])->name('nilai-lama.index');
    Route::post('nilai-lama/impor', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'impor'])->name('nilai-lama.impor');
    Route::get('nilai-lama/template', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'template'])->name('nilai-lama.template');
    Route::get('nilai-lama/cari', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'cari'])->name('nilai-lama.cari');
    Route::get('nilai-lama/siswa/{siswa}', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'nilaiSiswa'])->name('nilai-lama.siswa');
    Route::put('nilai-lama/siswa/{siswa}', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'simpanNilaiSiswa'])->name('nilai-lama.siswa.simpan');
    Route::put('nilai-lama/pengaturan/{level}', [\App\Http\Controllers\Admin\NilaiLamaController::class, 'simpanPengaturan'])->name('nilai-lama.pengaturan');

    Route::get('beralih-akun', [BeralihAkunController::class, 'index'])->name('beralih-akun.index');
    Route::post('beralih-akun/{user}', [BeralihAkunController::class, 'masuk'])->name('beralih-akun.masuk');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/progres-nilai', fn () => redirect()->route('bersama.status-penilaian', ['tab' => 'guru']))->name('progres-nilai.index');
    Route::get('/dashboard/guru/{guru}', [DashboardController::class, 'guru'])->name('dashboard.guru');
    Route::get('/dashboard/guru/{guru}/pembelajaran/{pembelajaran}', [DashboardController::class, 'guruPembelajaran'])->name('dashboard.guru.pembelajaran');
    Route::get('/dashboard/export-progress', [DashboardController::class, 'exportProgress'])->name('dashboard.export-progress');

    // Tahun Ajaran (Modul 2)
    Route::resource('tahun-ajaran', TahunAjaranController::class)->except(['show']);
    Route::post('tahun-ajaran/{tahun_ajaran}/aktifkan', [TahunAjaranController::class, 'aktifkan'])
        ->name('tahun-ajaran.aktifkan');
    Route::post('tahun-ajaran/{tahun_ajaran}/ganti-semester', [TahunAjaranController::class, 'gantiSemester'])->name('tahun-ajaran.ganti-semester');

    // Kenaikan Kelas (pindah anggota kelas antar tahun ajaran + nonaktifkan akun lulusan)
    Route::get('kenaikan-kelas', [\App\Http\Controllers\Admin\KenaikanKelasController::class, 'index'])->name('kenaikan-kelas.index');
    Route::post('kenaikan-kelas', [\App\Http\Controllers\Admin\KenaikanKelasController::class, 'proses'])->name('kenaikan-kelas.proses');
    Route::post('kenaikan-kelas/nonaktifkan-lulusan', [\App\Http\Controllers\Admin\KenaikanKelasController::class, 'nonaktifkanLulusan'])->name('kenaikan-kelas.nonaktifkan-lulusan');

    // Data Pengguna (Modul 3, + NIP di Modul 4 perbaikan)
    Route::resource('pengguna', PenggunaController::class)->except(['show']);
    Route::get('pengguna-template/download', [PenggunaController::class, 'downloadTemplate'])->name('pengguna.template');
    Route::post('pengguna/import', [PenggunaController::class, 'import'])->name('pengguna.import');

    // Data Mata Pelajaran (Modul 4A)
    Route::resource('mata-pelajaran', MataPelajaranController::class)->except(['show']);
    Route::get('mata-pelajaran-template/download', [MataPelajaranController::class, 'downloadTemplate'])->name('mata-pelajaran.template');
    Route::post('mata-pelajaran/import', [MataPelajaranController::class, 'import'])->name('mata-pelajaran.import');

    // Data Guru & Koordinator Mapel (Modul 4B, + perbaikan izin terpusat per guru)
    Route::get('guru', [GuruController::class, 'index'])->name('guru.index');
    Route::patch('guru/{guru}/kode', [GuruController::class, 'updateKode'])->name('guru.kode.update');
    Route::post('guru/{guru}/koordinator-mapel', [KoordinatorMapelController::class, 'store'])->name('guru.koordinator-mapel.store');
    Route::delete('koordinator-mapel/{koordinator_mapel}', [KoordinatorMapelController::class, 'destroy'])->name('koordinator-mapel.destroy');

    Route::patch('pengaturan/toggle-izin-lihat-nilai-guru-lain', [PengaturanController::class, 'toggleIzinLihatNilaiGuruLain'])
    ->name('pengaturan.toggle-izin-lihat-nilai-guru-lain');

    // Data Siswa (Modul 4C)
    Route::resource('siswa', SiswaController::class)->except(['show']);
    Route::get('siswa-template/download', [SiswaController::class, 'downloadTemplate'])->name('siswa.template');
    Route::post('siswa/import', [SiswaController::class, 'import'])->name('siswa.import');

    // Kelas Reguler (Modul 5A)
    Route::get('kelas-reguler', [KelasRegulerController::class, 'index'])->name('kelas-reguler.index');
    Route::post('kelas-reguler', [KelasRegulerController::class, 'store'])->name('kelas-reguler.store');
    Route::put('kelas-reguler/{kelas_reguler}', [KelasRegulerController::class, 'update'])->name('kelas-reguler.update');
    Route::delete('kelas-reguler/{kelas_reguler}', [KelasRegulerController::class, 'destroy'])->name('kelas-reguler.destroy');
    Route::post('kelas-reguler/{kelas_reguler}/anggota/import', [KelasRegulerController::class, 'importAnggota'])->name('kelas-reguler.anggota.import');
    Route::delete('kelas-reguler/{kelas_reguler}/anggota', [KelasRegulerController::class, 'hapusSemuaAnggota'])->name('kelas-reguler.anggota.destroy-semua');
    Route::delete('kelas-reguler/{kelas_reguler}/anggota/{anggota_kelas}', [KelasRegulerController::class, 'hapusAnggota'])->name('kelas-reguler.anggota.destroy');
    Route::get('kelas-reguler-template/download', [KelasRegulerController::class, 'downloadTemplate'])->name('kelas-reguler.template');
    Route::post('kelas-reguler/import', [KelasRegulerController::class, 'import'])->name('kelas-reguler.import');
    

    // Kelas Pilihan (Modul 5B)
    Route::get('kelas-pilihan', [KelasPilihanController::class, 'index'])->name('kelas-pilihan.index');
    Route::post('kelas-pilihan', [KelasPilihanController::class, 'store'])->name('kelas-pilihan.store');
    Route::put('kelas-pilihan/{kelas_pilihan}', [KelasPilihanController::class, 'update'])->name('kelas-pilihan.update');
    Route::delete('kelas-pilihan/{kelas_pilihan}', [KelasPilihanController::class, 'destroy'])->name('kelas-pilihan.destroy');
    Route::post('kelas-pilihan/{kelas_pilihan}/anggota/import', [KelasPilihanController::class, 'importAnggota'])->name('kelas-pilihan.anggota.import');
    Route::delete('kelas-pilihan/{kelas_pilihan}/anggota', [KelasPilihanController::class, 'hapusSemuaAnggota'])->name('kelas-pilihan.anggota.destroy-semua');
    Route::delete('kelas-pilihan/{kelas_pilihan}/anggota/{anggota_kelas}', [KelasPilihanController::class, 'hapusAnggota'])->name('kelas-pilihan.anggota.destroy');
    Route::get('kelas-pilihan-template/download', [KelasPilihanController::class, 'downloadTemplate'])->name('kelas-pilihan.template');
    Route::post('kelas-pilihan/import', [KelasPilihanController::class, 'import'])->name('kelas-pilihan.import');

    // Data Pembelajaran (Modul 6A)
    Route::get('pembelajaran', [PembelajaranController::class, 'index'])->name('pembelajaran.index');
    Route::post('pembelajaran', [PembelajaranController::class, 'store'])->name('pembelajaran.store');
    Route::put('pembelajaran/{pembelajaran}', [PembelajaranController::class, 'update'])->name('pembelajaran.update');
    Route::delete('pembelajaran/{pembelajaran}', [PembelajaranController::class, 'destroy'])->name('pembelajaran.destroy');
    Route::get('pembelajaran-template/download', [PembelajaranController::class, 'downloadTemplate'])->name('pembelajaran.template');
    Route::post('pembelajaran/import', [PembelajaranController::class, 'import'])->name('pembelajaran.import');

    // Mapping Pembelajaran (Modul 6B)
    Route::get('mapping-pembelajaran', [MappingPembelajaranController::class, 'index'])->name('mapping-pembelajaran.index');
    Route::post('mapping-pembelajaran', [MappingPembelajaranController::class, 'store'])->name('mapping-pembelajaran.store');

    Route::get('kop-surat', [KopSuratController::class, 'edit'])->name('kop-surat.edit');
    Route::get('kop-surat/logo', [KopSuratController::class, 'logo'])->name('kop-surat.logo');
    Route::post('kop-surat', [KopSuratController::class, 'update'])->name('kop-surat.update');
    Route::get('rpp', [AdminRppController::class, 'index'])->name('rpp.index');
    Route::get('pengaturan-cetak', [PengaturanCetakController::class, 'edit'])->name('pengaturan-cetak.edit');
    Route::post('pengaturan-cetak', [PengaturanCetakController::class, 'update'])->name('pengaturan-cetak.update');

    Route::get('cetak', [CetakController::class, 'index'])->name('cetak.index');
    // Alamat lama tetap hidup, diarahkan ke menu gabungan.
    Route::get('cetak/leger', fn () => redirect()->route('admin.cetak.index'))->name('cetak.leger.index');
    Route::get('cetak/leger/{kelas_reguler}/download', [CetakController::class, 'legerDownload'])->name('cetak.leger.download');
    Route::get('cetak/leger/{kelas_reguler}/download-excel', [CetakController::class, 'legerDownloadExcel'])->name('cetak.leger.download-excel');
    Route::get('cetak/rapor', fn () => redirect()->route('admin.cetak.index'))->name('cetak.rapor.index');
    Route::get('cetak/rapor/{kelas_reguler}/download-sekelas', [CetakController::class, 'raporDownloadSekelas'])->name('cetak.rapor.download-sekelas');
    Route::get('cetak/rapor/{kelas_reguler}/{siswa}/download', [CetakController::class, 'raporDownload'])->name('cetak.rapor.download');

    Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('notifikasi/ambang-batas', [NotifikasiController::class, 'updateAmbangBatas'])->name('notifikasi.ambang-batas');
    Route::post('notifikasi/kirim', [NotifikasiController::class, 'kirim'])->name('notifikasi.kirim');

    Route::get('audit-trail', [AuditTrailController::class, 'index'])->name('audit-trail.index');

    // ---- Kurikulum: Jadwal, Monitoring Jurnal, Akun Siswa & Orang Tua ----
    Route::get('perubahan-jadwal', [\App\Http\Controllers\Admin\PerubahanJadwalController::class, 'index'])->name('perubahan-jadwal.index');
    Route::post('perubahan-jadwal/{permintaan}/setujui', [\App\Http\Controllers\Admin\PerubahanJadwalController::class, 'setujui'])->name('perubahan-jadwal.setujui');
    Route::post('perubahan-jadwal/{permintaan}/tolak', [\App\Http\Controllers\Admin\PerubahanJadwalController::class, 'tolak'])->name('perubahan-jadwal.tolak');
    Route::get('jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
    Route::post('jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
    Route::put('jadwal/{jadwal}', [JadwalController::class, 'update'])->name('jadwal.update');
    Route::delete('jadwal-semua', [JadwalController::class, 'destroyAll'])->name('jadwal.destroy-all');
    Route::delete('jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');
    Route::get('jadwal-template/download', [JadwalController::class, 'downloadTemplate'])->name('jadwal.template');
    Route::post('jadwal/import', [JadwalController::class, 'import'])->name('jadwal.import');
    Route::post('jadwal-agama/sinkron', [JadwalController::class, 'sinkronAgama'])->name('jadwal.sinkron-agama');

    Route::get('jurnal', [JurnalMonitoringController::class, 'index'])->name('jurnal.index');
    Route::get('rekap-kehadiran-guru', [\App\Http\Controllers\Admin\RekapKehadiranGuruController::class, 'index'])->name('rekap-kehadiran-guru.index');
    Route::get('rekap-kehadiran-guru/unduh', [\App\Http\Controllers\Admin\RekapKehadiranGuruController::class, 'unduh'])->name('rekap-kehadiran-guru.unduh');

    Route::get('akun-siswa', [AkunSiswaController::class, 'index'])->name('akun-siswa.index');
    Route::post('akun-siswa/proses', [AkunSiswaController::class, 'proses'])->name('akun-siswa.proses');
    Route::post('akun-siswa/generate', [AkunSiswaController::class, 'generate'])->name('akun-siswa.generate');
    Route::get('akun-siswa/kredensial', [AkunSiswaController::class, 'unduhKredensial'])->name('akun-siswa.kredensial');
    Route::delete('akun-siswa/kredensial', [AkunSiswaController::class, 'hapusKredensial'])->name('akun-siswa.kredensial.hapus');

    });

// ---- Grup Guru ----
Route::middleware(['auth', 'role:guru'])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');

    // Tujuan Pembelajaran kini dikelola di halaman Materi (satu materi dapat memiliki beberapa tujuan).
    Route::get('tujuan-pembelajaran', fn () => redirect()->route('guru.materi.index'))->name('tujuan-pembelajaran.index');
    Route::get('tujuan-pembelajaran/{mata_pelajaran}', fn ($mp) => redirect()->route('guru.materi.show', $mp))->name('tujuan-pembelajaran.show');
    Route::post('tujuan-pembelajaran/{mata_pelajaran}', [TujuanPembelajaranController::class, 'store'])->name('tujuan-pembelajaran.store');
    Route::put('tujuan-pembelajaran/{mata_pelajaran}/{tujuan_pembelajaran}', [TujuanPembelajaranController::class, 'update'])->name('tujuan-pembelajaran.update');
    Route::delete('tujuan-pembelajaran/{mata_pelajaran}/{tujuan_pembelajaran}', [TujuanPembelajaranController::class, 'destroy'])->name('tujuan-pembelajaran.destroy');

    Route::get('materi', [MateriPembelajaranController::class, 'index'])->name('materi.index');
    Route::get('materi/{mata_pelajaran}', [MateriPembelajaranController::class, 'show'])->name('materi.show');
    Route::post('materi/{mata_pelajaran}', [MateriPembelajaranController::class, 'store'])->name('materi.store');
    Route::put('materi/{mata_pelajaran}/{materi}', [MateriPembelajaranController::class, 'update'])->name('materi.update');
    Route::delete('materi/{mata_pelajaran}/{materi}', [MateriPembelajaranController::class, 'destroy'])->name('materi.destroy');
    Route::post('materi/{mata_pelajaran}/{materi}/tujuan', [MateriPembelajaranController::class, 'storeTujuan'])->name('materi.tujuan.store');
    Route::put('materi/{mata_pelajaran}/tujuan/{tujuan}', [MateriPembelajaranController::class, 'updateTujuan'])->name('materi.tujuan.update');
    Route::delete('materi/{mata_pelajaran}/tujuan/{tujuan}', [MateriPembelajaranController::class, 'destroyTujuan'])->name('materi.tujuan.destroy');
    Route::patch('materi/{mata_pelajaran}/tujuan/{tujuan}/kaitkan', [MateriPembelajaranController::class, 'kaitkanTujuan'])->name('materi.tujuan.kaitkan');

    Route::get('pembinaan-wali', [PembinaanWaliController::class, 'index'])->name('pembinaan.index');
    Route::get('pembinaan-wali/cetak', [PembinaanWaliController::class, 'cetak'])->name('pembinaan.cetak');
    Route::patch('pembinaan-wali/rujukan-bk/{rujukan}', [PembinaanWaliController::class, 'tanggapiRujukanBk'])->name('pembinaan.rujukan-bk.tanggapi');
    Route::post('pembinaan-wali', [PembinaanWaliController::class, 'store'])->name('pembinaan.store');
    Route::put('pembinaan-wali/{pembinaan}', [PembinaanWaliController::class, 'update'])->name('pembinaan.update');
    Route::delete('pembinaan-wali/{pembinaan}', [PembinaanWaliController::class, 'destroy'])->name('pembinaan.destroy');

    Route::get('prestasi-wali', [PrestasiWaliController::class, 'index'])->name('prestasi.index');
    Route::patch('prestasi-wali/{prestasi}', [PrestasiWaliController::class, 'verifikasi'])->name('prestasi.verifikasi');

    Route::get('modul-ajar', [\App\Http\Controllers\Guru\ModulAjarController::class, 'index'])->name('modul-ajar.index');
    Route::post('modul-ajar', [\App\Http\Controllers\Guru\ModulAjarController::class, 'store'])->name('modul-ajar.store');
    Route::delete('modul-ajar/{modul}', [\App\Http\Controllers\Guru\ModulAjarController::class, 'destroy'])->name('modul-ajar.destroy');

    Route::get('rpp', [RppController::class, 'index'])->name('rpp.index');
    Route::post('rpp', [RppController::class, 'store'])->name('rpp.store');
    Route::delete('rpp/{rpp}', [RppController::class, 'destroy'])->name('rpp.destroy');

    Route::get('input-nilai', [InputNilaiController::class, 'index'])->name('input-nilai.index');
    Route::get('input-nilai/{pembelajaran}', [InputNilaiController::class, 'show'])->name('input-nilai.show');
    Route::post('input-nilai/{pembelajaran}/pembobotan', [InputNilaiController::class, 'storePembobotan'])->name('input-nilai.pembobotan.store');
    Route::post('input-nilai/{pembelajaran}/nilai', [InputNilaiController::class, 'storeNilai'])->name('input-nilai.nilai.store');
    Route::get('input-nilai/{pembelajaran}/download', [InputNilaiController::class, 'downloadExcel'])->name('input-nilai.download');

    Route::get('status-penilaian', [GuruStatusPenilaianController::class, 'index'])->name('status-penilaian.index');

    Route::get('jurnal', [GuruJurnalController::class, 'index'])->name('jurnal.index');
    Route::post('jadwal/{jadwal}/perubahan', [\App\Http\Controllers\Guru\PerubahanJadwalController::class, 'store'])->name('jadwal.perubahan.store');
    Route::delete('jadwal-perubahan/{permintaan}', [\App\Http\Controllers\Guru\PerubahanJadwalController::class, 'batal'])->name('jadwal.perubahan.batal');
    Route::get('tugas-pengganti', [\App\Http\Controllers\Guru\TugasPenggantiController::class, 'index'])->name('tugas.index');
    Route::post('tugas-pengganti', [\App\Http\Controllers\Guru\TugasPenggantiController::class, 'store'])->name('tugas.store');
    Route::delete('tugas-pengganti/{tugas}', [\App\Http\Controllers\Guru\TugasPenggantiController::class, 'destroy'])->name('tugas.destroy');
    Route::get('dispensasi', [\App\Http\Controllers\Guru\DispensasiController::class, 'index'])->name('dispensasi.index');
    Route::get('dispensasi/cari-siswa', [\App\Http\Controllers\Guru\DispensasiController::class, 'cariSiswa'])->name('dispensasi.cari-siswa');
    Route::post('dispensasi', [\App\Http\Controllers\Guru\DispensasiController::class, 'store'])->name('dispensasi.store');
    Route::delete('dispensasi/{dispensasi}', [\App\Http\Controllers\Guru\DispensasiController::class, 'destroy'])->name('dispensasi.destroy');
    Route::get('jurnal-cetak', [GuruJurnalController::class, 'cetak'])->name('jurnal.cetak');
    Route::get('jurnal/{jadwal}/isi', [GuruJurnalController::class, 'form'])->name('jurnal.form');
    Route::post('jurnal/{jadwal}', [GuruJurnalController::class, 'store'])->name('jurnal.store');
    Route::post('pengingat/baca', [GuruJurnalController::class, 'bacaPengingat'])->name('pengingat.baca');
});

// ---- Grup Bersama (BK & Kepala Sekolah) ----
Route::middleware(['auth', 'role:admin|bk|kepala_sekolah'])->prefix('bersama')->name('bersama.')->group(function () {
    Route::get('/pembinaan-wali', [BersamaPembinaanWaliController::class, 'index'])->name('pembinaan-wali');
    Route::get('/status-penilaian', [BersamaStatusPenilaianController::class, 'index'])->name('status-penilaian');
    Route::get('/status-penilaian/{pembelajaran}', [BersamaStatusPenilaianController::class, 'detail'])->name('status-penilaian.detail');
});

// ---- Grup Kesiswaan (Petugas Tatib) ----
Route::middleware(['auth', 'role:tatib'])->prefix('tatib')->name('tatib.')->group(function () {
    Route::get('/dashboard', [TatibDashboardController::class, 'index'])->name('dashboard');

    Route::get('kehadiran', [TatibKehadiranController::class, 'index'])->name('kehadiran.index');
    Route::patch('kehadiran/massal', [TatibKehadiranController::class, 'massal'])->name('kehadiran.massal');
    Route::patch('kehadiran/{presensi}', [TatibKehadiranController::class, 'update'])->name('kehadiran.update');

    Route::get('aturan-poin', [AturanPoinController::class, 'index'])->name('aturan-poin.index');
    Route::post('aturan-poin/jenis', [AturanPoinController::class, 'storeJenis'])->name('aturan-poin.jenis.store');
    Route::put('aturan-poin/jenis/{jenis}', [AturanPoinController::class, 'updateJenis'])->name('aturan-poin.jenis.update');
    Route::delete('aturan-poin/jenis/{jenis}', [AturanPoinController::class, 'destroyJenis'])->name('aturan-poin.jenis.destroy');
    Route::post('aturan-poin/sp', [AturanPoinController::class, 'storeSp'])->name('aturan-poin.sp.store');
    Route::put('aturan-poin/sp/{sp}', [AturanPoinController::class, 'updateSp'])->name('aturan-poin.sp.update');
    Route::delete('aturan-poin/sp/{sp}', [AturanPoinController::class, 'destroySp'])->name('aturan-poin.sp.destroy');

    Route::get('prestasi', [TatibPrestasiController::class, 'index'])->name('prestasi.index');
    Route::patch('prestasi/{prestasi}', [TatibPrestasiController::class, 'putuskan'])->name('prestasi.putuskan');
    Route::patch('prestasi/{prestasi}/batalkan', [TatibPrestasiController::class, 'batalkan'])->name('prestasi.batalkan');
    Route::put('prestasi-aturan', [TatibPrestasiController::class, 'simpanAturan'])->name('prestasi.aturan');

    Route::get('pelanggaran', [PelanggaranController::class, 'index'])->name('pelanggaran.index');
    Route::get('pelanggaran/riwayat-siswa', [PelanggaranController::class, 'riwayatSiswa'])->name('pelanggaran.riwayat-siswa');
    Route::post('pelanggaran', [PelanggaranController::class, 'store'])->name('pelanggaran.store');
    Route::patch('pelanggaran/{pelanggaran}/konfirmasi', [PelanggaranController::class, 'konfirmasi'])->name('pelanggaran.konfirmasi');
    Route::delete('pelanggaran/{pelanggaran}', [PelanggaranController::class, 'destroy'])->name('pelanggaran.destroy');
});

// ---- Buku tamu perizinan (tatib, piket, admin) ----
Route::middleware(['auth', 'role:tatib|piket|admin'])->prefix('buku-tamu')->name('buku-tamu.')->group(function () {
    Route::get('/', [BukuTamuController::class, 'index'])->name('index');
    Route::get('siswa', [BukuTamuController::class, 'cariSiswa'])->name('siswa');
    Route::post('/', [BukuTamuController::class, 'store'])->name('store');
    Route::delete('{izin}', [BukuTamuController::class, 'destroy'])->name('destroy');
});

// ---- Grup Piket KBM (admin/kurikulum juga dapat mengakses) ----
Route::middleware(['auth', 'role:piket|admin'])->prefix('piket')->name('piket.')->group(function () {
    Route::get('/', [PiketController::class, 'index'])->name('dashboard');
    Route::put('kehadiran-guru', [PiketController::class, 'simpanKehadiran'])->name('kehadiran-guru.simpan');
    Route::post('ingatkan', [PiketController::class, 'ingatkan'])->name('ingatkan');
    Route::post('ingatkan-semua', [PiketController::class, 'ingatkanSemua'])->name('ingatkan-semua');
});

// ---- Grup BK ----
Route::middleware(['auth', 'role:bk'])->prefix('bk')->name('bk.')->group(function () {
    Route::get('/dashboard', [BkDashboardController::class, 'index'])->name('dashboard');
    Route::get('rujukan', [RujukanController::class, 'index'])->name('rujukan.index');
    Route::patch('rujukan/{penanganan}/terima', [RujukanController::class, 'terima'])->name('rujukan.terima');
    Route::post('rujukan/{penanganan}/sesi', [RujukanController::class, 'sesi'])->name('rujukan.sesi');
    Route::patch('rujukan/{penanganan}/selesai', [RujukanController::class, 'selesai'])->name('rujukan.selesai');
    Route::patch('rujukan/{penanganan}/buka', [RujukanController::class, 'bukaKembali'])->name('rujukan.buka');
    Route::post('rujukan-wali', [RujukanController::class, 'keWali'])->name('rujukan-wali.store');
    Route::delete('rujukan-wali/{rujukan}', [RujukanController::class, 'hapusKeWali'])->name('rujukan-wali.destroy');
    Route::post('pembinaan', [BkDashboardController::class, 'storePembinaan'])->name('pembinaan.store');
    Route::put('pembinaan/{pembinaan}', [BkDashboardController::class, 'updatePembinaan'])->name('pembinaan.update');
});

// ---- Panggilan Siswa (tatib & BK memanggil; guru/admin/kepsek hanya melihat) ----
Route::middleware(['auth', 'role:tatib|bk|guru|admin|kepala_sekolah'])->group(function () {
    Route::get('panggilan', [PanggilanController::class, 'index'])->name('panggilan.index');
});
Route::middleware(['auth', 'role:tatib|bk'])->group(function () {
    Route::post('panggilan', [PanggilanController::class, 'store'])->name('panggilan.store');
    Route::patch('panggilan/{panggilan}', [PanggilanController::class, 'update'])->name('panggilan.update');
    Route::get('kelas-reguler/{kelas_reguler}/siswa', [KelasSiswaController::class, 'show'])->name('kelas-reguler.siswa');
});

// ---- Portal Siswa & Orang Tua (read-only) ----
Route::middleware(['auth', 'role:siswa|orang_tua'])->prefix('portal')->name('portal.')->group(function () {
    // Siswa wajib melengkapi nomor WhatsApp pada login pertama
    Route::middleware('role:siswa')->group(function () {
        Route::get('lengkapi-data', [PortalController::class, 'lengkapiForm'])->name('lengkapi-data');
        Route::post('lengkapi-data', [PortalController::class, 'lengkapiSimpan'])->name('lengkapi-data.simpan');
    });

    Route::middleware(\App\Http\Middleware\PastikanWhatsappSiswa::class)->group(function () {
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::get('kehadiran', [PortalController::class, 'kehadiran'])->name('kehadiran');
        Route::get('pelanggaran', [PortalController::class, 'pelanggaran'])->name('pelanggaran');
        Route::get('nilai', [PortalController::class, 'nilai'])->name('nilai');
        Route::get('tugas', [PortalController::class, 'tugas'])->name('tugas');
        Route::get('modul-ajar', [PortalController::class, 'modulAjar'])->name('modul-ajar');
        Route::get('prestasi', [PortalController::class, 'prestasi'])->name('prestasi');
        Route::post('prestasi', [PortalController::class, 'prestasiSimpan'])->name('prestasi.simpan');
        Route::delete('prestasi/{prestasi}', [PortalController::class, 'prestasiHapus'])->name('prestasi.hapus');
    });
});

// ---- Rekap kehadiran & pelanggaran per kelas (tatib, admin, BK, kepala sekolah; guru = wali kelas) ----
Route::middleware(['auth', 'role:tatib|admin|bk|kepala_sekolah|guru'])->prefix('rekap')->name('rekap.')->group(function () {
    Route::get('kelas', [\App\Http\Controllers\Bersama\RekapKelasController::class, 'kelas'])->name('kelas');
    Route::get('kelas/unduh', [\App\Http\Controllers\Bersama\RekapKelasController::class, 'unduhKelas'])->name('kelas.unduh');
    Route::get('siswa/{siswa}/unduh', [\App\Http\Controllers\Bersama\RekapKelasController::class, 'unduhSiswa'])->name('siswa.unduh');
    Route::get('siswa/{siswa}', [\App\Http\Controllers\Bersama\RekapKelasController::class, 'siswa'])->name('siswa');
});

require __DIR__.'/auth.php';

// Nilai semester lalu dan potensi eligible (guru, wali kelas, BK, admin, kepala sekolah)
Route::middleware(['auth', 'role:guru|bk|admin|kepala_sekolah'])->group(function () {
    Route::get('nilai-semester-lalu', [\App\Http\Controllers\Bersama\NilaiLamaController::class, 'index'])->name('nilai-lama.index');
    Route::get('nilai-semester-lalu/unduh', [\App\Http\Controllers\Bersama\NilaiLamaController::class, 'unduh'])->name('nilai-lama.unduh');
    Route::get('potensi-eligible', [\App\Http\Controllers\Bersama\EligibleController::class, 'index'])->name('eligible.index');
    Route::get('potensi-eligible/unduh', [\App\Http\Controllers\Bersama\EligibleController::class, 'unduh'])->name('eligible.unduh');
    Route::post('potensi-eligible/{siswa}/ikut', [\App\Http\Controllers\Bersama\EligibleController::class, 'ikut'])->name('eligible.ikut');
});

Route::middleware(['auth', 'role:guru|admin|kepala_sekolah'])->group(function () {
    Route::get('mapel-gabungan', [\App\Http\Controllers\Guru\GabunganController::class, 'index'])->name('gabungan.index');
    Route::get('mapel-gabungan/unduh', [\App\Http\Controllers\Guru\GabunganController::class, 'unduh'])->name('gabungan.unduh');
});

// Eligible + prestasi (pengaturan bobot oleh BK) dan profil siswa
Route::middleware(['auth', 'role:bk|admin'])->group(function () {
    Route::get('eligible-prestasi', [\App\Http\Controllers\Bk\EligiblePrestasiController::class, 'index'])->name('eligible-prestasi.index');
    Route::put('eligible-prestasi', [\App\Http\Controllers\Bk\EligiblePrestasiController::class, 'simpan'])->name('eligible-prestasi.simpan');
    Route::post('eligible-prestasi/{prestasi}/cabut', [\App\Http\Controllers\Bk\EligiblePrestasiController::class, 'cabut'])->name('eligible-prestasi.cabut');
    Route::post('eligible-prestasi/{prestasi}/pulihkan', [\App\Http\Controllers\Bk\EligiblePrestasiController::class, 'pulihkan'])->name('eligible-prestasi.pulihkan');
    Route::get('eligible-prestasi/unduh', [\App\Http\Controllers\Bk\EligiblePrestasiController::class, 'unduh'])->name('eligible-prestasi.unduh');
});

Route::middleware(['auth', 'role:guru|bk|admin|kepala_sekolah'])->group(function () {
    Route::get('profil-siswa', [\App\Http\Controllers\Bersama\ProfilSiswaController::class, 'index'])->name('profil-siswa.index');
    Route::get('profil-siswa/cari', [\App\Http\Controllers\Bersama\ProfilSiswaController::class, 'cari'])->name('profil-siswa.cari');
});

// Modul Bank Soal (dulu BESTIE)
require __DIR__.'/bank_soal.php';
