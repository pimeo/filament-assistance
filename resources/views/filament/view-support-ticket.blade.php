<x-filament-panels::page>
    {{ $this->content }}

    <div class="mt-8 space-y-4">
        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
            {{ __('filament-assistance::assistance.thread.conversation') }}
        </h2>

        @forelse ($this->visibleMessages as $message)
            @include('filament-assistance::partials.message', ['message' => $message, 'withActions' => true])
        @empty
            <p class="text-sm text-gray-500">{{ __('filament-assistance::assistance.thread.empty') }}</p>
        @endforelse

        <form
            wire:submit="submitReply"
            class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900"
        >
            @if ($quoted = $this->quotedMessage)
                <div class="flex items-start justify-between gap-2 border-s-4 border-primary-500 bg-gray-50 p-2 ps-3 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-300">
                    <div>
                        <span class="font-medium">{{ __('filament-assistance::assistance.thread.replying_to', ['name' => $quoted->author?->name ?? '—']) }}</span>
                        <span class="block">{{ $quoted->excerpt(160) }}</span>
                    </div>
                    <x-filament::icon-button
                        icon="heroicon-o-x-mark"
                        color="gray"
                        size="sm"
                        :label="__('filament-assistance::assistance.actions.cancel_quote')"
                        wire:click="cancelQuote"
                    />
                </div>
            @endif

            {{ $this->replyForm }}

            <div>
                <x-filament::button type="submit" color="primary">
                    {{ __('filament-assistance::assistance.actions.send') }}
                </x-filament::button>
            </div>
        </form>

    </div>
</x-filament-panels::page>
