{{-- CHG-195: registrar o editar ejercicio. Se abre con $dispatch('exercise-editor', {action, id}). --}}
<div x-data="ltFormEditor($wire, @js($defaults), {openForm: 'showForm', openWithType: 'showForm'})"
     @exercise-editor.window="openEditor($event.detail)">
    <x-ui.form-dialog state="$wire.showForm" close="closeForm" submit-action="save" id="exercise-dialog"
                      title-expression="$wire.editingId ? 'Editar ejercicio' : 'Registrar ejercicio'"
                      :title="$editingId ? 'Editar ejercicio' : 'Registrar ejercicio'" icon="bi-activity"
                      :submit="$editingId ? 'Actualizar' : 'Registrar'">
            <div class="d-flex flex-column gap-3">
                <x-ui.combobox name="exerciseTypeId" label="Tipo de ejercicio" placeholder="Buscar ejercicio"
                               :options="$exerciseTypes->mapWithKeys(fn ($type) => [$type->id => ($type->icon ?? '🏃').' '.$type->name])->all()"
                               wire:model.live="exerciseTypeId" />
                @if ($exerciseProfile)
                    @include('livewire.exercise.partials.metrics-fields', [
                        'profile' => $exerciseProfile,
                        'prefix' => '',
                        'values' => ['duration' => $duration, 'distance' => $distance, 'sets' => $sets, 'reps' => $reps],
                        'seriesMode' => $seriesMode,
                        'seriesAction' => 'setSeriesMode',
                        'preservedFields' => $editingId ? array_keys(array_filter([
                            'distance' => $distance, 'duration' => $duration, 'weight' => $weight, 'steps' => $steps,
                            'total_reps' => $total_reps, 'calories' => $calories, 'notes' => $notes,
                        ], fn ($value) => $value !== null && $value !== '')) : [],
                    ])
                @endif
            </div>
    </x-ui.form-dialog>
</div>
