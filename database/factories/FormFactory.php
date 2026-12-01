<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    protected $model = Form::class;

    public function definition(): array
    {
        return [
            'year' => fake()->numberBetween(1, 4),
            'stream_id' => Stream::factory(),
        ];
    }
}
