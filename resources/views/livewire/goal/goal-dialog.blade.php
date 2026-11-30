    {{-- CHG-195: con $dialogState el diálogo abre y cierra en el navegador (GoalEditor). --}}
    @php($goalTitleExpression = isset($dialogState) ? "\$wire.editingId ? 'Editar objetivo' : 'Agregar objetivo'" : null)
    <x-ui.form-dialog :open="$showForm" :state="$dialogState ?? null" close="closeForm" submit-action="save" id="goal-dialog"
                      :title-expression="$goalTitleExpression"
                      :title="$editingId ? 'Editar objetivo' : 'Agregar objetivo'" icon="bi-flag"
                      :submit="$editingId ? 'Actualizar' : 'Guardar'"
                      :sections="[
                          'basic' => ['label' => 'Información básica', 'icon' => 'bi-flag', 'error' => $errors->hasAny(['title', 'startDate', 'dueDate'])],
                          'kpi' => ['label' => 'Medir avance (KPI)', 'icon' => 'bi-graph-up-arrow', 'error' => $errors->hasAny(['kpiName', 'kpiUnit', 'kpiStartValue', 'kpiTargetValue'])],
                          'reminders' => ['label' => 'Recordatorios', 'icon' => 'bi-bell', 'error' => $errors->hasAny(['reminders', 'reminders.*'])],
                      ]">
        <x-ui.form-dialog-section name="basic" title="Información básica">
            <div class="d-flex flex-column gap-3">
                <x-ui.field name="title" label="Título" :required="true" wire:model="title" />
                <x-ui.textarea name="description" label="Descripción" rows="3" wire:model="description" />
                <x-ui.select name="formStatus" label="Estado" :selected="$formStatus"
                             :options="['active' => 'Activo', 'completed' => 'Completado', 'abandoned' => 'Abandonado']"
                             wire:model="formStatus" />
                <div class="md-field-pair">
                    <x-ui.field name="startDate" label="Fecha inicio" type="date" wire:model="startDate" />
                    <x-ui.field name="dueDate" label="Fecha límite" type="date" wire:model="dueDate" />
                </div>
            </div>
        </x-ui.form-dialog-section>

        <x-ui.form-dialog-section name="kpi" title="Medir avance (KPI)" description="Un KPI es un número que te dice cuánto avanzas. Ej.: bajar de 82 a 75 kg. Es opcional.">
            <div class="d-flex flex-column gap-3">
                @unless ($kpiEnabled)
                    <button type="button" class="md-btn-outlined align-self-start" wire:click="$set('kpiEnabled', true)">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar KPI
                    </button>
                @endunless

                @if ($kpiEnabled)
                    <div class="goal-kpi-form">
                        <x-ui.field name="kpiName" label="¿Qué vas a medir?" help="Ej.: Peso corporal, Ahorro, Páginas leídas" wire:model="kpiName" />
                        <x-ui.field name="kpiUnit" label="Unidad" help="Ej.: kg, $, páginas" wire:model="kpiUnit" />
                        <x-ui.select name="kpiDirection" label="¿Hacia dónde va?" :selected="$kpiDirection"
                                     :options="['increase' => 'Subir hasta la meta', 'decrease' => 'Bajar hasta la meta']"
                                     wire:model="kpiDirection" />
                        <div class="md-field-pair">
                            <x-ui.field name="kpiStartValue" label="Valor inicial" help="Dónde estás hoy" type="number" step="0.01" wire:model="kpiStartValue" />
                            <x-ui.field name="kpiTargetValue" label="Valor objetivo" help="Dónde quieres llegar" type="number" step="0.01" wire:model="kpiTargetValue" />
                        </div>
                        @if (! $startDate || ! $dueDate)
                            <p class="goal-kpi-form__hint" role="status"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Para comparar tu avance con el ritmo esperado, agrega fecha de inicio y límite en Información básica.</p>
                        @else
                            <p class="goal-kpi-form__hint">El detalle comparará tu avance real con el ritmo esperado entre esas fechas.</p>
                        @endif
                        <button type="button" class="md-btn-text align-self-start" wire:click="$set('kpiEnabled', false)">Quitar KPI</button>
                    </div>
                @endif
            </div>
        </x-ui.form-dialog-section>

        <x-ui.form-dialog-section name="reminders" title="Recordatorios">
            @include('livewire.notifications.reminder-fields')
        </x-ui.form-dialog-section>
    </x-ui.form-dialog>
