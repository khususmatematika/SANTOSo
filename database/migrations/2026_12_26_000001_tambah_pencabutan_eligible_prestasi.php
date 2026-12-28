<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestasi_siswa', function (Blueprint $t) {
            $t->boolean('eligible_dicabut')->default(false)->after('catatan_tatib');
            $t->foreignId('eligible_dicabut_oleh')->nullable()->after('eligible_dicabut')->constrained('users')->nullOnDelete();
            $t->timestamp('eligible_dicabut_at')->nullable()->after('eligible_dicabut_oleh');
            $t->string('eligible_dicabut_catatan', 300)->nullable()->after('eligible_dicabut_at');
        });
    }

    public function down(): void
    {
        Schema::table('prestasi_siswa', function (Blueprint $t) {
            $t->dropConstrainedForeignId('eligible_dicabut_oleh');
            $t->dropColumn(['eligible_dicabut', 'eligible_dicabut_at', 'eligible_dicabut_catatan']);
        });
    }
};
