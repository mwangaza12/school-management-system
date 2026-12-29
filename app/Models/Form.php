<?php

namespace App\Models;

use App\Support\Curriculum;
use Illuminate\Database\Eloquent\Builder;
use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'year',
        'level',
        'stream_id',
    ];

    /* -----------------------------------------------------------------
     |  CBE scopes (Primary / Junior / Senior school levels)
     | -----------------------------------------------------------------
     */

    public function scopePrimary(Builder $query): Builder
    {
        return $query->whereIn('level', Curriculum::levelsForStage(Curriculum::STAGE_PRIMARY));
    }

    public function scopeJunior(Builder $query): Builder
    {
        return $query->whereIn('level', Curriculum::levelsForStage(Curriculum::STAGE_JUNIOR));
    }

    public function scopeSenior(Builder $query): Builder
    {
        return $query->whereIn('level', Curriculum::levelsForStage(Curriculum::STAGE_SENIOR));
    }

    public function isPrimary(): bool
    {
        return Curriculum::stage($this->level) === Curriculum::STAGE_PRIMARY;
    }

    public function isJunior(): bool
    {
        return Curriculum::stage($this->level) === Curriculum::STAGE_JUNIOR;
    }

    public function isSenior(): bool
    {
        return Curriculum::stage($this->level) === Curriculum::STAGE_SENIOR;
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    /**
     * Human readable label, e.g. "Grade 7 - Blue" (CBE) or
     * "Form 1 - Blue" for legacy 8-4-4 classes without a CBE level yet.
     */
    public function getLabelAttribute(): string
    {
        $class = Curriculum::isValid($this->level)
            ? Curriculum::label($this->level)
            : "Form {$this->year}";

        return $class . ($this->stream ? " - {$this->stream->name}" : '');
    }

    /**
     * Curriculum stage name: Primary / Junior School / Senior School.
     */
    public function getStageAttribute(): ?string
    {
        $stage = Curriculum::stage($this->level);

        return $stage ? Curriculum::stageLabel($stage) : null;
    }
}
