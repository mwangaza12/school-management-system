<?php

use App\Support\Curriculum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Users belong to a tenant school. NULL = platform super admin who
        // can switch between schools (SaaS owner).
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('school_id')
                ->nullable()
                ->after('id')
                ->index();
            $table->boolean('is_super_admin')->default(false)->after('password');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('school_id')->references('id')->on('schools')->nullOnDelete();
        });

        if (Schema::hasTable('schools')) {
            $firstSchool = DB::table('schools')->orderBy('id')->value('id');

            if ($firstSchool) {
                DB::table('users')->whereNull('school_id')->update(['school_id' => $firstSchool]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropIndex(['school_id']);
            $table->dropColumn(['school_id', 'is_super_admin']);
        });
    }
};
