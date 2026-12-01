<?php

namespace App\Filament\Resources\ExamResultResource\Pages;

use App\Filament\Resources\ExamResultResource;
use App\Models\ExamResult;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateExamResult extends CreateRecord
{
    protected static string $resource = ExamResultResource::class;

    /**
     * The form is a bulk-entry screen: it creates many results at once and
     * the returned "record" itself is never persisted.
     */
    protected function canDelete(Model $record): bool
    {
        return false;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $examId = $data['exam_id'] ?? null;

        $rows = collect($data['exam_results'] ?? [])
            ->filter(fn ($entry) => filled($entry['student_id'] ?? null) && filled($entry['marks_obtained'] ?? null))
            ->map(fn ($entry) => [
                'student_id' => $entry['student_id'],
                'exam_id' => $examId,
                'marks_obtained' => $entry['marks_obtained'],
                'created_at' => now(),
                'updated_at' => now(),
            ])
            ->all();

        if (empty($rows)) {
            throw \Filament\Support\Exceptions\Halt::new();
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                // Upsert so re-submitting for the same class/exam updates marks
                // instead of creating duplicates or violating the unique index.
                ExamResult::updateOrCreate(
                    ['student_id' => $row['student_id'], 'exam_id' => $row['exam_id']],
                    ['marks_obtained' => $row['marks_obtained']],
                );
            }
        });

        return new ExamResult(['exam_id' => $examId]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
