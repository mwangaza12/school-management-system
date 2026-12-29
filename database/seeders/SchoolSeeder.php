<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Form;
use App\Models\Guardian;
use App\Models\Stream;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Support\Curriculum;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    private const CURRENT_TERM = 'Term 1';
    private const CURRENT_YEAR = 2026;

    /**
     * Seed a realistic dataset for the active tenant school only.
     * Classes are restricted to the school's CBE stage (Primary, Junior or
     * Senior) — the core SaaS rule that keeps tenants separate.
     */
    public function run(): void
    {
        $streams = $this->seedStreams();
        $forms = $this->seedForms($streams);
        $subjects = $this->seedSubjects();
        $teachers = $this->seedTeachers($subjects);
        $students = $this->seedStudents($forms);
        $this->seedExamsAndResults($subjects, $forms, $students);
        $this->seedFees($students);
    }

    /**
     * @return array<string, Stream> keyed by stream name
     */
    private function seedStreams(): array
    {
        $streams = [];

        foreach (['Blue', 'Green', 'Red', 'Yellow'] as $name) {
            $streams[$name] = Stream::firstOrCreate(
                ['name' => $name],
                ['abbreviation' => strtoupper(substr($name, 0, 1))]
            );
        }

        return $streams;
    }

    /**
     * One class per level per stream — but ONLY levels belonging to this
     * tenant school's CBE stage. A primary school never gets JSS classes,
     * a senior school never gets Grades 1-6, etc.
     *
     * @param  array<string, Stream>  $streams
     * @return array<string, Form>    keyed by "{Class label} - {stream}"
     */
    private function seedForms(array $streams): array
    {
        $forms = [];
        $stage = TenantContext::current()?->stage ?? Curriculum::STAGE_SENIOR;

        // Levels this school is allowed to run, per its stage.
        $levels = match ($stage) {
            Curriculum::STAGE_PRIMARY => ['grade4', 'grade5', 'grade6'],
            Curriculum::STAGE_JUNIOR  => ['grade7', 'grade8', 'grade9'],
            default                   => ['grade10', 'grade11', 'grade12'],
        };

        // Senior schools also carry the legacy 8-4-4 Form 1..4 history,
        // mapped onto their CBE equivalents.
        if ($stage === Curriculum::STAGE_SENIOR) {
            foreach ([1, 2, 3, 4] as $year) {
                foreach ($streams as $streamName => $stream) {
                    $forms["Form {$year} - {$streamName}"] = Form::firstOrCreate([
                        'year' => $year,
                        'stream_id' => $stream->id,
                    ], [
                        'level' => Curriculum::fromLegacyFormYear($year),
                    ]);
                }
            }
        }

        foreach ($levels as $level) {
            foreach ($streams as $streamName => $stream) {
                $label = Curriculum::label($level);

                $forms["{$label} - {$streamName}"] = Form::firstOrCreate([
                    'level' => $level,
                    'stream_id' => $stream->id,
                ], [
                    'year' => Curriculum::legacyFormYearFor($level),
                ]);
            }
        }

        return $forms;
    }

    /**
     * Standard KCSE subject list.
     *
     * @return array<string, Subject> keyed by subject code
     */
    private function seedSubjects(): array
    {
        $subjects = [
            'MAT' => 'Mathematics',
            'ENG' => 'English Language',
            'KIS' => 'Kiswahili',
            'BIO' => 'Biology',
            'CHE' => 'Chemistry',
            'PHY' => 'Physics',
            'HGE' => 'History and Government',
            'GEO' => 'Geography',
            'CRE' => 'Christian Religious Education',
            'IRE' => 'Islamic Religious Education',
            'BST' => 'Business Studies',
            'AGR' => 'Agriculture',
            'PMT' => 'Power Mechanics Technology',
            'BSD' => 'Building Construction Studies',
        ];

        $models = [];

        foreach ($subjects as $code => $name) {
            $models[$code] = Subject::firstOrCreate(
                ['subject_code' => $code],
                ['subject_name' => $name]
            );
        }

        return $models;
    }

    /**
     * @param  array<string, Subject>  $subjects
     * @return array<int, Teacher>
     */
    private function seedTeachers(array $subjects): array
    {
        $staff = [
            ['James', 'Mwangi', 'Male', ['MAT', 'BST']],
            ['Grace', 'Wanjiru', 'Female', ['ENG', 'HGE']],
            ['Peter', 'Otieno', 'Male', ['KIS', 'IRE']],
            ['Mary', 'Achieng', 'Female', ['BIO', 'CHE']],
            ['Daniel', 'Kiprop', 'Male', ['PHY', 'PMT']],
            ['Jane', 'Njeri', 'Female', ['GEO', 'AGR']],
            ['Samuel', 'Hassan', 'Male', ['CRE', 'BST']],
            ['Alice', 'Chelangat', 'Female', ['MAT', 'PHY']],
            ['Joseph', 'Kimani', 'Male', ['ENG', 'CRE']],
            ['Faith', 'Omondi', 'Female', ['CHE', 'BIO']],
        ];

        $teachers = [];

        foreach ($staff as [$firstName, $lastName, $gender, $subjectCodes]) {
            $teacher = Teacher::firstOrCreate(
                ['email' => strtolower("{$firstName}.{$lastName}@kenyahi.ac.ke")],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $gender,
                    'date_of_birth' => fake()->dateTimeBetween('-58 years', '-30 years'),
                    'employment_date' => fake()->dateTimeBetween('-12 years', '-1 year'),
                    'phone_number' => '07' . fake()->unique()->numerify('#######'),
                    'address' => fake()->city(),
                    'status' => 'Active',
                ]
            );

            // Sync so re-seeding stays idempotent.
            $teacher->subjects()->sync(
                collect($subjectCodes)->map(fn ($code) => $subjects[$code]->id)
            );

            $teachers[] = $teacher;
        }

        return $teachers;
    }

    /**
     * @param  array<string, Form>  $forms
     * @return array<int, Student>
     */
    private function seedStudents(array $forms): array
    {
        $formNames = array_keys($forms);
        $students = [];

        foreach ($formNames as $streamNumber => $formName) {
            // ~10 students per class so the panel has data to browse.
            $batch = Student::factory()
                ->count(10)
                ->active()
                ->state(fn () => [
                    'form_id' => $forms[$formName]->id,
                    'admission_date' => self::CURRENT_YEAR . '-01-09',
                ])
                ->create();

            // Assign unique, human-readable admission numbers e.g. 1/2026/001.
            foreach ($batch as $index => $student) {
                $student->update([
                    'admission_number' => sprintf(
                        '%d/%d/%03d',
                        (int) explode('-', $formName)[0],
                        self::CURRENT_YEAR,
                        $streamNumber * 10 + $index + 1
                    ),
                ]);
            }

            foreach ($batch as $student) {
                Enrollment::firstOrCreate([
                    'student_id' => $student->id,
                    'form_id' => $student->form_id,
                    'year' => self::CURRENT_YEAR,
                ]);

                $students[] = $student;
            }
        }

        return $students;
    }

    /**
     * Create end-of-term exams for every form/subject combination that has
     * enrolled students, then record results (grades auto-computed).
     *
     * @param  array<string, Subject>  $subjects
     * @param  array<string, Form>     $forms
     * @param  array<int, Student>     $students
     */
    private function seedExamsAndResults(array $subjects, array $forms, array $students): void
    {
        $coreSubjects = ['MAT', 'ENG', 'KIS'];

        // Optional subjects keyed by CBE level (legacy Form 1..4 map onto
        // grade7/8/9/12 via the Curriculum class).
        $optionalByLevel = [
            'grade7'  => ['BIO', 'CHE', 'PHY', 'HGE', 'GEO', 'CRE'],
            'grade8'  => ['BIO', 'CHE', 'PHY', 'GEO', 'BST', 'AGR'],
            'grade9'  => ['BIO', 'PHY', 'HGE', 'CRE', 'IRE', 'PMT'],
            'grade12' => ['CHE', 'BIO', 'PHY', 'GEO', 'BST', 'AGR'],
            // Lower primary/junior levels sit for core activities only.
            'default' => ['CRE', 'PMT'],
        ];

        foreach ($forms as $formName => $form) {
            $formStudents = collect($students)->where('form_id', $form->id);

            if ($formStudents->isEmpty()) {
                continue;
            }

            $examSubjects = array_merge(
                $coreSubjects,
                array_slice($optionalByLevel[$form->level] ?? $optionalByLevel['default'], 0, 4)
            );

            foreach ($examSubjects as $code) {
                $exam = Exam::firstOrCreate(
                    [
                        'subject_id' => $subjects[$code]->id,
                        'class_level' => $form->level,
                        'term' => self::CURRENT_TERM,
                        'year' => self::CURRENT_YEAR,
                    ],
                    ['exam_name' => "{$form->label} {$subjects[$code]->subject_name} " . self::CURRENT_TERM . ' Exams']
                );

                foreach ($formStudents as $student) {
                    ExamResult::firstOrCreate(
                        ['student_id' => $student->id, 'exam_id' => $exam->id],
                        ['marks_obtained' => fake()->numberBetween(35, 98)]
                    );
                }
            }
        }
    }

    /**
     * Fee structure for the current term plus payments producing a mix of
     * fully-paid, partially-paid and defaulting accounts.
     *
     * @param  array<int, Student>  $students
     */
    private function seedFees(array $students): void
    {
        $structure = [
            'Tuition Fee' => 22000,
            'Boarding Fee' => 12000,
            'Activity Fee' => 2500,
            'Examination Fee' => 1500,
            'Development Fee' => 2000,
        ];

        foreach ($structure as $name => $amount) {
            FeeStructure::firstOrCreate(
                ['name' => $name, 'term' => self::CURRENT_TERM],
                ['amount' => $amount]
            );
        }

        $expected = array_sum($structure);

        foreach ($students as $student) {
            // Roughly: 30% clear, 50% part-pay, 20% no payment yet.
            $roll = fake()->numberBetween(1, 100);

            if ($roll > 80) {
                continue;
            }

            $paidSoFar = 0;
            $target = $roll <= 30 ? $expected : (int) round($expected * fake()->randomFloat(2, 0.25, 0.85));

            while ($paidSoFar < $target) {
                $instalment = min(
                    fake()->randomElement([5000, 7500, 10000, 12000]),
                    $target - $paidSoFar
                );
                $paidSoFar += $instalment;

                FeePayment::create([
                    'student_id' => $student->id,
                    'terms' => self::CURRENT_TERM,
                    'amount_paid' => $instalment,
                    'payment_date' => fake()->dateTimeBetween('2026-01-10', 'now'),
                    'payment_method' => fake()->randomElement(FeePayment::METHODS),
                    'reference' => fake()->bothify('MP/' . '######'),
                ]);
            }
        }
    }
}
