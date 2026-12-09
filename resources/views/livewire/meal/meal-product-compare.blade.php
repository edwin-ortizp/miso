@php
    $money = fn ($value) => '$'.number_format((float) $value, 0, ',', '.');
    $perBaseMoney = fn ($value) => '$'.number_format((float) $value, $value < 100 ? 2 : 0, ',', '.');
    $createAction = ['label' => 'Registrar precio', 'icon' => 'bi-receipt', 'action' => 'openForm'];
@endphp
@if ($embedded)
    <div>
        @include('livewire.meal._ingredient-price-grid')
        <x-module-actions :primary="$createAction" />
        <livewire:meal.store-catalog />
    </div>
@else
<x-module-shell module="meals">
    <x-slot:actions>
        <x-module-actions :primary="$createAction"
                          :secondary="[['label' => 'Tiendas', 'icon' => 'bi-shop', 'event' => 'open-store-catalog']]" />
        <livewire:meal.store-catalog />
    </x-slot:actions>

    <div class="compare-header mb-3">
        <a href="{{ route('meals.ingredients') }}" wire:navigate.hover class="md-btn-text"><i class="bi bi-arrow-left" aria-hidden="true"></i> Ingredientes</a>
        <h2 class="md-headline-small mb-0">{{ $product->name }}</h2>
        <span class="md-body-medium meal-muted">
            @if ($comparisonLabel)
                Precios comparados por {{ $comparisonLabel }}
            @else
                Define la unidad base del producto para poder comparar precios.
            @endif
        </span>
    </div>

    @include('livewire.meal._ingredient-prices')
</x-module-shell>
@endif
