@php
    $t = fn (string $key, array $replace = []): string => __('filament-assistance::assistance.hub.'.$key, $replace);
@endphp
<div x-data="filamentAssistanceHub()" x-cloak class="contents">
    {{-- Dock: FAB always visible; recording chrome to its left when capturing.
         z-[25]: above the page content, below the Filament topbar (z-30, with its dropdowns),
         the mobile sidebar (z-30) and the modals (z-40+). --}}
    <div class="fixed right-6 bottom-6 z-[25] flex items-center gap-2">
        {{-- Mini toolbar while recording / uploading (left of the FAB). --}}
        <div
            x-show="recording || uploading"
            x-cloak
            class="ring-danger-600/25 dark:ring-danger-400/40 flex items-center gap-2 rounded-full bg-white py-1.5 pr-1.5 pl-3 text-gray-950 shadow-lg ring-1 dark:bg-gray-900 dark:text-white"
            role="status"
            aria-live="polite"
            data-assistance-recording-dock
        >
            <span class="relative flex h-2.5 w-2.5 shrink-0" aria-hidden="true">
                <span class="bg-danger-400 absolute inline-flex h-full w-full animate-ping rounded-full opacity-75"></span>
                <span class="bg-danger-600 dark:bg-danger-500 relative inline-flex h-2.5 w-2.5 rounded-full"></span>
            </span>
            <template x-if="recording">
                <span
                    class="text-danger-700 dark:text-danger-300 font-mono text-sm font-semibold tabular-nums"
                    x-text="countdownLabel"
                ></span>
            </template>
            <template x-if="uploading">
                <span class="text-warning-700 dark:text-warning-300 text-sm font-medium">{{ $t('uploading') }}</span>
            </template>
            <span x-show="recording" x-cloak>
                <x-filament::button
                    type="button"
                    size="sm"
                    color="danger"
                    x-on:click="stop()"
                    aria-label="{{ $t('stop_recording') }}"
                    class="rounded-full"
                >
                    {{ $t('stop') }}
                </x-filament::button>
            </span>
        </div>

        <button
            type="button"
            @click="onFabClick()"
            class="bg-primary-600 hover:bg-primary-500 focus:ring-primary-500 dark:bg-primary-500 dark:hover:bg-primary-400 relative flex h-14 w-14 items-center justify-center rounded-full text-white shadow-lg ring-1 ring-gray-950/10 transition hover:scale-105 focus:ring-2 focus:ring-offset-2 focus:outline-none dark:ring-white/10"
            :aria-label="! $wire.open
                ? @js($t('fab_open', ['brand' => $brandName]))
                : hubCollapsed
                  ? @js($t('fab_expand', ['brand' => $brandName]))
                  : @js($t('fab_collapse', ['brand' => $brandName]))"
            data-assistance-fab
        >
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-7 w-7" aria-hidden="true">
                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm11.378-3.917c-.89-.777-2.366-.777-3.255 0a.75.75 0 0 1-.988-1.13c1.454-1.272 3.776-1.272 5.23 0l.007.006c1.454 1.273 1.454 3.332 0 4.605l-.007.006a3.013 3.013 0 0 1-.764.475c-.248.12-.52.21-.764.266a.75.75 0 0 1-.28-1.465c.13-.027.27-.07.378-.122.13-.062.24-.14.33-.218.89-.777.89-2.04 0-2.817ZM12 16.5a1.125 1.125 0 1 0 0-2.25 1.125 1.125 0 0 0 0 2.25Z" clip-rule="evenodd" />
            </svg>
            <span
                x-show="hubCollapsed && $wire.open && $wire.screen === 'create' && ! recording"
                x-cloak
                class="bg-warning-400 text-warning-950 absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] font-bold ring-2 ring-white dark:ring-gray-900"
                title="{{ $t('draft_badge') }}"
                data-assistance-draft-badge
            >
                1
            </span>
            <span
                x-show="recording"
                x-cloak
                class="bg-danger-600 dark:bg-danger-500 absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-gray-900"
                title="{{ $t('recording_badge') }}"
                aria-hidden="true"
            >
                ●
            </span>
        </button>
    </div>

    {{-- Keep panel in DOM while $open so Alpine can re-show it without waiting for Livewire morph. --}}
    @if ($open)
        {{-- Anchored above the FAB dock (right-6 bottom-6, h-14); no vertical centering. --}}
        <div
            x-show="! hubCollapsed"
            x-cloak
            class="pointer-events-none fixed inset-0 z-[25] flex items-end justify-end p-4 pb-[5.5rem]"
            role="dialog"
            aria-modal="false"
            aria-label="{{ $t('fab_open', ['brand' => $brandName]) }}"
        >
            <div class="pointer-events-auto relative flex max-h-[min(90dvh,calc(100dvh-10.5rem))] w-full max-w-md flex-col overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <header class="flex items-center justify-between gap-x-3 border-b border-gray-200 bg-white px-4 py-3 dark:border-white/10 dark:bg-gray-900">
                    <div class="min-w-0">
                        <p class="text-primary-600 dark:text-primary-400 text-xs font-medium tracking-wide uppercase">
                            {{ $t('kicker', ['brand' => $brandName]) }}
                        </p>
                        <h2 class="truncate text-base font-semibold text-gray-950 dark:text-white">
                            {{ $t('headline') }}
                        </h2>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <x-filament::icon-button
                            icon="heroicon-m-minus"
                            color="gray"
                            size="sm"
                            :label="$t('minimize')"
                            x-on:click="collapseHub()"
                        />
                        <x-filament::icon-button
                            icon="heroicon-m-x-mark"
                            color="gray"
                            size="sm"
                            :label="$t('close')"
                            x-on:click="closeHubLocal()"
                        />
                    </div>
                </header>

                <div class="flex-1 overflow-y-auto bg-gray-50 p-4 dark:bg-gray-950" wire:navigate:scroll>
                    @if ($screen === 'home')
                        <div class="space-y-2">
                            @foreach (array_values(array_filter([
                                $hasFaq ? [
                                    'action' => 'wire:click',
                                    'go' => 'faq',
                                    'title' => $t('home.faq'),
                                    'subtitle' => $t('home.faq_subtitle'),
                                    'icon' => 'heroicon-o-question-mark-circle',
                                    'iconBg' => 'bg-sky-100 text-sky-600 dark:bg-sky-500/15 dark:text-sky-300',
                                ] : null,
                                filled($helpCenterUrl) ? [
                                    'action' => 'href',
                                    'href' => $helpCenterUrl,
                                    'title' => $t('home.help_center'),
                                    'subtitle' => $t('home.help_center_subtitle'),
                                    'icon' => 'heroicon-o-book-open',
                                    'iconBg' => 'bg-violet-100 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
                                ] : null,
                                $hasNews ? [
                                    'action' => 'wire:click',
                                    'go' => 'news',
                                    'title' => $t('home.news'),
                                    'subtitle' => $t('home.news_subtitle'),
                                    'icon' => 'heroicon-o-sparkles',
                                    'iconBg' => 'bg-amber-100 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
                                ] : null,
                                [
                                    'action' => 'wire:click',
                                    'go' => 'tickets',
                                    'title' => $t('home.contact'),
                                    'subtitle' => $t('home.contact_subtitle'),
                                    'icon' => 'heroicon-o-chat-bubble-left-right',
                                    'iconBg' => 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300',
                                ],
                            ])) as $item)
                                @php
                                    $itemClass =
                                        'flex w-full items-start gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 text-left shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5';
                                @endphp
                                @if ($item['action'] === 'href')
                                    <a
                                        href="{{ $item['href'] }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="{{ $itemClass }}"
                                    >
                                        <span @class([
                                            'mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                                            $item['iconBg'],
                                        ])>
                                            <x-filament::icon :icon="$item['icon']" class="h-5 w-5" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</span>
                                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">
                                                {{ $item['subtitle'] }}
                                            </span>
                                        </span>
                                    </a>
                                @else
                                    <button type="button" wire:click="go('{{ $item['go'] }}')" class="{{ $itemClass }}">
                                        <span @class([
                                            'mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                                            $item['iconBg'],
                                        ])>
                                            <x-filament::icon :icon="$item['icon']" class="h-5 w-5" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="font-medium text-gray-950 dark:text-white">{{ $item['title'] }}</span>
                                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">
                                                {{ $item['subtitle'] }}
                                            </span>
                                        </span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @elseif ($screen === 'faq')
                        <div class="mb-4 flex items-center justify-between gap-2">
                            @if ($faqItem)
                                <x-filament::link wire:click="clearFaqItem" tag="button" color="gray">
                                    {{ $t('back') }}
                                </x-filament::link>
                            @elseif ($faqCategory)
                                <x-filament::link wire:click="clearFaqCategory" tag="button" color="gray">
                                    {{ $t('faq.categories_back') }}
                                </x-filament::link>
                            @else
                                <x-filament::link wire:click="go('home')" tag="button" color="gray">
                                    {{ $t('back') }}
                                </x-filament::link>
                            @endif
                            @if (filled($helpCenterUrl))
                                <x-filament::button
                                    tag="a"
                                    :href="$helpCenterUrl"
                                    target="_blank"
                                    rel="noopener"
                                    size="sm"
                                    color="gray"
                                    icon="heroicon-m-arrow-top-right-on-square"
                                >
                                    {{ $t('home.help_center') }}
                                </x-filament::button>
                            @endif
                        </div>

                        @unless ($faqItem)
                            <div class="mb-3">
                                <input
                                    type="search"
                                    wire:model.live.debounce.300ms="faqSearch"
                                    placeholder="{{ $t('faq.search') }}"
                                    class="fi-input focus:border-primary-500 focus:ring-primary-500 block w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white"
                                />
                            </div>
                        @endunless

                        @if ($faqItem)
                            <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $faqItem->category?->name }}</p>
                                <h3 class="mt-1 text-base font-semibold text-gray-950 dark:text-white">
                                    {{ $faqItem->question }}
                                </h3>
                                <div class="prose prose-sm dark:prose-invert mt-3 max-w-none text-gray-700 dark:text-gray-300">
                                    {!! str($faqItem->body)->sanitizeHtml() !!}
                                </div>
                                @foreach ($faqItem->mediaPaths() as $mediaPath)
                                    @php
                                        $url = \Illuminate\Support\Facades\Storage::disk(config('filament-assistance.faq_media_disk', 'public'))->url($mediaPath);
                                        $isVideo = str_ends_with(strtolower($mediaPath), '.mp4')
                                            || str_ends_with(strtolower($mediaPath), '.webm');
                                    @endphp
                                    <div class="mt-3">
                                        @if ($isVideo)
                                            <video
                                                controls
                                                class="max-h-56 w-full rounded-lg bg-black"
                                                src="{{ $url }}"
                                            ></video>
                                        @else
                                            <img
                                                src="{{ $url }}"
                                                alt=""
                                                class="max-h-56 w-full rounded-lg object-contain"
                                            />
                                        @endif
                                    </div>
                                @endforeach
                            </article>
                        @elseif (trim($faqSearch) !== '')
                            <h3 class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">{{ $t('faq.results') }}</h3>
                            @forelse ($faqResults as $result)
                                <button
                                    type="button"
                                    wire:click="openFaqItem({{ $result->id }})"
                                    class="mb-2 flex w-full flex-col rounded-xl border border-gray-200 bg-white px-4 py-3 text-left shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
                                >
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $result->category?->name }}</span>
                                    <span class="font-medium text-gray-950 dark:text-white">{{ $result->question }}</span>
                                </button>
                            @empty
                                <p class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-400">
                                    {{ $t('faq.no_results') }}
                                </p>
                            @endforelse
                        @elseif ($faqCategory)
                            <h3 class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">
                                {{ $faqCategory->name }}
                            </h3>
                            @foreach ($faqCategory->children as $child)
                                <button
                                    type="button"
                                    wire:click="openFaqCategory({{ $child->id }})"
                                    class="mb-2 flex w-full items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3 text-left shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
                                >
                                    <span class="font-medium text-gray-950 dark:text-white">{{ $child->name }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $child->published_items_count }}</span>
                                </button>
                            @endforeach
                            @foreach ($faqCategory->publishedItems as $item)
                                <button
                                    type="button"
                                    wire:click="openFaqItem({{ $item->id }})"
                                    class="mb-2 flex w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-left shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
                                >
                                    <span class="font-medium text-gray-950 dark:text-white">{{ $item->question }}</span>
                                </button>
                            @endforeach
                            @if ($faqCategory->children->isEmpty() && $faqCategory->publishedItems->isEmpty())
                                <p class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-400">
                                    {{ $t('faq.empty_category') }}
                                </p>
                            @endif
                        @else
                            <h3 class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">{{ $t('faq.categories') }}</h3>
                            @forelse ($faqRoots as $root)
                                <button
                                    type="button"
                                    wire:click="openFaqCategory({{ $root->id }})"
                                    class="mb-2 flex w-full items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3 text-left shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
                                >
                                    <span class="font-medium text-gray-950 dark:text-white">{{ $root->name }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $root->children_count + $root->published_items_count }}
                                    </span>
                                </button>
                            @empty
                                <p class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-400">
                                    {{ $t('faq.empty') }}
                                </p>
                            @endforelse
                        @endif
                    @elseif ($screen === 'news')
                        <x-filament::link wire:click="go('home')" tag="button" color="gray" class="mb-4">
                            {{ $t('back') }}
                        </x-filament::link>
                        <h3 class="mb-3 text-sm font-semibold text-gray-950 dark:text-white">{{ $t('home.news') }}</h3>
                        @forelse ($news as $note)
                            <article class="mb-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
                                <h4 class="font-medium text-gray-950 dark:text-white">{{ $note->title }}</h4>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $note->published_at?->isoFormat('LL') }}
                                </p>
                                <div class="mt-2 text-sm whitespace-pre-line text-gray-700 dark:text-gray-300">
                                    {{ $note->body }}
                                </div>
                            </article>
                        @empty
                            <p class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-400">
                                {{ $t('news.empty') }}
                            </p>
                        @endforelse
                    @elseif ($screen === 'tickets')
                        <div class="mb-4 flex items-center justify-between gap-2">
                            <x-filament::link wire:click="go('home')" tag="button" color="gray">
                                {{ $t('back') }}
                            </x-filament::link>
                            <x-filament::button wire:click="go('create')" size="sm" color="primary" icon="heroicon-m-plus">
                                {{ $t('tickets.new') }}
                            </x-filament::button>
                        </div>
                        <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">{{ auth()->user()?->email }}</p>
                        <div class="space-y-2">
                            @forelse ($tickets as $ticket)
                                <button
                                    type="button"
                                    wire:click="openTicket({{ $ticket->id }})"
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-left shadow-sm transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5"
                                >
                                    <span class="font-medium text-gray-950 dark:text-white">{{ $ticket->title }}</span>
                                    <span class="mt-2 flex flex-wrap items-center gap-2">
                                        <x-filament::badge :color="$ticket->status->getColor()" size="sm">
                                            {{ $ticket->status->getLabel() }}
                                        </x-filament::badge>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            {{ $ticket->created_at?->isoFormat('L LT') }}
                                        </span>
                                    </span>
                                </button>
                            @empty
                                <p class="rounded-xl border border-dashed border-gray-300 bg-white p-6 text-center text-sm text-gray-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-400">
                                    {{ $t('tickets.empty') }}
                                </p>
                            @endforelse
                        </div>
                    @elseif ($screen === 'create')
                        <x-filament::link wire:click="go('tickets')" tag="button" color="gray" class="mb-4">
                            {{ $t('back') }}
                        </x-filament::link>
                        <form
                            class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900"
                            @submit.prevent="submitTicket()"
                            x-init="
                                pageUrl = window.location.href;
                                userAgent = navigator.userAgent;
                                $wire.set('pageUrl', pageUrl);
                                $wire.set('userAgent', userAgent);
                            "
                        >
                            <div>
                                <label class="fi-fo-field-label-content text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $t('create.title') }}
                                </label>
                                <x-filament::input.wrapper class="mt-1">
                                    <x-filament::input type="text" wire:model="title" required />
                                </x-filament::input.wrapper>
                                @error('title')
                                    <p class="fi-fo-field-wrp-error-message text-danger-600 dark:text-danger-400 mt-1 text-sm">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>
                            <div>
                                <p class="fi-fo-field-label-content text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $t('create.mode') }}
                                </p>
                                <div class="mt-2 grid grid-cols-2 gap-2">
                                    @foreach (array_values(array_filter([
                                        ['value' => 'text', 'icon' => 'heroicon-o-bars-3-bottom-left'],
                                        ['value' => 'video', 'icon' => 'heroicon-o-video-camera'],
                                        ['value' => 'audio', 'icon' => 'heroicon-o-microphone'],
                                        ['value' => 'file', 'icon' => 'heroicon-o-paper-clip'],
                                    ], fn (array $option): bool => in_array($option['value'], $modes, true))) as $modeOption)
                                        @php
                                            $modeOption['label'] = $t('modes.'.$modeOption['value'].'.label');
                                            $modeOption['description'] = $t('modes.'.$modeOption['value'].'.description');
                                        @endphp
                                        <label @class([
                                            'flex cursor-pointer items-start gap-2.5 rounded-lg border px-3 py-2.5 text-sm transition',
                                            'border-primary-600 bg-primary-50 text-primary-700 ring-1 ring-primary-600 dark:border-primary-400 dark:bg-primary-400/10 dark:text-primary-300' => $mode === $modeOption['value'],
                                            'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-white/5' => $mode !== $modeOption['value'],
                                        ])>
                                            <input
                                                type="radio"
                                                wire:model.live="mode"
                                                value="{{ $modeOption['value'] }}"
                                                class="sr-only"
                                            />
                                            <span @class([
                                                'mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-md',
                                                'bg-primary-100 text-primary-700 dark:bg-primary-400/20 dark:text-primary-200' => $mode === $modeOption['value'],
                                                'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => $mode !== $modeOption['value'],
                                            ])>
                                                <x-filament::icon :icon="$modeOption['icon']" class="h-4 w-4" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block font-medium">{{ $modeOption['label'] }}</span>
                                                <span @class([
                                                    'mt-0.5 block text-xs leading-snug',
                                                    'text-primary-600/80 dark:text-primary-300/80' => $mode === $modeOption['value'],
                                                    'text-gray-500 dark:text-gray-400' => $mode !== $modeOption['value'],
                                                ])>
                                                    {{ $modeOption['description'] }}
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="fi-fo-field-label-content text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $t('create.description') }}
                                    @if (in_array($mode, ['text', 'file'], true))
                                        <span class="text-danger-600">*</span>
                                    @else
                                        <span class="font-normal text-gray-500">({{ $t('create.optional') }})</span>
                                    @endif
                                </label>
                                <x-filament::input.wrapper class="mt-1">
                                    <textarea
                                        wire:model="description"
                                        rows="4"
                                        class="fi-input block w-full border-none bg-transparent px-3 py-1.5 text-base text-gray-950 transition duration-75 outline-none placeholder:text-gray-400 focus:ring-0 disabled:text-gray-500 sm:text-sm sm:leading-6 dark:text-white dark:placeholder:text-gray-500"
                                    ></textarea>
                                </x-filament::input.wrapper>
                                @error('description')
                                    <p class="fi-fo-field-wrp-error-message text-danger-600 dark:text-danger-400 mt-1 text-sm">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                            @if ($mode === 'file')
                                <div>
                                    <label class="fi-fo-field-label-content text-sm font-medium text-gray-950 dark:text-white">
                                        {{ $t('create.file', ['max' => $maxUploadMb]) }}
                                    </label>
                                    <input
                                        type="file"
                                        wire:model="attachment"
                                        class="file:bg-primary-50 file:text-primary-700 dark:file:bg-primary-400/10 dark:file:text-primary-300 mt-2 block w-full text-sm text-gray-700 file:me-3 file:rounded-lg file:border-0 file:px-3 file:py-1.5 file:text-sm file:font-medium dark:text-gray-300"
                                        accept="image/*,application/pdf,video/*,audio/*"
                                    />
                                    @error('attachment')
                                        <p class="fi-fo-field-wrp-error-message text-danger-600 dark:text-danger-400 mt-1 text-sm">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                    <div wire:loading wire:target="attachment" class="mt-1 text-xs text-gray-500">
                                        {{ $t('uploading') }}
                                    </div>
                                </div>
                            @endif

                            @if ($mode === 'video' || $mode === 'audio')
                                <div class="rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm dark:border-white/10 dark:bg-white/5">
                                    <p class="font-medium text-gray-950 dark:text-white">{{ $t('create.recording', ['duration' => gmdate('i:s', $maxRecordingSeconds)]) }}</p>
                                    <p
                                        class="mt-1 font-mono text-2xl font-semibold text-gray-950 tabular-nums dark:text-white"
                                        x-show="recording"
                                        x-text="countdownLabel"
                                        x-cloak
                                    ></p>
                                    <p class="mt-1 text-gray-500 dark:text-gray-400" x-text="statusLabel"></p>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <span
                                            x-show="! recording && ! uploading && ! blobUrl"
                                            x-cloak
                                            class="flex flex-wrap gap-2"
                                        >
                                            <x-filament::button
                                                type="button"
                                                size="sm"
                                                color="primary"
                                                x-on:click="{{ $mode === 'video' ? 'startScreen(false)' : 'startMic(false)' }}"
                                            >
                                                {{ $t('create.start') }}
                                            </x-filament::button>
                                            <x-filament::button
                                                type="button"
                                                size="sm"
                                                color="gray"
                                                outlined
                                                x-on:click="{{ $mode === 'video' ? 'startScreen(true)' : 'startMic(true)' }}"
                                            >
                                                {{ $t('create.start_hidden') }}
                                            </x-filament::button>
                                        </span>
                                        <span x-show="recording" x-cloak>
                                            <x-filament::button
                                                type="button"
                                                size="sm"
                                                color="gray"
                                                x-on:click="stop()"
                                            >
                                                {{ $t('stop') }}
                                            </x-filament::button>
                                        </span>
                                        <span x-show="blobUrl && ! recording && ! uploading" x-cloak class="flex flex-wrap gap-2">
                                            <x-filament::button
                                                type="button"
                                                size="sm"
                                                color="primary"
                                                x-show="pendingFile && ! pendingRecordingPath"
                                                x-on:click="retryUpload()"
                                            >
                                                {{ $t('create.retry_upload') }}
                                            </x-filament::button>
                                            <x-filament::button
                                                type="button"
                                                size="sm"
                                                color="gray"
                                                outlined
                                                x-on:click="resetRecording()"
                                            >
                                                {{ $t('create.restart') }}
                                            </x-filament::button>
                                        </span>
                                    </div>
                                    <template x-if="blobUrl && modeKind === 'video'">
                                        <video class="mt-3 w-full rounded-lg" controls :src="blobUrl"></video>
                                    </template>
                                    <template x-if="blobUrl && modeKind === 'audio'">
                                        <audio class="mt-3 w-full" controls :src="blobUrl"></audio>
                                    </template>
                                    @error('attachment')
                                        <p class="fi-fo-field-wrp-error-message text-danger-600 dark:text-danger-400 mt-2 text-sm">
                                            {{ $message }}
                                        </p>
                                    @enderror
                                </div>
                            @endif

                            <x-filament::button
                                type="submit"
                                color="primary"
                                class="w-full justify-center"
                                wire:loading.attr="disabled"
                                x-bind:disabled="uploading || recording"
                            >
                                {{ $t('create.submit') }}
                            </x-filament::button>
                        </form>
                    @elseif ($screen === 'thread' && $activeTicket)
                        <x-filament::link wire:click="go('tickets')" tag="button" color="gray" class="mb-4">
                            {{ $t('back') }}
                        </x-filament::link>
                        <div class="mb-4">
                            <h3 class="font-semibold text-gray-950 dark:text-white">{{ $activeTicket->title }}</h3>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <x-filament::badge :color="$activeTicket->status->getColor()" size="sm">
                                    {{ $activeTicket->status->getLabel() }}
                                </x-filament::badge>
                                @if ($ticketUrl = $this->ticketUrl($activeTicket))
                                    <x-filament::link :href="$ticketUrl" size="sm">
                                        {{ $t('thread.open_full') }}
                                    </x-filament::link>
                                @endif
                            </div>
                        </div>
                        <div class="space-y-3">
                            @foreach ($activeTicket->messages->filter(fn ($m) => ! $m->is_internal || $isAgent) as $message)
                                @include('filament-assistance::partials.message', ['message' => $message, 'compact' => true])
                            @endforeach
                        </div>
                        <form
                            wire:submit="reply"
                            class="mt-4 space-y-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900"
                        >
                            @error('replyBody')
                                <p class="text-danger-600 dark:text-danger-400 text-sm">{{ $message }}</p>
                            @enderror
                            <x-filament::input.wrapper>
                                <textarea
                                    wire:model="replyBody"
                                    aria-label="{{ $t('thread.reply') }}"
                                    rows="3"
                                    required
                                    class="fi-input block w-full border-none bg-transparent px-3 py-1.5 text-base text-gray-950 transition duration-75 outline-none placeholder:text-gray-400 focus:ring-0 sm:text-sm sm:leading-6 dark:text-white dark:placeholder:text-gray-500"
                                ></textarea>
                            </x-filament::input.wrapper>
                            <x-filament::button type="submit" color="primary">{{ $t('thread.reply') }}</x-filament::button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

