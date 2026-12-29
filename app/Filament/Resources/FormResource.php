<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FormResource\Pages;
use App\Support\Curriculum;
use App\Models\Form as FormModel;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FormResource extends Resource
{
    protected static ?string $model = FormModel::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Admissions & Management';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('level')
                    ->label('Class Level (CBE)')
                    ->options(fn () => \App\Support\TenantContext::current()
                        ? Curriculum::optionsForStage(\App\Support\TenantContext::current()->stage)
                        : Curriculum::options())
                    ->required()
                    ->native(false)
                    ->helperText('Competency Based Education levels: Pre-Primary, Primary (Grade 1-6), Junior (Grade 7-9) and Senior (Grade 10-12).'),
                Select::make('stream_id')->relationship('stream', 'name')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label('Class')
                    ->searchable(query: fn ($query, $search) => $query
                        ->where('level', 'like', "%{$search}%")
                        ->orWhereHas('stream', fn ($q) => $q->where('name', 'like', "%{$search}%"))),
                TextColumn::make('stage')
                    ->label('Curriculum Stage')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Primary' => 'success',
                        'Junior School (JSS)' => 'warning',
                        'Senior School (SHS)' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage')
                    ->label('Curriculum Stage')
                    ->options([
                        Curriculum::STAGE_PRIMARY => 'Primary',
                        Curriculum::STAGE_JUNIOR => 'Junior School',
                        Curriculum::STAGE_SENIOR => 'Senior School',
                    ])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        Curriculum::STAGE_PRIMARY => $query->primary(),
                        Curriculum::STAGE_JUNIOR => $query->junior(),
                        Curriculum::STAGE_SENIOR => $query->senior(),
                        default => $query,
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ManageForms::route('/'),
        ];
    }
}
