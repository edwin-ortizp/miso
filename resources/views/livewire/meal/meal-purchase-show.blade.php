<x-module-shell module="meals" title="Detalle de compra" :tabs="[]" :back="['href' => $backUrl, 'label' => 'Volver al historial de compras']">
    @php
        $money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.');
        $hasTaxDetail = $purchase->lines->contains(fn ($line) => $line->taxes->isNotEmpty() || (float) $line->line_tax !== 0.0 || ($line->unit_price_net !== null && $line->unit_price_gross !== null && (float) $line->unit_price_net !== (float) $line->unit_price_gross));
        $documentTitle = 'Compra · '.($purchase->store?->name ?? 'Sin tienda');
        $statusLabel = \App\Models\Purchase::STATUS_LABELS[$purchase->status] ?? $purchase->status;
    @endphp
    <div class="purchase-document" x-data="{ confirming: false, copyMessage: '' }" @purchase-confirmation="confirming = true">
        <x-ui.document-header :title="$documentTitle" heading-id="purchase-invoice-title"
            :trail="[['label' => 'Comidas', 'href' => route('meals.weekly')], ['label' => 'Historial de compras', 'href' => $backUrl]]"
            :status="$statusLabel" :status-tone="['draft' => 'warning', 'confirmed' => 'success', 'voided' => 'neutral'][$purchase->status] ?? 'neutral'">
            @if ($purchase->isDraft() || $purchase->isConfirmed())
                <x-slot:actions>
                    @if ($purchase->isDraft())
                        <div class="md-document-header__split">
                            <x-ui.action variant="filled" shape="rectangle" accent="module" :href="$editUrl" wire:navigate.hover>Editar borrador</x-ui.action>
                            <x-ui.menu label="Más acciones del borrador" icon="bi-chevron-down">
                                @if ($purchase->ticket_reference)
                                    <x-ui.menu-item icon="bi-copy" :data-copy-value="$purchase->ticket_reference" @click="navigator.clipboard?.writeText($el.dataset.copyValue).then(() => copyMessage = 'Referencia copiada').catch(() => copyMessage = 'No se pudo copiar la referencia')">Copiar referencia</x-ui.menu-item>
                                @endif
                                <x-ui.menu-item tone="danger" icon="bi-trash" @click="$dispatch('purchase-confirmation')">Eliminar borrador</x-ui.menu-item>
                            </x-ui.menu>
                        </div>
                    @else
                        <x-ui.menu label="Más acciones de la compra">
                            @if ($purchase->ticket_reference)
                                <x-ui.menu-item icon="bi-copy" :data-copy-value="$purchase->ticket_reference" @click="navigator.clipboard?.writeText($el.dataset.copyValue).then(() => copyMessage = 'Referencia copiada').catch(() => copyMessage = 'No se pudo copiar la referencia')">Copiar referencia</x-ui.menu-item>
                            @endif
                            <x-ui.menu-item tone="danger" icon="bi-x-circle" @click="$dispatch('purchase-confirmation')">Anular compra</x-ui.menu-item>
                        </x-ui.menu>
                    @endif
                    <span class="visually-hidden" role="status" x-text="copyMessage"></span>
                </x-slot:actions>
            @endif
        </x-ui.document-header>
        @if ($purchase->isDraft() || $purchase->isConfirmed())
            @php($destructiveLabel = $purchase->isDraft() ? 'Eliminar borrador' : 'Anular compra')
            <x-ui.dialog state="confirming" :title="$destructiveLabel" icon="bi-exclamation-triangle">
                <p class="md-body-medium">{{ $purchase->isDraft() ? 'El borrador se elimina. No afecta tu inventario.' : 'Se revertirá el inventario que sumó esta compra. ¿Anularla?' }}</p>
                <x-slot:actions>
                    <x-ui.action variant="text" @click="confirming = false">Cancelar</x-ui.action>
                    <x-ui.action variant="filled" tone="danger" wire:click="{{ $purchase->isDraft() ? 'deleteDraft' : 'void' }}" @click="confirming = false">{{ $destructiveLabel }}</x-ui.action>
                </x-slot:actions>
            </x-ui.dialog>
        @endif
        @error('purchase')<p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>@enderror
        <article @class(['purchase-invoice', 'purchase-invoice--voided' => $purchase->status === 'voided']) aria-labelledby="purchase-invoice-title">
            <header class="purchase-invoice__header">
                @if ($purchase->store?->logoUrl())
                    <img class="purchase-invoice__logo" src="{{ $purchase->store->logoUrl() }}" alt="Logo de {{ $purchase->store->name }}">
                @else
                    <span class="purchase-invoice__mark" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                @endif
                <div class="purchase-invoice__identity"><p class="md-label-large">Fecha de compra</p><p>{{ $purchase->purchased_at->format('d/m/Y H:i') }}</p></div>
                <dl class="purchase-invoice__meta"><div><dt>Referencia</dt><dd>{{ $purchase->ticket_reference ?: 'Sin referencia' }}</dd></div><div><dt>Medio de pago</dt><dd>{{ $purchase->payment_method ?: 'Sin registrar' }}</dd></div></dl>
            </header>
            <div class="purchase-invoice__table" role="region" aria-label="Ítems de la compra">
                <table class="md-table"><caption class="visually-hidden">Productos, presentación, cantidad, precios y total por línea</caption>
                    <thead><tr><th scope="col">Producto</th><th scope="col">Presentación</th><th scope="col">Cantidad</th>@if ($hasTaxDetail)<th scope="col">Sin impuestos</th><th scope="col">Impuestos</th>@endif<th scope="col">{{ $hasTaxDetail ? 'Con impuestos' : 'Precio unitario' }}</th><th scope="col">Total</th></tr></thead>
                    <tbody>@foreach ($purchase->lines as $line)
                        @php($gross = $line->unit_price_gross ?? $line->unit_price)
                        <tr wire:key="invoice-line-{{ $line->id }}"><th scope="row" class="purchase-document__product">
                            <span class="purchase-product-thumbnail-row">
                                @include('livewire.meal.purchase-thumbnail', ['photo' => $linePhotos[$line->id] ?? null])
                                @if (in_array($line->shopping_item_id, $ingredientIds, true))<a class="miso-entity-link" href="{{ route('meals.ingredients.show', ['item' => $line->shopping_item_id]) }}" wire:navigate.hover>{{ $line->product_name }}</a>@else<span>{{ $line->product_name }}</span>@endif
                            </span>
                            <small>Stock añadido: {{ number_format($line->stock_added, 3, ',', '.') }} {{ $line->base_unit }}</small>
                            @if ($line->ticket_text)<small>{{ $line->ticket_text }}</small>@endif
                        </th>
                        <td><span class="purchase-document__label" aria-hidden="true">Presentación</span><span>{{ $line->variant_label ?: 'Sin presentación' }}</span></td>
                        <td><span class="purchase-document__label" aria-hidden="true">Cantidad</span><span>{{ rtrim(rtrim(number_format($line->packages, 3, ',', '.'), '0'), ',') }} {{ $line->packages == 1 ? 'paquete' : 'paquetes' }}</span></td>
                        @if ($hasTaxDetail)
                            <td><span class="purchase-document__label" aria-hidden="true">Sin impuestos</span><span class="purchase-document__money">{{ ($line->unit_price_net ?? $gross) === null ? 'Sin registrar' : $money($line->unit_price_net ?? $gross) }}</span></td>
                            <td><span class="purchase-document__label" aria-hidden="true">Impuestos</span><span>@forelse ($line->taxes as $tax)<span class="d-block">{{ $tax->label() }}: <span class="purchase-document__money">{{ $money($tax->line_value) }}</span></span>@empty Sin impuestos @endforelse</span></td>
                        @endif
                        <td><span class="purchase-document__label" aria-hidden="true">{{ $hasTaxDetail ? 'Con impuestos' : 'Precio unitario' }}</span><span class="purchase-document__money">{{ $gross === null ? 'Sin registrar' : $money($gross) }}</span></td>
                        <td><span class="purchase-document__label" aria-hidden="true">Total</span><strong class="purchase-document__money">{{ $gross === null ? 'Sin registrar' : $money($line->line_total ?? round((float) $gross * $line->packages, 2)) }}</strong></td>
                        </tr>
                    @endforeach</tbody>
                </table>
            </div>
            <div class="purchase-invoice__summary">
                @include('livewire.meal.partials.purchase-totals', [
                    'subtotal' => $subtotal, 'taxTotal' => $taxTotal, 'total' => $total, 'complete' => $complete, 'totalPaid' => $purchase->total_paid,
                    'taxes' => collect($purchase->taxBreakdown())->map(fn ($tax) => ['label' => $tax['label'], 'value' => $tax['value']])->all(),
                ])
            </div>
            @if ($purchase->notes)<footer class="purchase-invoice__footer"><h3 class="md-title-small">Notas</h3><p class="purchase-invoice__notes">{{ $purchase->notes }}</p></footer>@endif
        </article>
    </div>
</x-module-shell>
