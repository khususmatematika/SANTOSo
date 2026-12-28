<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_rombel', function (Blueprint $table) {
            $table->enum('tipe', ['reguler', 'pilihan'])->default('reguler')->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_rombel', function (Blueprint $table) {
            $table->dropColumn('tipe');
        });
    }
};
