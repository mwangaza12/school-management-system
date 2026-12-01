<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        $gender = fake()->randomElement(['Male', 'Female']);

        return [
            'first_name' => fake()->firstName($gender === 'Male' ? 'male' : 'female'),
            'last_name' => fake()->lastName(),
            'gender' => $gender,
            'date_of_birth' => fake()->dateTimeBetween('-19 years', '-12 years'),
            'admission_number' => strtoupper(fake()->unique()->bothify('KHS/####??')),
            'form_id' => Form::factory(),
            'guardian_id' => Guardian::factory(),
            'phone_number' => fake()->boolean(70) ? '07' . fake()->unique()->numerify('#######') : null,
            'email' => fake()->boolean(40) ? fake()->unique()->safeEmail() : null,
            'address' => fake()->streetAddress() . ', ' . fake()->city(),
            'admission_date' => fake()->dateTimeBetween('-3 years', 'now'),
            'status' => fake()->randomElement(['Active', 'Active', 'Active', 'Active', 'Inactive', 'Graduated']),
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => ['status' => 'Active']);
    }
}
