<x-filament-panels::page>
    {{ $this->content }}

    <div class="mt-8 space-y-4">
        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
            {{ __('filament-assistance::assistance.thread.conversation') }}
        </h2>

        @forelse ($this->visibleMessages as $message)
            @include('filament-assistance::partials.message', ['message' => $message])
        @empty
            <p class="text-sm text-gray-500">{{ __('filament-assistance::assistance.thread.empty') }}</p>
        @endforelse

        <form
            wire:submit="submitReply"
            class="space-y-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-gray-900"
        >
            <label for="fa-reply-body" class="block text-sm font-medium text-gray-950 dark:text-white">
                {{ __('filament-assistance::assistance.thread.reply') }}
            </label>
            <x-filament::input.wrapper>
                <textarea
                    id="fa-reply-body"
                    wire:model="replyBody"
                    rows="4"
                    required
                    class="fi-input block w-full border-none bg-transparent px-3 py-1.5 text-base text-gray-950 outline-none focus:ring-0 sm:text-sm sm:leading-6 dark:text-white"
                ></textarea>
            </x-filament::input.wrapper>
            @if ($this->canWriteInternalNote())
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <x-filament::input.checkbox wire:model="replyInternal" />
                    {{ __('filament-assistance::assistance.thread.internal_toggle') }}
                </label>
            @endif
            <div>
                <x-filament::button type="submit" color="primary">
                    {{ __('filament-assistance::assistance.actions.send') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
