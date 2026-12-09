@php
    $money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.');
    // Separador de miles al escribir (1.234,5); a Livewire viaja el número plano (1234.5).
    $moneyField = fn (string $model) => "{
        value: \$wire.entangle('{$model}').live,
        parse: text => text.replace(/[^\\d,]/g, '').replace(',', '.'),
        show(number) { const [whole, cents] = String(number ?? '').split('.'); return whole.replace(/\\B(?=(\\d{3})+$)/g, '.') + (cents === undefined ? '' : ',' + cents); },
        format(input) {
            const after = input.value.slice(input.selectionStart).replace(/[^\\d,]/g, '').length;
            const [whole, ...cents] = input.value.replace(/[^\\d,]/g, '').split(',');
            input.value = this.show(whole.replace(/^0+(?=\\d)/, '')) + (cents.length ? ',' + cents.join('').slice(0, 2) : '');
            let caret = input.value.length;
            for (let seen = 0; caret > 0 && seen < after; caret--) if (input.value[caret - 1] !== '.') seen++;
            input.setSelectionRange(caret, caret);
        },
        commit(input) { const next = this.parse(input.value); if (next !== String(this.value ?? '')) this.value = next; },
    }";
    $title = $purchaseId ? 'Editar borrador' : 'Nueva compra';
@endphp

