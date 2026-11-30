{{-- CHG-192: registrar una interacción. Requiere RecordsInteractions. --}}
<x-ui.form-dialog :open="$showInteractionForm" close="$set('showInteractionForm', false)" submit-action="saveInteraction"
                  :title="($editingInteractionId ? 'Editar interacción con ' : 'Registrar interacción con ').$this->interactionPersonName()" icon="bi-chat-heart" id="relationship-interaction-dialog">
    <div class="d-flex flex-column gap-3">
        <x-ui.choice-chips name="interactionType" label="¿Qué pasó?" :multiple="false" :options="$this->interactionTypes()" />
        <x-ui.field name="interactionDate" type="date" label="Fecha" :max="today()->toDateString()" wire:model="interactionDate" />
        @if ($moods = $this->interactionMoods())
            <x-ui.select name="interactionMood" label="¿Cómo te sentiste? (opcional)" placeholder="Sin registrar" :options="$moods" :selected="$interactionMood" wire:model="interactionMood" />
        @endif
        <x-ui.textarea name="interactionNote" label="Nota (opcional)" wire:model="interactionNote" rows="3" />
    </div>
</x-ui.form-dialog>

@if ($lastInteraction)
    <x-ui.snackbar wire:key="interaction-{{ $lastInteraction['id'] }}">
        {{ ($lastInteraction['type'] ?? 'Contacto') === 'Mensaje' ? 'Contacto' : ($lastInteraction['type'] ?? 'Contacto') }} con {{ $lastInteraction['name'] }} registrado
        <x-slot:actions>
            <x-ui.action variant="text" wire:click="detailInteraction">Agregar detalle</x-ui.action>
            <x-ui.action variant="text" wire:click="undoInteraction">Deshacer</x-ui.action>
            <x-ui.icon-action icon="bi-x-lg" size="sm" label="Cerrar aviso" wire:click="$set('lastInteraction', null)" />
        </x-slot:actions>
    </x-ui.snackbar>
@endif
