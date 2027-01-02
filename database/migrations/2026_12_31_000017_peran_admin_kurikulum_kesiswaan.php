<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pembagian tugas admin:
 *  - admin            = Admin Utama (semua menu)
 *  - admin_kurikulum  = jadwal, pembelajaran, rombel, bank soal, dll.
 *  - admin_kesiswaan  = tatib, aturan poin, ekstra dan BI, dll.
 * Admin yang bukan Admin Utama otomatis menjadi Admin Kurikulum.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('admin_kurikulum', 'web');
        Role::findOrCreate('admin_kesiswaan', 'web');

        // Panggilan siswa boleh dari admin: kolom "dari" tidak lagi dibatasi tatib/bk.
        if (Schema::hasColumn('panggilan_siswa', 'dari')) {
            Schema::table('panggilan_siswa', function (Blueprint $table) {
                $table->string('dari', 20)->change();
            });
        }

        $admins = User::role('admin')->orderBy('id')->get();
        if ($admins->isEmpty()) {
            return;
        }

        // Pastikan ada tepat satu Admin Utama: yang sudah bertanda, atau admin pertama.
        $utama = $admins->firstWhere('is_admin_utama', true) ?? $admins->first();
        if (! $utama->is_admin_utama) {
            $utama->forceFill(['is_admin_utama' => true])->saveQuietly();
        }

        foreach ($admins as $u) {
            if ($u->id === $utama->id) {
                continue;
            }
            $u->removeRole('admin');
            $u->assignRole('admin_kurikulum');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (User::role('admin_kurikulum')->get() as $u) {
            $u->assignRole('admin');
            $u->removeRole('admin_kurikulum');
        }
        Role::where('name', 'admin_kesiswaan')->delete();
        Role::where('name', 'admin_kurikulum')->delete();
    }
};
