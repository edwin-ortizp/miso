{{-- CHG-195: agregar o editar un objetivo. Se abre con $dispatch('goal-editor', {action, id}). --}}
<div x-data="ltFormEditor($wire, @js($defaults), {openForm: 'showForm'})"
     @goal-editor.window="openEditor($event.detail)">
    @include('livewire.goal.goal-dialog', ['dialogState' => '$wire.showForm'])
</div>
