@props([
    'limit' => 10,
])
@php
    $user = auth()->user();
    $unreadTickets = app(\Pimeo\FilamentAssistance\Services\UnreadSupportReplies::class)->forUser($user, (int) $limit);
@endphp

{{--
    Unstyled-by-design widget for non-Filament layouts (public site…): it only
    ships structural utility classes. Override the view or pass attributes to theme it.
--}}
@if ($unreadTickets->isNotEmpty())
    <div
        {{ $attributes->merge(['class' => 'fixed bottom-6 left-4 z-40 w-[min(100%-2rem,20rem)]']) }}
        data-assistance-unread-widget
        x-data="{ open: false }"
    >
        <div
            x-show="open"
            x-cloak
            x-transition
            id="assistance-unread-panel"
            class="mb-3 overflow-hidden rounded-2xl border bg-white shadow-lg"
            role="dialog"
            aria-label="{{ __('filament-assistance::assistance.unread.title') }}"
        >
            <div class="flex items-center justify-between border-b px-4 py-3">
                <p class="text-sm font-semibold">{{ __('filament-assistance::assistance.unread.title') }}</p>
                <button type="button" @click="open = false" aria-label="{{ __('filament-assistance::assistance.actions.close') }}">✕</button>
            </div>
            <ul class="max-h-64 divide-y overflow-y-auto">
                @foreach ($unreadTickets as $ticket)
                    @php($url = \Pimeo\FilamentAssistance\FilamentAssistance::ticketUrl($ticket))
                    @if ($url)
                        <li>
                            <a href="{{ $url }}" class="block px-4 py-3 text-sm hover:bg-gray-50">
                                <span class="font-medium">{{ $ticket->title }}</span>
                                <span class="mt-0.5 block text-xs opacity-70">{{ __('filament-assistance::assistance.unread.open') }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>

        <button
            type="button"
            @click="open = ! open"
            class="inline-flex items-center gap-2 rounded-full px-4 py-3 text-sm font-medium shadow-lg"
            :aria-expanded="open.toString()"
            aria-controls="assistance-unread-panel"
        >
            {{ trans_choice('filament-assistance::assistance.unread.count', $unreadTickets->count(), ['count' => $unreadTickets->count()]) }}
        </button>
    </div>
@endif
