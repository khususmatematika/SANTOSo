<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom virtual agar kode Bank Soal (name, is_active, nip) membaca data SANTOSO (nama, status, username).
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'name')) {
                $table->string('name')->virtualAs('`nama`')->nullable();
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->virtualAs("`status` = 'aktif'")->nullable();
            }
            if (! Schema::hasColumn('users', 'nip')) {
                $table->string('nip')->virtualAs('`username`')->nullable();
            }
        });

        Role::findOrCreate('validator_soal', 'web');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            foreach (['name', 'is_active', 'nip'] as $kolom) {
                if (Schema::hasColumn('users', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
