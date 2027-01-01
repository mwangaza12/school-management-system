<?php

namespace App\Filament\Pages;

use App\Models\Exam;
use App\Models\Form;
use App\Services\TermReportService;
use App\Support\TenantContext;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * End-of-term reporting: rank students 1st → last for any class/stream and
 * generate individual report cards (single or bulk) as PDFs.
 */
class TermReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'Term Reports';

    protected static ?string $title = 'End of Term Reports';

    protected static ?string $navigationGroup = 'Examinations';

    protected static ?int $navigationSort = 50;

    protected static string $view = 'filament.pages.term-reports';

    public ?array $data = [];

    /** @var array<string, mixed>|null */
    public ?array $report = null;

    public function mount(): void
    {
        $this->form->fill([
            'term' => 'Term 1',
            'year' => (int) now()->format('Y'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('term')
                    ->label('Term')
                    ->options(fn () => collect(Exam::TERMS)->mapWithKeys(fn ($t) => [$t => $t])->all())
                    ->required()
                    ->native(false),
                Select::make('year')
                    ->label('Year')
                    ->options(fn () => range((int) now()->format('Y'), (int) now()->format('Y') - 4)
                        ->mapWithKeys(fn ($y) => [$y => $y])->all())
                    ->required()
                    ->native(false),
                Select::make('form_id')
                    ->label('Class')
                    ->options(fn () => Form::query()
                        ->with('stream')
                        ->get()
                        ->mapWithKeys(fn (Form $f) => [$f->id => $f->label])
                        ->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('stream_id', null))
                    ->required(),
                Select::make('stream_id')
                    ->label('Other stream (optional)')
                    ->options(function (): array {
                        $formId = $this->form->getRawState()['form_id'] ?? null;
                        $form = $formId ? Form::find($formId) : null;

                        if (! $form) {
                            return [];
                        }

                        // Sibling classes that share the same CBE level but a different stream.
                        return Form::query()
                            ->where('level', $form->level)
                            ->whereKeyNot($form->id)
                            ->with('stream')
                            ->get()
                            ->mapWithKeys(fn (Form $f) => [$f->stream_id => $f->stream?->name ?? $f->label])
                            ->all();
                    })
                    ->placeholder('Rank this class only')
                    ->native(false),
            ])
            ->statePath('data');
    }

    /**
     * Build the ranked position table for the selected class/term.
     */
    public function generate(): void
    {
        $state = $this->form->getState();

        $form = Form::find($state['form_id']);

        if (! $form) {
            Notification::make()->danger()->title('Class not found')->send();

            return;
        }

        $this->report = app(TermReportService::class)->build(
            $form,
            $state['term'],
            (int) $state['year'],
            $state['stream_id'] ?? null,
        );

        if (empty($this->report['students'])) {
            $this->report = null;

            Notification::make()
                ->warning()
                ->title('No results recorded')
                ->body('There are no exam results for this class in the selected term.')
                ->send();
        }
    }

    /**
     * Download the whole-class position list as PDF.
     */
    public function downloadPositionList(): Response
    {
        abort_unless($this->report !== null, 404);

        $pdf = Pdf::loadView('pdf.position-list', ['report' => $this->report]);

        return $this->pdfResponse(
            $pdf->output(),
            $this->slug('position-list'),
        );
    }

    /**
     * Download every student's individual report card in one PDF document.
     */
    public function downloadAllReportCards(): Response
    {
        abort_unless($this->report !== null, 404);

        $cards = collect($this->report['students'])
            ->map(fn (array $row) => $this->cardData($row))
            ->all();

        $pdf = Pdf::loadView('pdf.report-cards-batch', [
            'report' => $this->report,
            'cards' => $cards,
        ]);

        return $this->pdfResponse(
            $pdf->output(),
            $this->slug('report-cards'),
        );
    }

    /**
     * Single student report card.
     */
    public function downloadReportCard(int $index): Response
    {
        // Rows are keyed by position order (0-based) in the report array.
        $row = array_values($this->report['students'] ?? [])[$index] ?? null;

        abort_unless($row !== null, 404);

        $pdf = Pdf::loadView('pdf.report-card', $this->cardData($row));

        return $this->pdfResponse(
            $pdf->output(),
            Str::slug("{$row['student']->admission_number}-{$this->report['term']}-{$this->report['year']}-report-card") . '.pdf',
        );
    }

    protected function cardData(array $row): array
    {
        return [
            'card' => [
                'student' => $row['student'],
                'school' => TenantContext::current(),
                'term' => $this->report['term'],
                'year' => $this->report['year'],
                'stage' => $this->report['stage'],
                'stage_label' => $this->report['stage_label'],
                'row' => $row,
                'class_size' => $this->report['class_size'],
                'class_mean' => $this->report['class_mean'],
                'subjects' => $this->report['subjects'],
            ],
        ];
    }

    protected function slug(string $suffix): string
    {
        return Str::slug(
            ($this->report['form']->label ?? 'class') . '-' . $this->report['term'] . '-' . $this->report['year'] . '-' . $suffix
        ) . '.pdf';
    }

    protected function pdfResponse(string $contents, string $filename): Response
    {
        return response($contents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('download_position_list')
                ->label('Position List (PDF)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => $this->report !== null)
                ->action('downloadPositionList'),
            Action::make('download_report_cards')
                ->label('All Report Cards (PDF)')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->visible(fn (): bool => $this->report !== null)
                ->action('downloadAllReportCards'),
        ];
    }
}
