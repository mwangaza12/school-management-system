<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Form;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'form_id' => Form::factory(),
            'year' => fake()->numberBetween(2022, (int) now()->format('Y')),
        ];
    }
}
