<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        $form = fake()->randomElement(Exam::FORMS);
        $term = fake()->randomElement(Exam::TERMS);

        return [
            'subject_id' => Subject::factory(),
            'exam_name' => "{$form} {$term} Assessment",
            'form' => $form,
            'term' => $term,
            'year' => (int) now()->format('Y'),
        ];
    }
}
