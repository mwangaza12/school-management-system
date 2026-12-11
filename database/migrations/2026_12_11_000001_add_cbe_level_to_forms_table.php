<?php

use App\Models\Form;
use App\Support\Curriculum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CBE transition: every class now has an explicit curriculum level
     * (PP1/PP2, Grade 1-6 primary, Grade 7-9 junior, Grade 10-12 senior)
     * instead of relying solely on the legacy 8-4-4 "Form" year.
     */
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->string('level')->nullable()->after('year');
        });

        // Backfill existing 8-4-4 classes with their CBE equivalents.
        Form::query()->whereNull('level')->chunkById(100, function ($forms) {
            foreach ($forms as $form) {
                $form->forceFill([
                    'level' => Curriculum::fromLegacyFormYear($form->year),
                ])->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
