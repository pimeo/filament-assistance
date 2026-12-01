<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets;

use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Concerns\BelongsToAssistancePlugin;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class SupportTicketResource extends Resource
{
    use BelongsToAssistancePlugin;

    protected static ?string $model = SupportTicket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 1;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationLabel(): string
    {
        return __('filament-assistance::assistance.resources.tickets.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.tickets.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament-assistance::assistance.resources.tickets.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return Builder<SupportTicket>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function infolist(Schema $schema): Schema
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $schema->components([
            Section::make(__('filament-assistance::assistance.resources.tickets.context'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('title')->label($f('title'))->columnSpanFull(),
                    TextEntry::make('status')->label($f('status'))->badge(),
                    TextEntry::make('creator.name')->label($f('creator')),
                    TextEntry::make('assignee.name')->label($f('assignee'))->placeholder('—'),
                    TextEntry::make('page_url')->label($f('page_url'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('user_agent')->label($f('user_agent'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('app_version')->label($f('app_version'))->placeholder('—'),
                    TextEntry::make('created_at')->label($f('created_at'))->dateTime(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $f = fn (string $key): string => __('filament-assistance::assistance.fields.'.$key);

        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->label($f('title'))->searchable()->limit(40),
                TextColumn::make('status')->label($f('status'))->badge(),
                TextColumn::make('creator.name')->label($f('creator'))->toggleable(),
                TextColumn::make('assignee.name')->label($f('assignee'))->placeholder('—')->toggleable(),
                TextColumn::make('page_url')->label($f('page_url'))->limit(30)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label($f('created_at'))->dateTime()->sortable(),
                TextColumn::make('updated_at')->label($f('updated_at'))->since()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label($f('status'))
                    ->options(SupportTicketStatus::class),
                SelectFilter::make('assignee_id')
                    ->label($f('assignee'))
                    ->options(fn (): array => static::agentOptions())
                    ->visible(fn (): bool => FilamentAssistance::access()->isAgent(auth()->user())),
            ])
            ->recordUrl(fn (SupportTicket $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupportTickets::route('/'),
            'view' => Pages\ViewSupportTicket::route('/{record}'),
        ];
    }

    /**
     * @return array<int|string, string>
     */
    public static function agentOptions(): array
    {
        return FilamentAssistance::access()->agentsQuery()
            ->get()
            ->mapWithKeys(fn (Model $user): array => [$user->getKey() => (string) ($user->getAttribute('name') ?? $user->getKey())])
            ->sort()
            ->all();
    }
}
