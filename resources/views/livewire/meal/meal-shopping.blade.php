@php
    $createAction = ['label' => 'Agregar al mercado', 'icon' => 'bi-cart-plus', 'action' => 'openForm'];
    $generateShoppingAction = ['label' => 'Generar compras del plan', 'icon' => 'bi-cart-plus', 'event' => 'meal-shopping-preview', 'create' => true];
    $bulkAction = ['label' => 'Agregar varios', 'icon' => 'bi-magic', 'event' => 'open-bulk-ingredient-assistant', 'create' => true];
    $otherCreateActions = [
        $bulkAction,
        ['label' => 'Registrar compra', 'icon' => 'bi-receipt', 'href' => route('meals.purchases.create'), 'create' => true],
        $generateShoppingAction,
    ];
@endphp

<x-module-shell module="meals" active-route="meals.shopping">
    <x-slot:actions>
        <livewire:meal.bulk-ingredient-assistant context="shopping" />
        <x-module-actions :primary="$createAction"
                          :split="true" :secondary="$otherCreateActions" />
        <livewire:meal.meal-plan-shopping-editor :key="'meal-plan-shopping-editor'" />
    </x-slot:actions>

    <x-ui.management-card id="meal-shopping" :create-actions="[$createAction, $bulkAction, $generateShoppingAction]" title="Por comprar" icon="bi-cart3" :count="'('.$totalItems.')'"
                          search="search" search-placeholder="Buscar en lista de compras" :active-filters="$placeFilter !== '' ? 1 : 0"
                          :paginator="$items" noun="artículos" alpine="openMenu: null">
        <x-slot:filters>
            <div class="md-chip-rail md-mcard__filter-chips" role="group" aria-label="Filtros de la compra" @click.outside="openMenu = null">
            <button wire:click="setViewMode('compact')"
                    class="md-chip md-chip-filter {{ $viewMode === 'compact' ? 'selected' : '' }}">
                <i class="bi bi-list"></i> Compacta
            </button>
            <button wire:click="setViewMode('grouped')"
                    class="md-chip md-chip-filter {{ $viewMode === 'grouped' ? 'selected' : '' }}">
                <i class="bi bi-collection"></i> Agrupada
            </button>

            @if ($viewMode === 'grouped')
                <div class="md-chip-rail__divider"></div>

                <button wire:click="toggleGroupBy" class="md-chip md-chip-filter selected">
                    <i class="bi bi-{{ $groupBy === 'category' ? 'tag' : 'geo-alt' }}"></i>
                    {{ $groupBy === 'category' ? 'Por categoría' : 'Por tienda' }}
                </button>
            @endif

            @if ($places->isNotEmpty())
                <div class="md-chip-rail__divider"></div>

                <div class="md-chip-menu" :class="{ 'open': openMenu === 'place' }">
                    <button @click="openMenu = openMenu === 'place' ? null : 'place'"
                            class="md-chip md-chip-filter {{ $placeFilter ? 'selected' : '' }}">
                        {{ $places[$placeFilter] ?? 'Tienda' }}
                        <i class="bi bi-chevron-down md-chip-menu__arrow"></i>
                    </button>
                    <div x-show="openMenu === 'place'" x-transition x-cloak class="md-chip-menu__dropdown">
                        <button wire:click="$set('placeFilter', '')" @click="openMenu = null"
                                class="md-chip-menu__item {{ $placeFilter === '' ? 'active' : '' }}">Todas</button>
                        @foreach ($places as $storeId => $storeName)
                            <button wire:click="$set('placeFilter', '{{ $storeId }}')" @click="openMenu = null"
                                    class="md-chip-menu__item {{ $placeFilter === $storeId ? 'active' : '' }}">{{ $storeName }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            </div>
        </x-slot:filters>
        @php
            $appliedChips = array_values(array_filter([
                $placeFilter !== '' ? ['key' => 'placeFilter', 'value' => null, 'label' => 'Tienda: '.($places[$placeFilter] ?? $placeFilter), 'icon' => 'bi-shop'] : null,
            ]));
        @endphp
        @if ($appliedChips !== [])
            <x-slot:strip>
                <x-ui.applied-filters :filters="$appliedChips" />
            </x-slot:strip>
        @endif

    {{-- Needed from meal plan --}}
    @if ($neededItems->isNotEmpty())
        <details class="shopping-needed mb-3">
            <summary>
                <span class="shopping-needed__icon"><i class="bi bi-calendar-week"></i></span>
                <span>
                    <strong>{{ $neededCount }} necesarios esta semana</strong>
                    <small>Calculados desde tus recetas, descontando lo que tienes en casa{{ $neededCost > 0 ? ' · faltante ≈ $'.number_format($neededCost, 0, ',', '.') : '' }}</small>
                </span>
                <i class="bi bi-chevron-down shopping-needed__arrow"></i>
            </summary>
            <div class="shopping-needed__content">
                @foreach ($neededItems as $needed)
                    @php $item = $needed['shopping_item']; @endphp
                    <span class="shopping-needed__item {{ $item->next_purchase || $needed['missing'] === 0.0 ? 'is-added' : '' }}">
                        {{ $item->name }}
                        <small>
                            @if ($needed['quantity'] === null)
                                ?
                            @elseif ($needed['missing'] > 0)
                                faltan {{ $item->formatQuantity($needed['missing']) }}
                            @else
                                cubierto ({{ $item->formatQuantity($needed['quantity']) }})
                            @endif
                        </small>
                        @if (! $item->next_purchase && $needed['missing'] !== 0.0)
                            <button wire:click="addSuggested('{{ $item->id }}')" title="Agregar a compras" aria-label="Agregar {{ $item->name }} a compras">
                                <i class="bi bi-plus-circle"></i>
                            </button>
                        @endif
                    </span>
                @endforeach
            </div>
        </details>
    @endif

    {{-- Below minimum stock --}}
    @if ($belowMinimum->isNotEmpty())
        <details class="shopping-needed shopping-needed--stock mb-3">
            <summary>
                <span class="shopping-needed__icon"><i class="bi bi-box-seam"></i></span>
                <span><strong>{{ $belowMinimum->count() }} bajo el mínimo</strong><small>Productos con stock en casa por debajo de su mínimo</small></span>
                <i class="bi bi-chevron-down shopping-needed__arrow"></i>
            </summary>
            <div class="shopping-needed__content">
                @foreach ($belowMinimum as $item)
                    <span class="shopping-needed__item">
                        {{ $item->name }}
                        <small>{{ $item->formatQuantity($item->stock) }} / mín. {{ $item->formatQuantity($item->min_stock) }}</small>
                        <button wire:click="addSuggested('{{ $item->id }}')" title="Agregar a compras" aria-label="Agregar {{ $item->name }} a compras">
                            <i class="bi bi-plus-circle"></i>
                        </button>
                    </span>
                @endforeach
            </div>
        </details>
    @endif

    {{-- Shopping list --}}
    @if ($grouped->isEmpty())
        <div class="md-card-elevated p-4 text-center">
            <i class="bi bi-cart3" style="font-size: 2rem; color: var(--md-sys-color-outline);"></i>
            <p class="md-body-large mt-2" style="color: var(--md-sys-color-on-surface-variant);">
                No hay artículos en tu lista de compras.
            </p>
            <p class="md-body-medium" style="color: var(--md-sys-color-on-surface-variant);">
                Abre «Agregar al mercado» y elige qué necesitas.
            </p>
        </div>
    @else
        <table class="md-table md-table--stack shopping-table shopping-list--{{ $viewMode }}">
            <caption class="visually-hidden">Productos por comprar</caption>
            <thead>
                <tr>
                    <th scope="col">Producto</th>
                    <th scope="col" class="text-end">Cantidad</th>
                    <th scope="col" class="text-end">Subtotal estimado</th>
                    <th scope="col" class="md-table__actions">Acciones</th>
                </tr>
            </thead>
            @if ($viewMode === 'compact')
                <tbody>
                    @foreach ($items as $item)
                        @include('livewire.meal._shopping-item', ['rowKey' => $item->id])
                    @endforeach
                </tbody>
            @else
                @foreach ($grouped as $groupName => $groupItems)
                    <tbody wire:key="shopping-group-{{ md5((string) $groupName) }}">
                        <tr class="shopping-group__header">
                            <th scope="rowgroup" colspan="4">
                                <i class="bi bi-{{ $groupBy === 'category' ? 'tag' : 'geo-alt' }}" aria-hidden="true"></i>
                                {{ $groupBy === 'category' ? ($this->categoryOptions[$groupName] ?? ($groupName ?: 'Sin categoría')) : ($groupName ?: 'Sin tienda') }}
                            </th>
                        </tr>
                        @foreach ($groupItems as $item)
                            @include('livewire.meal._shopping-item', ['rowKey' => md5($groupBy.'|'.$groupName.'|'.$item->id)])
                        @endforeach
                    </tbody>
                @endforeach
            @endif
        </table>
    @endif
    </x-ui.management-card>

    @if ($totalItems > 0)
        <x-slot:rail>
            <x-context-widget title="Total estimado" icon="bi-cash-coin" tone="success" class="shopping-summary">
                <div class="shopping-summary__amount">
                    {{ $unpricedCount < $totalItems ? '$'.number_format($estimatedTotal, 0, ',', '.') : 'Sin precios registrados' }}
                </div>
                @if ($placeFilter && isset($places[$placeFilter]))
                    <p class="shopping-summary__note">{{ $places[$placeFilter] }}</p>
                @endif
                <dl class="md-context-list">
                    <div><dt>Productos{{ $search || $placeFilter ? ' filtrados' : ' por comprar' }}</dt><dd>{{ $totalItems }}</dd></div>
                    @if ($unpricedCount > 0)
                        <div><dt>Sin precio</dt><dd>{{ $unpricedCount }}</dd></div>
                    @endif
                </dl>
                @if ($unpricedCount > 0 && $unpricedCount < $totalItems)
                    <p class="shopping-summary__note">Solo incluye los productos con precio.</p>
                @endif
            </x-context-widget>
        </x-slot:rail>
    @endif

    @include('livewire.meal.shopping-prices')
    @include('livewire.meal.shopping-dialogs')

</x-module-shell>