@script
    <script>
        const i18n = @js(__('filament-assistance::assistance.hub.js'));

        Alpine.data('filamentAssistanceHub', () => ({
            recording: false,
            uploading: false,
            blobUrl: null,
            statusLabel: i18n.ready,
            mediaRecorder: null,
            chunks: [],
            maxTimer: null,
            tickTimer: null,
            stream: null,
            maxSeconds: @js($maxRecordingSeconds),
            secondsLeft: @js($maxRecordingSeconds),
            countdownLabel: @js(gmdate('i:s', $maxRecordingSeconds)),
            /** Client-side guard mirroring the server upload cap. */
            maxUploadBytes: @js($maxUploadMb * 1024 * 1024),
            recordingUploadUrl: @js(route(\Pimeo\FilamentAssistance\FilamentAssistance::routeName('recordings.store'))),
            /** Signed path kept in Alpine and passed into createTicket on submit. */
            pendingRecordingPath: null,
            /** Last recorded File, kept after a failed upload so it can be re-sent. */
            pendingFile: null,
            /**
             * Local collapse — panel stays in DOM while $open; x-show uses this flag.
             * window flag survives a late minimizeHub morph that would re-init Alpine.
             */
            hubCollapsed: false,
            modeKind: @js($mode === 'audio' ? 'audio' : 'video'),
            init() {
                if (window.__filamentAssistanceHubForceOpen) {
                    this.hubCollapsed = false;
                } else {
                    this.hubCollapsed = Boolean(this.$wire.minimized);
                }
                this.$watch('$wire.mode', (value) => {
                    this.modeKind = value === 'audio' ? 'audio' : 'video';
                    this.resetRecording();
                });
                this.$watch('$wire.open', (value) => {
                    if (!value) {
                        window.__filamentAssistanceHubForceOpen = false;
                        this.hubCollapsed = false;
                        if (this.recording) {
                            this.resetRecording();
                        }
                    }
                });
                // Hub DOM is persisted across Filament SPA navigations — keep ticket context URL fresh.
                this._onNavigated = () => this.syncClientContext();
                document.addEventListener('livewire:navigated', this._onNavigated);
                this.syncClientContext();
            },
            onFabClick() {
                if (!this.$wire.open) {
                    this.revealHub();
                    this.$wire.openHub();
                    return;
                }
                if (this.hubCollapsed) {
                    this.revealHub();
                    this.$wire.expandHub();
                    return;
                }
                this.collapseHub();
            },
            revealHub() {
                window.__filamentAssistanceHubForceOpen = true;
                this.hubCollapsed = false;
            },
            collapseHub() {
                window.__filamentAssistanceHubForceOpen = false;
                this.hubCollapsed = true;
                this.$wire.minimizeHub();
            },
            closeHubLocal() {
                window.__filamentAssistanceHubForceOpen = false;
                this.hubCollapsed = false;
                this.$wire.closeHub();
            },
            destroy() {
                if (this._onNavigated) {
                    document.removeEventListener('livewire:navigated', this._onNavigated);
                }
            },
            syncClientContext() {
                if (!this.$wire.open) {
                    return;
                }
                const href = window.location.href;
                const ua = navigator.userAgent;
                if (this.$wire.pageUrl !== href) {
                    this.$wire.set('pageUrl', href);
                }
                if (this.$wire.userAgent !== ua) {
                    this.$wire.set('userAgent', ua);
                }
            },
            formatCountdown(seconds) {
                const m = Math.floor(seconds / 60);
                const s = seconds % 60;
                return `${m}:${String(s).padStart(2, '0')}`;
            },
            clearTimers() {
                if (this.maxTimer) {
                    clearTimeout(this.maxTimer);
                    this.maxTimer = null;
                }
                if (this.tickTimer) {
                    clearInterval(this.tickTimer);
                    this.tickTimer = null;
                }
            },
            preferredMimeType() {
                const candidates =
                    this.modeKind === 'video'
                        ? ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm']
                        : ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'];

                return candidates.find((type) => window.MediaRecorder?.isTypeSupported?.(type)) || '';
            },
            recorderOptions() {
                const options = {};
                const mimeType = this.preferredMimeType();
                if (mimeType) {
                    options.mimeType = mimeType;
                }
                if (this.modeKind === 'video') {
                    // ~0.8 Mbps → ~12 MB for 2 min.
                    options.videoBitsPerSecond = 800_000;
                    options.audioBitsPerSecond = 96_000;
                } else {
                    options.audioBitsPerSecond = 128_000;
                }

                return options;
            },
            async startScreen(hidePanel = false) {
                try {
                    this.stream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
                    this.beginRecorder(hidePanel);
                } catch (e) {
                    this.statusLabel = i18n.screen_denied;
                }
            },
            async startMic(hidePanel = false) {
                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    this.beginRecorder(hidePanel);
                } catch (e) {
                    this.statusLabel = i18n.mic_denied;
                }
            },
            beginRecorder(hidePanel = false) {
                this.chunks = [];
                this.clearTimers();
                this.secondsLeft = this.maxSeconds;
                this.countdownLabel = this.formatCountdown(this.secondsLeft);

                const options = this.recorderOptions();
                try {
                    this.mediaRecorder = new MediaRecorder(this.stream, options);
                } catch (e) {
                    this.mediaRecorder = new MediaRecorder(this.stream);
                }

                this.stream.getTracks().forEach((track) => {
                    track.addEventListener('ended', () => {
                        if (this.recording) {
                            this.stop();
                        }
                    });
                });

                this.mediaRecorder.ondataavailable = (e) => {
                    if (e.data?.size) {
                        this.chunks.push(e.data);
                    }
                };
                this.mediaRecorder.onerror = () => {
                    this.statusLabel = i18n.recorder_error;
                    this.recording = false;
                    this.clearTimers();
                };
                this.mediaRecorder.onstop = async () => {
                    const mime =
                        this.mediaRecorder?.mimeType ||
                        this.chunks[0]?.type ||
                        (this.modeKind === 'video' ? 'video/webm' : 'audio/webm');
                    const blob = new Blob(this.chunks, { type: mime });
                    this.stream?.getTracks().forEach((t) => t.stop());
                    this.stream = null;

                    if (blob.size === 0) {
                        this.statusLabel = i18n.empty;
                        this.revealHub();
                        this.$wire.expandHub();
                        return;
                    }

                    if (this.blobUrl) {
                        URL.revokeObjectURL(this.blobUrl);
                    }
                    this.blobUrl = URL.createObjectURL(blob);

                    if (blob.size > this.maxUploadBytes) {
                        this.statusLabel = i18n.too_large;
                        this.revealHub();
                        this.$wire.expandHub();
                        return;
                    }

                    // Upload via HTTP; expand hub if it was minimized for the walkthrough.
                    const file = new File([blob], 'recording.webm', { type: mime || 'audio/webm' });
                    await this.uploadRecording(file);
                };
                // 1s timeslice: flush chunks while the tab is backgrounded (duplicate / walkthrough).
                this.mediaRecorder.start(1000);
                this.recording = true;
                this.statusLabel = i18n.recording;
                if (hidePanel) {
                    window.__filamentAssistanceHubForceOpen = false;
                    this.hubCollapsed = true;
                    this.$wire.minimizeHub();
                }
                this.tickTimer = setInterval(() => {
                    if (this.secondsLeft <= 0) {
                        return;
                    }
                    this.secondsLeft -= 1;
                    this.countdownLabel = this.formatCountdown(this.secondsLeft);
                    if (this.secondsLeft <= 0) {
                        this.stop();
                    }
                }, 1000);
                this.maxTimer = setTimeout(() => this.stop(), this.maxSeconds * 1000);
            },
            stop() {
                this.clearTimers();
                if (this.mediaRecorder && this.recording) {
                    this.recording = false;
                    this.statusLabel = i18n.stopping;
                    if (this.mediaRecorder.state !== 'inactive') {
                        this.mediaRecorder.stop();
                    }
                }
            },
            csrfToken() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta?.content) {
                    return meta.content;
                }
                const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
                return match ? decodeURIComponent(match[1]) : '';
            },
            /**
             * POST the recording with XHR (upload progress). No overall deadline: a slow
             * uplink can need minutes for a 2-min video. Abort only when the transfer
             * stalls (no progress for STALL_MS) or the server never answers after the
             * body is sent.
             */
            postRecording(file) {
                const STALL_MS = 60_000;

                return new Promise((resolve, reject) => {
                    const formData = new FormData();
                    formData.append('file', file, file.name || 'recording.webm');

                    const xhr = new XMLHttpRequest();
                    let stallTimer = null;
                    const fail = (name) => {
                        clearTimeout(stallTimer);
                        const error = new Error(name);
                        error.name = name;
                        reject(error);
                    };
                    const armStallTimer = () => {
                        clearTimeout(stallTimer);
                        stallTimer = setTimeout(() => {
                            xhr.abort();
                            fail('AbortError');
                        }, STALL_MS);
                    };

                    xhr.open('POST', this.recordingUploadUrl);
                    xhr.withCredentials = true;
                    xhr.responseType = 'json';
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken());
                    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                    xhr.upload.onprogress = (e) => {
                        armStallTimer();
                        if (e.lengthComputable && e.total > 0) {
                            const percent = Math.min(100, Math.round((e.loaded / e.total) * 100));
                            this.statusLabel = `${i18n.uploading} ${percent} %`;
                        }
                    };
                    // Body fully sent: give the server one more stall window to answer.
                    xhr.upload.onload = () => armStallTimer();
                    xhr.onload = () => {
                        clearTimeout(stallTimer);
                        if (xhr.status < 200 || xhr.status >= 300) {
                            reject(new Error(`http-${xhr.status}`));
                            return;
                        }
                        resolve(xhr.response);
                    };
                    xhr.onerror = () => fail('NetworkError');

                    armStallTimer();
                    xhr.send(formData);
                });
            },
            async uploadRecording(file) {
                this.uploading = true;
                this.pendingFile = file;
                this.statusLabel = i18n.uploading;
                const sizeMo = (file.size / (1024 * 1024)).toFixed(1);

                try {
                    const payload = await this.postRecording(file);
                    const signedPath = payload?.path;
                    if (!signedPath) {
                        throw new Error('missing-path');
                    }

                    // Path in Alpine for createTicket(arg). Re-open via Alpine immediately
                    // (panel stays mounted while $open); sync Livewire for badge / server state.
                    this.pendingRecordingPath = signedPath;
                    this.pendingFile = null;
                    this.revealHub();
                    this.$wire.finishRecordingUpload(signedPath);
                    this.statusLabel = i18n.done;
                    this.uploading = false;
                    return true;
                } catch (e) {
                    this.uploading = false;
                    this.pendingRecordingPath = null;
                    this.revealHub();
                    this.$wire.expandHub();
                    if (e?.name === 'AbortError') {
                        this.statusLabel = i18n.timeout;
                    } else {
                        this.statusLabel = i18n.failed.replace(':size', sizeMo);
                    }
                    return false;
                }
            },
            /** Re-send the last recording after a failed upload, without recording again. */
            async retryUpload() {
                if (this.pendingFile && !this.uploading) {
                    await this.uploadRecording(this.pendingFile);
                }
            },
            async submitTicket() {
                if (this.uploading || this.recording) {
                    return;
                }
                await this.$wire.createTicket(this.pendingRecordingPath);
            },
            resetRecording() {
                this.stop();
                this.uploading = false;
                this.pendingRecordingPath = null;
                this.pendingFile = null;
                if (this.blobUrl) {
                    URL.revokeObjectURL(this.blobUrl);
                }
                this.blobUrl = null;
                this.chunks = [];
                this.secondsLeft = this.maxSeconds;
                this.countdownLabel = this.formatCountdown(this.secondsLeft);
                this.statusLabel = i18n.ready;
                this.$wire.set('attachment', null);
                this.$wire.set('recordingSignedPath', null);
            },
        }));
    </script>
@endscript
