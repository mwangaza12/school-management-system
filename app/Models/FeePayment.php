<?php

namespace App\Models;

use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeePayment extends Model
{
    use BelongsToSchool, HasFactory;

    public const TERMS = ['Term 1', 'Term 2', 'Term 3'];
    public const METHODS = ['Cash', 'Bank Transfer', 'M-Pesa', 'Cheque'];

    protected $fillable = [
        'student_id',
        'terms',
        'amount_paid',
        'payment_date',
        'payment_method',
        'reference',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
