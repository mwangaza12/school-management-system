<?php

namespace App\Models;

use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stream extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'name',
        'abbreviation'
    ];

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }
}
