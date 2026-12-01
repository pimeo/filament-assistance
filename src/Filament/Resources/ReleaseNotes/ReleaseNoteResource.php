<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\ReleaseNotes;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Pimeo\FilamentAssistance\Filament\Concerns\BelongsToAssistancePlugin;
use Pimeo\FilamentAssistance\Filament\Concerns\ManagedByContentManagers;
use Pimeo\FilamentAssistance\Models\ReleaseNote;

class ReleaseNoteResource extends Resource
{
    use BelongsToAssistancePlugin;
    use ManagedByContentManagers;

    protected static ?string $model = ReleaseNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $slug = 'assistance/release-notes';

    public static function getNavigationLabel(): string
    {
        return __('filament-assistance::assistance.resources.release_notes.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.release_notes.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.release_notes.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $schema->components([
            TextInput::make('title')->label($f('title'))->required()->maxLength(200),
            Textarea::make('body')->label($f('content'))->required()->rows(8)->columnSpanFull(),
            Toggle::make('is_published')->label($f('is_published'))->default(false),
            DateTimePicker::make('published_at')
                ->label($f('published_at'))
                ->nullable()
                ->default(now()),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->label($f('title'))->searchable(),
                IconColumn::make('is_published')->label($f('is_published'))->boolean(),
                TextColumn::make('published_at')->label($f('published_at'))->dateTime()->placeholder('—')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReleaseNotes::route('/'),
            'create' => Pages\CreateReleaseNote::route('/create'),
            'edit' => Pages\EditReleaseNote::route('/{record}/edit'),
        ];
    }
}
