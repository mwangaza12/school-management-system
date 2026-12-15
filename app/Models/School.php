<?php

namespace App\Models;

use App\Support\Curriculum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A tenant in the SaaS platform. Each school serves exactly one CBE stage:
 * Primary, Junior (JSS) or Senior — mirroring how these are separate
 * institutions under Kenya's 2-6-3-3 system.
 */
class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'stage',
        'email',
        'phone',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $school) {
            if (blank($school->slug)) {
                $school->slug = Str::slug($school->name);
            }
        });
    }

    /* -----------------------------------------------------------------
     |  Relationships (per-tenant domain data)
     | -----------------------------------------------------------------
     */

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    public function streams(): HasMany
    {
        return $this->hasMany(Stream::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function feePayments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    /* -----------------------------------------------------------------
     |  Stage helpers
     | -----------------------------------------------------------------
     */

    public function isPrimary(): bool
    {
        return $this->stage === Curriculum::STAGE_PRIMARY;
    }

    public function isJunior(): bool
    {
        return $this->stage === Curriculum::STAGE_JUNIOR;
    }

    public function isSenior(): bool
    {
        return $this->stage === Curriculum::STAGE_SENIOR;
    }

    public function getStageLabelAttribute(): string
    {
        return Curriculum::stageLabel($this->stage);
    }

    /**
     * Class levels this school is allowed to run.
     *
     * @return array<int, string>
     */
    public function allowedLevels(): array
    {
        return Curriculum::levelsForStage($this->stage);
    }

    public function getBadgeColorAttribute(): string
    {
        return match ($this->stage) {
            Curriculum::STAGE_PRIMARY => 'success',
            Curriculum::STAGE_JUNIOR => 'warning',
            Curriculum::STAGE_SENIOR => 'danger',
            default => 'gray',
        };
    }
}
