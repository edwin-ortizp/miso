@if ($showForm)
<x-ui.form-dialog :open="$showForm" close="closeForm" submit-action="createMarketItem" :protect-changes="false"
    id="shopping-item-dialog" class="market-dialog" title="Agregar al mercado" icon="bi-cart-plus" module="meals">
    @if ($marketCreate)
        <div class="market-stack" wire:key="market-create">
            <p>El producto se guardará en Ingredientes y se agregará a tu lista.</p>
            <x-ui.field name="itemName" label="Nombre" :required="true" autocomplete="off" wire:model="itemName" />
            <x-ui.category-select name="itemCategory" label="Categoría" placeholder="Sin categoría"
                :options="$this->categoryOptions" :selected="$itemCategory" wire:model="itemCategory" />
            <x-ui.select name="itemBaseUnit" label="Unidad de inventario" :options="\App\Models\ShoppingItem::BASE_UNITS"
                :selected="$itemBaseUnit" wire:model="itemBaseUnit" />
        </div>
    @else
        <div class="market-stack" wire:key="market-catalog" x-data="marketBarcode">
            <div class="d-flex align-items-end gap-2">
                <div class="flex-grow-1" x-ref="catalogSearch">
                    <x-ui.field name="marketSearch" label="Buscar en el catálogo" type="search" placeholder="Ej. manzana, aceite"
                        autocomplete="off" wire:model.live.debounce.300ms="marketSearch"
                        @input="open && backToCatalog(true)"
                        onkeydown="if(event.key === 'Enter') event.preventDefault()" />
                </div>
                <x-ui.icon-action icon="bi-upc-scan" label="Escanear código" x-ref="toggle"
                    x-bind:aria-expanded="open.toString()" @click="toggle" />
            </div>
            @include('livewire.meal.market-barcode')
            <div class="market-stack" x-show="!open">
                @if (trim($marketSearch) === '')
                    @if ($marketActive)
                        <nav class="market-breadcrumb" aria-label="Categorías">
                            <x-ui.action variant="text" wire:click="browseMarket">Todas</x-ui.action>
                            @if ($marketActive->parent_id && ($parent = $marketGroupIndex->get($marketActive->parent_id)))
                                <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                <x-ui.action variant="text" wire:click="browseMarket('{{ $parent->id }}')">{{ $parent->name }}</x-ui.action>
                            @endif
                            <i class="bi bi-chevron-right" aria-hidden="true"></i><strong aria-current="page">{{ $marketActive->name }}</strong>
                        </nav>
                    @endif
                    @if ($marketGroups->isNotEmpty())
                        <div class="market-grid" aria-label="Explorar categorías">
                            @foreach ($marketGroups as $category)
                                <x-ui.action variant="text" class="market-tile" wire:key="market-category-{{ $category->id }}" wire:click="browseMarket('{{ $category->id }}')">
                                    @include('livewire.meal.market-image', ['image' => $category->marketPhotoUrl(), 'key' => $category->key, 'illustrate' => true])
                                    <strong>{{ $category->name }}</strong>
                                </x-ui.action>
                            @endforeach
                        </div>
                    @endif
                @endif
                <h3 class="md-title-medium">{{ trim($marketSearch) !== '' ? 'Resultados en todo el catálogo' : ($marketActive?->name ?? 'Todos los productos') }}</h3>
                @if ($marketItems->isEmpty())
                    <p role="status">{{ trim($marketSearch) !== '' ? 'No hay productos que coincidan.' : 'No hay productos aquí todavía.' }}</p>
                @else
                    <ul class="market-grid market-products" aria-label="Productos">
                        @foreach ($marketItems as $product)
                            @php($amount = $product->next_purchase ? (float) $product->to_buy : null)
                            <li class="market-tile" wire:key="market-product-{{ $product->id }}">
                                @include('livewire.meal.market-image', ['image' => \App\Services\Meal\PurchaseThumbnail::catalogUrl($product), 'key' => $marketGroupIndex->get($product->category_id)?->key])
                                <strong>{{ $product->name }}</strong>
                                <div class="market-quantity" role="group" aria-label="Cantidad de {{ $product->name }}">
                                    @if ($amount !== null)
                                        <x-ui.icon-action icon="bi-dash" :label="'Reducir '.$product->name"
                                            wire:click="changeMarketQuantity('{{ $product->id }}', {{ json_encode($amount) }}, -1)"
                                            wire:loading.attr="disabled" wire:target="changeMarketQuantity" />
                                        <span aria-live="polite">{{ rtrim(rtrim(number_format($amount, 3, ',', ''), '0'), ',') }}</span>
                                    @endif
                                    <x-ui.icon-action icon="bi-plus-lg" :label="($amount === null ? 'Agregar ' : 'Aumentar ').$product->name"
                                        wire:click="changeMarketQuantity('{{ $product->id }}', {{ json_encode($amount) }}, 1)"
                                        wire:loading.attr="disabled" wire:target="changeMarketQuantity" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($marketHasMore)
                    <x-ui.action variant="outlined" wire:click="moreMarket">Ver más productos</x-ui.action>
                @endif
                <x-ui.action variant="text" wire:click="newMarketItem"><i class="bi bi-plus-circle" aria-hidden="true"></i> Crear producto</x-ui.action>
            </div>
        </div>
    @endif
    <x-slot:actions>
        @if ($marketCreate)
            <x-ui.action variant="text" wire:click="$set('marketCreate', false)">Volver al catálogo</x-ui.action>
            <x-ui.action type="submit" wire:loading.attr="disabled" wire:target="createMarketItem">Crear y agregar</x-ui.action>
        @else
            <x-ui.action icon="bi-cart3" wire:click="viewMarketList" wire:loading.attr="disabled" wire:target="changeMarketQuantity">
                <span aria-live="polite">Ver lista · {{ $marketCount }} {{ $marketCount === 1 ? 'producto' : 'productos' }}</span>
            </x-ui.action>
        @endif
    </x-slot:actions>
</x-ui.form-dialog>
@endif
