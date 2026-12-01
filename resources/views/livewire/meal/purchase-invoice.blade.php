@php
    $money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.');
    $title = $purchaseId ? 'Editar borrador' : 'Nueva compra';
@endphp

<x-module-shell module="meals" :title="$title" :back="['href' => $backUrl, 'label' => $purchaseId ? 'Volver a la compra' : 'Volver al historial de compras']">
    <article class="purchase-invoice purchase-invoice--edit" aria-labelledby="purchase-invoice-title">
        <header class="purchase-invoice__header">
            @if ($store?->logoUrl())
                <img class="purchase-invoice__logo" src="{{ $store->logoUrl() }}" alt="Logo de {{ $store->name }}">
            @else
                <span class="purchase-invoice__mark" aria-hidden="true"><i class="bi bi-receipt"></i></span>
            @endif
            <div class="purchase-invoice__identity">
                <p class="md-label-large">Comprobante de compra · Borrador</p>
                <h2 id="purchase-invoice-title" class="visually-hidden">{{ $title }}</h2>
                <x-ui.combobox name="storeId" label="Proveedor" placeholder="Buscar proveedor" :options="$stores" wire:model.live="storeId"
                               :help="$store ? 'Impuestos de '.($store->country?->name ?? $store->country_code).'.' : null" />
            </div>
            <div class="purchase-invoice__meta purchase-invoice__meta--edit">
                <x-ui.field name="purchasedAt" label="Fecha de compra" type="datetime-local" wire:model="purchasedAt" :required="true" />
                <x-ui.field name="reference" label="Referencia" wire:model="reference" maxlength="255" />
            </div>
        </header>

        @if ($notice)<p class="purchase-invoice__notice" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ $notice }}</p>@endif
        @error('lines')<p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>@enderror
        @error('purchase')<p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>@enderror

        <div class="purchase-lines" role="list" aria-label="Productos de la compra">
            @if ($lines !== [])
                <div class="purchase-lines__head" aria-hidden="true">
                    <span>Producto</span><span>Cantidad</span><span>Precio sin impuestos</span><span>Impuestos</span><span>Precio con impuestos</span><span>Total</span><span></span>
                </div>
            @endif
            @forelse ($lines as $index => $line)
                @php
                    $result = $computed[$index] ?? null;
                    $codes = collect($line['tax_ids'])->map(fn ($id) => $taxNames[$id] ?? null)->filter()->values();
                    $productLabel = $productOptions[$line['product']] ?? 'producto sin elegir';
                @endphp
                <div class="purchase-line" role="listitem" wire:key="purchase-line-{{ $line['key'] }}" data-line-key="{{ $line['key'] }}">
                    <div class="purchase-line__product">
                        <x-ui.combobox :name="'lines.'.$index.'.product'" label="Producto" placeholder="Buscar producto" :options="$productOptions"
                                       wire:model.live="lines.{{ $index }}.product" empty="Sin coincidencias"
                                       create="$wire.openQuickProduct({{ $index }}, term)" create-label="Crear" />
                        @if ($line['hint'])<p class="md-supporting-text purchase-line__hint">{{ $line['hint'] }}</p>@endif
                    </div>
                    <div class="purchase-line__qty">
                    <x-ui.field :name="'lines.'.$index.'.packages'" label="Cantidad" type="number" min="0" step="any" inputmode="decimal"
                                wire:model.live.debounce.400ms="lines.{{ $index }}.packages" />
                    </div>
                    <div class="purchase-line__net">
                    <x-ui.field :name="'lines.'.$index.'.net'" label="Precio sin impuestos" type="number" min="0" step="any" inputmode="decimal"
                                wire:model.live.debounce.500ms="lines.{{ $index }}.net" />
                    </div>
                    <div class="purchase-line__taxes" x-data="{ open: false }" x-bind:class="{ 'is-open': open }">
                        <button type="button" class="purchase-line__taxes-toggle" x-on:click="open = ! open" x-bind:aria-expanded="open"
                                aria-controls="purchase-line-taxes-{{ $line['key'] }}">
                            <i class="bi bi-percent" aria-hidden="true"></i>
                            <span>{{ $codes->isEmpty() ? 'Sin impuestos' : $codes->first().($codes->count() > 1 ? ' +'.($codes->count() - 1) : '') }}</span>
                            <span class="visually-hidden">: editar impuestos de {{ $productLabel }}</span>
                            <i class="bi bi-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div id="purchase-line-taxes-{{ $line['key'] }}" class="purchase-line__taxes-panel" x-show="open" x-cloak>
                        @if ($taxOptions === [])
                            <p class="md-supporting-text">{{ $store ? 'No hay impuestos activos para este país.' : 'Elige el proveedor para ver sus impuestos.' }}</p>
                        @else
                            <x-ui.multi-select :name="'lines.'.$index.'.tax_ids'" label="Impuestos" :options="$taxOptions" allLabel="Sin impuestos" />
                        @endif
                        @if ($result && $result['taxes'] !== [])
                            <ul class="purchase-line__tax-detail">
                                @foreach ($result['taxes'] as $tax)
                                    <li>{{ $tax['code'] }}: {{ $money($tax['unit_value']) }} c/u · {{ $money($tax['line_value']) }}</li>
                                @endforeach
                            </ul>
                        @endif
                        </div>
                    </div>
                    <div class="purchase-line__gross">
                    <x-ui.field :name="'lines.'.$index.'.gross'" label="Precio con impuestos" type="number" min="0" step="any" inputmode="decimal"
                                wire:model.live.debounce.500ms="lines.{{ $index }}.gross" />
                    </div>
                    <p class="purchase-line__total"><span class="purchase-line__total-label">Total</span> <strong>{{ $result ? $money($result['line_total']) : '—' }}</strong></p>
                    <x-ui.icon-action icon="bi-trash" :label="'Quitar '.$productLabel" wire:click="removeLine({{ $index }})" class="purchase-line__remove" />
                    <div class="purchase-line__add">
                        <x-ui.action variant="text" icon="bi-plus-lg" wire:click="addLine({{ $index }})">Agregar producto</x-ui.action>
                    </div>
                </div>
            @empty
                <div class="purchase-lines__empty">
                    <x-ui.state variant="empty" icon="bi-basket" title="Agrega el primer producto" message="Busca un producto de tu catálogo o créalo desde el buscador." />
                    <x-ui.action variant="tonal" icon="bi-plus-lg" wire:click="addLine">Agregar producto</x-ui.action>
                </div>
            @endforelse
        </div>

        <footer class="purchase-invoice__summary">
            @include('livewire.meal.partials.purchase-totals', [
                'subtotal' => $totals['subtotal'], 'taxTotal' => $totals['tax_total'], 'total' => $totals['total'], 'complete' => $complete,
                'taxes' => collect($totals['taxes'])->map(fn ($tax) => ['label' => $tax['code'] ?? $tax['name'], 'value' => $tax['value']])->all(),
            ])
            <div class="purchase-invoice__actions">
                <x-ui.action variant="outlined" icon="bi-floppy" wire:click="saveDraft" wire:loading.attr="disabled">Guardar borrador</x-ui.action>
                <x-ui.action variant="filled" icon="bi-check2-circle" wire:click="confirm" wire:loading.attr="disabled"
                             wire:confirm="Al confirmar se suma al inventario y ya no podrás editarla. ¿Confirmar la compra?">Confirmar compra</x-ui.action>
            </div>
        </footer>
    </article>

    <x-ui.form-dialog :open="$showQuickProduct" close="closeQuickProduct" submit-action="saveQuickProduct" id="quick-product-dialog"
                      title="Crear producto" icon="bi-basket" submit="Crear y usar">
        <div class="d-flex flex-column gap-3">
            <x-ui.field name="quickProduct.name" label="Nombre" wire:model="quickProduct.name" :required="true" maxlength="255" />
            <x-ui.select name="quickProduct.base_unit" label="Unidad base" :options="\App\Models\ShoppingItem::BASE_UNITS" :selected="$quickProduct['base_unit']" wire:model="quickProduct.base_unit" :required="true" />
            <x-ui.multi-select name="quickProduct.tax_ids" label="Impuestos habituales (opcional)" :live="false" allLabel="Sin impuestos"
                               :options="\App\Services\Meal\ProductTaxes::options()" />
            <p class="md-supporting-text">Se precargan en tus facturas; puedes cambiarlos en cada compra.</p>
        </div>
    </x-ui.form-dialog>
</x-module-shell>
