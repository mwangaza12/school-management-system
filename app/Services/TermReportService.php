<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Form;
use App\Models\School;
use App\Models\Student;
use App\Support\Curriculum;
use App\Support\KenyanGradingSystem;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Collection;

/**
 * End-of-term report engine.
 *
 * Aggregates every exam result recorded for a class in a given term/year,
 * ranks students from first to last (position table) and builds the data
 * needed to render an individual report card.
 *
 * Ranking rules:
 *  - Primary/Junior (CBC): ordered by mean marks; overall band shown as a
 *    descriptive rubric level (Exceeding / Meeting / Approaching / Below).
 *  - Senior (CBE/KCSE): ordered by mean grade rank first, then mean marks
 *    as tie-breaker — matching KNEC convention.
 */
class TermReportService
{
    public const STREAM_ALL = 'all';

    /**
     * Classes that have exams in the given term/year (tenant-scoped).
     *
     * @return Collection<int, Form>
     */
    public function classesWithExams(string $term, int $year): Collection
    {
        $levels = Exam::query()
            ->where('term', $term)
            ->where('year', $year)
            ->distinct()
            ->pluck('class_level')
            ->filter(fn ($level) => Curriculum::isValid($level))
            ->unique();

        return Form::query()
            ->whereIn('level', $levels)
            ->with('stream')
            ->orderBy('level')
            ->get();
    }

    /**
     * Full term report for a class: ranked students + per-subject stats.
     *
     * @return array<string, mixed>|null
     */
    public function build(Form $form, string $term, int $year, ?string $streamFilter = null): ?array
    {
        $exams = Exam::query()
            ->with('subject')
            ->where('class_level', $form->level)
            ->where('term', $term)
            ->where('year', $year)
            ->get();

        if ($exams->isEmpty()) {
            return null;
        }

        $examIds = $exams->pluck('id');

        // Streams are a property of the class (Form), so filtering by stream
        // simply swaps in the sibling form that shares level + stream.
        if ($streamFilter !== null && $streamFilter !== self::STREAM_ALL) {
            $form = Form::query()
                ->with('stream')
                ->where('level', $form->level)
                ->where('stream_id', $streamFilter)
                ->first();

            if ($form === null) {
                return null;
            }
        }

        $students = $form->students()->where('status', 'active')->get();

        // student_id => [exam_id => marks|null]
        $marksByStudent = [];
        foreach ($students as $student) {
            $marksByStudent[$student->id] = $examIds->mapWithKeys(
                fn ($id) => [$id => null]
            )->all();
        }

        $results = ExamResult::query()
            ->whereIn('exam_id', $examIds)
            ->whereIn('student_id', $students->pluck('id'))
            ->get();

        foreach ($results as $result) {
            $marksByStudent[$result->student_id][$result->exam_id] = (float) $result->marks_obtained;
        }

        $stage = Curriculum::stage($form->level);
        $isSenior = $stage === Curriculum::STAGE_SENIOR;

        $rows = [];

        foreach ($students as $student) {
            $perExam = $marksByStudent[$student->id] ?? [];
            $recorded = collect($perExam)->filter(fn ($m) => $m !== null);

            if ($recorded->isEmpty()) {
                continue; // not yet assessed this term
            }

            $total = $recorded->sum();
            $mean = round($total / $recorded->count(), 2);

            $grades = $recorded->map(fn (float $m) => KenyanGradingSystem::gradeFor($m));

            if ($isSenior) {
                $overallGrade = KenyanGradingSystem::meanGrade($grades->all());
                $sortKey = [-KenyanGradingSystem::rank($overallGrade), $mean];
            } else {
                $overallGrade = KenyanGradingSystem::rubricBandFor($mean);
                $sortKey = [-$mean];
            }

            $detail = [];
            foreach ($exams as $exam) {
                $marks = $perExam[$exam->id] ?? null;
                $detail[] = [
                    'subject' => $exam->subject?->subject_name ?? $exam->subject?->subject_code ?? ('Subject #' . $exam->subject_id),
                    'paper' => $exam->exam_name,
                    'marks' => $marks,
                    'grade' => $marks === null ? '-' : KenyanGradingSystem::gradeFor($marks),
                ];
            }

            $rows[] = [
                'student' => $student,
                'total' => round($total, 2),
                'mean' => $mean,
                'grade' => $overallGrade,
                'subjects_assessed' => $recorded->count(),
                'sort' => $sortKey,
                'results' => $detail,
            ];
        }

        usort($rows, fn (array $a, array $b) => $a['sort'] <=> $b['sort']);

        $outOf = count($rows);
        foreach ($rows as $i => &$row) {
            $row['position'] = $i + 1;
        }
        unset($row);

        $subjects = $exams
            ->groupBy('subject_id')
            ->map(function (Collection $group) use ($results, $students) {
                $exam = $group->first();
                $examIds = $group->pluck('id');
                $studentIds = $students->pluck('id');

                $marks = $results
                    ->filter(fn ($r) => $examIds->contains($r->exam_id) && $studentIds->contains($r->student_id))
                    ->pluck('marks_obtained')
                    ->map(fn ($m) => (float) $m);

                return [
                    'name' => $exam->subject?->subject_name ?? 'Subject',
                    'code' => $exam->subject?->subject_code ?? '-',
                    'count' => $marks->count(),
                    'highest' => $marks->isEmpty() ? null : round($marks->max(), 2),
                    'lowest' => $marks->isEmpty() ? null : round($marks->min(), 2),
                    'mean' => $marks->isEmpty() ? null : round($marks->avg(), 2),
                ];
            })
            ->sortByDesc('mean')
            ->values()
            ->all();

        return [
            'form' => $form,
            'term' => $term,
            'year' => $year,
            'stage' => $stage,
            'stage_label' => $stage ? Curriculum::stageLabel($stage) : null,
            'subjects' => $subjects,
            'students' => $rows,
            'class_size' => $outOf,
            'class_mean' => $outOf > 0 ? round(array_sum(array_column($rows, 'mean')) / $outOf, 2) : null,
        ];
    }

    /**
     * Build a single student's report card within their current class.
     *
     * @return array<string, mixed>|null
     */
    public function reportCard(Student $student, string $term, int $year): ?array
    {
        $form = $student->form;

        if (! $form) {
            return null;
        }

        $report = $this->build($form->loadMissing('stream'), $term, $year);

        if ($report === null) {
            return null;
        }

        $row = collect($report['students'])->firstWhere('student.id', $student->id);

        if ($row === null) {
            return null;
        }

        return [
            'student' => $student->loadMissing(['form.stream', 'guardian']),
            'school' => School::find($student->school_id ?? TenantContext::id()),
            'term' => $term,
            'year' => $year,
            'stage' => $report['stage'],
            'stage_label' => $report['stage_label'],
            'row' => $row,
            'class_size' => $report['class_size'],
            'class_mean' => $report['class_mean'],
            'subjects' => $report['subjects'],
        ];
    }

    /**
     * Distinct (term, year) pairs that actually have exams — for filters.
     *
     * @return array<int, array{term: string, year: int}>
     */
    public function availableTerms(): array
    {
        return Exam::query()
            ->select('term', 'year')
            ->distinct()
            ->orderByDesc('year')
            ->orderBy('term')
            ->get()
            ->map(fn (Exam $e) => ['term' => $e->term, 'year' => (int) $e->year])
            ->all();
    }
}
