<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jurnal_mengajar', function (Blueprint $table) {
            $table->foreignId('tujuan_pembelajaran_id')->nullable()->after('pembelajaran_id')
                ->constrained('tujuan_pembelajaran')->nullOnDelete();
            // Materi kini berisi deskripsi TP yang bisa panjang.
            $table->text('materi')->change();
        });
    }

    public function down(): void
    {
        Schema::table('jurnal_mengajar', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tujuan_pembelajaran_id');
        });
    }
};
