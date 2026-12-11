<?php

namespace Database\Factories;

use App\Models\Form;
use App\Models\Stream;
use App\Support\Curriculum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Form>
 */
class FormFactory extends Factory
{
    protected $model = Form::class;

    public function definition(): array
    {
        $level = fake()->randomElement(Curriculum::levels());
        $legacyYear = Curriculum::legacyFormYearFor($level);

        return [
            'level' => $level,
            // Legacy 8-4-4 year kept for backwards compatibility.
            'year' => $legacyYear ?? fake()->numberBetween(1, 4),
            'stream_id' => Stream::factory(),
        ];
    }
}
