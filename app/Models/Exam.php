<?php

namespace App\Models;

use App\Support\Curriculum;
use App\Support\KenyanGradingSystem;
use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use BelongsToSchool, HasFactory;

    public const TERMS = ['Term 1', 'Term 2', 'Term 3'];

    protected $fillable = [
        'subject_id',
        'exam_name',
        'class_level',
        'term',
        'year'
    ];

    /**
     * CBE class label for the exam (e.g. "Grade 7 (Junior)").
     */
    public function getClassLabelAttribute(): string
    {
        return Curriculum::isValid($this->class_level)
            ? Curriculum::label($this->class_level)
            : (string) $this->class_level;
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    /**
     * Average marks recorded for this exam.
     */
    public function averageMarks(): ?float
    {
        $avg = $this->results()->avg('marks_obtained');

        return $avg === null ? null : round((float) $avg, 2);
    }

    /**
     * Mean KCSE grade across all results for this exam.
     */
    public function meanGrade(): string
    {
        return KenyanGradingSystem::meanGrade(
            $this->results()->pluck('grade')->filter()->all()
        );
    }
}
