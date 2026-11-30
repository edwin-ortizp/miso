{{-- CHG-192: contacto rápido con Deshacer. Requiere RecordsInteractions.
     CHG-195: el diálogo es un componente aparte; se abre con $dispatch('interaction-editor', …). --}}
<livewire:relationship.interaction-editor wire:key="relationship-interaction-editor" />

@if ($lastInteraction)
    {{-- CHG-195: Deshacer y Cerrar ocultan el aviso en el acto; cerrar no llama al servidor. --}}
    <x-ui.snackbar wire:key="interaction-{{ $lastInteraction['id'] }}" x-data>
        {{ ($lastInteraction['type'] ?? 'Contacto') === 'Mensaje' ? 'Contacto' : ($lastInteraction['type'] ?? 'Contacto') }} con {{ $lastInteraction['name'] }} registrado
        <x-slot:actions>
            <x-ui.action variant="text" wire:click="detailInteraction">Agregar detalle</x-ui.action>
            <x-ui.action variant="text" wire:click="undoInteraction" x-on:click="$root.style.display = 'none'">Deshacer</x-ui.action>
            <x-ui.icon-action icon="bi-x-lg" size="sm" label="Cerrar aviso" x-on:click="$root.style.display = 'none'; $wire.$set('lastInteraction', null, false)" />
        </x-slot:actions>
    </x-ui.snackbar>
@endif
