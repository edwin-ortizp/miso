@php
    $offers = $item->offers($placeFilter ?: null);
    $subtotal = $item->estimatedSubtotal($placeFilter ?: null);
    $storeCount = $offers->pluck('price.store_id')->filter()->unique()->count();
@endphp
<tr wire:key="shopping-item-{{ $rowKey ?? $item->id }}">
    <td class="md-table__title">
        <span class="purchase-product-thumbnail-row">
            @include('livewire.meal.purchase-thumbnail', ['photo' => \App\Services\Meal\PurchaseThumbnail::catalogUrl($item)])
            <span class="shopping-table__name">{{ $item->name }}</span>
        </span>
        @if ($item->base_unit)
            <span class="md-table__meta">{{ $item->baseUnitLabel() }}</span>
        @endif
        @if ($neededItemIds->contains($item->id))
            <i class="bi bi-calendar-week" role="img" title="Necesario por una receta" aria-label="Necesario por una receta"></i>
        @endif
    </td>
    <td class="text-end md-table__nowrap">
        <span class="shopping-table__mobile-label" aria-hidden="true">Cantidad:</span>
        {{ $item->to_buy > 0 ? rtrim(rtrim(number_format($item->to_buy, 3, ',', ''), '0'), ',') : '—' }}
    </td>
    <td class="text-end md-table__nowrap">
        <span class="shopping-table__subtotal">
            <span>
                <span class="shopping-table__mobile-label" aria-hidden="true">Estimado:</span>
                {{ $subtotal !== null ? '$'.number_format($subtotal, 0, ',', '.') : 'Sin precio' }}
            </span>
            @if ($storeCount > 0)
                @php($storeLabel = $storeCount.' '.($storeCount === 1 ? 'tienda' : 'tiendas'))
                <x-ui.action variant="text" size="sm" class="shopping-table__store-count"
                    aria-haspopup="dialog" :aria-label="'Ver precios de '.$item->name.' en '.$storeLabel"
                    :title="'Ver precios en '.$storeLabel" wire:click="openStorePrices('{{ $item->id }}')">
                    <x-ui.badge class="shopping-table__store-badge" tone="primary" aria-hidden="true">{{ $storeCount }}</x-ui.badge>
                </x-ui.action>
            @else
                <span class="shopping-table__store-count-space" aria-hidden="true"></span>
            @endif
        </span>
    </td>
    <td class="md-table__actions">
        <x-ui.menu size="sm" :label="'Acciones de '.$item->name">
            @if ($storeCount === 0 && $offers->isNotEmpty())
                <x-ui.menu-item icon="bi-tags" aria-haspopup="dialog" :aria-label="'Ver precios de '.$item->name"
                    wire:click="openStorePrices('{{ $item->id }}')">
                    Ver precios
                </x-ui.menu-item>
            @endif
            <x-ui.menu-item icon="bi-x-lg" :aria-label="'Quitar '.$item->name.' de la lista'"
                wire:click="removeFromList('{{ $item->id }}')"
                wire:confirm="¿Quitar {{ $item->name }} de la lista? No cambia el inventario.">
                Quitar de la lista
            </x-ui.menu-item>
        </x-ui.menu>
    </td>
</tr>
