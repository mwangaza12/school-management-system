<?php

namespace App\Models;

use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    use BelongsToSchool, HasFactory;

    public const TERMS = ['Term 1', 'Term 2', 'Term 3'];

    protected $fillable = ['name', 'term', 'amount'];

    protected $casts = [
        'amount' => 'decimal:2',
    ];
}
