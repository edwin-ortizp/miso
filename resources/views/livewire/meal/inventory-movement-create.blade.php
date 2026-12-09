@php
    $isCount = $movementMode === 'count';
    $title = $isCount ? 'Conteo físico' : 'Ajuste de inventario';
    $submit = $isCount ? 'Registrar conteo' : 'Registrar ajuste';
    $options = $movementItems->mapWithKeys(fn ($product) => [
        $product->id => $product->name.($product->storageLocation ? ' · '.$product->storageLocation->path_label : ''),
    ])->all();
@endphp

<x-module-shell module="meals" :title="$title" :back="['href' => $backUrl, 'label' => 'Volver a movimientos de inventario']">
    <form @class(['purchase-invoice purchase-invoice--edit inventory-editor', 'inventory-editor--count' => $isCount]) aria-labelledby="inventory-movement-title" wire:submit="saveMovement">
        <header class="purchase-invoice__header">
            <div class="purchase-invoice__heading">
                <span class="purchase-invoice__mark" aria-hidden="true"><i @class(['bi', 'bi-clipboard-check' => $isCount, 'bi-arrow-down-up' => ! $isCount])></i></span>
                <h2 id="inventory-movement-title" class="md-title-medium">{{ $title }}</h2>
            </div>
            <div class="mt-3">
                <x-ui.field name="movementReason" :label="$isCount ? 'Motivo (opcional)' : 'Motivo del ajuste'" :required="! $isCount" maxlength="1000" wire:model="movementReason" />
            </div>
        </header>

        @error('movementError')
            <p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>
        @enderror

        <section aria-labelledby="inventory-ingredient-title">
            <div class="px-3 pt-3">
                <h3 class="md-title-small" id="inventory-ingredient-title">Ingredientes</h3>
                <p class="md-body-small">{{ $isCount ? 'Anota el total de cada ingrediente. En blanco no cambia el saldo; escribe 0 si no queda nada.' : 'Suma o resta una cantidad del saldo actual.' }}</p>
            </div>
            <div class="inventory-editor__heading md-body-small" aria-hidden="true">
                <span>Ingrediente</span>
                <span>Saldo actual</span>
                @unless ($isCount)<span>Operación</span>@endunless
                <span>{{ $isCount ? 'Existencias contadas' : 'Cantidad' }}</span>
                <span></span>
            </div>
            <div class="inventory-editor__lines">
                @foreach ($movementLines as $index => $line)
                    @php
                        $item = $movementItems->get($line['item'] ?? '');
                        $packageCount = $packageCounts[$index] ?? null;
                        $preloaded = $isCount && $item && ($preloadedMovementLines[$index] ?? null) === $item->id;
                    @endphp
                    <fieldset id="count-line-{{ $index }}" @class(['inventory-editor__row', 'inventory-editor__row--preloaded' => $preloaded]) wire:key="inventory-movement-line-{{ $index }}">
                        <legend class="inventory-editor__legend md-body-small">Ingrediente {{ $loop->iteration }}</legend>
                        <div class="inventory-editor__fields">
                            <div>
                                @if ($preloaded)
                                    <p class="inventory-editor__batch-item md-body-medium"><strong>{{ $item->name }}</strong>
                                        @if ($item->storageLocation)<span class="md-body-small"> · {{ $item->storageLocation->path_label }}</span>@endif
                                    </p>
                                    @error('movementLines.'.$index.'.item') <p class="md-body-small inventory-editor__batch-error" role="alert">{{ $message }}</p> @enderror
                                @else
                                    <x-ui.combobox :name="'movementLines.'.$index.'.item'" :label="'Buscar ingrediente '.$loop->iteration"
                                        :options="$options" placeholder="Nombre o ubicación" wire:model.live="movementLines.{{ $index }}.item" />
                                @endif
                            </div>
                            <p class="inventory-editor__balance md-body-small">
                                <span class="inventory-editor__balance-label">Saldo actual: </span>{{ $item ? $item->formatQuantity($item->stock) : '—' }}
                            </p>
                            @unless ($isCount)
                                <div>
                                    <x-ui.select :name="'movementLines.'.$index.'.direction'" label="Operación"
                                        :options="['in' => 'Sumar', 'out' => 'Restar']" :selected="$line['direction']"
                                        wire:model="movementLines.{{ $index }}.direction" />
                                </div>
                            @endunless
                            <div @class(['purchase-line__qty' => $preloaded])>
                                @if ($packageCount)
                                    <p class="md-body-medium mb-0" role="status">{{ $packageCount['estimated'] ? 'Aprox. ' : '' }}{{ $item?->formatQuantity($packageCount['quantity']) }}</p>
                                @elseif ($preloaded)
                                    <x-ui.field :name="'movementLines.'.$index.'.quantity'" label="Existencias contadas"
                                        type="number" step="0.001" inputmode="decimal" min="0" max="999999999.999"
                                        aria-describedby="count-unit-{{ $index }}" wire:model="movementLines.{{ $index }}.quantity" />
                                    <span class="purchase-line__unit" id="count-unit-{{ $index }}">{{ $item->baseUnitLabel() }}</span>
                                @else
                                    <x-ui.field :name="'movementLines.'.$index.'.quantity'" :label="$isCount ? 'Existencias contadas' : 'Cantidad'"
                                        type="number" step="0.001" inputmode="decimal" :min="$isCount ? '0' : '0.001'" max="999999999.999"
                                        :help="$item?->baseUnitLabel()" wire:model="movementLines.{{ $index }}.quantity" />
                                @endif
                                @if ($isCount && $item?->variants->isNotEmpty() && $packageRow !== $index)
                                    <x-ui.action variant="text" size="sm" wire:click="openPackages({{ $index }})" aria-expanded="false">{{ $packageCount ? 'Editar envases' : 'Contar por envase' }}</x-ui.action>
                                @endif
                                @if ($packageCount && $packageRow !== $index)
                                    <x-ui.action variant="text" size="sm" wire:click="useDirectCount({{ $index }})">Escribir cantidad</x-ui.action>
                                    @error('movementLines.'.$index.'.quantity') <p class="md-body-small inventory-editor__batch-error" role="alert">{{ $message }}</p> @enderror
                                @endif
                            </div>
                            <div>
                                @if ($preloaded || count($movementLines) > 1)
                                    <x-ui.action type="button" variant="text" icon="bi-trash" wire:click="removeMovementLine({{ $index }})"
                                        :aria-label="'Quitar ingrediente '.$loop->iteration">Quitar</x-ui.action>
                                @endif
                            </div>
                        </div>
                        @if ($isCount && $item && $packageRow === $index)
                            <section class="inventory-editor__packages" aria-label="Contar {{ $item->name }} por envase">
                                <p class="md-body-small mb-0">Cuenta los envases sueltos. Para uno abierto, indica qué porcentaje queda.</p>
                                @foreach ($packages as $position => $part)
                                    <div class="inventory-editor__package-fields" wire:key="count-pack-{{ $index }}-{{ $position }}">
                                        <x-ui.select :name="'packages.'.$position.'.variant_id'" label="Presentación"
                                            :options="$item->variants->mapWithKeys(fn ($variant) => [$variant->id => $variant->label($item->base_unit)])"
                                            placeholder="Elige una presentación" :selected="$part['variant_id'] ?? ''"
                                            wire:model="packages.{{ $position }}.variant_id" />
                                        <x-ui.field :name="'packages.'.$position.'.whole'" label="Completos" type="number" min="0" step="1" inputmode="numeric" wire:model="packages.{{ $position }}.whole" />
                                        <div>
                                            <x-ui.field :name="'packages.'.$position.'.percent'" label="Queda (%)" type="number" min="0" max="100" step="0.01" inputmode="decimal" wire:model="packages.{{ $position }}.percent" />
                                            <div class="inventory-editor__package-actions">
                                                @foreach ([25, 50, 75] as $fraction)
                                                    <x-ui.action variant="text" size="sm" wire:click="setPackagePercent({{ $position }}, {{ $fraction }})">{{ $fraction }} %</x-ui.action>
                                                @endforeach
                                            </div>
                                        </div>
                                        @if (count($packages) > 1)
                                            <x-ui.action variant="text" icon="bi-trash" size="sm" wire:click="removePackage({{ $position }})">Quitar envases</x-ui.action>
                                        @endif
                                    </div>
                                @endforeach
                                @error('packages')<p class="md-body-small inventory-editor__batch-error mb-0" role="alert">{{ $message }}</p>@enderror
                                <div class="inventory-editor__package-actions">
                                    <x-ui.action variant="text" size="sm" wire:click="closePackages">Cerrar</x-ui.action>
                                    @if (count($packages) < 12)
                                        <x-ui.action variant="text" size="sm" wire:click="addPackage">Otro tamaño</x-ui.action>
                                    @endif
                                    <x-ui.action variant="outlined" size="sm" wire:click="applyPackages">Aplicar</x-ui.action>
                                </div>
                            </section>
                        @endif
                    </fieldset>
                @endforeach
            </div>
            <div class="purchase-lines__add inventory-editor__add" data-document-line-actions>
                @if (count($movementLines) < $movementLimit)
                    <x-ui.action type="button" variant="outlined" icon="bi-plus-lg" wire:click="addMovementLine">Agregar ingrediente</x-ui.action>
                    @if ($isCount)
                        <x-ui.action type="button" variant="text" icon="bi-list-ul" wire:click="openCountBatch">Agregar por grupo</x-ui.action>
                    @endif
                @else
                    <p class="md-body-small">Llegaste al máximo de {{ $movementLimit }} ingredientes para este documento.</p>
                @endif
                @if ($isCount)
                    @include('livewire.meal.document-barcode', ['scannerContext' => 'count'])
                @endif
                <p class="md-body-small inventory-editor__batch-status" role="status">{{ $showCountBatch ? '' : $countBatchNotice }}</p>
            </div>
        </section>

        <div class="purchase-invoice__bar">
            <div class="purchase-invoice__actions">
                <x-ui.action variant="text" :href="$backUrl" wire:navigate>Cancelar</x-ui.action>
                <x-ui.action type="submit" variant="filled" wire:loading.attr="disabled" wire:target="saveMovement">{{ $submit }}</x-ui.action>
            </div>
        </div>
    </form>
    @if ($isCount)
        <x-ui.form-dialog :open="$showCountBatch" close="closeCountBatch" submit-action="addCountBatch"
                          title="Agregar por grupo" icon="bi-list-ul" submit="Agregar ingredientes" :protect-changes="false">
            <x-ui.select name="countLocation" label="Ubicación habitual" :options="$countLocations"
                         placeholder="Cualquier ubicación" :selected="$countLocation" wire:model="countLocation" />
            <x-ui.select name="countCategory" label="Categoría" :options="$countCategories"
                         placeholder="Cualquier categoría" :selected="$countCategory" wire:model="countCategory" />
            @unless ($hasLocatedItems)
                <p class="md-body-small">Aún no hay ingredientes con ubicación habitual. Puedes agregarlos por categoría.</p>
            @endunless
            @error('countBatch')<p class="md-body-small inventory-editor__batch-error" role="alert">{{ $message }}</p>@enderror
            <p class="md-body-small inventory-editor__batch-status" role="status">{{ $countBatchNotice }}</p>
        </x-ui.form-dialog>
    @endif
</x-module-shell>
