@php
    $localEditor = $localEditor ?? false;
    $bulkEditor = $bulkEditor ?? false;
@endphp
<x-ui.form-dialog :open="$showForm" :state="$localEditor ? 'showDialog' : null"
    :id="$dialogId" :title="$dialogTitle ?? 'Editar tarea'" icon="bi-list-task" module="tasks"
    :expanded="$expandedDialog ?? false" :focus-errors="$localEditor && ! $bulkEditor" :section-event="$localEditor && ! $bulkEditor" class="task-properties-dialog" close="closeForm" submit-action="save"
    :validation-state="$localEditor ? 'submitted' : null"
    :title-expression="$localEditor && ! $bulkEditor ? '$wire.editingId ? \'Editar tarea\' : \'Nueva tarea\'' : null"
    :sections="[
        'basic' => ['label' => 'Información básica', 'icon' => 'bi-file-earmark-text', 'error' => $errors->hasAny(['title', 'bulkTitles'])],
        'privacy' => ['label' => 'Privacidad', 'icon' => 'bi-lock'],
        'schedule' => ['label' => 'Programación', 'icon' => 'bi-calendar3', 'error' => $errors->hasAny(['startDate', 'endDate', 'startTime', 'endTime', 'scheduleLocked'])],
        ...(! $bulkEditor ? ['reminders' => ['label' => 'Recordatorios', 'icon' => 'bi-bell', 'error' => $errors->hasAny(['reminders', 'reminders.*'])]] : []),
        ...(isset($relationOptions) && ! $bulkEditor ? ['relations' => ['label' => 'Relacionado', 'icon' => 'bi-link-45deg', 'error' => $errors->hasAny(['relations', 'relations.*.id'])]] : []),
    ]">
    @if ($localEditor && ! $bulkEditor)
        <x-slot:headerActions>
            <button type="button" class="md-btn-text" x-show="$wire.editingId && !editingContent" @click="beginContentEdit()" aria-label="Editar" title="Editar"><i class="bi bi-pencil" aria-hidden="true"></i> Editar</button>
        </x-slot:headerActions>
    @endif
    @if ($localEditor && ! $bulkEditor)
        <p class="md-body-small" role="status" x-data="{ pendingChanges: false }" x-show="pendingChanges" x-cloak
            x-on:miso-form-state.document.capture="if ($event.target === $el.closest('form')) pendingChanges = $event.detail.dirty">
            Cambios pendientes de guardar
        </p>
    @endif
    <div class="task-properties-layout">
        <aside class="task-properties-panel lt-cm-form" aria-label="Propiedades de la tarea">
            @if (! $bulkEditor && $editingId)
                <div x-show="$wire.editingId" x-cloak>
                    <x-ui.task-code :code="\App\Models\Task::find($editingId)?->code" :copy="true" />
                </div>
            @endif
            <x-ui.category-select name="category" :id="$dialogId.'-category'" :options="$categories" wire:model="category" />
            @if (! $bulkEditor && isset($statusOptions))
                <x-ui.select name="statusId" label="Estado" :id="$dialogId.'-status'" :options="$statusOptions"
                    :placeholder="$editingId ? 'Conservar estado actual' : 'Estado inicial (por hacer)'" wire:model="statusId" />
            @endif
            <x-ui.select name="priority" label="Prioridad" :id="$dialogId.'-priority'" :options="$priorities" placeholder="Sin prioridad" wire:model="priority" />
            <x-ui.select name="size" label="Tamaño" :id="$dialogId.'-size'" :options="$sizes" placeholder="Sin tamaño" wire:model="size" />
            @if (! $bulkEditor)<x-ui.field name="estimatedTime" label="Tiempo estimado (min)" type="number" min="0" :id="$dialogId.'-estimate'" wire:model.live.blur="estimatedTime" />@endif
            @if ($localEditor && ! $bulkEditor)
                <section class="task-focus-block" aria-label="Foco">
                    <h3 class="md-title-small">Foco</h3>
                    @if ($focusAvailable)
                        <p class="md-body-small">{{ $focusSummary?->sessions ?? 0 }} sesiones · {{ intdiv((int) ($focusSummary?->seconds ?? 0), 60) }} min</p>
                    @else
                        <p class="md-body-small">Foco estará disponible al actualizar la base de datos.</p>
                    @endif
                    <p class="md-body-small" x-show="!$wire.editingId">Guarda la tarea antes de usar Foco.</p>
                    <button type="button" class="md-btn-text" x-show="!$wire.editingId" disabled><i class="bi bi-stopwatch" aria-hidden="true"></i> Foco</button>
                    <div x-show="$wire.editingId" @if(! $focusAvailable) hidden @endif><x-ui.menu label="Opciones de foco" icon="bi-stopwatch" align="end">
                        <x-ui.menu-item icon="bi-play-circle" x-bind:disabled="!$wire.editingId" @click="$dispatch('task-focus-timer', { taskId: $wire.editingId, durationMinutes: focusDuration(), start: false })">Iniciar temporizador</x-ui.menu-item>
                        <x-ui.menu-item icon="bi-clock-history" x-bind:disabled="!$wire.editingId" @click="$dispatch('task-focus-manual', { taskId: $wire.editingId, durationMinutes: focusDuration() })">Registrar tiempo trabajado</x-ui.menu-item>
                    </x-ui.menu></div>
                </section>
            @endif
        </aside>
        <fieldset class="task-properties-content" @if($localEditor && ! $bulkEditor) :disabled="!editingContent" @endif>
            @unless ($bulkEditor)
                <x-ui.form-dialog-section name="reminders" title="Recordatorios">
                    @include('livewire.notifications.reminder-fields')
                </x-ui.form-dialog-section>
            @endunless
            <x-ui.form-dialog-section name="basic" title="Información básica">
                <div class="lt-cm-form">
                    @if ($bulkEditor)
                        <x-ui.textarea name="bulkTitles" label="Tareas" :id="$dialogId.'-bulk-titles'" rows="6" wire:model="bulkTitles"
                            help="Una tarea por línea. Los campos comunes se aplican a todas." />
                    @else
                        @if ($localEditor && ! $editingId)
                            {{-- CHG-221: un renglón que llena los campos de abajo; solo al crear. --}}
                            <div x-show="!$wire.editingId" wire:ignore>
                                <x-ui.quick-capture :id="$dialogId.'-quick-capture'" label="Escribe tu tarea" clear-on="task-editor" />
                            </div>
                        @endif
                        <x-ui.field name="title" label="Título" :id="$dialogId.'-task-title'" wire:model="title" required />
                    @endif
                    @include('partials.markdown-editor', [
                        'model' => 'description', 'mode' => 'descriptionMode', 'modeValue' => $descriptionMode,
                        'content' => $description, 'id' => $dialogId.'-description', 'deferred' => $localEditor,
                        'placeholder' => 'Detalles de la tarea. Admite Markdown.',
                    ])
                    @if ($showCompletionAction ?? false)
                        <div><button type="button" wire:click="toggleComplete('{{ $editingId }}')" class="md-btn-text"><i class="bi bi-{{ $completed ? 'arrow-counterclockwise' : 'check2-circle' }}" aria-hidden="true"></i> {{ $completed ? 'Reabrir' : 'Completar' }}</button></div>
                    @endif
                </div>
            </x-ui.form-dialog-section>
            <x-ui.form-dialog-section name="privacy" title="Privacidad">
                <label class="md-checkbox"><input type="checkbox" wire:model="isPrivate"><i class="bi bi-lock" aria-hidden="true"></i> Tarea privada</label>
            </x-ui.form-dialog-section>
            <x-ui.form-dialog-section name="schedule" title="Programación">
                <div class="lt-cm-form">
                    @include('livewire.task.partials.schedule-fields', ['idPrefix' => $dialogId, 'startModel' => 'startDate', 'startTimeModel' => 'startTime', 'endModel' => 'endDate', 'endTimeModel' => 'endTime', 'durationAction' => 'applyDuration', 'lockModel' => 'scheduleLocked'])
                    @if ($showRecurrenceFields ?? false)
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            @if ($localEditor ?? false)
                                <label class="md-checkbox"><input type="checkbox" wire:model="isRecurrent"><i class="bi bi-arrow-repeat"></i> Tarea recurrente</label>
                                <div x-show="$wire.isRecurrent">
                                    <span class="d-inline-flex align-items-center gap-1" x-show="$wire.nativeRecurrenceRule">
                                        <span class="md-chip-tonal" x-text="$wire.nativeRecurrenceRule" title="Regla del calendario; usa Cambiar para reemplazarla"></span>
                                        <button type="button" class="md-btn-text md-btn--sm" x-on:click="$wire.set('nativeRecurrenceRule', '', false)">Cambiar</button>
                                    </span>
                                    <div class="md-text-field lt-cm-field--sm" x-show="!$wire.nativeRecurrenceRule"><input type="number" min="1" wire:model="recurrenceIntervalDays" placeholder=" " id="{{ $dialogId }}-recurrence-days"><label for="{{ $dialogId }}-recurrence-days">Repetir cada (días)</label></div>
                                </div>
                            @else
                            <label class="md-checkbox"><input type="checkbox" wire:model.live="isRecurrent"><i class="bi bi-arrow-repeat"></i> Tarea recurrente</label>
                            @if ($isRecurrent)
                                @if (($nativeRecurrenceRule ?? '') !== '')
                                    <span class="md-chip-tonal" title="Regla del calendario; usa Cambiar para reemplazarla"><i class="bi bi-calendar2-week"></i> {{ $nativeRecurrenceRule }}</span>
                                    <button type="button" class="md-btn-text md-btn--sm" wire:click="$set('nativeRecurrenceRule', '')">Cambiar</button>
                                @else
                                    <div class="md-text-field lt-cm-field--sm"><input type="number" min="1" wire:model="recurrenceIntervalDays" placeholder=" " id="{{ $dialogId }}-recurrence-days"><label for="{{ $dialogId }}-recurrence-days">Repetir cada (días)</label></div>
                                @endif
                            @endif
                            @endif
                        </div>
                    @endif
                </div>
            </x-ui.form-dialog-section>
            @if (isset($relationOptions) && ! $bulkEditor)
                <x-ui.form-dialog-section name="relations" title="Relacionado">
                    <div class="lt-cm-form">
                        @foreach ($relations as $index => $relation)
                            <div class="row g-2 align-items-center" wire:key="task-relation-{{ $index }}">
                                <div class="col-5">
                                    <x-ui.combobox :name="'relations.'.$index.'.type'" label="Módulo" :id="$dialogId.'-relation-type-'.$index"
                                        :options="$relationModules" placeholder="Elige un módulo" wire:model.live="relations.{{ $index }}.type" />
                                </div>
                                {{-- Las opciones del combobox se fijan al iniciar Alpine: cambiar de módulo debe recrearlo. --}}
                                <div class="col" wire:key="task-relation-{{ $index }}-{{ $relation['type'] ?? '' }}-picker">
                                    <x-ui.combobox :name="'relations.'.$index.'.id'" label="Relación" :id="$dialogId.'-relation-id-'.$index"
                                        :options="$relationOptions[$relation['type'] ?? ''] ?? []" placeholder="Sin relación"
                                        :empty="($relation['type'] ?? '') === '' ? 'Elige primero un módulo' : 'Sin resultados'"
                                        wire:model="relations.{{ $index }}.id" />
                                </div>
                                <div class="col-auto">
                                    <x-ui.icon-action icon="bi-x-lg" label="Quitar relación" wire:click="removeRelation({{ $index }})" />
                                </div>
                            </div>
                        @endforeach
                        <div><button type="button" wire:click="addRelation" class="md-btn-text"><i class="bi bi-plus-lg" aria-hidden="true"></i> Añadir relación</button></div>
                    </div>
                </x-ui.form-dialog-section>
            @endif
        </fieldset>
    </div>
</x-ui.form-dialog>
