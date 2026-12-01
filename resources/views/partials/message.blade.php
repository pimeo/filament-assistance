@php
    /** @var \Pimeo\FilamentAssistance\Models\SupportMessage $message */
    $compact = $compact ?? false;
@endphp
<div @class([
    'rounded-xl border shadow-sm',
    'p-3 text-sm' => $compact,
    'p-4' => ! $compact,
    'border-warning-300 bg-warning-50 dark:border-warning-700 dark:bg-warning-950/40' => $message->is_internal,
    'border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900' => ! $message->is_internal,
])>
    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $message->author?->name ?? '—' }}</span>
        <span>· {{ $message->created_at?->timezone(config('app.timezone'))->isoFormat('L LT') }}</span>
        @if ($message->is_internal)
            <x-filament::badge color="warning" size="sm">
                {{ __('filament-assistance::assistance.thread.internal_badge') }}
            </x-filament::badge>
        @endif
    </p>
    {{-- Plain text, escaped: user input must never be rendered as HTML. --}}
    <div class="mt-1 text-gray-800 whitespace-pre-wrap break-words dark:text-gray-200">{{ $message->body }}</div>
    @foreach ($message->attachments as $attachment)
        @include('filament-assistance::partials.attachment', ['attachment' => $attachment])
    @endforeach
</div>
