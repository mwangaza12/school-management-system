<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SchoolResource\Pages;
use App\Models\School;
use App\Support\Curriculum;
use Filament\Forms;
use Filament\Forms\Form as FormsForm;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SchoolResource extends Resource
{
    protected static ?string $model = School::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Platform';

    protected static ?string $navigationLabel = 'Schools (Tenants)';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        return static::canViewAny() ? (string) School::query()->count() : null;
    }

    public static function form(FormsForm $form): FormsForm
    {
        return $form->schema([
            Forms\Components\Section::make('School identity')
                ->description('Each tenant school serves one CBE stage — Primary, Junior (JSS) or Senior.')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('slug')
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->helperText('Auto-generated from the name if left blank.'),
                    Forms\Components\Select::make('stage')
                        ->options([
                            Curriculum::STAGE_PRIMARY => Curriculum::stageLabel(Curriculum::STAGE_PRIMARY),
                            Curriculum::STAGE_JUNIOR => Curriculum::stageLabel(Curriculum::STAGE_JUNIOR),
                            Curriculum::STAGE_SENIOR => Curriculum::stageLabel(Curriculum::STAGE_SENIOR),
                        ])
                        ->required()
                        ->native(false)
                        ->describedBy('Determines which class levels this school can run.'),
                    Forms\Components\Toggle::make('is_active')
                        ->default(true)
                        ->label('Active subscription'),
                ])->columns(2),

            Forms\Components\Section::make('Contact')
                ->schema([
                    Forms\Components\TextInput::make('email')
                        ->email()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('phone')
                        ->tel()
                        ->maxLength(20),
                    Forms\Components\TextInput::make('address')
                        ->maxLength(255)
                        ->columnSpanFull(),
                ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('font-medium'),
                Tables\Columns\TextColumn::make('slug')
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('stage_label')
                    ->label('Stage')
                    ->badge()
                    ->formatStateUsing(fn (?School $record) => $record?->stage_label)
                    ->color(fn (?School $record) => $record?->badge_color),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Students')
                    ->counts('students')
                    ->sortable(),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Users')
                    ->counts('users')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage')
                    ->options([
                        Curriculum::STAGE_PRIMARY => Curriculum::stageLabel(Curriculum::STAGE_PRIMARY),
                        Curriculum::STAGE_JUNIOR => Curriculum::stageLabel(Curriculum::STAGE_JUNIOR),
                        Curriculum::STAGE_SENIOR => Curriculum::stageLabel(Curriculum::STAGE_SENIOR),
                    ]),
                Tables\Filters\TernaryFilter::make('is_active'),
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

    /**
     * Only platform super admins manage tenants.
     */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_super_admin;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSchools::route('/'),
            'reports' => Pages\SchoolReports::route('/reports'),
        ];
    }
}
