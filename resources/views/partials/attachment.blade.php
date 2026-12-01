@php
    /** @var \Pimeo\FilamentAssistance\Models\SupportAttachment $attachment */
    $playUrl = route(\Pimeo\FilamentAssistance\FilamentAssistance::routeName('attachments.show'), $attachment);
    $downloadUrl = route(\Pimeo\FilamentAssistance\FilamentAssistance::routeName('attachments.download'), $attachment);
@endphp
<div class="fa-attachment mt-2 space-y-1">
    @if ($attachment->isVideo() && $attachment->isInlineSafe())
        <video class="mt-1 w-full max-w-md rounded-lg bg-black" controls preload="metadata" src="{{ $playUrl }}">
            {{ __('filament-assistance::assistance.attachment.no_video') }}
        </video>
    @elseif ($attachment->isAudio() && $attachment->isInlineSafe())
        <audio class="mt-1 w-full" controls preload="metadata" src="{{ $playUrl }}"></audio>
    @elseif ($attachment->isImage())
        <a href="{{ $playUrl }}" target="_blank" rel="noopener" class="block">
            <img
                src="{{ $playUrl }}"
                alt="{{ $attachment->original_name }}"
                class="mt-1 max-h-48 max-w-full rounded-lg border border-gray-200 object-contain dark:border-white/10"
            />
        </a>
    @endif
    <p class="text-xs text-gray-500 dark:text-gray-400">
        <x-filament::link :href="$downloadUrl" size="sm">
            {{ __('filament-assistance::assistance.attachment.download', ['name' => $attachment->original_name]) }}
        </x-filament::link>
        <span>({{ \Illuminate\Support\Number::fileSize($attachment->size_bytes, precision: 1) }})</span>
    </p>
</div>
