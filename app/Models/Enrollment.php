<?php

namespace App\Models;

use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'student_id',
        'form_id',
        'year',
    ];

    protected static function booted(): void
    {
        // Default the enrollment year to the current year when not provided.
        static::creating(function (Enrollment $enrollment) {
            $enrollment->year ??= (int) now()->format('Y');
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function form():BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
