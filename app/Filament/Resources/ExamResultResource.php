<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExamResultResource\Pages;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Form as FormModel;
use App\Models\Student;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Tables\Columns\TextColumn;

class ExamResultResource extends Resource
{
    protected static ?string $model = ExamResult::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Examinations';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(2)
                    ->schema([
                        Select::make('form_id')
                            ->label('Class (Form & Stream)')
                            ->options(fn () => FormModel::with('stream')
                                ->get()
                                ->mapWithKeys(fn ($record) => [
                                    $record->id => "Form {$record->year} - {$record->stream?->name}",
                                ])
                                ->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, callable $set) =>
                                $set('exam_results', Student::where('form_id', $state)
                                    ->orderBy('first_name')
                                    ->get()
                                    ->map(fn ($student) => [
                                        'student_id' => $student->id,
                                        'student_name' => "{$student->first_name} {$student->last_name}",
                                        'marks_obtained' => null,
                                    ])
                                    ->toArray()
                                )
                            ),

                        Select::make('exam_id')
                            ->label('Exam')
                            ->options(fn () => Exam::orderBy('exam_name')->pluck('exam_name', 'id')->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($state, $get, $set) =>
                                $set('exam_results', collect($get('exam_results'))
                                    ->map(fn ($item) => [
                                        ...$item,
                                        'exam_id' => $state,
                                        'exam_name' => Exam::find($state)?->exam_name,
                                    ])
                                    ->toArray()
                                )
                            ),
                    ]),

                Repeater::make('exam_results')
                    ->label('Exam Marks')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                Hidden::make('student_id')
                                    ->dehydrated(true),

                                TextInput::make('student_name')
                                    ->label('Student Name')
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('exam_name')
                                    ->label('Exam')
                                    ->disabled()
                                    ->dehydrated(false),

                                TextInput::make('marks_obtained')
                                    ->label('Marks (out of 100)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->required(),
                            ]),
                    ])
                    ->defaultItems(0)
                    ->columnSpanFull()
                    ->addable(false)
                    ->reorderable(false)
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['student_name'] ?? null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Student Name')
                    ->searchable(query: function ($query, string $search) {
                        $query->whereHas('student', function ($q) use ($search) {
                            $q->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),

                TextColumn::make('exam.exam_name')
                    ->label('Exam name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('marks_obtained')
                    ->label('Marks')
                    ->sortable(),

                TextColumn::make('grade')
                    ->badge()
                    ->color(fn (ExamResult $record): string => $record->gradeColor())
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('exam_id')
                    ->label('Exam')
                    ->options(fn () => Exam::orderBy('exam_name')->pluck('exam_name', 'id')->all())
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalHeading('Edit Exam Result')
                    ->modalSubmitActionLabel('Save Changes')
                    ->mutateFormDataUsing(function (array $data): array {
                        // Grade is derived from marks server-side; never trust stale input.
                        unset($data['grade']);

                        return $data;
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageExamResults::route('/'),
            'create' => Pages\CreateExamResult::route('/create'),
        ];
    }
}
