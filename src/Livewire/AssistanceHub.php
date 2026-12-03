<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Livewire;

use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;
use Pimeo\FilamentAssistance\Filament\Resources\SupportTickets\SupportTicketResource;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\FilamentAssistancePlugin;
use Pimeo\FilamentAssistance\Models\FaqCategory;
use Pimeo\FilamentAssistance\Models\FaqItem;
use Pimeo\FilamentAssistance\Models\ReleaseNote;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Services\SupportTicketCreator;
use Pimeo\FilamentAssistance\Services\UnreadSupportReplies;

/**
 * Floating help hub (FAB + panel) injected in Filament panels.
 *
 * Screens: home · faq · news · tickets · create · thread
 * Ticket modes: text · video (screen) · audio (mic) · file
 */
class AssistanceHub extends Component
{
    use WithFileUploads;

    public const SCREENS = ['home', 'faq', 'news', 'tickets', 'create', 'thread'];

    public const MODES = ['text', 'video', 'audio', 'file'];

    #[Locked]
    public ?string $panelId = null;

    public bool $open = false;

    /** Panel collapsed to the FAB while keeping draft / recording context. */
    public bool $minimized = false;

    public string $screen = 'home';

    public ?int $activeTicketId = null;

    public string $title = '';

    public string $description = '';

    public string $mode = 'text';

    public string $pageUrl = '';

    public string $userAgent = '';

    /** Livewire reserves "upload" for its JS API — do not rename to that. */
    public mixed $attachment = null;

    /**
     * Signed Livewire temp filename returned by the recordings endpoint.
     * Kept as a string so it survives minimize/expand morphs.
     */
    public ?string $recordingSignedPath = null;

    public string $replyBody = '';

    public string $faqSearch = '';

    public ?int $faqCategoryId = null;

    public ?int $faqItemId = null;

    public function mount(?string $panelId = null): void
    {
        $this->panelId = $panelId ?? Filament::getCurrentPanel()?->getId() ?? FilamentAssistance::panelId();
    }

    // ------------------------------------------------------------ open / close

    public function openHub(): void
    {
        $this->open = true;
        $this->minimized = false;
        $this->screen = 'home';
        $this->resetFaqNav();
        $this->captureClientContext();
    }

    public function minimizeHub(): void
    {
        if ($this->open) {
            $this->minimized = true;
        }
    }

    public function expandHub(): void
    {
        $this->open = true;
        $this->minimized = false;
        $this->captureClientContext();
    }

    /** FAB: open when closed, restore when minimized, collapse when fully open. */
    public function toggleFab(): void
    {
        match (true) {
            ! $this->open => $this->openHub(),
            $this->minimized => $this->expandHub(),
            default => $this->minimizeHub(),
        };
    }

    public function closeHub(): void
    {
        $this->open = false;
        $this->minimized = false;
        $this->resetForm();
        $this->resetFaqNav();
        $this->screen = 'home';
        $this->activeTicketId = null;
    }

    public function hasDraftBadge(): bool
    {
        return $this->open && $this->minimized && $this->screen === 'create';
    }

    // -------------------------------------------------------------- navigation

    public function go(string $screen): void
    {
        if (! in_array($screen, self::SCREENS, true) || ! $this->screenEnabled($screen)) {
            $screen = 'home';
        }

        $this->screen = $screen;

        if ($screen === 'create') {
            $this->resetForm();
            $this->captureClientContext();
        }

        if (in_array($screen, ['faq', 'home'], true)) {
            $this->resetFaqNav();
        }
    }

    public function openFaqCategory(int $categoryId): void
    {
        $this->faqCategoryId = FaqCategory::query()->findOrFail($categoryId)->id;
        $this->faqItemId = null;
        $this->faqSearch = '';
        $this->screen = 'faq';
    }

    public function openFaqItem(int $itemId): void
    {
        $item = FaqItem::query()->published()->findOrFail($itemId);
        $this->faqItemId = $item->id;
        $this->faqCategoryId = $item->staff_faq_category_id;
        $this->screen = 'faq';
    }

    public function clearFaqItem(): void
    {
        $this->faqItemId = null;
    }

    public function clearFaqCategory(): void
    {
        $this->faqCategoryId = null;
        $this->faqItemId = null;
    }

    public function updatedFaqSearch(): void
    {
        $this->faqCategoryId = null;
        $this->faqItemId = null;
    }

    public function openTicket(int $ticketId): void
    {
        $ticket = SupportTicket::query()->findOrFail($ticketId);
        Gate::authorize('view', $ticket);

        app(UnreadSupportReplies::class)->markRead($ticket, auth()->user());

        $this->activeTicketId = $ticket->id;
        $this->screen = 'thread';
        $this->replyBody = '';
    }

