@php
    $createAction = ['label' => 'Nuevo impuesto', 'icon' => 'bi-plus-lg', 'action' => 'openForm'];
@endphp

<x-module-shell module="settings" title="Administración · Impuestos" archetype="settings">
    <x-slot:actions><x-ui.fab :label="$createAction['label']" :icon="$createAction['icon']" :action="$createAction['action']" module="settings" /></x-slot:actions>
    @if ($message)<p role="status" class="md-body-medium">{{ $message }}</p>@endif

    <div class="tax-catalog__country">
        <x-ui.select name="country" label="País" :options="$countries" :selected="$country" wire:model.live="country" />
    </div>
    <x-ui.management-card id="tax-catalog" :create-actions="[$createAction]" title="Impuestos" icon="bi-percent" :count="'('.$taxes->count().')'">
        @if ($taxes->isEmpty())
            <x-ui.state variant="empty" icon="bi-percent" title="Aún no hay impuestos para este país" message="Crea el primero con «Nuevo impuesto»." />
        @else
            <table class="md-table md-table--stack" aria-label="Impuestos">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Valor</th>
                        <th scope="col">Estado</th>
                        <th scope="col" class="md-table__actions"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($taxes as $tax)
                        <tr wire:key="tax-{{ $tax->id }}" @class(['is-muted' => ! $tax->active])>
                            <td class="md-table__title">{{ $tax->code }}</td>
                            <td>{{ $tax->name }}</td>
                            <td>{{ $tax->isPercent() ? 'Porcentual' : 'Valor fijo por unidad' }}</td>
                            <td>{{ $tax->valueLabel() }}</td>
                            <td><x-ui.chip variant="tonal" :tone="$tax->active ? 'success' : 'neutral'">{{ $tax->active ? 'Activo' : 'Inactivo' }}</x-ui.chip></td>
                            <td class="md-table__actions">
                                <x-ui.row-actions :label="'Más acciones de '.$tax->name">
                                    <x-slot:primary wire:click="openForm('{{ $tax->id }}')">Editar</x-slot:primary>
                                    <x-ui.menu-item icon="{{ $tax->active ? 'bi-pause-circle' : 'bi-play-circle' }}" wire:click="toggle('{{ $tax->id }}')">{{ $tax->active ? 'Desactivar' : 'Activar' }}</x-ui.menu-item>
                                </x-ui.row-actions>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.management-card>

    <x-ui.form-dialog :open="$showForm" close="closeForm" submit-action="save" id="tax-form"
                      :title="$editingId ? 'Editar impuesto' : 'Nuevo impuesto'" icon="bi-percent" submit="Guardar">
        <div class="d-flex flex-column gap-3">
            <div class="md-field-pair">
                <x-ui.field name="form.name" label="Nombre" wire:model="form.name" :required="true" maxlength="120" />
                <x-ui.field name="form.code" label="Código" wire:model="form.code" :required="true" maxlength="20" />
            </div>
            <x-ui.textarea name="form.description" label="Descripción" wire:model="form.description" />
            <x-ui.select name="form.country_code" label="País" :options="$countries" :selected="$form['country_code'] ?? 'CO'" wire:model="form.country_code" :required="true" />
            <x-ui.select name="form.type" label="Tipo" :options="['percent' => 'Porcentual', 'fixed' => 'Valor fijo por unidad']" :selected="$form['type'] ?? 'percent'" wire:model.live="form.type" :required="true" />
            @if (($form['type'] ?? 'percent') === 'percent')
                <x-ui.field name="form.rate" label="Tarifa (%)" type="number" min="0" max="100" step="0.0001" wire:model="form.rate" :required="true" />
            @else
                <div class="md-field-pair">
                    <x-ui.field name="form.amount" label="Valor por unidad" type="number" min="0" step="0.01" wire:model="form.amount" :required="true" />
                    <x-ui.field name="form.currency" label="Moneda" wire:model="form.currency" maxlength="3" :required="true" />
                </div>
            @endif
            <x-ui.switch name="form.active" label="Activo" wire:model="form.active" :checked="(bool) ($form['active'] ?? true)" />
        </div>
    </x-ui.form-dialog>
</x-module-shell>
