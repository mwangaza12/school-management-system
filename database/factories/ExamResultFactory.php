<?php

namespace Database\Factories;

use App\Models\ExamResult;
use App\Models\Exam;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamResult>
 */
class ExamResultFactory extends Factory
{
    protected $model = ExamResult::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'exam_id' => Exam::factory(),
            // Realistic bell-curve-ish distribution out of 100 marks.
            'marks_obtained' => fake()->numberBetween(35, 98),
            // 'grade' is computed automatically by the model on save.
        ];
    }
}
