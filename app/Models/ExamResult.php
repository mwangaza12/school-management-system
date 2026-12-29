<?php

namespace App\Models;

use App\Support\KenyanGradingSystem;
use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResult extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'student_id',
        'exam_id',
        'marks_obtained',
        'grade',
    ];

    protected static function booted(): void
    {
        // Automated grade calculation based on the Kenyan (KNEC) grading system.
        static::saving(function (ExamResult $result) {
            $result->grade = KenyanGradingSystem::gradeFor(
                $result->marks_obtained === null ? null : (float) $result->marks_obtained
            );
        });
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Grade colour used for badges across the UI.
     */
    public function gradeColor(): string
    {
        return match (true) {
            in_array($this->grade, ['A', 'A-'], true) => 'success',
            in_array($this->grade, ['B+', 'B', 'B-'], true) => 'info',
            in_array($this->grade, ['C+', 'C', 'C-'], true) => 'warning',
            default => 'danger',
        };
    }
}
