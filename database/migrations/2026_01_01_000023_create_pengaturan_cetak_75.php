<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_cetak', function (Blueprint $table) {
            $table->id();
            $table->string('logo_kop_path')->nullable();
            $table->text('teks_kop')->nullable();
            $table->string('template_desain')->default('default');
            $table->string('nama_penandatangan')->nullable();
            $table->string('jabatan_penandatangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_cetak');
    }
};
