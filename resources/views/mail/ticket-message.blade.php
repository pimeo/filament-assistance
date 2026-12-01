<x-mail::message>
# {{ __('filament-assistance::assistance.mail.message.title') }}

{{ __('filament-assistance::assistance.mail.message.body', ['title' => $ticket->title]) }}

<x-mail::panel>
{{ $excerpt }}
</x-mail::panel>

@if ($url)
<x-mail::button :url="$url">
{{ __('filament-assistance::assistance.mail.open') }}
</x-mail::button>
@endif
</x-mail::message>
