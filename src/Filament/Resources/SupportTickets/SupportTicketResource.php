<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets;

use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Concerns\BelongsToAssistancePlugin;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportNotifier;
use Pimeo\FilamentAssistance\Support\SupportTicketTags;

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
                    static::tagsEntry(),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withUnreadFlagFor(auth()->user()))
            ->columns([
                TextColumn::make('title')
                    ->label($f('title'))
                    ->searchable()
                    ->limit(40)
                    ->weight(fn (SupportTicket $record): ?FontWeight => $record->hasUnreadReply() ? FontWeight::Bold : null)
                    ->icon(fn (SupportTicket $record): ?Heroicon => $record->hasUnreadReply() ? Heroicon::Envelope : null)
                    ->iconColor('primary')
                    ->tooltip(fn (SupportTicket $record): ?string => $record->hasUnreadReply()
                        ? __('filament-assistance::assistance.unread.indicator')
                        : null),
                TextColumn::make('status')->label($f('status'))->badge(),
                TextColumn::make('tags')
                    ->label($f('tags'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => SupportTicketTags::label($state))
                    ->color(fn (string $state): string => SupportTicketTags::color($state))
                    ->placeholder('—')
                    ->toggleable(),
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
                SelectFilter::make('tags')
                    ->label($f('tags'))
                    ->multiple()
                    ->options(fn (): array => SupportTicketTags::options())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['values'] ?? null),
                        fn (Builder $query): Builder => $query->where(function (Builder $query) use ($data): void {
                            foreach ($data['values'] as $tag) {
                                $query->orWhereJsonContains($query->qualifyColumn('tags'), (string) $tag);
                            }
                        }),
                    )),
                SelectFilter::make('assignee_id')
                    ->label($f('assignee'))
                    ->options(fn (): array => static::agentOptions())
                    ->visible(fn (): bool => FilamentAssistance::access()->isAgent(auth()->user())),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    static::bulkChangeStatusAction(),
                    static::bulkAddTagsAction(),
                ]),
            ])
            ->recordUrl(fn (SupportTicket $record): string => static::getUrl('view', ['record' => $record]));
    }

    public static function tagsEntry(): TextEntry
    {
        return TextEntry::make('tags')
            ->label(__('filament-assistance::assistance.fields.tags'))
            ->badge()
            ->formatStateUsing(fn (string $state): string => SupportTicketTags::label($state))
            ->color(fn (string $state): string => SupportTicketTags::color($state))
            ->placeholder('—');
    }

    /** Adds the chosen tags to every selected ticket the user may tag (existing tags are kept). */
    public static function bulkAddTagsAction(): BulkAction
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.'.$key);

        return BulkAction::make('addTags')
            ->label($t('actions.bulk_add_tags'))
            ->icon(Heroicon::OutlinedTag)
            ->visible(fn (): bool => SupportTicketTags::options() !== [])
            ->schema([
                Select::make('tags')
                    ->label($t('fields.tags'))
                    ->multiple()
                    ->options(fn (): array => SupportTicketTags::options())
                    ->required(),
            ])
            ->action(function (Collection $records, array $data) use ($t): void {
                $user = auth()->user();

                /** @var SupportTicket $ticket */
                foreach ($records as $ticket) {
                    if (! Gate::forUser($user)->allows('updateTags', $ticket)) {
                        continue;
                    }

                    $ticket->forceFill([
                        'tags' => SupportTicketTags::normalize([...($ticket->tags ?? []), ...$data['tags']]),
                    ])->saveQuietly();
                }

                Notification::make()->title($t('notifications.tags_updated'))->success()->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function bulkChangeStatusAction(): BulkAction
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.'.$key);

        return BulkAction::make('changeStatus')
            ->label($t('actions.bulk_change_status'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (): bool => FilamentAssistance::access()->isAgent(auth()->user()))
            ->schema([
                Select::make('status')
                    ->label($t('fields.status'))
                    ->options(SupportTicketStatus::class)
                    ->required(),
            ])
            ->action(function (Collection $records, array $data, SupportNotifier $notifier): void {
                $user = auth()->user();
                $to = $data['status'] instanceof SupportTicketStatus ? $data['status'] : SupportTicketStatus::from($data['status']);
                $updated = 0;

                /** @var SupportTicket $ticket */
                foreach ($records as $ticket) {
                    if (! Gate::forUser($user)->allows('updateStatus', $ticket) || $ticket->status === $to) {
                        continue;
                    }

                    $from = $ticket->status;
                    $ticket->update(['status' => $to]);
                    $notifier->statusChanged($ticket, $from, $to, $user);
                    $updated++;
                }

                Notification::make()
                    ->title(trans_choice('filament-assistance::assistance.notifications.statuses_updated', $updated, ['count' => $updated]))
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function getWidgets(): array
    {
        return [
            Widgets\SupportTicketStatsWidget::class,
            Widgets\SupportTicketTagsChartWidget::class,
        ];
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
