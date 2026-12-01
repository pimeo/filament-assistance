<x-mail::message>
# {{ __('filament-assistance::assistance.mail.status.title') }}

{{ __('filament-assistance::assistance.mail.status.body', ['title' => $ticket->title, 'from' => $fromLabel, 'to' => $toLabel]) }}

@if ($url)
<x-mail::button :url="$url">
{{ __('filament-assistance::assistance.mail.open') }}
</x-mail::button>
@endif
</x-mail::message>
