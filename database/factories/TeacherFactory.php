<?php

namespace Database\Factories;

use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    protected $model = Teacher::class;

    public function definition(): array
    {
        $gender = fake()->randomElement(['Male', 'Female']);

        return [
            'first_name' => fake()->firstName($gender === 'Male' ? 'male' : 'female'),
            'last_name' => fake()->lastName(),
            'gender' => $gender,
            'date_of_birth' => fake()->dateTimeBetween('-60 years', '-25 years'),
            'employment_date' => fake()->dateTimeBetween('-15 years', '-1 year'),
            'phone_number' => '07' . fake()->unique()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->city(),
            'status' => fake()->randomElement(['Active', 'Active', 'Active', 'Resigned']),
        ];
    }
}
