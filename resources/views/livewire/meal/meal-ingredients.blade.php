@php
    $createAction = ['label' => 'Agregar ingrediente', 'icon' => 'bi-basket', 'action' => 'openForm'];
    $bulkAction = ['label' => 'Agregar varios', 'icon' => 'bi-magic', 'event' => 'open-bulk-ingredient-assistant', 'create' => true];
@endphp

<x-module-shell module="meals" active-route="meals.ingredients">

    <x-ui.management-card id="meal-ingredients" :create-actions="[$createAction, $bulkAction]" title="Catálogo de ingredientes" icon="bi-basket" :count="'('.$ingredients->total().' / '.$catalogTotal.')'"
                          search="search" search-placeholder="Buscar ingredientes" :active-filters="$activeFilters"
                          :paginator="$ingredients" noun="ingredientes" alpine="openMenu: null">
        <x-slot:filters>
            <x-ui.multi-select name="categoryFilter" label="Categoría" :options="$this->categoryOptions" all-label="Todas las categorías" icon="bi-tag" />
            <x-ui.multi-select name="locationFilter" label="Ubicación" :options="$this->locationFilterOptions()" all-label="Todas las ubicaciones" icon="bi-geo-alt" />
            <x-ui.select name="filterStore" label="Tienda" placeholder="Todas" icon="bi-shop" :selected="$storeFilter" wire:model.live="storeFilter"
                         :options="['__none' => 'Sin tienda'] + $stores->all()" />
            <x-ui.select name="filterPrice" label="Precio" placeholder="Todos" icon="bi-currency-dollar" :selected="$priceFilter" wire:model.live="priceFilter"
                         :options="['with' => 'Con precio', 'without' => 'Sin precio']" />
            <x-ui.select name="filterCart" label="Lista de compras" placeholder="Todos" icon="bi-cart3" :selected="$cartFilter" wire:model.live="cartFilter"
                         :options="['yes' => 'En la lista', 'no' => 'Fuera de la lista']" />
            <x-ui.select name="filterUsage" label="Uso en recetas" placeholder="Todos" icon="bi-book" :selected="$usageFilter" wire:model.live="usageFilter"
                         :options="['used' => 'Usados en recetas', 'unused' => 'Sin usar en recetas']" />
            <x-ui.select name="filterData" label="Datos" placeholder="Todos" icon="bi-exclamation-diamond" :selected="$dataFilter" wire:model.live="dataFilter"
                         :options="['pending' => 'Pendientes de completar']" />
        </x-slot:filters>
        <x-slot:filterActions>
            <x-ui.action variant="outlined" icon="bi-eraser" wire:click="clearFilters" x-on:click="filtersOpen = false">Limpiar</x-ui.action>
            <x-ui.action variant="filled" icon="bi-funnel-fill" x-on:click="filtersOpen = false">Filtrar</x-ui.action>
        </x-slot:filterActions>
        @if ($appliedFilters !== [])
            <x-slot:strip>
                <x-ui.applied-filters :filters="$appliedFilters" />
            </x-slot:strip>
        @endif

    @if ($ingredients->isEmpty())
        <x-ui.state :variant="$search || $activeFilters ? 'filtered-empty' : 'empty'" icon="bi-basket"
                    :title="$search || $activeFilters ? 'No se encontraron ingredientes con esos filtros.' : 'Aún no tienes ingredientes. ¡Agrega el primero!'" />
    @else
        <table class="md-table md-table--stack">
            <thead>
                <tr>
                    <th scope="col">Ingrediente</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Stock</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="md-table__actions"><span class="visually-hidden">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ingredients as $item)
                    @php
                        [$statusLabel, $statusTone] = match (true) {
                            (float) $item->stock <= 0 => ['Sin stock', 'danger'],
                            $item->isBelowMinimum() => ['Por agotarse', 'warning'],
                            default => ['En stock', 'success'],
                        };
                    @endphp
                    <tr wire:key="ingredient-{{ $item->id }}">
                        <td class="md-table__title">
                            @php
                                $detailParams = ['item' => $item->id, 'return' => ['screen' => 'ingredients', 'filters' => ['q' => $search, 'ingredient' => $ingredientId, 'categories' => $categoryFilter, 'locations' => $locationFilter, 'store' => $storeFilter, 'price' => $priceFilter, 'cart' => $cartFilter, 'data' => $dataFilter, 'usage' => $usageFilter, 'page' => $this->getPage(), 'per_page' => $perPage]]];
                            @endphp
                            <span class="purchase-product-thumbnail-row">
                            @include('livewire.meal.purchase-thumbnail', ['photo' => \App\Services\Meal\PurchaseThumbnail::catalogUrl($item)])
                            <a class="ingredient-detail-link miso-entity-link" href="{{ route('meals.ingredients.show', $detailParams) }}" wire:navigate.hover>{{ $item->name }}</a>
                            @if ($item->next_purchase)<i class="bi bi-cart-check-fill ingredient-in-cart" title="En la lista de compras" aria-label="En la lista de compras"></i>@endif
                            </span>
                            @unless ($item->base_unit)<span class="md-chip md-chip--small ingredient-flag" title="Define la unidad base: g, ml o unidad">Sin unidad base</span>@endunless
                            @if ($item->variants->isNotEmpty())
                                <span class="md-table__meta ingredient-offers">
                                    @foreach ($item->variants as $variant)
                                        @php
                                            $cheapest = $variant->latestPrices()->sortBy(fn ($p) => (float) $p->amount)->first();
                                            $perBase = $variant->pricePerBase($cheapest, $item->base_unit);
                                        @endphp
                                        <span class="ingredient-variant-chip {{ $variant->isComparable() ? '' : 'is-pending' }}" title="{{ $variant->isComparable() ? '' : 'Pendiente de completar: falta el contenido' }}">
                                            @if ($variant->is_preferred)<i class="bi bi-star-fill" aria-label="Preferida"></i>@endif
                                            {{ $variant->label($item->base_unit) }}
                                            @if ($cheapest) · {{ $cheapest->store?->name }} ${{ number_format($cheapest->amount, 0, ',', '.') }}@endif
                                            @if ($perBase !== null) <small>(${{ number_format($perBase, 0, ',', '.') }}/{{ \App\Services\Meal\UnitConverter::comparisonLabel($item->base_unit) }})</small>@endif
                                        </span>
                                    @endforeach
                                </span>
                            @endif
                        </td>
                        <td>{{ $item->category?->name ?? 'Sin categoría' }}</td>
                        <td class="md-table__nowrap {{ $item->isBelowMinimum() ? 'ingredient-flag' : '' }}">{{ (float) $item->stock > 0 ? $item->formatQuantity($item->stock) : '—' }}</td>
                        <td class="md-table__nowrap"><x-ui.badge class="ingredient-stock-status" context="status" :tone="$statusTone">{{ $statusLabel }}</x-ui.badge></td>
                        <td class="md-table__actions">
                            <x-ui.row-actions :label="'Más acciones de '.$item->name">
                                <x-slot:primary wire:click="openForm('{{ $item->id }}')">Editar</x-slot:primary>
                                <x-ui.menu-item icon="bi-journal-text" :href="route('meals.ingredients.movements', $detailParams)" wire:navigate.hover>Ver Kardex</x-ui.menu-item>
                                @if ($item->variants->isNotEmpty())
                                    <x-ui.menu-item icon="bi-bar-chart-steps" :href="route('meals.ingredients.show', $detailParams)" wire:navigate.hover>Comparar precios</x-ui.menu-item>
                                @endif
                                <x-ui.menu-item :icon="$item->next_purchase ? 'bi-cart-dash' : 'bi-cart-plus'" wire:click="toggleNextPurchase('{{ $item->id }}')">{{ $item->next_purchase ? 'Quitar de compras' : 'Agregar a compras' }}</x-ui.menu-item>
                                <x-ui.menu-item icon="bi-intersect" wire:click="openMerge('{{ $item->id }}')">Convertir en variante de…</x-ui.menu-item>
                                <x-ui.menu-divider />
                                <x-ui.menu-item icon="bi-trash" tone="danger" wire:click="delete('{{ $item->id }}')"
                                                wire:confirm="El ingrediente y sus variantes, precios y alias se eliminan de forma permanente.">Eliminar</x-ui.menu-item>
                            </x-ui.row-actions>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    </x-ui.management-card>

    @if ($merge)
        @php
            $p = $merge['preview'];
            $plural = fn (int $n, string $one, string $many) => $n.' '.($n === 1 ? $one : $many);
            $flavorTag = trim($mergeFlavor);
        @endphp
        <div x-data="{ open: true }" wire:key="merge-{{ $merge['source']->id }}">
            <x-ui.dialog state="open" title="Convertir en variante" icon="bi-intersect" size="lg" x-on:md-surface-close="$wire.closeMerge()">
                <div class="ingredient-merge">
                    <p class="md-body-medium"><strong>{{ $merge['source']->name }}</strong> dejará de ser un producto aparte: pasará a ser una variante del producto principal que elijas.</p>

                    <section class="ingredient-merge__step">
                        <h3 class="md-title-small"><span class="ingredient-merge__num">1</span> Producto principal</h3>
                        <x-ui.combobox name="mergeTargetId" label="Convertir en variante de" placeholder="Sin elegir" :options="$merge['targets']" wire:model.live="mergeTargetId" />
                        @if ($mergeSuggested)
                            <p class="md-supporting-text"><i class="bi bi-lightbulb" aria-hidden="true"></i> Sugerido por el nombre.</p>
                        @endif
                    </section>

                    <section class="ingredient-merge__step">
                        <h3 class="md-title-small"><span class="ingredient-merge__num">2</span> Cómo queda la variante</h3>
                        <p class="md-supporting-text">Lo que diferencia a este producto del principal. Se aplica a cada una de sus variantes.</p>
                        <x-ui.field name="mergeFlavor" label="Sabor o tipo" maxlength="60" help="Ej. manzanilla, congelada, infantil." wire:model.live.debounce.300ms="mergeFlavor" />
                        @if ($merge['variants']->isNotEmpty())
                            <ul class="ingredient-merge__variants">
                                @foreach ($merge['variants'] as $variant)
                                    @php
                                        $after = collect([$variant->brand?->name, collect([$flavorTag ?: null, $variant->flavor])->filter()->unique()->implode(' · ') ?: null, \App\Models\ShoppingItemVariant::PACKAGINGS[$variant->packaging] ?? null])->filter()->implode(' · ');
                                    @endphp
                                    <li wire:key="merge-variant-{{ $variant->id }}"><span>{{ $variant->label() }}</span><span><i class="bi bi-arrow-right" aria-hidden="true"></i> {{ $after ?: 'Variante' }}</span></li>
                                @endforeach
                            </ul>
                        @elseif ($flavorTag !== '')
                            <p class="md-supporting-text">No tiene variantes: se creará la variante «{{ $flavorTag }}» en el producto principal.</p>
                        @endif
                    </section>

                    <section class="ingredient-merge__step">
                        <h3 class="md-title-small"><span class="ingredient-merge__num">3</span> Qué se mueve</h3>
                        <ul class="ingredient-merge__moves">
                            <li><i class="bi bi-tag" aria-hidden="true"></i><span><strong>{{ $plural($p['prices'], 'precio', 'precios') }}</strong> {{ $p['prices'] === 1 ? 'pasa' : 'pasan' }} a la variante, con su tienda y fecha.</span></li>
                            <li><i class="bi bi-box-seam" aria-hidden="true"></i><span><strong>Stock:</strong> {{ $p['stock'] > 0 ? $merge['source']->formatQuantity($p['stock']) : 'nada' }} se suma al producto principal.</span></li>
                            <li><i class="bi bi-receipt" aria-hidden="true"></i><span><strong>{{ $plural($p['purchases'], 'línea de compra', 'líneas de compra') }}</strong> {{ $p['purchases'] === 1 ? 'queda registrada' : 'quedan registradas' }} con el producto principal.</span></li>
                            <li><i class="bi bi-book" aria-hidden="true"></i><span><strong>{{ $plural($p['recipes'], 'receta', 'recetas') }}</strong> {{ $p['recipes'] === 1 ? 'usará' : 'usarán' }} el producto principal.</span></li>
                            @if ($merge['source']->next_purchase)
                                <li><i class="bi bi-cart3" aria-hidden="true"></i><span>Está en la lista de compras: el principal queda en la lista.</span></li>
                            @endif
                        </ul>
                        <label class="d-flex align-items-center gap-2"><input type="checkbox" class="md-checkbox" wire:model="mergeKeepAlias"> <span class="md-body-medium">Guardar «{{ $merge['source']->name }}» como alias del principal</span></label>
                        <p class="ingredient-merge__warning" role="note"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> «{{ $merge['source']->name }}» se elimina del catálogo. Esta acción no se puede deshacer.</p>
                    </section>
                </div>
                <x-slot:actions>
                    <x-ui.action variant="text" wire:click="closeMerge">Cancelar</x-ui.action>
                    <x-ui.action variant="filled" icon="bi-intersect" wire:click="confirmMerge" wire:loading.attr="disabled" wire:target="confirmMerge">Convertir</x-ui.action>
                </x-slot:actions>
            </x-ui.dialog>
        </div>
    @endif


    @include('livewire.meal._ingredient-editor')
        <x-module-actions :primary="$createAction" :secondary="[$bulkAction]" :split="true" />
        <livewire:meal.bulk-ingredient-assistant context="ingredients" />
</x-module-shell>
