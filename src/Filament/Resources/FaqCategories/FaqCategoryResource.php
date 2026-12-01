<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqCategories;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Pimeo\FilamentAssistance\Filament\Concerns\BelongsToAssistancePlugin;
use Pimeo\FilamentAssistance\Filament\Concerns\ManagedByContentManagers;
use Pimeo\FilamentAssistance\Models\FaqCategory;

class FaqCategoryResource extends Resource
{
    use BelongsToAssistancePlugin;
    use ManagedByContentManagers;

    protected static ?string $model = FaqCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $slug = 'assistance/faq-categories';

    public static function getNavigationLabel(): string
    {
        return __('filament-assistance::assistance.resources.faq_categories.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.faq_categories.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.faq_categories.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $schema->components([
            TextInput::make('name')
                ->label($f('name'))
                ->required()
                ->maxLength(200)
                ->live(onBlur: true)
                ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                    if ($operation === 'create') {
                        $set('slug', Str::slug((string) $state));
                    }
                }),
            TextInput::make('slug')->label($f('slug'))->required()->maxLength(200)->unique(ignoreRecord: true),
            Select::make('parent_id')
                ->label($f('parent'))
                ->relationship('parent', 'name', ignoreRecord: true)
                ->searchable()
                ->preload()
                ->nullable(),
            TextInput::make('sort')->label($f('sort'))->numeric()->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label($f('name'))->searchable()->sortable(),
                TextColumn::make('parent.name')->label($f('parent'))->placeholder('—'),
                TextColumn::make('slug')->label($f('slug'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('items_count')->counts('items')->label($f('questions')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqCategories::route('/'),
            'create' => Pages\CreateFaqCategory::route('/create'),
            'edit' => Pages\EditFaqCategory::route('/{record}/edit'),
        ];
    }
}
