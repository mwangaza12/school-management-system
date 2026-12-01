<?php

namespace Database\Factories;

use App\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    protected $model = Guardian::class;

    public function definition(): array
    {
        $relationship = fake()->randomElement(['Father', 'Mother', 'Guardian']);
        $gender = match ($relationship) {
            'Father' => 'male',
            'Mother' => 'female',
            default => fake()->randomElement(['male', 'female']),
        };

        return [
            'first_name' => fake()->firstName($gender),
            'last_name' => fake()->lastName(),
            'phone_number' => '07' . fake()->unique()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'relationship' => $relationship,
            'address' => fake()->streetAddress() . ', ' . fake()->city(),
        ];
    }
}
