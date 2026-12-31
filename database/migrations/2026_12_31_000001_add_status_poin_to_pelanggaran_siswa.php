<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Poin pelanggaran tidak langsung diterapkan: tatib yang mengonfirmasi.
 * status_poin: pembinaan (tercatat, poin tidak dihitung), menunggu (menunggu konfirmasi tatib), diterapkan (poin dihitung).
 * Data lama dianggap sudah diterapkan agar total poin tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pelanggaran_siswa', function (Blueprint $table) {
            $table->string('status_poin', 20)->default('diterapkan')->after('poin');
            $table->unsignedSmallInteger('urutan_ke')->default(1)->after('status_poin');
            $table->foreignId('dikonfirmasi_oleh')->nullable()->after('urutan_ke')->constrained('users')->nullOnDelete();
            $table->timestamp('dikonfirmasi_at')->nullable()->after('dikonfirmasi_oleh');
            $table->string('catatan_konfirmasi')->nullable()->after('dikonfirmasi_at');
            $table->index(['status_poin', 'tahun_ajaran_id'], 'pelanggaran_status_poin_index');
        });

        // Isi urutan pelanggaran yang sama per siswa per tahun ajaran untuk data lama.
        $hitung = [];
        DB::table('pelanggaran_siswa')->orderBy('tanggal')->orderBy('id')->select('id', 'siswa_id', 'jenis_pelanggaran_id', 'tahun_ajaran_id')->each(function ($r) use (&$hitung) {
            $k = $r->tahun_ajaran_id.'|'.$r->siswa_id.'|'.$r->jenis_pelanggaran_id;
            $hitung[$k] = ($hitung[$k] ?? 0) + 1;
            DB::table('pelanggaran_siswa')->where('id', $r->id)->update(['urutan_ke' => $hitung[$k]]);
        });
    }

    public function down(): void
    {
        Schema::table('pelanggaran_siswa', function (Blueprint $table) {
            $table->dropIndex('pelanggaran_status_poin_index');
            $table->dropConstrainedForeignId('dikonfirmasi_oleh');
            $table->dropColumn(['status_poin', 'urutan_ke', 'dikonfirmasi_at', 'catatan_konfirmasi']);
        });
    }
};