<x-module-shell module="meals" :title="$title" :back="['href' => $backUrl, 'label' => $purchaseId ? 'Volver a la compra' : 'Volver al historial de compras']">
    <article class="purchase-invoice purchase-invoice--edit" aria-labelledby="purchase-invoice-title" x-data="{ openLine: null }"
             x-on:purchase-line-added.window="openLine = $event.detail.key; setTimeout(() => { const row = $root.querySelector(`[data-line-key='${$event.detail.key}']`); const product = row?.querySelector('.purchase-line__product input'); if (product?.value) { const qty = row.querySelector('.purchase-line__qty input'); qty.focus(); qty.select(); } else if (product && document.activeElement !== product) { product.focus(); product.click(); } }, 60)">
        <header class="purchase-invoice__header">
            <div class="purchase-invoice__heading">
                @if ($store?->logoUrl())
                    <img class="purchase-invoice__logo" src="{{ $store->logoUrl() }}" alt="Logo de {{ $store->name }}">
                @else
                    <span class="purchase-invoice__mark" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                @endif
                <h2 id="purchase-invoice-title" class="md-title-medium">Comprobante de compra</h2>
                <x-ui.chip variant="tonal" tone="warning">Borrador</x-ui.chip>
                @if ($store)<span class="purchase-invoice__country"><i class="bi bi-info-circle" aria-hidden="true"></i> Impuestos de {{ $store->country?->name ?? $store->country_code }}</span>@endif
            </div>
            <div class="purchase-invoice__fields">
                <x-ui.combobox name="storeId" label="Proveedor" placeholder="Buscar proveedor" :options="$stores" wire:model.live="storeId" />
                <x-ui.field name="purchasedAt" label="Fecha de compra" type="datetime-local" wire:model="purchasedAt" :required="true" />
                <x-ui.field name="reference" label="Referencia" wire:model="reference" maxlength="255" />
            </div>
        </header>

        @if ($notice)<p class="purchase-invoice__notice" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i> {{ $notice }}</p>@endif
        @error('lines')<p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>@enderror
        @error('purchase')<p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>@enderror

        @if ($lines === [])
            <x-ui.state variant="empty" icon="bi-basket" title="Agrega el primer producto" message="Toca «Agregar producto» y búscalo en tu catálogo, o créalo ahí mismo." />
        @else
            <div class="purchase-lines__head" aria-hidden="true">
                <span>Producto</span><span>Cantidad</span><span>Precio sin impuestos</span><span>Impuestos</span><span>Precio con impuestos</span><span>Total</span><span></span>
            </div>
        @endif
        <div class="purchase-lines" @if ($lines !== []) role="list" aria-label="Productos de la compra" @endif>
            @foreach ($lines as $index => $line)
                @php
                    $result = $computed[$index] ?? null;
                    $codes = collect($line['tax_ids'])->map(fn ($id) => $taxNames[$id] ?? null)->filter()->values();
                    $productLabel = $productOptions[$line['product']] ?? 'producto sin elegir';
                    $productPhoto = $productPhotos[$line['product']] ?? null;
                    $taxSummary = $codes->isEmpty() ? 'Sin impuestos' : $codes->first().($codes->count() > 1 ? ' +'.($codes->count() - 1) : '');
                    $unit = $units[$line['product']] ?? null;
                    $stockAdded = $unit && $unit['content'] !== null && is_numeric($line['packages']) ? \App\Services\Meal\UnitConverter::format($unit['content'] * (float) $line['packages'], $unit['base']) : null;
                    $taxPanel = 'purchase-line-taxes-'.$line['key'];
                @endphp
                {{-- La posición va en la clave: los campos enlazan por posición y deben reiniciarse si cambia. --}}
                <div @class(['purchase-line', 'has-error' => $errors->has("lines.$index.*")]) role="listitem" id="invoice-line-{{ $index }}" wire:key="purchase-line-{{ $line['key'] }}-{{ $index }}" data-line-key="{{ $line['key'] }}"
                     x-data="{ key: @js($line['key']) }" x-bind:class="{ 'is-open': openLine === key }">
                    <x-ui.action variant="text" class="purchase-line__summary" x-on:click="openLine = openLine === key ? null : key" x-bind:aria-expanded="openLine === key" aria-controls="purchase-line-body-{{ $line['key'] }}">
                        <strong class="purchase-product-thumbnail-row">
                            @include('livewire.meal.purchase-thumbnail', ['photo' => $productPhoto])
                            <span>{{ $productLabel }}</span>
                        </strong>
                        <strong>{{ $result ? $money($result['line_total']) : 'Sin precio' }}</strong>
                        <span>{{ $line['packages'] }} {{ $unit['label'] ?? '' }} × {{ $result ? $money($result['unit_gross']) : '—' }} · {{ $taxSummary }}</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </x-ui.action>
                    <div class="purchase-line__body" id="purchase-line-body-{{ $line['key'] }}">
                        <div class="purchase-line__product purchase-product-thumbnail-row">
                            @include('livewire.meal.purchase-thumbnail', ['photo' => $productPhoto])
                            <div class="purchase-product-control">
                                <x-ui.combobox :name="'lines.'.$index.'.product'" label="Producto" placeholder="Buscar producto" :options="$productOptions"
                                               wire:model.live="lines.{{ $index }}.product" empty="Sin coincidencias"
                                               create="$wire.openQuickProduct({{ $index }}, term)" create-label="Crear" />
                            </div>
                        </div>
                        <div class="purchase-line__qty">
                            <x-ui.field :name="'lines.'.$index.'.packages'" label="Cantidad" type="number" min="0" step="any" inputmode="decimal"
                                        wire:model.live.debounce.400ms="lines.{{ $index }}.packages" />
                            @if ($unit)
                                <span class="purchase-line__unit">{{ $unit['label'] }}</span>
                                @if ($unit['content'] === null && ! $errors->has("lines.$index.packages"))
                                    <p class="purchase-line__hint">Elige una presentación con contenido para confirmar.</p>
                                @elseif ($stockAdded && ($unit['content'] != 1 || $unit['base'] !== 'unit'))
                                    <p class="purchase-line__hint">Suma {{ $stockAdded }}</p>
                                @endif
                            @endif
                        </div>
                        <div class="purchase-line__net purchase-money" x-data="{{ $moneyField("lines.$index.net") }}"
                             x-effect="const current = String(value ?? ''); const input = $el.querySelector('input'); if (parse(input.value) !== current) input.value = show(current)">
                            <x-ui.field :name="'lines.'.$index.'.net'" label="Precio sin impuestos" inputmode="decimal" autocomplete="off"
                                        x-on:input="format($el)" x-on:input.debounce.500ms="commit($el)" x-on:change="commit($el)" />
                        </div>
                        <div class="purchase-line__taxes" x-data="{ taxOpen: false, place() { if (! this.taxOpen) return; const box = this.$refs.taxTrigger.getBoundingClientRect(); const panel = this.$root.querySelector('.md-popover'); const floor = innerHeight - 44; const left = Math.max(12, Math.min(box.right - panel.offsetWidth, innerWidth - panel.offsetWidth - 12)); const top = Math.max(72, box.bottom + 4 + panel.offsetHeight > floor ? Math.min(box.top - 4, floor) - panel.offsetHeight : box.bottom + 4); const root = document.documentElement.style; root.setProperty('--purchase-taxes-left', left + 'px'); root.setProperty('--purchase-taxes-top', top + 'px'); } }"
                             x-effect="if (taxOpen) $nextTick(() => place())" x-on:resize.window="place()" x-on:scroll.window="place()"
                             x-on:purchase-taxes-opened.window="if ($event.detail !== key) taxOpen = false"
                             x-init="$watch('taxOpen', open => { if (! open && $el.querySelector('.md-popover').contains(document.activeElement)) $refs.taxTrigger.focus({ preventScroll: true }) })">
                            <x-ui.action variant="text" class="purchase-line__taxes-toggle" x-ref="taxTrigger" data-popover-trigger aria-haspopup="dialog"
                                    x-on:click="taxOpen = ! taxOpen; if (taxOpen) { $dispatch('purchase-taxes-opened', key); $nextTick(() => document.getElementById('{{ $taxPanel }}').querySelector('input')?.focus({ preventScroll: true })) }"
                                    x-bind:aria-expanded="taxOpen" aria-controls="{{ $taxPanel }}">
                                <span>{{ $taxSummary }}</span>
                                <span class="visually-hidden">: editar impuestos de {{ $productLabel }}</span>
                                <i class="bi bi-chevron-down" aria-hidden="true"></i>
                            </x-ui.action>
                            <x-ui.popover state="taxOpen" :id="$taxPanel" :title="'Impuestos de '.$productLabel" class="purchase-taxes">
                                @if ($taxOptions === [])
                                    <p class="md-supporting-text">{{ $store ? 'No hay impuestos activos para este país.' : 'Elige el proveedor para ver sus impuestos.' }}</p>
                                @else
                                    <div class="purchase-taxes__options" role="group" aria-label="Impuestos disponibles">
                                        @foreach ($taxOptions as $taxId => $taxLabel)
                                            @php($applied = collect($result['taxes'] ?? [])->firstWhere('id', $taxId))
                                            <label class="md-checkbox" wire:key="tax-{{ $line['key'] }}-{{ $taxId }}">
                                                <input type="checkbox" value="{{ $taxId }}" wire:model.live="lines.{{ $index }}.tax_ids">
                                                <span>{{ $taxLabel }}</span>
                                                @if ($applied)<span class="purchase-taxes__value">{{ $money($applied['unit_value']) }}</span>@endif
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                <x-slot:actions>
                                    <span class="purchase-taxes__sum">Impuestos por unidad <strong>{{ $money($result['unit_tax'] ?? 0) }}</strong></span>
                                    <x-ui.action variant="text" x-on:click="taxOpen = false">Listo</x-ui.action>
                                </x-slot:actions>
                            </x-ui.popover>
                        </div>
                        <div class="purchase-line__gross purchase-money" x-data="{{ $moneyField("lines.$index.gross") }}"
                             x-effect="const current = String(value ?? ''); const input = $el.querySelector('input'); if (parse(input.value) !== current) input.value = show(current)" x-on:keydown.enter.prevent="$event.target.blur(); $wire.addLine()">
                            <x-ui.field :name="'lines.'.$index.'.gross'" label="Precio con impuestos" :help="$line['hint'] ?: null" inputmode="decimal" autocomplete="off"
                                        x-on:input="format($el)" x-on:input.debounce.500ms="commit($el)" x-on:change="commit($el)" />
                        </div>
                        <strong class="purchase-line__total">{{ $result ? $money($result['line_total']) : '—' }}</strong>
                        <div class="purchase-line__actions">
                            <x-ui.icon-action icon="bi-copy" :label="'Duplicar '.$productLabel" wire:click="duplicateLine({{ $index }})" />
                            <x-ui.icon-action icon="bi-trash" :label="'Quitar '.$productLabel" wire:click="removeLine({{ $index }})" />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="purchase-lines__add">
            <x-ui.action variant="outlined" icon="bi-plus-lg" wire:click="addLine">Agregar producto</x-ui.action>
            @include('livewire.meal.document-barcode', ['scannerContext' => 'purchase'])
        </div>

        <footer class="purchase-invoice__summary">
            @include('livewire.meal.partials.purchase-totals', [
                'subtotal' => $totals['subtotal'], 'taxTotal' => $totals['tax_total'], 'total' => $totals['total'], 'complete' => $complete,
                'taxes' => collect($totals['taxes'])->map(fn ($tax) => ['label' => $tax['code'] ?? $tax['name'], 'value' => $tax['value']])->all(),
            ])
        </footer>
        <div class="purchase-invoice__bar">
            <p class="purchase-invoice__bar-total" aria-hidden="true"><span>Total</span> <strong>{{ $money($totals['total']) }}</strong></p>
            <div class="purchase-invoice__actions">
                <x-ui.action variant="outlined" icon="bi-floppy" wire:click="saveDraft" wire:loading.attr="disabled">Guardar borrador</x-ui.action>
                <x-ui.action variant="filled" icon="bi-check2-circle" wire:click="confirm" wire:loading.attr="disabled"
                             wire:confirm="Al confirmar se suma al inventario y ya no podrás editarla. ¿Confirmar la compra?">Confirmar compra</x-ui.action>
            </div>
        </div>
    </article>

    <x-ui.form-dialog :open="$showQuickProduct" close="closeQuickProduct" submit-action="saveQuickProduct" id="quick-product-dialog"
                      :title="$quickProductBarcode ? 'Registrar presentación' : 'Crear producto'" icon="bi-basket" submit="Crear y usar">
        <div class="d-flex flex-column gap-3">
            @if ($quickProductBarcode)
                <x-ui.field name="quickBarcode" label="Código de barras" :value="$quickProductBarcode" readonly />
                <x-ui.select name="quickProduct.existing_item" label="Producto del catálogo" :options="$barcodeProductOptions"
                    placeholder="Crear un producto nuevo" :selected="$quickProduct['existing_item']" wire:model.live="quickProduct.existing_item" />
            @endif
            @if (! $quickProductBarcode || blank($quickProduct['existing_item'] ?? null))
            <x-ui.field name="quickProduct.name" label="Nombre" wire:model="quickProduct.name" :required="true" maxlength="255" />
            <x-ui.select name="quickProduct.base_unit" label="Unidad base" :options="\App\Models\ShoppingItem::BASE_UNITS" :selected="$quickProduct['base_unit']" wire:model="quickProduct.base_unit" :required="true" />
            <x-ui.multi-select name="quickProduct.tax_ids" label="Impuestos habituales (opcional)" :live="false" allLabel="Sin impuestos"
                               :options="\App\Services\Meal\ProductTaxes::options()" />
            <p class="md-supporting-text">Se precargan en tus facturas; puedes cambiarlos en cada compra.</p>
            @endif
            @if ($quickProductBarcode)
                <x-ui.select name="quickProduct.packaging" label="Envase" :options="\App\Models\ShoppingItemVariant::PACKAGINGS"
                    placeholder="Selecciona un envase" :selected="$quickProduct['packaging']" wire:model="quickProduct.packaging" :required="true" />
                <x-ui.field name="quickProduct.content" :label="$barcodeExistingUnit ? 'Contenido por envase ('.$barcodeExistingUnit.')' : 'Contenido por envase, en la unidad base'"
                    type="number" min="0.001" step="0.001" inputmode="decimal" wire:model="quickProduct.content" :required="true" />
            @endif
        </div>
    </x-ui.form-dialog>
</x-module-shell>
