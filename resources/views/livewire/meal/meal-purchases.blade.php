@php
    $createAction = ['label' => 'Registrar compra', 'icon' => 'bi-receipt', 'href' => route('meals.purchases.create')];
@endphp

<x-module-shell module="meals" active-route="meals.purchases">
    <x-slot:actions>
        <x-module-actions :primary="$createAction" />
    </x-slot:actions>
    <x-ui.management-card id="purchase-history" :create-actions="[$createAction]" title="Compras" icon="bi-receipt" :count="'('.$purchases->total().' / '.$totalPurchases.')'" search="search" search-placeholder="Buscar compras" :paginator="$purchases" noun="compras" :active-filters="(int) filled($from) + (int) filled($to) + (int) filled($storeId) + (int) filled($itemId)">
        <x-slot:filters>
            <div class="d-flex flex-column gap-3">
                <div class="md-field-pair">
                    <x-ui.field name="from" label="Desde" type="date" wire:model.live="from" />
                    <x-ui.field name="to" label="Hasta" type="date" wire:model.live="to" />
                </div>
                <x-ui.select name="storeId" label="Tienda" :options="$stores" :selected="$storeId" placeholder="Todas" wire:model.live="storeId" />
                <x-ui.select name="itemId" label="Producto" :options="$products" :selected="$itemId" placeholder="Todos" wire:model.live="itemId" />
            </div>
        </x-slot:filters>
        @php
            $appliedChips = array_values(array_filter([
                $from !== '' ? ['key' => 'from', 'value' => null, 'label' => 'Desde: '.\Carbon\Carbon::parse($from)->locale('es')->translatedFormat('j M Y'), 'icon' => 'bi-calendar-event'] : null,
                $to !== '' ? ['key' => 'to', 'value' => null, 'label' => 'Hasta: '.\Carbon\Carbon::parse($to)->locale('es')->translatedFormat('j M Y'), 'icon' => 'bi-calendar-event'] : null,
                $storeId !== '' ? ['key' => 'storeId', 'value' => null, 'label' => 'Tienda: '.($stores[$storeId] ?? $storeId), 'icon' => 'bi-shop'] : null,
                $itemId !== '' ? ['key' => 'itemId', 'value' => null, 'label' => 'Producto: '.($products[$itemId] ?? $itemId), 'icon' => 'bi-basket'] : null,
            ]));
        @endphp
        @if ($appliedChips !== [])
            <x-slot:strip>
                <x-ui.applied-filters :filters="$appliedChips" />
            </x-slot:strip>
        @endif
        @if ($purchases->isEmpty())
            <x-ui.state variant="empty" title="No hay compras registradas para estos filtros." />
        @else
            <div x-data="{
                clipboardOpen: false, clipboardMessage: '', clipboardTimer: null,
                async copy(value) {
                    clearTimeout(this.clipboardTimer);
                    this.clipboardOpen = false;
                    try {
                        await navigator.clipboard.writeText(value);
                        this.clipboardMessage = 'Copiado al portapapeles';
                    } catch {
                        this.clipboardMessage = 'No se pudo copiar';
                    }
                    this.clipboardOpen = true;
                    this.clipboardTimer = setTimeout(() => this.clipboardOpen = false, 2400);
                }
            }">
                <table class="md-table md-table--stack">
                    <caption class="visually-hidden">Compras registradas</caption>
                    <thead>
                        <tr>
                            <th scope="col">Tienda / referencia</th>
                            <th scope="col">Fecha</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="md-table__actions">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchases as $purchase)
                            @php
                                $storeName = $purchase->store?->name ?? 'Sin tienda';
                                $rowTotal = $purchase->total_paid ?? $purchase->total;
                                $rowDate = $purchase->purchased_at->locale('es')->translatedFormat('j M Y');
                                $params = ['purchase' => $purchase->id, 'history' => $historyState];
                                $detailUrl = route('meals.purchases.show', $params);
                                $reference = $purchase->ticket_reference;
                                $statusLabel = \App\Models\Purchase::STATUS_LABELS[$purchase->status] ?? $purchase->status;
                                $statusTone = ['draft' => 'warning', 'confirmed' => 'success', 'voided' => 'neutral'][$purchase->status] ?? 'neutral';
                            @endphp
                            <tr wire:key="purchase-{{ $purchase->id }}">
                                <td class="md-table__title">
                                    <a class="miso-entity-link" href="{{ $detailUrl }}" wire:navigate.hover>{{ $storeName }}</a>
                                    <span class="md-table__meta">
                                        @if (filled($reference)){{ $reference }} · @endif{{ $purchase->lines_count }} {{ $purchase->lines_count === 1 ? 'ítem' : 'ítems' }}
                                    </span>
                                </td>
                                <td class="md-table__date"><time datetime="{{ $purchase->purchased_at->toDateString() }}">{{ $rowDate }}</time></td>
                                <td class="md-table__nowrap"><x-ui.badge context="status" :tone="$statusTone">{{ $statusLabel }}</x-ui.badge></td>
                                <td class="md-table__nowrap text-end fw-semibold">{{ $rowTotal === null ? 'Sin registrar' : '$ '.number_format((float) $rowTotal, 2, ',', '.') }}</td>
                                <td class="md-table__actions">
                                    <x-ui.row-actions :label="'Más acciones de compra en '.$storeName.', '.$rowDate.(filled($reference) ? ', '.$reference : '')" floating>
                                        <x-slot:primary :href="$detailUrl" wire:navigate.hover>Abrir</x-slot:primary>
                                        @if ($purchase->isDraft())
                                            <x-ui.menu-item icon="bi-pencil" :href="route('meals.purchases.edit', $params)" wire:navigate.hover>Editar borrador</x-ui.menu-item>
                                        @endif
                                        <x-ui.menu-item icon="bi-copy" :data-copy="filled($reference) ? $reference : $purchase->id" x-on:click="copy($el.dataset.copy)">
                                            {{ filled($reference) ? 'Copiar referencia' : 'Copiar ID' }}
                                        </x-ui.menu-item>
                                    </x-ui.row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <x-ui.snackbar state="clipboardOpen"><span x-text="clipboardMessage"></span></x-ui.snackbar>
            </div>
        @endif
    </x-ui.management-card>
</x-module-shell>
