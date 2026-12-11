<?php

use App\Support\Curriculum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CBE transition: exams are no longer limited to the legacy 8-4-4
     * "Form 1..4" enum. The class is now a free-form CBE level key
     * (pp1, pp2, grade1 .. grade12). Legacy values are backfilled to
     * their CBE equivalents.
     */
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('class_level')->nullable()->after('form');
        });

        DB::table('exams')->orderBy('id')->chunkById(100, function ($exams) {
            foreach ($exams as $exam) {
                $legacyYear = (int) preg_replace('/\D/', '', (string) $exam->form);
                $level = Curriculum::fromLegacyFormYear($legacyYear ?: null);

                DB::table('exams')
                    ->where('id', $exam->id)
                    ->update(['class_level' => $level ?? $exam->form]);
            }
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('form');
        });
    }

    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->enum('form', ['Form 1', 'Form 2', 'Form 3', 'Form 4'])->nullable()->after('exam_name');
        });

        $reverse = [
            'grade7' => 'Form 1',
            'grade8' => 'Form 2',
            'grade9' => 'Form 3',
            'grade12' => 'Form 4',
        ];

        DB::table('exams')->orderBy('id')->chunkById(100, function ($exams) use ($reverse) {
            foreach ($exams as $exam) {
                $legacy = $reverse[$exam->class_level] ?? null;

                if ($legacy !== null) {
                    DB::table('exams')->where('id', $exam->id)->update(['form' => $legacy]);
                }
            }
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('class_level');
        });
    }
};
