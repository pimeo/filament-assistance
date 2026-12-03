<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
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
use Pimeo\FilamentAssistance\Support\SupportTicketTags;

/**
 * @property-read SupportTicket $record
 */
class ViewSupportTicket extends ViewRecord
{
    protected static string $resource = SupportTicketResource::class;

    protected string $view = 'filament-assistance::filament.view-support-ticket';

    /** @var array<string, mixed>|null */
    public ?array $replyData = [];

    /** Message quoted by the reply being written. */
    public ?int $replyToId = null;

    /** Toolbar of every rich-text message editor (no file upload: attachments have their own flow). */
    public const EDITOR_TOOLBAR = [
        ['bold', 'italic', 'underline', 'strike', 'link'],
        ['bulletList', 'orderedList', 'blockquote', 'codeBlock'],
        ['undo', 'redo'],
    ];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->replyForm->fill();

        app(UnreadSupportReplies::class)->markRead($this->record, auth()->user());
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

            Action::make('editTags')
                ->label($t('actions.edit_tags'))
                ->icon(Heroicon::OutlinedTag)
                ->visible(fn (): bool => SupportTicketTags::options() !== [] && Gate::allows('updateTags', $this->record))
                ->schema([
                    Select::make('tags')
                        ->label($t('fields.tags'))
                        ->multiple()
                        ->options(fn (): array => SupportTicketTags::options()),
                ])
                ->fillForm(fn (): array => ['tags' => $this->record->tags ?? []])
                ->action(function (array $data) use ($t): void {
                    Gate::authorize('updateTags', $this->record);
                    $this->record->forceFill(['tags' => SupportTicketTags::normalize($data['tags'] ?? [])])->save();
                    Notification::make()->title($t('notifications.tags_updated'))->success()->send();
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

    public function replyForm(Schema $schema): Schema
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.'.$key);

        return $schema
            ->statePath('replyData')
            ->components([
                RichEditor::make('body')
                    ->label($t('thread.reply'))
                    ->toolbarButtons(self::EDITOR_TOOLBAR)
                    ->maxLength(20000)
                    ->required(),
                Checkbox::make('internal')
                    ->label($t('thread.internal_toggle'))
                    ->visible(fn (): bool => $this->canWriteInternalNote()),
            ]);
    }

    public function submitReply(SupportTicketCreator $creator): void
    {
        Gate::authorize('reply', $this->record);

        $data = $this->replyForm->getState();
        $body = (string) ($data['body'] ?? '');

        if (trim(html_entity_decode(strip_tags($body))) === '') {
            Notification::make()->title(__('filament-assistance::assistance.notifications.empty_message'))->danger()->send();

            return;
        }

        $creator->addReply(
            $this->record,
            auth()->user(),
            $body,
            (bool) ($data['internal'] ?? false) && $this->canWriteInternalNote(),
            replyTo: $this->quotedMessage,
            isHtml: true,
        );

        $this->replyForm->fill();
        $this->replyToId = null;
        $this->record->refresh();
        app(UnreadSupportReplies::class)->markRead($this->record, auth()->user());
        unset($this->visibleMessages, $this->quotedMessage);

        Notification::make()->title(__('filament-assistance::assistance.notifications.message_sent'))->success()->send();
    }

    /** Quotes a visible message in the reply being written. */
    public function quote(int $messageId): void
    {
        $this->replyToId = $this->findVisibleMessage($messageId)?->getKey();
        unset($this->quotedMessage);
    }

    public function cancelQuote(): void
    {
        $this->replyToId = null;
        unset($this->quotedMessage);
    }

    #[Computed]
    public function quotedMessage(): ?SupportMessage
    {
        return $this->replyToId === null ? null : $this->findVisibleMessage($this->replyToId);
    }

    public function editMessageAction(): Action
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.'.$key);

        return Action::make('editMessage')
            ->label($t('actions.edit_message'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->iconButton()
            ->size('sm')
            ->color('gray')
            ->visible(fn (array $arguments): bool => $this->messageAllows('update', $arguments))
            ->schema([
                RichEditor::make('body')
                    ->hiddenLabel()
                    ->toolbarButtons(self::EDITOR_TOOLBAR)
                    ->maxLength(20000)
                    ->required(),
            ])
            ->fillForm(fn (array $arguments): array => [
                'body' => $this->findVisibleMessage((int) ($arguments['message'] ?? 0))?->bodyAsHtml(),
            ])
            ->action(function (array $arguments, array $data, SupportTicketCreator $creator) use ($t): void {
                $message = $this->findVisibleMessage((int) ($arguments['message'] ?? 0));
                abort_if($message === null, 404);
                Gate::authorize('update', $message);

                $creator->updateMessage($message, (string) $data['body']);
                unset($this->visibleMessages, $this->quotedMessage);

                Notification::make()->title($t('notifications.message_updated'))->success()->send();
            });
    }

    public function deleteMessageAction(): Action
    {
        $t = fn (string $key): string => __('filament-assistance::assistance.'.$key);

        return Action::make('deleteMessage')
            ->label($t('actions.delete_message'))
            ->icon(Heroicon::OutlinedTrash)
            ->iconButton()
            ->size('sm')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription($t('thread.delete_confirm'))
            ->visible(fn (array $arguments): bool => $this->messageAllows('delete', $arguments))
            ->action(function (array $arguments, SupportTicketCreator $creator) use ($t): void {
                $message = $this->findVisibleMessage((int) ($arguments['message'] ?? 0));
                abort_if($message === null, 404);
                Gate::authorize('delete', $message);

                $creator->deleteMessage($message);

                if ($this->replyToId === $message->getKey()) {
                    $this->replyToId = null;
                }

                unset($this->visibleMessages, $this->quotedMessage);

                Notification::make()->title($t('notifications.message_deleted'))->success()->send();
            });
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function messageAllows(string $ability, array $arguments): bool
    {
        $message = $this->findVisibleMessage((int) ($arguments['message'] ?? 0));

        return $message !== null && Gate::allows($ability, $message);
    }

    private function findVisibleMessage(int $messageId): ?SupportMessage
    {
        foreach ($this->visibleMessages as $message) {
            if ($message->getKey() === $messageId) {
                return $message;
            }
        }

        return null;
    }

    /**
     * @return list<SupportMessage>
     */
    #[Computed]
    public function visibleMessages(): array
    {
        $messages = $this->record->messages()->with(['author', 'attachments', 'replyTo.author'])->get();

        if (FilamentAssistance::access()->isAgent(auth()->user())) {
            return $messages->all();
        }

        return $messages->where('is_internal', false)->values()->all();
    }
}
