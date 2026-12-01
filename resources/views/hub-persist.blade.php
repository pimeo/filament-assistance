{{-- Survives Filament ->spa() / wire:navigate so a ticket draft or recording stays open while navigating. --}}
@persist('filament-assistance-hub')
    @livewire('filament-assistance-hub', ['panelId' => filament()->getCurrentPanel()?->getId()])
@endpersist
