<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bs_subjects', function (Blueprint $table): void {
            $table->string('category', 10)->default('umum')->after('name'); // umum | pilihan
        });

        Schema::table('bs_grade_levels', function (Blueprint $table): void {
            $table->string('phase_elective', 10)->nullable()->after('phase'); // fase untuk mapel pilihan
        });

        Schema::create('bs_grade_level_subject', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subject_id')->constrained('bs_subjects')->cascadeOnDelete();
            $table->foreignId('grade_level_id')->constrained('bs_grade_levels')->cascadeOnDelete();

            $table->unique(['subject_id', 'grade_level_id']);
        });

        // --- Data yang sudah ada ---------------------------------------------------------
        DB::table('bs_subjects')->where('group', 'Peminatan')->update(['category' => 'pilihan']);

        DB::table('bs_grade_levels')->where('name', 'X')->update(['phase' => 'Fase E', 'phase_elective' => 'Fase E']);
        DB::table('bs_grade_levels')->whereIn('name', ['XI', 'XII'])->update(['phase' => 'Fase F', 'phase_elective' => 'Fase F+']);

        // Mapel lama ditautkan ke tingkat: umum = X/XI/XII, pilihan = XI/XII.
        $grades = DB::table('bs_grade_levels')->get(['id', 'name']);
        $rows = [];

        foreach (DB::table('bs_subjects')->get(['id', 'category']) as $subject) {
            foreach ($grades as $grade) {
                if ($subject->category === 'pilihan' && $grade->name === 'X') {
                    continue;
                }

                $rows[] = ['subject_id' => $subject->id, 'grade_level_id' => $grade->id];
            }
        }

        if ($rows !== []) {
            DB::table('bs_grade_level_subject')->insert($rows);
        }

        Schema::table('bs_subjects', function (Blueprint $table): void {
            $table->dropColumn('group');
        });
    }

    public function down(): void
    {
        Schema::table('bs_subjects', function (Blueprint $table): void {
            $table->string('group', 50)->nullable()->after('name');
        });

        Schema::dropIfExists('bs_grade_level_subject');

        Schema::table('bs_grade_levels', function (Blueprint $table): void {
            $table->dropColumn('phase_elective');
        });

        Schema::table('bs_subjects', function (Blueprint $table): void {
            $table->dropColumn('category');
        });
    }
};
