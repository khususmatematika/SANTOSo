<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->id();
            $table->boolean('boleh_lihat_nilai_guru_lain')->default(false);
            $table->timestamps();
        });

        // Baris tunggal (singleton) untuk menyimpan pengaturan global
        DB::table('pengaturan_sistem')->insert([
            'boleh_lihat_nilai_guru_lain' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');
    }
};
