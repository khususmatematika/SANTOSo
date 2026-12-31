<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_admin_utama')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_admin_utama')->default(false)->after('must_change_password');
            });
        }

        // Pada database baru, peran belum dibuat (RoleSeeder berjalan setelah migrasi); AdminUserSeeder yang menandai admin utama.
        if (! Role::where('name', 'admin')->where('guard_name', 'web')->exists()) {
            return;
        }

        // Admin utama = admin paling awal dibuat (akun bawaan instalasi). Admin tambahan tidak otomatis.
        $utama = User::role('admin')->orderBy('id')->first();

        if ($utama) {
            $utama->forceFill(['is_admin_utama' => true])->saveQuietly();
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_admin_utama')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_admin_utama');
            });
        }
    }
};
