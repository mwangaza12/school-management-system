<?php

namespace Database\Factories;

use App\Models\FeeStructure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeStructure>
 */
class FeeStructureFactory extends Factory
{
    protected $model = FeeStructure::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Tuition Fee', 'Boarding Fee', 'Activity Fee',
                'Examination Fee', 'Transport Fee', 'Development Fee',
            ]),
            'term' => fake()->randomElement(FeeStructure::TERMS),
            'amount' => fake()->randomElement([8500, 12000, 15000, 22000, 30000, 45000]),
        ];
    }
}
