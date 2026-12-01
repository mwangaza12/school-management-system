<?php

namespace App\Models;

use App\Support\KenyanGradingSystem;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    use HasFactory;

    public const FORMS = ['Form 1', 'Form 2', 'Form 3', 'Form 4'];
    public const TERMS = ['Term 1', 'Term 2', 'Term 3'];

    protected $fillable = [
        'subject_id',
        'exam_name',
        'form',
        'term',
        'year'
    ];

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
