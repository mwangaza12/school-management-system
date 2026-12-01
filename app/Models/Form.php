<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'stream_id'
    ];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    /**
     * Human readable label, e.g. "Form 1 - Blue".
     */
    public function getLabelAttribute(): string
    {
        return "Form {$this->year}" . ($this->stream ? " - {$this->stream->name}" : '');
    }
}
