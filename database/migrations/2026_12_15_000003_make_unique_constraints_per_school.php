<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-tenancy: uniqueness constraints that used to be global must now be
 * per-school (two tenants may both have a "Grade 7 - Blue" stream or an
 * admission number "7/2026/001").
 */
return new class extends Migration
{
    /**
     * table => [old unique index name(s) to drop, columns making it tenant-scoped]
     */
    private const SCOPED_UNIQUES = [
        'students' => [['students_admission_number_unique'], ['school_id', 'admission_number']],
        'guardians' => [['guardians_phone_number_unique'], ['school_id', 'phone_number']],
        'teachers' => [['teachers_email_unique'], ['school_id', 'email']],
        'subjects' => [
            [['subjects_subject_name_unique', 'subjects_subject_code_unique'], ['school_id', 'subject_name']],
            [[], ['school_id', 'subject_code']],
        ],
        'streams' => [[], ['school_id', 'name']],
        'forms' => [[], ['school_id', 'level', 'stream_id']],
        'fee_structures' => [[], ['school_id', 'form_id', 'term', 'academic_year']],
    ];

    public function up(): void
    {
        foreach (self::SCOPED_UNIQUES as $tableName => $rules) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $rules) {
                foreach ($rules as [$dropNames, $columns]) {
                    foreach ($dropNames as $index) {
                        try {
                            $table->dropUnique($index);
                        } catch (\Throwable) {
                            // Index may not exist on this driver — safe to skip.
                        }
                    }
                }
            });

            Schema::table($tableName, function (Blueprint $table) use ($rules) {
                foreach ($rules as [, $columns]) {
                    $table->unique($columns);
                }
            });
        }
    }

    public function down(): void
    {
        // Reverting would re-introduce cross-tenant collisions; intentionally
        // leaves the tenant-scoped indexes in place.
    }
};
