@if ($priceItem)
    @php
        $groups = $priceItem->offers($placeFilter ?: null)->groupBy(fn ($offer) => $offer['price']->store_id ?: 'unknown')
            ->sortBy(fn ($offers) => $offers->first()['price']->store?->name ?? 'Sin tienda');
        $unitLabel = $priceItem->base_unit ? \App\Services\Meal\UnitConverter::comparisonLabel($priceItem->base_unit) : null;
    @endphp
    <x-ui.dialog :standard="true" :persistent-content="true" state="true" size="md"
                 close-expression="$wire.closeStorePrices()" :title="'Precios de '.$priceItem->name" icon="bi-tags">
        @forelse ($groups as $offers)
            @php
                $store = $offers->first()['price']->store;
                $logo = $store?->logoUrl();
            @endphp
            <section class="shopping-price-store">
                <h3 class="md-title-small shopping-price-store__title">
                    <span class="shopping-price-store__logo" aria-hidden="true" x-data>
                        <i class="bi bi-shop"></i>
                        @if ($logo)
                            <img src="{{ $logo }}" alt="" width="36" height="36" loading="lazy" x-on:error="$el.hidden = true">
                        @endif
                    </span>
                    {{ $store?->name ?? 'Sin tienda' }}
                </h3>
                <dl class="shopping-price-store__offers">
                    @foreach ($offers as $offer)
                        @php($price = $offer['price'])
                        <div class="shopping-price-store__offer">
                            <dt>
                                <span class="purchase-product-thumbnail-row">
                                    @include('livewire.meal.purchase-thumbnail', ['photo' => \App\Services\Meal\PurchaseThumbnail::url($priceItem, $offer['variant'])])
                                    <span>{{ $offer['variant']->label($priceItem->base_unit) }}</span>
                                </span>
                                <span class="md-table__meta">
                                    {{ $price->paid ? 'Pagado' : 'Registrado' }} · {{ $price->observed_on->format('d/m/Y') }}
                                </span>
                            </dt>
                            <dd>
                                <strong>{{ $price->comparisonCurrency() ? '$'.number_format((float) $price->amount, 0, ',', '.') : number_format((float) $price->amount, 2, ',', '.') }}</strong>
                                @if ($offer['per_base'] !== null && $price->comparisonCurrency() && $unitLabel)
                                    <span class="md-table__meta">${{ number_format($offer['per_base'], 0, ',', '.') }} / {{ $unitLabel }}</span>
                                @elseif (! $price->comparisonCurrency())
                                    <span class="md-table__meta">Moneda sin confirmar</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @empty
            <p>No hay precios registrados para este filtro.</p>
        @endforelse
        <x-slot:actions>
            <x-ui.action variant="text" x-on:click="$wire.closeStorePrices()">Cerrar</x-ui.action>
            <x-ui.action icon="bi-bar-chart" :href="route('meals.compare', ['item' => $priceItem, 'store' => $placeFilter ?: null])" wire:navigate.hover>
                Comparar precios
            </x-ui.action>
        </x-slot:actions>
    </x-ui.dialog>
@endif
