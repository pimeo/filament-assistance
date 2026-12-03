@php
    /** @var \Pimeo\FilamentAssistance\Models\SupportMessage $message */
    $compact = $compact ?? false;
    // Message actions (quote / edit / delete) only exist on the full ticket page.
    $withActions = $withActions ?? false;
    $quoted = $message->replyTo;
    $showQuote = $quoted !== null
        && (! $quoted->is_internal || \Pimeo\FilamentAssistance\FilamentAssistance::access()->isAgent(auth()->user()));
@endphp
<div
    id="support-message-{{ $message->getKey() }}"
    @class([
        'rounded-xl border shadow-sm',
        'p-3 text-sm' => $compact,
        'p-4' => ! $compact,
        'border-warning-300 bg-warning-50 dark:border-warning-700 dark:bg-warning-950/40' => $message->is_internal,
        'border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900' => ! $message->is_internal,
    ])
>
    <div class="flex items-start justify-between gap-2">
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
            <span class="font-medium text-gray-800 dark:text-gray-200">{{ $message->author?->name ?? '—' }}</span>
            <span>· {{ $message->created_at?->timezone(config('app.timezone'))->isoFormat('L LT') }}</span>
            @if ($message->edited_at)
                <span title="{{ $message->edited_at->timezone(config('app.timezone'))->isoFormat('L LT') }}">
                    · {{ __('filament-assistance::assistance.thread.edited') }}
                </span>
            @endif
            @if ($message->is_internal)
                <x-filament::badge color="warning" size="sm">
                    {{ __('filament-assistance::assistance.thread.internal_badge') }}
                </x-filament::badge>
            @endif
        </p>
        @if ($withActions)
            <div class="flex shrink-0 items-center gap-1">
                <x-filament::icon-button
                    icon="heroicon-o-chat-bubble-bottom-center-text"
                    color="gray"
                    size="sm"
                    :label="__('filament-assistance::assistance.actions.quote')"
                    :tooltip="__('filament-assistance::assistance.actions.quote')"
                    wire:click="quote({{ $message->getKey() }})"
                />
                {{ ($this->editMessageAction)(['message' => $message->getKey()]) }}
                {{ ($this->deleteMessageAction)(['message' => $message->getKey()]) }}
            </div>
        @endif
    </div>
    @if ($showQuote)
        <a
            href="#support-message-{{ $quoted->getKey() }}"
            class="mt-2 block border-s-4 border-gray-300 ps-3 text-xs text-gray-600 hover:text-gray-900 dark:border-white/20 dark:text-gray-400 dark:hover:text-white"
        >
            <span class="font-medium">{{ __('filament-assistance::assistance.thread.replying_to', ['name' => $quoted->author?->name ?? '—']) }}</span>
            <span class="block">{{ $quoted->excerpt(160) }}</span>
        </a>
    @endif
    {{-- renderedBody() escapes plain text and sanitizes rich-text HTML. --}}
    <div @class([
        'mt-1 break-words text-gray-800 dark:text-gray-200',
        'fi-prose prose prose-sm max-w-none dark:prose-invert' => $message->is_html,
    ])>{{ $message->renderedBody() }}</div>
    @foreach ($message->attachments as $attachment)
        @include('filament-assistance::partials.attachment', ['attachment' => $attachment])
    @endforeach
</div>
