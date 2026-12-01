<x-mail::message>
# {{ __('filament-assistance::assistance.mail.created.title') }}

{{ __('filament-assistance::assistance.mail.created.body', ['title' => $ticket->title, 'creator' => $ticket->creator?->name ?? '—']) }}

@if ($ticket->page_url)
{{ __('filament-assistance::assistance.mail.page', ['url' => $ticket->page_url]) }}
@endif

@if ($url)
<x-mail::button :url="$url">
{{ __('filament-assistance::assistance.mail.open') }}
</x-mail::button>
@endif
</x-mail::message>
