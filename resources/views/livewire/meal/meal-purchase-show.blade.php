<x-module-shell module="meals" title="Detalle de compra" :tabs="[]" :back="['href' => $backUrl, 'label' => 'Volver al historial de compras']">
    @php($money = fn ($value) => '$ '.number_format((float) $value, 2, ',', '.'))
    @php($hasTaxDetail = $purchase->lines->contains(fn ($line) => $line->taxes->isNotEmpty() || (float) $line->line_tax !== 0.0 || ($line->unit_price_net !== null && $line->unit_price_gross !== null && (float) $line->unit_price_net !== (float) $line->unit_price_gross)))
    <div class="purchase-document">
        @if ($purchase->isDraft() || $purchase->isConfirmed())
            <div class="purchase-invoice__actions purchase-document__actions" role="group" aria-label="Acciones de la compra">
                @if ($purchase->isDraft())
                    <x-ui.action variant="filled" icon="bi-pencil" :href="$editUrl" wire:navigate.hover>Editar borrador</x-ui.action>
                    <x-ui.destructive-action label="Eliminar borrador" variant="outlined" action="deleteDraft" title="Eliminar borrador" message="El borrador se elimina. No afecta tu inventario." />
                @elseif ($purchase->isConfirmed())
                    <x-ui.destructive-action label="Anular compra" icon="bi-x-circle" variant="outlined" action="void" title="Anular compra" message="Se revertirá el inventario que sumó esta compra. ¿Anularla?" />
                @endif
            </div>
        @endif
            @error('purchase')<p class="purchase-invoice__notice purchase-invoice__notice--error" role="alert">{{ $message }}</p>@enderror
        <article @class(['purchase-invoice', 'purchase-invoice--voided' => $purchase->status === 'voided']) aria-labelledby="purchase-invoice-title">
            <header class="purchase-invoice__header">
                @if ($purchase->store?->logoUrl())
                    <img class="purchase-invoice__logo" src="{{ $purchase->store->logoUrl() }}" alt="Logo de {{ $purchase->store->name }}">
                @else
                    <span class="purchase-invoice__mark" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                @endif
                <div class="purchase-invoice__identity"><p class="md-label-large">Comprobante de compra <x-ui.chip variant="tonal" class="purchase-invoice__status" :tone="['draft' => 'warning', 'confirmed' => 'success', 'voided' => 'neutral'][$purchase->status] ?? 'neutral'">{{ \App\Models\Purchase::STATUS_LABELS[$purchase->status] ?? $purchase->status }}</x-ui.chip></p><h2 id="purchase-invoice-title" class="md-headline-small">{{ $purchase->store?->name ?? 'Sin tienda' }}</h2><p>{{ $purchase->purchased_at->format('d/m/Y H:i') }}</p></div>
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
                                @if (in_array($line->shopping_item_id, $ingredientIds, true))<a href="{{ route('meals.ingredients', ['ingredient' => $line->shopping_item_id]) }}" wire:navigate.hover>{{ $line->product_name }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>@else<span>{{ $line->product_name }}</span>@endif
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
