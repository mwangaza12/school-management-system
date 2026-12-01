<?php

use App\Models\ExamResult;
use App\Support\KenyanGradingSystem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill KCSE grades for existing results, remove duplicate entries
     * (one student should only have a single result per exam), and enforce
     * both with database constraints.
     */
    public function up(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->string('grade', 2)->nullable()->after('marks_obtained');
        });

        ExamResult::orderBy('id')
            ->each(fn (ExamResult $result) => $result->forceFill([
                'grade' => KenyanGradingSystem::gradeFor((float) $result->marks_obtained),
            ])->saveQuietly());

        // Keep the oldest entry when duplicates exist.
        $duplicateIds = DB::select(<<<'SQL'
            SELECT er.id
            FROM exam_results er
            INNER JOIN (
                SELECT student_id, exam_id, MIN(id) AS keep_id
                FROM exam_results
                GROUP BY student_id, exam_id
                HAVING COUNT(*) > 1
            ) dup ON dup.student_id = er.student_id
                 AND dup.exam_id = er.exam_id
                 AND er.id <> dup.keep_id
        SQL);

        DB::table('exam_results')
            ->whereIn('id', collect($duplicateIds)->pluck('id')->all() ?: [0])
            ->delete();

        Schema::table('exam_results', function (Blueprint $table) {
            $table->unique(['student_id', 'exam_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_results', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'exam_id']);
            $table->dropColumn('grade');
        });
    }
};
