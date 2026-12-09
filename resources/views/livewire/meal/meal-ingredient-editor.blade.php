<div>
    <x-ui.action variant="filled" accent="module" shape="rectangle" wire:click="openForm">Editar</x-ui.action>
    @include('livewire.meal._ingredient-editor')
    @if ($showForm)
        <livewire:meal.store-catalog />
    @endif
</div>
