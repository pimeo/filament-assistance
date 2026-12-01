<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\FaqItems;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Pimeo\FilamentAssistance\Filament\Concerns\BelongsToAssistancePlugin;
use Pimeo\FilamentAssistance\Filament\Concerns\ManagedByContentManagers;
use Pimeo\FilamentAssistance\Models\FaqItem;

class FaqItemResource extends Resource
{
    use BelongsToAssistancePlugin;
    use ManagedByContentManagers;

    protected static ?string $model = FaqItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $recordTitleAttribute = 'question';

    protected static ?int $navigationSort = 4;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $slug = 'assistance/faq-items';

    public static function getNavigationLabel(): string
    {
        return __('filament-assistance::assistance.resources.faq_items.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.faq_items.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.faq_items.plural');
    }

    public static function form(Schema $schema): Schema
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $schema->components([
            Select::make('staff_faq_category_id')
                ->label($f('category'))
                ->relationship('category', 'name')
                ->searchable()
                ->preload()
                ->required(),
            TextInput::make('question')->label($f('question'))->required()->maxLength(255)->columnSpanFull(),
            RichEditor::make('body')
                ->label($f('answer'))
                ->required()
                ->columnSpanFull()
                ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList']),
            FileUpload::make('media')
                ->label($f('media'))
                ->multiple()
                ->disk(fn (): string => (string) config('filament-assistance.faq_media_disk', 'public'))
                ->directory('assistance-faq')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/mp4', 'video/webm'])
                ->maxSize(15360)
                ->columnSpanFull(),
            TextInput::make('sort')->label($f('sort'))->numeric()->default(0)->required(),
            Toggle::make('is_published')->label($f('is_published'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('question')->label($f('question'))->searchable()->limit(80),
                TextColumn::make('category.name')->label($f('category'))->sortable(),
                IconColumn::make('is_published')->label($f('is_published'))->boolean(),
                TextColumn::make('sort')->label($f('sort'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('staff_faq_category_id')
                    ->label($f('category'))
                    ->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFaqItems::route('/'),
            'create' => Pages\CreateFaqItem::route('/create'),
            'edit' => Pages\EditFaqItem::route('/{record}/edit'),
        ];
    }
}
