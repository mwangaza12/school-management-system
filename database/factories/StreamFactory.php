<?php

namespace Database\Factories;

use App\Models\Stream;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stream>
 */
class StreamFactory extends Factory
{
    protected $model = Stream::class;

    private const NAMES = ['Blue', 'Green', 'Red', 'Yellow', 'White', 'Purple', 'Orange', 'Black'];

    public function definition(): array
    {
        $name = fake()->unique()->randomElement(self::NAMES);

        return [
            'name' => $name,
            'abbreviation' => strtoupper(substr($name, 0, 1)),
        ];
    }
}
