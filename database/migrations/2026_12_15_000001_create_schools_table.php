<?php

use App\Support\Curriculum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SaaS transformation: the platform now hosts multiple tenants ("schools").
 * Each school is provisioned for one CBE stage — Primary, Junior (JSS) or
 * Senior — matching how these institutions are separate entities in the
 * Kenyan 2-6-3-3 system. All domain data hangs off a school_id.
 */
return new class extends Migration
{
    private const TABLES = [
        'forms',
        'streams',
        'subjects',
        'students',
        'guardians',
        'teachers',
        'enrollments',
        'exams',
        'exam_results',
        'fee_structures',
        'fee_payments',
        'subject_teacher',
    ];

    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('stage', [
                Curriculum::STAGE_PRIMARY,
                Curriculum::STAGE_JUNIOR,
                Curriculum::STAGE_SENIOR,
            ]);
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed a default tenant so existing installs keep working.
        $defaultId = DB::table('schools')->insertGetId([
            'name' => 'Default School',
            'slug' => 'default-school',
            'stage' => Curriculum::STAGE_SENIOR,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unsignedBigInteger('school_id')
                    ->nullable()
                    ->after('id')
                    ->index();
            });

            // Backfill every existing row into the default tenant, then
            // enforce the constraint at the application layer via BelongsTo.
            DB::table($tableName)->whereNull('school_id')->update(['school_id' => $defaultId]);

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
                $table->unsignedBigInteger('school_id')->nullable(false)->change();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'school_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['school_id']);
                $table->dropIndex(['school_id']);
                $table->dropColumn('school_id');
            });
        }

        Schema::dropIfExists('schools');
    }
};