    // ----------------------------------------------------------------- tickets

    /**
     * Persist the signed temp path from the recordings endpoint and re-expand the hub.
     */
    public function finishRecordingUpload(string $signedPath): void
    {
        if (TemporaryUploadedFile::extractPathFromSignedPath($signedPath) === false) {
            throw ValidationException::withMessages([
                'attachment' => __('filament-assistance::assistance.errors.upload_reference'),
            ]);
        }

        $this->recordingSignedPath = $signedPath;
        $this->hydrateAttachmentFromRecording();
        $this->open = true;
        $this->minimized = false;
        $this->captureClientContext();
        $this->resetValidation('attachment');
    }

    /**
     * @param  string|null  $recordingPath  Signed temp path passed by Alpine on submit, so we
     *                                      do not depend on Livewire keeping the temp file.
     */
    public function createTicket(SupportTicketCreator $creator, ?string $recordingPath = null): void
    {
        $user = auth()->user();
        if ($user === null) {
            return;
        }

        Gate::authorize('create', SupportTicket::class);

        if (is_string($recordingPath) && $recordingPath !== '') {
            $this->recordingSignedPath = $recordingPath;
        }

        $this->hydrateAttachmentFromRecording();

        $maxKb = FilamentAssistance::maxUploadKb();
        $mimes = implode(',', (array) config('filament-assistance.attachments.accepted_mimes', []));
        $fileRules = array_values(array_filter(['file', 'max:'.$maxKb, $mimes !== '' ? 'mimetypes:'.$mimes : null]));

        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'mode' => ['required', 'in:'.implode(',', $this->availableModes())],
            'description' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', ...$fileRules],
        ];

        if (in_array($this->mode, ['text', 'file'], true)) {
            $rules['description'] = ['required', 'string', 'max:10000'];
        }

        if (in_array($this->mode, ['file', 'video', 'audio'], true)) {
            $rules['attachment'] = ['required', ...$fileRules];
        }

        $this->validate($rules, [], [
            'title' => __('filament-assistance::assistance.fields.title'),
            'description' => __('filament-assistance::assistance.fields.description'),
            'attachment' => __('filament-assistance::assistance.fields.attachment'),
        ]);

        $kind = match ($this->mode) {
            'video' => SupportAttachmentKind::RecordingVideo,
            'audio' => SupportAttachmentKind::RecordingAudio,
            'file' => SupportAttachmentKind::Upload,
            default => null,
        };

        try {
            $ticket = $creator->create($user, [
                'title' => $this->title,
                'description' => $this->description !== '' ? $this->description : null,
                'page_url' => $this->pageUrl !== '' ? $this->pageUrl : request()->headers->get('referer'),
                'user_agent' => $this->userAgent !== '' ? $this->userAgent : (string) request()->userAgent(),
                'attachment' => $this->mode === 'text' ? null : $this->attachment,
                'attachment_kind' => $kind,
            ]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['attachment' => $e->getMessage()]);
        }

