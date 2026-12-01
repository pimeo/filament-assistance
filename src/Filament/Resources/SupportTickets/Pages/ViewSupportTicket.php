<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Filament\Resources\FaqItems\FaqItemResource;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\FaqCategory;
use Pimeo\FilamentAssistance\Models\FaqItem;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportNotifier;
use Pimeo\FilamentAssistance\Services\SupportTicketCreator;
use Pimeo\FilamentAssistance\Services\UnreadSupportReplies;

/**
 * @property-read SupportTicket $record
 */
class ViewSupportTicket extends ViewRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected string $view = 'filament-assistance::filament.view-support-ticket';

    public string $replyBody = '';

    public bool $replyInternal = false;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        app(UnreadSupportReplies::class)->markCreatorRead($this->record, auth()->user());
    }

    protected function getHeaderActions(): array
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.'.$key);

        return [
            Action::make('changeStatus')
                ->label($t('actions.change_status'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => Gate::allows('updateStatus', $this->record))
                ->schema([
                    Select::make('status')
                        ->label($t('fields.status'))
                        ->options(SupportTicketStatus::class)
                        ->required(),
                ])
                ->fillForm(fn (): array => ['status' => $this->record->status])
                ->action(function (array $data, SupportNotifier $notifier) use ($t): void {
                    Gate::authorize('updateStatus', $this->record);
                    $from = $this->record->status;
                    $to = $data['status'] instanceof SupportTicketStatus ? $data['status'] : SupportTicketStatus::from($data['status']);
                    $this->record->update(['status' => $to]);
                    $notifier->statusChanged($this->record, $from, $to, auth()->user());
                    Notification::make()->title($t('notifications.status_updated'))->success()->send();
                }),

            Action::make('assign')
                ->label($t('actions.assign'))
                ->icon(Heroicon::OutlinedUserPlus)
                ->visible(fn (): bool => Gate::allows('assign', $this->record))
                ->schema([
                    Select::make('assignee_id')
                        ->label($t('fields.assignee'))
                        ->options(fn (): array => SupportTicketResource::agentOptions())
                        ->nullable()
                        ->searchable(),
                ])
                ->fillForm(fn (): array => ['assignee_id' => $this->record->assignee_id])
                ->action(function (array $data) use ($t): void {
                    Gate::authorize('assign', $this->record);
                    $assignee = filled($data['assignee_id'] ?? null)
                        ? FilamentAssistance::access()->agentsQuery()->find($data['assignee_id'])
                        : null;
                    $this->record->assignAgent($assignee);
                    $this->record->save();
                    Notification::make()->title($t('notifications.assigned'))->success()->send();
                }),

            Action::make('createFaqFromTicket')
                ->label($t('actions.create_faq'))
                ->icon(Heroicon::OutlinedQuestionMarkCircle)
                ->visible(fn (): bool => (SupportTicketResource::assistancePlugin()?->hasFaq() ?? true)
                    && FilamentAssistance::access()->canManageContent(auth()->user()))
                ->schema([
                    Select::make('staff_faq_category_id')
                        ->label($t('fields.category'))
                        ->options(fn (): array => FaqCategory::query()->orderBy('sort')->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->required(),
                    TextInput::make('question')->label($t('fields.question'))->required()->maxLength(255),
                    RichEditor::make('body')
                        ->label($t('fields.answer'))
                        ->required()
                        ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList']),
                ])
                ->fillForm(function (): array {
                    $excerpt = trim(strip_tags((string) $this->record->description));
                    if ($excerpt === '') {
                        $first = $this->record->messages()->where('is_internal', false)->first();
                        $excerpt = $first ? trim(strip_tags($first->body)) : '';
                    }

                    return [
                        'question' => $this->record->title,
                        'body' => $excerpt !== '' ? '<p>'.e($excerpt).'</p>' : '<p></p>',
                    ];
                })
                ->action(function (array $data) use ($t): void {
                    abort_unless(FilamentAssistance::access()->canManageContent(auth()->user()), 403);

                    $item = FaqItem::query()->create([
                        'staff_faq_category_id' => $data['staff_faq_category_id'],
                        'question' => $data['question'],
                        'body' => $data['body'],
                        'sort' => 0,
                        'is_published' => true,
                    ]);

                    Notification::make()->title($t('notifications.faq_created'))->success()->send();

                    $this->redirect(FaqItemResource::getUrl('edit', ['record' => $item]));
                }),
        ];
    }

    public function canWriteInternalNote(): bool
    {
        return Gate::allows('writeInternalNote', $this->record);
    }

    public function submitReply(SupportTicketCreator $creator): void
    {
        Gate::authorize('reply', $this->record);

        $this->validate(['replyBody' => ['required', 'string', 'max:10000']]);

        if (trim($this->replyBody) === '') {
            Notification::make()->title(__('filament-assistance::assistance.notifications.empty_message'))->danger()->send();

            return;
        }

        $creator->addReply(
            $this->record,
            auth()->user(),
            $this->replyBody,
            $this->replyInternal && $this->canWriteInternalNote(),
        );

        $this->replyBody = '';
        $this->replyInternal = false;
        $this->record->refresh();
        unset($this->visibleMessages);

        Notification::make()->title(__('filament-assistance::assistance.notifications.message_sent'))->success()->send();
    }

    /**
     * @return list<SupportMessage>
     */
    #[Computed]
    public function visibleMessages(): array
    {
        $messages = $this->record->messages()->with(['author', 'attachments'])->get();

        if (FilamentAssistance::access()->isAgent(auth()->user())) {
            return $messages->all();
        }

        return $messages->where('is_internal', false)->values()->all();
    }
}
