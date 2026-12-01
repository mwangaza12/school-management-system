<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    protected $model = Subject::class;

    public function definition(): array
    {
        return [
            'subject_name' => fake()->unique()->randomElement([
                'Mathematics', 'English', 'Kiswahili', 'Biology', 'Chemistry',
                'Physics', 'History and Government', 'Geography',
                'Christian Religious Education', 'Islamic Religious Education',
                'Business Studies', 'Agriculture', 'Computer Studies',
            ]),
            'subject_code' => fake()->unique()->bothify('??##'),
        ];
    }
}
