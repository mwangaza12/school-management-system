<?php

namespace App\Filament\Resources\SchoolResource\Pages;

use App\Filament\Resources\SchoolResource;
use App\Services\TermReportService;
use App\Support\TenantContext;
use Filament\Notifications\Notification;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Platform (super-admin) page: export the end-of-term position list and all
 * report cards for any tenant school without switching into it.
 */
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Page;

class SchoolReports extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationLabel = 'School Reports';

    protected static ?string $title = 'Cross-School Term Reports';

    protected static ?string $navigationGroup = 'Platform';

    protected static ?int $navigationSort = 20;

    protected static string $view = 'filament.pages.school-reports';

    public ?array $data = [];

    public ?array $report = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->is_super_admin ?? false, 403);

        $this->form->fill([
            'term' => 'Term 1',
            'year' => (int) now()->format('Y'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Select::make('school_id')
                ->label('School (tenant)')
                ->options(fn () => \App\Models\School::query()
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn ($s) => [$s->id => "{$s->name} — " . \App\Support\Curriculum::stageLabel($s->stage)])
                    ->all())
                ->required()
                ->searchable()
                ->native(false),
            Select::make('term')
                ->options(fn () => collect(\App\Models\Exam::TERMS)->mapWithKeys(fn ($t) => [$t => $t])->all())
                ->required()
                ->native(false),
            Select::make('year')
                ->options(fn () => range((int) now()->format('Y'), (int) now()->format('Y') - 4)
                    ->mapWithKeys(fn ($y) => [$y => $y])->all())
                ->required()
                ->native(false),
            Select::make('form_id')
                ->label('Class')
                ->options(function (): array {
                    $schoolId = $this->form->getRawState()['school_id'] ?? null;

                    if (! $schoolId) {
                        return [];
                    }

                    return \App\Models\Form::withoutTenant()
                        ->where('school_id', $schoolId)
                        ->with('stream')
                        ->get()
                        ->mapWithKeys(fn ($f) => [$f->id => $f->label])
                        ->all();
                })
                ->searchable()
                ->required(),
        ])->statePath('data');
    }

    public function updated(string $property): void
    {
        // Reset the class when the school changes so options refresh.
        if ($property === 'data.school_id') {
            $this->data['form_id'] = null;
            $this->report = null;
        }
    }

    public function generate(): void
    {
        abort_unless(auth()->user()?->is_super_admin ?? false, 403);

        $state = $this->form->getState();

        $school = \App\Models\School::find($state['school_id']);
        $form = \App\Models\Form::withoutTenant()
            ->where('school_id', $school?->id)
            ->find($state['form_id']);

        if (! $school || ! $form) {
            Notification::make()->danger()->title('School or class not found')->send();

            return;
        }

        // Temporarily switch tenant context to build this school's report.
        $previous = TenantContext::current();
        TenantContext::set($school);

        try {
            $this->report = app(TermReportService::class)->build(
                $form,
                $state['term'],
                (int) $state['year'],
            );
        } finally {
            TenantContext::set($previous);
        }

        if (empty($this->report['students'])) {
            $this->report = null;
            Notification::make()->warning()->title('No results recorded')->send();
        }
    }

    public function downloadPositionList(): Response
    {
        return $this->downloadPdf('pdf.position-list', ['report' => $this->report], 'position-list');
    }

    public function downloadAllReportCards(): Response
    {
        $cards = collect($this->report['students'] ?? [])
            ->map(fn (array $row) => $this->cardData($row))
            ->all();

        return $this->downloadPdf('pdf.report-cards-batch', [
            'report' => $this->report,
            'cards' => $cards,
        ], 'report-cards');
    }

    public function downloadReportCard(int $index): Response
    {
        $row = array_values($this->report['students'] ?? [])[$index] ?? null;

        abort_unless($row !== null, 404);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.report-card', $this->cardData($row));

        return new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . Str::slug("{$row['student']->admission_number}-report-card") . '.pdf"',
        ]);
    }

    protected function cardData(array $row): array
    {
        return [
            'card' => [
                'student' => $row['student'],
                'school' => \App\Models\School::find($this->report['form']->school_id),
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

    protected function downloadPdf(string $view, array $data, string $suffix): Response
    {
        abort_unless($this->report !== null, 404);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($view, $data);

        $filename = Str::slug(
            ($this->report['form']->label ?? 'class') . '-' . $this->report['term'] . '-' . $this->report['year'] . '-' . $suffix
        ) . '.pdf';

        return new Response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('download_position_list')
                ->label('Position List (PDF)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn (): bool => $this->report !== null)
                ->action('downloadPositionList'),
            \Filament\Actions\Action::make('download_report_cards')
                ->label('All Report Cards (PDF)')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->visible(fn (): bool => $this->report !== null)
                ->action('downloadAllReportCards'),
        ];
    }
}
