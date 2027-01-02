<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyamakan aturan poin dan tingkat SP dengan Buku Tata Tertib Murid SMA Negeri 1 Turen (1 Juli 2026).
 * Data lama yang sudah dipakai pada catatan siswa tidak dihapus, hanya dinonaktifkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_pelanggaran', function (Blueprint $table) {
            $table->string('kelompok', 1)->nullable()->after('kode');
            $table->unsignedSmallInteger('no_urut')->nullable()->after('kelompok');
            $table->boolean('langsung_dikembalikan')->default(false)->after('aktif');
        });

        Schema::table('tingkat_sp', function (Blueprint $table) {
            $table->unsignedInteger('batas_atas')->nullable()->after('ambang_poin');
            $table->string('pembina', 255)->nullable()->after('batas_atas');
        });

        $data = require database_path('data/aturan_tatib_2026.php');
        $now = now();

        // ---- Jenis pelanggaran ----
        $kodeBaru = [];
        foreach ($data['jenis'] as $j) {
            $kodeBaru[] = $j['kode'];
            $ada = DB::table('jenis_pelanggaran')->where('kode', $j['kode'])->first();
            $nilai = $j + ['aktif' => true, 'updated_at' => $now];
            $nilai['langsung_dikembalikan'] = (bool) $j['langsung_dikembalikan'];
            if ($ada) {
                DB::table('jenis_pelanggaran')->where('id', $ada->id)->update($nilai);
            } else {
                DB::table('jenis_pelanggaran')->insert($nilai + ['created_at' => $now]);
            }
        }

        $punyaLaporan = Schema::hasTable('laporan_pelanggaran_siswa');
        foreach (DB::table('jenis_pelanggaran')->whereNotIn('kode', $kodeBaru)->get() as $lama) {
            $dipakai = DB::table('pelanggaran_siswa')->where('jenis_pelanggaran_id', $lama->id)->exists()
                || ($punyaLaporan && DB::table('laporan_pelanggaran_siswa')->where('jenis_pelanggaran_id', $lama->id)->exists());
            if ($dipakai) {
                DB::table('jenis_pelanggaran')->where('id', $lama->id)->update(['aktif' => false]);
            } else {
                DB::table('jenis_pelanggaran')->where('id', $lama->id)->delete();
            }
        }

        // ---- Tingkat SP ----
        DB::table('tingkat_sp')->update(['ambang_poin' => DB::raw('ambang_poin + 1000000')]);
        $namaBaru = [];
        foreach ($data['sp'] as $s) {
            $namaBaru[] = $s['nama'];
            $ada = DB::table('tingkat_sp')->where('nama', $s['nama'])->first();
            if ($ada) {
                DB::table('tingkat_sp')->where('id', $ada->id)->update($s + ['updated_at' => $now]);
            } else {
                DB::table('tingkat_sp')->insert($s + ['created_at' => $now, 'updated_at' => $now]);
            }
        }

        foreach (DB::table('tingkat_sp')->whereNotIn('nama', $namaBaru)->get() as $lama) {
            if (DB::table('pembinaan_bk')->where('tingkat_sp_id', $lama->id)->exists()) {
                continue; // tetap ada (ambang sangat tinggi, tidak lagi terpicu otomatis)
            }
            DB::table('tingkat_sp')->where('id', $lama->id)->delete();
        }
    }

    public function down(): void
    {
        Schema::table('tingkat_sp', function (Blueprint $table) {
            $table->dropColumn(['batas_atas', 'pembina']);
        });
        Schema::table('jenis_pelanggaran', function (Blueprint $table) {
            $table->dropColumn(['kelompok', 'no_urut', 'langsung_dikembalikan']);
        });
    }
};
