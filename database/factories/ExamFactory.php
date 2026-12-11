<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Subject;
use App\Support\Curriculum;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        $level = fake()->randomElement(Curriculum::levels());
        $term = fake()->randomElement(Exam::TERMS);

        return [
            'subject_id' => Subject::factory(),
            'exam_name' => Curriculum::label($level) . " {$term} Assessment",
            'class_level' => $level,
            'term' => $term,
            'year' => (int) now()->format('Y'),
        ];
    }
}
