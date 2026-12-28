<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_cetak', function (Blueprint $table) {
            $table->unsignedSmallInteger('kop_tinggi_logo')->default(62)->after('logo_kop_path');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_cetak', fn (Blueprint $table) => $table->dropColumn('kop_tinggi_logo'));
    }
};
