<?php

namespace App\Models;

use App\Support\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'gender',
        'date_of_birth',
        'admission_number',
        'form_id',
        'guardian_id',
        'phone_number',
        'email',
        'address',
        'admission_date',
        'status'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'admission_date' => 'date',
    ];

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function feePayments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /**
     * Total fees expected for the given term, based on the fee structure.
     */
    public function expectedFeesForTerm(string $term): float
    {
        return (float) \App\Models\FeeStructure::where('term', $term)->sum('amount');
    }

    /**
     * Total amount a student has paid for the given term.
     */
    public function paidFeesForTerm(string $term): float
    {
        return (float) $this->feePayments()->where('terms', $term)->sum('amount_paid');
    }

    /**
     * Outstanding balance for a term (never negative).
     */
    public function feeBalanceForTerm(string $term): float
    {
        return max(0, $this->expectedFeesForTerm($term) - $this->paidFeesForTerm($term));
    }
}
