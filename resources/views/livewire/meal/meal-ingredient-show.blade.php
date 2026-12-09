<x-module-shell module="meals" archetype="detail" :title="$item->name" :tabs="$tabs"
                :active-route="$currentRoute" :reveal-active="true" :back="['href' => $backUrl, 'label' => 'Volver a ingredientes']">
    <x-ui.card variant="outlined" class="ingredient-summary mb-3" aria-label="Resumen del ingrediente" role="region">
        <div class="d-flex align-items-center flex-wrap gap-3">
            @include('livewire.meal.purchase-thumbnail', ['photo' => \App\Services\Meal\PurchaseThumbnail::catalogUrl($item)])
            <dl class="d-flex flex-wrap align-items-center gap-3 me-auto mb-0">
                <div>
                    <dt class="md-label-medium">Stock actual</dt>
                    <dd class="md-title-medium mb-0">
                        {{ $item->base_unit && $item->stock !== null ? $item->formatQuantity($item->stock) : 'Sin registrar' }}
                    </dd>
                </div>
                @if ($item->storageLocation)
                    <div>
                        <dt class="md-label-medium">Ubicación</dt>
                        <dd class="md-body-medium mb-0">{{ $item->storageLocation->name }}</dd>
                    </div>
                @endif
            </dl>
            <livewire:meal.meal-ingredient-editor :ingredient-id="$item->id" :key="'edit-'.$item->id" @ingredient-detail-updated="$refresh" />
        </div>
    </x-ui.card>

    @if ($section === 'prices')
        <livewire:meal.meal-product-compare :item="$item" :embedded="true" :key="'price-'.$item->id" />
    @elseif ($section === 'movements')
        <livewire:meal.meal-inventory-history :item="$item->id" :embedded="true" :key="'movement-'.$item->id" />
    @else
        <x-ui.management-card id="ingredient-usage" :refreshable="false" title="Recetas con este ingrediente" icon="bi-book">
            @if ($recipes->isEmpty())
                <x-ui.state variant="empty" title="Sin recetas con este ingrediente" />
            @else
                <ul class="list-unstyled mb-0">
                    @foreach ($recipes as $recipe)
                        <li class="d-flex flex-wrap justify-content-between gap-2 py-2" wire:key="ingredient-recipe-{{ $recipe->id }}">
                            <span>{{ $recipe->name }}</span>
                            <span class="md-body-small meal-muted">{{ $recipe->meal_plan_items_count }} en el plan de comidas</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.management-card>
    @endif
</x-module-shell>
