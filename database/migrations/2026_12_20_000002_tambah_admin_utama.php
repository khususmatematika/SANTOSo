<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin_utama')->default(false)->after('must_change_password');
        });

        // Admin utama = admin paling awal dibuat (akun bawaan instalasi). Admin tambahan tidak otomatis.
        $utama = User::role('admin')->orderBy('id')->first();

        if ($utama) {
            $utama->forceFill(['is_admin_utama' => true])->saveQuietly();
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin_utama');
        });
    }
};