        $this->resetForm();
        $this->openTicket($ticket->id);
    }

    public function reply(SupportTicketCreator $creator): void
    {
        $ticket = $this->activeTicket();
        if ($ticket === null) {
            return;
        }

        Gate::authorize('reply', $ticket);

        $this->validate(['replyBody' => ['required', 'string', 'max:10000']], [], [
            'replyBody' => __('filament-assistance::assistance.fields.message'),
        ]);

        $creator->addReply($ticket, auth()->user(), $this->replyBody);
        $this->replyBody = '';
    }

    // ------------------------------------------------------------- view data

    public function plugin(): ?FilamentAssistancePlugin
    {
        $panel = $this->panelId !== null ? Filament::getPanel($this->panelId) : null;

        return $panel?->hasPlugin(FilamentAssistancePlugin::ID)
            ? $panel->getPlugin(FilamentAssistancePlugin::ID)
            : FilamentAssistance::plugin();
    }

    public function screenEnabled(string $screen): bool
    {
        return match ($screen) {
            'faq' => $this->plugin()?->hasFaq() ?? true,
            'news' => $this->plugin()?->hasReleaseNotes() ?? true,
            default => true,
        };
    }

    /**
     * @return list<string>
     */
    public function availableModes(): array
    {
        return ($this->plugin()?->hasRecordings() ?? true)
            ? self::MODES
            : ['text', 'file'];
    }

    public function ticketUrl(SupportTicket $ticket): ?string
    {
        if ($this->panelId === null) {
            return null;
        }

        return SupportTicketResource::getUrl('view', ['record' => $ticket], panel: $this->panelId);
    }

    public function isAgent(): bool
    {
        return FilamentAssistance::access()->isAgent(auth()->user());
    }

    /**
     * @return Collection<int, SupportTicket>
     */
    public function tickets(): Collection
    {
        return SupportTicket::query()
            ->visibleTo(auth()->user())
            ->latest()
            ->limit(50)
            ->get();
    }

    /**
     * @return Collection<int, ReleaseNote>
     */
    public function news(): Collection
    {
        return ReleaseNote::query()->published()->limit(20)->get();
    }

    /**
     * @return Collection<int, FaqCategory>
     */
    public function faqRootCategories(): Collection
    {
        return FaqCategory::query()
            ->whereNull('parent_id')
            ->withCount(['publishedItems', 'children'])
            ->orderBy('sort')
            ->orderBy('name')
            ->get();
    }

    public function faqActiveCategory(): ?FaqCategory
    {
        if ($this->faqCategoryId === null) {
            return null;
        }

        return FaqCategory::query()
            ->with([
                'children' => fn ($q) => $q->withCount('publishedItems'),
                'publishedItems',
            ])
            ->find($this->faqCategoryId);
    }

    public function faqActiveItem(): ?FaqItem
    {
        if ($this->faqItemId === null) {
            return null;
        }

        return FaqItem::query()->published()->with('category')->find($this->faqItemId);
    }

    /**
     * @return Collection<int, FaqItem>
     */
    public function faqSearchResults(): Collection
    {
        $term = trim($this->faqSearch);
        if ($term === '') {
            return collect();
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        return FaqItem::query()
            ->published()
            ->with('category')
            ->where(fn ($query) => $query->where('question', 'like', $like)->orWhere('body', 'like', $like))
            ->orderBy('sort')
            ->limit(30)
            ->get();
    }

    public function activeTicket(): ?SupportTicket
    {
        if ($this->activeTicketId === null) {
            return null;
        }

        $ticket = SupportTicket::query()
            ->with(['messages.author', 'messages.attachments', 'messages.replyTo.author', 'creator', 'assignee'])
            ->find($this->activeTicketId);

        if ($ticket === null || ! Gate::allows('view', $ticket)) {
            return null;
        }

        return $ticket;
    }

    public function render(): View
    {
        $plugin = $this->plugin();
        $screen = $this->screen;

        return view('filament-assistance::livewire.assistance-hub', [
            'brandName' => $plugin?->getBrandName() ?? config('app.name'),
            'helpCenterUrl' => $plugin?->getHelpCenterUrl(),
            'hasFaq' => $this->screenEnabled('faq'),
            'hasNews' => $this->screenEnabled('news'),
            'modes' => $this->availableModes(),
            'maxUploadMb' => (int) round(FilamentAssistance::maxUploadKb() / 1024),
            'maxRecordingSeconds' => (int) config('filament-assistance.recordings.max_seconds', 120),
            'isAgent' => $this->isAgent(),
            // Only query what the current screen needs.
            'tickets' => $this->open && $screen === 'tickets' ? $this->tickets() : collect(),
            'news' => $this->open && $screen === 'news' ? $this->news() : collect(),
            'activeTicket' => $this->open && $screen === 'thread' ? $this->activeTicket() : null,
            'faqRoots' => $this->open && $screen === 'faq' ? $this->faqRootCategories() : collect(),
            'faqCategory' => $this->open && $screen === 'faq' ? $this->faqActiveCategory() : null,
            'faqItem' => $this->open && $screen === 'faq' ? $this->faqActiveItem() : null,
            'faqResults' => $this->open && $screen === 'faq' ? $this->faqSearchResults() : collect(),
        ]);
    }

    // ---------------------------------------------------------------- helpers

    private function resetFaqNav(): void
    {
        $this->faqSearch = '';
        $this->faqCategoryId = null;
        $this->faqItemId = null;
    }

    private function resetForm(): void
    {
        $this->title = '';
        $this->description = '';
        $this->mode = 'text';
        $this->attachment = null;
        $this->recordingSignedPath = null;
        $this->resetValidation();
    }

    private function hydrateAttachmentFromRecording(): void
    {
        if ($this->attachment instanceof TemporaryUploadedFile) {
            return;
        }

        if (! is_string($this->recordingSignedPath) || $this->recordingSignedPath === '') {
            return;
        }

        $path = TemporaryUploadedFile::extractPathFromSignedPath($this->recordingSignedPath);
        if ($path === false) {
            return;
        }

        $this->attachment = TemporaryUploadedFile::createFromLivewire($path);
    }

    private function captureClientContext(): void
    {
        // Filled client-side via Alpine; keep a server fallback.
        if ($this->userAgent === '') {
            $this->userAgent = (string) request()->userAgent();
        }
    }
}
