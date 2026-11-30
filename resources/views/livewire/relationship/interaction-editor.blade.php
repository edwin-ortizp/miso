{{-- CHG-192/195: registrar o editar una interacción. Se abre con $dispatch('interaction-editor', {action, id, prefill}). --}}
<div x-data="ltFormEditor($wire, @js($defaults), {openInteraction: 'showInteractionForm', editInteraction: 'showInteractionForm'})"
     @interaction-editor.window="openEditor($event.detail)">
    <x-ui.form-dialog state="$wire.showInteractionForm" close="closeInteraction" submit-action="saveInteraction"
                      title-expression="($wire.editingInteractionId ? 'Editar interacción' : 'Registrar interacción') + ($wire.personName ? ' con ' + $wire.personName : '')"
                      :title="($editingInteractionId ? 'Editar interacción' : 'Registrar interacción').($personName ? ' con '.$personName : '')"
                      icon="bi-chat-heart" id="relationship-interaction-dialog">
        <div class="d-flex flex-column gap-3">
            <x-ui.choice-chips name="interactionType" label="¿Qué pasó?" :multiple="false" :options="$this->interactionTypes" />
            <x-ui.field name="interactionDate" type="date" label="Fecha" :max="today()->toDateString()" wire:model="interactionDate" />
            @if ($interactionPersonId && ($moods = $this->interactionMoods))
                <x-ui.select name="interactionMood" label="¿Cómo te sentiste? (opcional)" placeholder="Sin registrar" :options="$moods" :selected="$interactionMood" wire:model="interactionMood" />
            @endif
            <x-ui.textarea name="interactionNote" label="Nota (opcional)" wire:model="interactionNote" rows="3" />
        </div>
    </x-ui.form-dialog>
</div>
