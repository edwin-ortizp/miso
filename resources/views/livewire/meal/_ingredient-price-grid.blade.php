@php
    $currentPrices = $comparable->concat($unranked);
    $bestUnitPrice = $comparable->count() > 1 ? $comparable->first()['per_base'] : null;
    $appliedFilters = array_values(array_filter([
        $storeFilter !== '' ? ['key' => 'storeFilter', 'value' => null, 'label' => 'Tienda: '.($stores[$storeFilter] ?? $storeFilter), 'icon' => 'bi-shop'] : null,
        $brandFilter !== '' ? ['key' => 'brandFilter', 'value' => null, 'label' => 'Marca: '.($brands[$brandFilter] ?? $brandFilter), 'icon' => 'bi-award'] : null,
    ]));
@endphp
<div class="d-flex flex-column gap-3">
    <x-ui.management-card id="meal-compare" title="Precios por tienda" icon="bi-shop"
                          :create-actions="[$createAction]" :active-filters="count($appliedFilters)" :refreshable="false">
        <x-slot:menu>
            <x-ui.menu-item icon="bi-shop" x-on:click="$dispatch('open-store-catalog')">Tiendas</x-ui.menu-item>
        </x-slot:menu>
        @if ($stores->isNotEmpty() || $brands->isNotEmpty())
            <x-slot:filters>
                <div class="d-flex flex-column gap-3">
                    @if ($stores->isNotEmpty())
                        <x-ui.select name="storeFilter" label="Tienda" placeholder="Todas" :options="$stores->all()" :selected="$storeFilter" wire:model.live="storeFilter" />
                    @endif
                    @if ($brands->isNotEmpty())
                        <x-ui.select name="brandFilter" label="Marca" placeholder="Todas" :options="$brands->all()" :selected="$brandFilter" wire:model.live="brandFilter" />
                    @endif
                </div>
            </x-slot:filters>
        @endif
        @if ($appliedFilters)
            <x-slot:strip><x-ui.applied-filters :filters="$appliedFilters" /></x-slot:strip>
        @endif

        @if ($currentPrices->isNotEmpty() || $variantsWithoutPrice->isNotEmpty())
            <table class="md-table md-table--stack ingredient-price-table">
                <caption class="visually-hidden">Último precio por presentación y tienda</caption>
                <thead>
                    <tr><th scope="col">Presentación</th><th scope="col">Tienda</th><th scope="col">Precio</th>
                        <th scope="col">{{ $comparisonLabel ? 'Por '.$comparisonLabel : 'Comparación' }}</th>
                        <th scope="col">Registro</th><th scope="col" class="md-table__actions"><span class="visually-hidden">Acciones</span></th></tr>
                </thead>
                <tbody>
                @foreach ($currentPrices as $offer)
                    @php
                        $variant = $offer['variant'];
                        $price = $offer['price'];
                        $canCompare = $offer['per_base'] !== null && $price->comparisonCurrency() !== null;
                        $lowest = $canCompare && $bestUnitPrice !== null && abs($offer['per_base'] - $bestUnitPrice) < 0.000001;
                    @endphp
                    <tr wire:key="ingredient-offer-{{ $price->id }}">
                        <td class="md-table__title">
                            @include('livewire.meal._ingredient-presentation', ['variant' => $variant])
                        </td>
                        <td>{{ $price->store?->name ?? 'Sin tienda' }}</td>
                        <td class="md-table__nowrap"><strong>{{ $price->comparisonCurrency() ? $money($price->amount).' COP' : number_format((float) $price->amount, 2, ',', '.') }}</strong></td>
                        <td>
                            @if ($canCompare)
                                <span @class(['ingredient-unit-price', 'ingredient-unit-price--best' => $lowest])>
                                    @if ($lowest)<i class="bi bi-star-fill" aria-hidden="true"></i>@endif
                                    <strong>{{ $perBaseMoney($offer['per_base']) }} / {{ $comparisonLabel }}</strong>
                                    @if ($lowest)<small>Menor registrado</small>@endif
                                </span>
                            @elseif (! $price->comparisonCurrency())
                                <span class="md-body-small">Moneda sin confirmar</span>
                            @else
                                <span class="md-body-small">Falta contenido</span>
                            @endif
                        </td>
                        <td class="md-table__notes">
                            <time datetime="{{ $price->observed_on->toDateString() }}">{{ $price->observed_on->locale('es')->translatedFormat('j M Y') }}</time>
                            <span class="md-table__meta">{{ \App\Models\ShoppingItemPrice::SOURCES[$price->source] ?? $price->source }} · {{ $price->paid ? 'Pagado' : 'Observado' }}</span>
                            @if ($price->isStale() || ! $price->isVerified())
                                <span class="md-table__meta">{{ implode(' · ', array_filter([$price->isStale() ? 'Más de '.\App\Models\ShoppingItemPrice::STALE_AFTER_DAYS.' días' : null, ! $price->isVerified() ? 'Sin verificar' : null])) }}</span>
                            @endif
                        </td>
                        <td class="md-table__actions">
                            @if ($price->purchase_line_id && $price->isVerified())
                                <x-ui.action variant="outlined" shape="rectangle" size="sm" class="ingredient-price-action" wire:click="openForm('{{ $variant->id }}', '{{ $price->store_id }}')">Nuevo precio</x-ui.action>
                            @else
                                <x-ui.row-actions :label="'Más acciones del precio de '.$variant->label($product->base_unit)">
                                    @if ($price->purchase_line_id)
                                        <x-slot:primary wire:click="openForm('{{ $variant->id }}', '{{ $price->store_id }}')">Nuevo precio</x-slot:primary>
                                    @else
                                        <x-slot:primary wire:click="editPrice('{{ $price->id }}')">Editar precio</x-slot:primary>
                                        <x-ui.menu-item icon="bi-plus-lg" wire:click="openForm('{{ $variant->id }}', '{{ $price->store_id }}')">Nuevo precio</x-ui.menu-item>
                                    @endif
                                    @unless ($price->isVerified())<x-ui.menu-item icon="bi-patch-check" wire:click="verifyPrice('{{ $price->id }}')">Marcar verificado</x-ui.menu-item>@endunless
                                </x-ui.row-actions>
                            @endif
                        </td>
                    </tr>
                @endforeach
                @foreach ($variantsWithoutPrice as $variant)
                    <tr wire:key="ingredient-unpriced-{{ $variant->id }}">
                        <td class="md-table__title">@include('livewire.meal._ingredient-presentation', ['variant' => $variant])</td>
                        <td></td><td>Sin precio</td><td>{{ $variant->isComparable() ? '' : 'Falta contenido' }}</td><td></td>
                        <td class="md-table__actions">
                            <x-ui.action variant="outlined" shape="rectangle" size="sm" class="ingredient-price-action" wire:click="openForm('{{ $variant->id }}')">Nuevo precio</x-ui.action>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <x-ui.state :variant="$appliedFilters ? 'filtered-empty' : 'empty'"
                        :title="$appliedFilters ? 'Sin resultados para estos filtros' : 'Sin presentaciones registradas'"
                        :message="$appliedFilters ? null : 'Agrega una presentación desde Editar para registrar su precio.'" />
        @endif
    </x-ui.management-card>

    @if ($otherPrices->isNotEmpty())
        <x-ui.management-card id="ingredient-price-history" title="Precios anteriores" icon="bi-clock-history" :refreshable="false">
            <table class="md-table md-table--stack ingredient-price-table">
                <caption class="visually-hidden">Precios anteriores por fecha</caption>
                <thead><tr><th scope="col">Presentación</th><th scope="col">Tienda</th><th scope="col">Precio</th><th scope="col">Registro</th><th scope="col" class="md-table__actions"><span class="visually-hidden">Acciones</span></th></tr></thead>
                <tbody>
                    @foreach ($otherPrices as $row)
                        @php
                            $variant = $row['variant'];
                            $price = $row['price'];
                        @endphp
                        <tr wire:key="ingredient-previous-price-{{ $price->id }}">
                            <td class="md-table__title">{{ $variant->label($product->base_unit) }}</td>
                            <td>{{ $price->store?->name ?? 'Sin tienda' }}</td>
                            <td>{{ $price->comparisonCurrency() ? $money($price->amount).' COP' : number_format((float) $price->amount, 2, ',', '.').' · Moneda sin confirmar' }}</td>
                            <td class="md-table__notes">{{ $price->observed_on->locale('es')->translatedFormat('j M Y') }} · {{ $price->paid ? 'Pagado' : 'Observado' }}
                                <span class="md-table__meta">{{ \App\Models\ShoppingItemPrice::SOURCES[$price->source] ?? $price->source }}{{ $price->isVerified() ? ' · Verificado' : ' · Sin verificar' }}</span>
                            </td>
                            <td class="md-table__actions">
                                @unless ($price->purchase_line_id)
                                    <x-ui.action variant="outlined" shape="rectangle" size="sm" class="ingredient-price-action" wire:click="editPrice('{{ $price->id }}')">Editar precio</x-ui.action>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.management-card>
    @endif
</div>
