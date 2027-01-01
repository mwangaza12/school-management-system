<x-filament-panels::page>
    {{ $this->form }}

    <div class="mt-4 flex justify-end">
        <x-filament::button wire:click="generate" icon="heroicon-o-magnifying-glass">
            Generate Report
        </x-filament::button>
    </div>

    @if ($report)
        <x-filament-widgets::widget class="mt-6">
            <x-filament::section>
                <x-slot name="heading">
                    {{ $report['form']->label }} — {{ $report['term'] }} {{ $report['year'] }}
                </x-slot>
                <x-slot name="description">
                    {{ $report['stage_label'] ?? '' }} · {{ count($report['students']) }} students assessed
                    @if ($report['class_mean']) · Class mean: {{ number_format($report['class_mean'], 1) }}% @endif
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b dark:border-white/10 text-left">
                                <th class="py-2 pr-4 font-medium w-16">Pos.</th>
                                <th class="py-2 pr-4 font-medium">Student</th>
                                <th class="py-2 pr-4 font-medium">Adm No.</th>
                                <th class="py-2 pr-4 font-medium text-right">Total</th>
                                <th class="py-2 pr-4 font-medium text-right">Mean %</th>
                                <th class="py-2 pr-4 font-medium text-center">Overall</th>
                                <th class="py-2 font-medium text-right">Report Card</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($report['students'] as $index => $row)
                                <tr class="border-b last:border-0 dark:border-white/5">
                                    <td class="py-2 pr-4 font-semibold">{{ $row['position'] }}</td>
                                    <td class="py-2 pr-4">{{ $row['student']->full_name }}</td>
                                    <td class="py-2 pr-4 text-gray-500">{{ $row['student']->admission_number }}</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($row['total'], 1) }}</td>
                                    <td class="py-2 pr-4 text-right">{{ number_format($row['mean'], 1) }}%</td>
                                    <td class="py-2 pr-4 text-center">
                                        <x-filament::badge :color="$row['grade'] === '-' ? 'gray' : (in_array($row['grade'], ['A', 'A-']) ? 'success' : (strlen($row['grade']) > 2 ? 'info' : 'warning'))">
                                            {{ $row['grade'] }}
                                        </x-filament::badge>
                                    </td>
                                    <td class="py-2 text-right">
                                        <x-filament::icon-button
                                            icon="heroicon-o-document-arrow-down"
                                            label="Download report card"
                                            color="success"
                                            size="sm"
                                            wire:click="downloadReportCard({{ $index }})"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        </x-filament-widgets::widget>
    @else
        <p class="mt-6 text-sm text-gray-500 dark:text-gray-400">
            Select a term, year and class, then click <strong>Generate Report</strong> to see the end-of-term
            position table (ranked 1st → last) and download report cards.
        </p>
    @endif
</x-filament-panels::page>
