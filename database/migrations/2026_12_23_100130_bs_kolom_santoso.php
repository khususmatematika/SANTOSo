<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['bs_academic_years', 'bs_subjects'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->unsignedBigInteger('santoso_id')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        foreach (['bs_academic_years', 'bs_subjects'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table): void {
                $table->dropUnique([ 'santoso_id' ]);
                $table->dropColumn('santoso_id');
            });
        }
    }
};
