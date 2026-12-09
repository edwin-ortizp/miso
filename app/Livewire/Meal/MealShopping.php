<?php

namespace App\Livewire\Meal;

use App\Livewire\Concerns\WithCatalogBarcode;
use App\Livewire\Concerns\WithManagementCard;
use App\Livewire\Concerns\WithMealCategories;
use App\Models\MealCategory;
use App\Models\ShoppingItem;
use App\Models\ShoppingItemPrice;
use App\Models\Store;
use App\Services\Meal\InventoryLedger;
use App\Services\Meal\MealNeeds;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Compras')]
class MealShopping extends Component
{
    use WithCatalogBarcode, WithManagementCard, WithMealCategories;

    #[Url(as: 'q', history: true, keep: true)]
    public string $search = '';

    // Id de la tienda: el total y los subtotales usan sus precios.
    #[Url(as: 'place', history: true, keep: true)]
    public string $placeFilter = '';

    #[Url(as: 'group', history: true, keep: true)]
    public string $groupBy = 'category'; // 'category' or 'place'

    #[Url(as: 'view', history: true, keep: true)]
    public string $viewMode = 'compact'; // 'compact' or 'grouped'

    public bool $showForm = false;

    #[Locked]
    public ?string $priceItemId = null;

    public function openStorePrices(string $id): void
    {
        $this->priceItemId = ShoppingItem::where('user_id', auth()->id())
            ->where('next_purchase', true)->whereKey($id)->value('id');
    }

    public function closeStorePrices(): void
    {
        $this->reset('priceItemId');
    }

    public string $marketSearch = '';

    #[Locked]
    public ?string $marketCategory = null;

    #[Locked]
    public int $marketLimit = 24;

    public bool $marketCreate = false;

    public string $itemName = '';

    public $itemQuantity = 1;

    public string $itemBaseUnit = '';

    public string $itemCategory = '';

    public string $itemStoreId = '';

    public $itemPrice = null;

    #[On('purchase-saved')]
    public function refreshPurchases(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPlaceFilter(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        $this->normalizeViewOptions();
    }

    public function openForm(): void
    {
        $this->reset(['itemName', 'itemQuantity', 'itemBaseUnit', 'itemCategory', 'itemStoreId', 'itemPrice']);
        $this->resetValidation();
        $this->reset(['marketCreate', 'marketBarcode']);
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->reset('marketBarcode');
        $this->resetValidation();
    }

    public function viewMarketList(): void
    {
        $this->reset(['search', 'placeFilter']);
        $this->resetPage();
        $this->closeForm();
    }

    public function updatedMarketSearch(): void
    {
        $this->marketLimit = 24;
    }

    public function browseMarket(?string $category = null): void
    {
        abort_unless(auth()->id(), 403);
        if ($category !== null && ! MealCategory::where('user_id', auth()->id())->whereKey($category)->exists()) {
            return;
        }
        $this->reset(['marketSearch', 'marketLimit', 'marketCreate']);
        $this->marketCategory = $category;
    }

    protected function barcodeAllowed(): bool
    {
        return $this->showForm && ! $this->marketCreate;
    }

    public function addMarketBarcodeProduct(string $variantId): bool
    {
        $item = $this->barcodeVariant($variantId)?->shoppingItem;
        if (! $item) {
            return false;
        }
        $this->changeMarketQuantity($item->id, null, 1);

        return true;
    }

    public function moreMarket(): void
    {
        $this->marketLimit = min(480, $this->marketLimit + 24);
    }

    public function newMarketItem(): void
    {
        $this->resetValidation();
        $this->itemName = Str::limit(trim($this->marketSearch), 255, '');
        $this->itemBaseUnit = 'unit';
        $this->itemCategory = $this->marketCategory ?? '';
        $this->marketCreate = true;
    }

    public function createMarketItem(): void
    {
        $owner = auth()->user();
        abort_unless($owner, 403);
        $this->itemName = Str::squish($this->itemName);
        $this->validate([
            'itemName' => ['required', 'string', 'max:255'],
            'itemBaseUnit' => ['required', Rule::in(array_keys(ShoppingItem::BASE_UNITS))],
            'itemCategory' => ['nullable', Rule::exists('meal_categories', 'id')->where('user_id', $owner->id)],
        ], attributes: ['itemName' => 'nombre', 'itemBaseUnit' => 'unidad base', 'itemCategory' => 'categoría']);

        $item = DB::transaction(function () use ($owner) {
            $owner->newQuery()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $name = Str::lower($this->itemName);
            $normalized = Str::ascii($name);
            $existing = ShoppingItem::where('user_id', $owner->id)
                ->with('aliases:id,shopping_item_id,normalized_alias')
                ->get(['id', 'name', 'next_purchase', 'to_buy'])
                ->first(fn ($item) => Str::ascii(Str::lower(Str::squish($item->name))) === $normalized
                    || $item->aliases->contains('normalized_alias', $normalized));
            if ($existing) {
                $this->addError('itemName', 'Ya hay un producto con ese nombre o alias. Búscalo y agrégalo desde el catálogo.');

                return null;
            }

            return ShoppingItem::create([
                'name' => $this->itemName,
                'base_unit' => $this->itemBaseUnit,
                'category_id' => $this->itemCategory ?: null,
                'stock' => 0,
                'status' => 'available',
                'next_purchase' => true,
                'to_buy' => 1,
            ]);
        });
        if ($item) {
            $this->marketSearch = $item->name;
            $this->marketCreate = false;
            $this->resetPage();
        }
    }

    public function changeMarketQuantity(string $id, ?float $expected, int $step): void
    {
        $userId = auth()->id();
        abort_unless($userId, 403);
        if (! in_array($step, [-1, 1], true)) {
            return;
        }

        DB::transaction(function () use ($id, $expected, $step, $userId) {
            $item = ShoppingItem::where('user_id', $userId)->whereKey($id)->lockForUpdate()->first();
            $current = $item?->next_purchase ? (float) $item->to_buy : null;
            if (! $item || $current !== $expected || ($current === null && $step < 0)) {
                return;
            }

            $next = $current === null ? 1 : min(99999, round($current + $step, 3));
            $item->update($next > 0
                ? ['next_purchase' => true, 'to_buy' => $next]
                : ['next_purchase' => false]);
        }, 3);
        $this->resetPage();
    }

    protected function marketData(): array
    {
        $owner = auth()->id();
        abort_unless($owner, 403);
        $groups = MealCategory::where('user_id', $owner)->orderBy('name')->get();
        $term = Str::limit(Str::squish($this->marketSearch), 120, '');
        $active = $groups->firstWhere('id', $this->marketCategory);
        $catalog = ShoppingItem::where('user_id', $owner);
        $found = $catalog->select(['id', 'user_id', 'name', 'photo_path', 'photo_url', 'category_id', 'next_purchase', 'to_buy'])
            ->with('variants:id,user_id,shopping_item_id,is_preferred,photo_url,photo_path')
            ->when($term !== '', function ($query) use ($term) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::lower($term)).'%';
                $alias = Str::ascii($pattern);
                $query->where(fn ($names) => $names->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('aliases', fn ($aliases) => $aliases->whereRaw("normalized_alias LIKE ? ESCAPE '!'", [$alias])));
            })
            ->when($term === '' && $active, function ($query) use ($groups, $active) {
                $query->whereIn('category_id', [$active->id, ...$groups->where('parent_id', $active->id)->pluck('id')->all()]);
            })
            ->orderBy('name')->orderBy('id')->limit($this->marketLimit + 1)->get();

        return [
            'marketGroups' => $groups->where('parent_id', $active?->id),
            'marketActive' => $active,
            'marketGroupIndex' => $groups->keyBy('id'),
            'marketItems' => $found->take($this->marketLimit),
            'marketHasMore' => $this->marketLimit < 480 && $found->count() > $this->marketLimit,
            'marketBarcodeMatches' => $this->barcodeMatches(),
            'marketCount' => ShoppingItem::where('user_id', $owner)->where('next_purchase', true)->count(),
        ];
    }

    /**
     * Agrega un ítem a la lista: reutiliza el del catálogo con el mismo nombre o lo crea.
     */
    public function save(): void
    {
        $name = trim($this->itemName);
        $existing = $name !== '' ? ShoppingItem::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first() : null;

        $data = $this->validate([
            'itemName' => ['required', 'string', 'max:255'],
            'itemQuantity' => ['nullable', 'numeric', 'gt:0'],
            'itemBaseUnit' => [$existing?->base_unit ? 'nullable' : 'required', Rule::in(array_keys(ShoppingItem::BASE_UNITS))],
            'itemCategory' => ['nullable', 'string', 'in:'.implode(',', array_keys($this->categoryOptions))],
            'itemStoreId' => ['nullable', 'required_with:itemPrice', Rule::in(Store::pluck('id'))],
            'itemPrice' => ['nullable', 'numeric', 'min:0'],
        ], attributes: ['itemBaseUnit' => 'unidad base', 'itemStoreId' => 'tienda']);

        $attributes = array_filter([
            'to_buy' => $data['itemQuantity'],
            'category_id' => $data['itemCategory'] ?: null,
        ], fn ($value) => $value !== null);

        if ($existing) {
            $existing = app(InventoryLedger::class)->saveProduct((int) auth()->id(), ['next_purchase' => true, ...$attributes] + ($existing->base_unit ? [] : ['base_unit' => $data['itemBaseUnit']]), $existing->id);
            $item = $existing;
        } else {
            $item = app(InventoryLedger::class)->saveProduct((int) auth()->id(), [
                'name' => $name,
                'base_unit' => $data['itemBaseUnit'],
                'stock' => 0,
                'to_buy' => 1,
                'status' => 'available',
                ...$attributes,
                'next_purchase' => true,
            ]);
        }

        if ($data['itemStoreId'] && $data['itemPrice'] !== null && $data['itemPrice'] !== '') {
            // Sin marca ni presentación conocidas, el precio va a la variante preferida o a una genérica pendiente de completar.
            $variant = $item->variants()->orderByDesc('is_preferred')->first() ?? $item->variants()->create([]);
            $variant->prices()->create([
                'store_id' => $data['itemStoreId'],
                'amount' => $data['itemPrice'],
                'observed_on' => now()->toDateString(),
                'source' => 'manual',
            ]);
        }

        $this->showForm = false;
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode;
        $this->normalizeViewOptions();
    }

    public function toggleGroupBy()
    {
        $this->groupBy = $this->groupBy === 'category' ? 'place' : 'category';
    }

    public function removeFromList(string $id): void
    {
        ShoppingItem::where('user_id', auth()->id())
            ->whereKey($id)
            ->where('next_purchase', true)
            ->update(['next_purchase' => false]);

        $this->resetPage();
    }

    public function addSuggested(string $id, $quantity = null): void
    {
        $item = ShoppingItem::find($id);
        $item?->update(['next_purchase' => true] + ($quantity ? ['to_buy' => max((float) $item->to_buy, (float) $quantity)] : []));
    }

    #[On('ingredients-imported')]
    #[On('stores-updated')]
    public function refreshIngredients(): void
    {
        // The event is enough to trigger a fresh render of the shopping list.
    }

    private function normalizeViewOptions(): void
    {
        if (! in_array($this->viewMode, ['compact', 'grouped'], true)) {
            $this->viewMode = 'compact';
        }

        if (! in_array($this->groupBy, ['category', 'place'], true)) {
            $this->groupBy = 'category';
        }
    }

    /**
     * Lo que piden las comidas planeadas de la semana, en unidad base, descontando lo que hay en casa.
     */
    private function weeklyNeeds(): Collection
    {
        $preview = app(MealNeeds::class)->preview((int) auth()->id(), today()->startOfWeek()->toDateString(), today()->endOfWeek()->toDateString());
        $products = ShoppingItem::where('user_id', auth()->id())->withOffers()->whereIn('id', collect($preview['needs'])->pluck('shopping_item_id')->filter())->get()->keyBy('id');

        return collect($preview['needs'])->filter(fn ($row) => $products->has($row['shopping_item_id']))
            ->map(fn ($row) => $row + ['shopping_item' => $products[$row['shopping_item_id']], 'recipes' => collect()]);
    }

    protected function filterProperties(): array
    {
        return ['placeFilter'];
    }

    public function render()
    {
        $query = ShoppingItem::query()
            ->withOffers()
            ->where('next_purchase', true)
            ->when($this->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($this->placeFilter, fn ($q, $storeId) => $q->whereHas('prices', fn ($pq) => $pq->where('store_id', $storeId)))
            ->orderBy('name');

        // El total estimado se calcula sobre toda la lista, no solo la página visible.
        $storeId = $this->placeFilter ?: null;
        $allItems = (clone $query)->get();
        $estimatedTotal = $allItems->sum(fn ($item) => $item->estimatedSubtotal($storeId) ?? 0);
        $unpricedCount = $allItems->filter(fn ($item) => $item->estimatedPrice($storeId) === null)->count();

        // Paginación de la Card de gestión: se agrupa la página visible.
        $items = $query->paginate($this->perPage());
        $pageItems = $items->getCollection();

        if ($this->groupBy === 'place') {
            // Cada artículo va a la tienda donde está su mejor oferta.
            $grouped = $pageItems
                ->groupBy(fn ($item) => $item->bestOffer($storeId)['price']->store?->name ?? '')
                ->sortKeys();
        } else {
            $grouped = $pageItems->groupBy('category_id')->sortKeys();
        }

        $neededItems = $this->weeklyNeeds();
        $neededItemIds = $neededItems->pluck('shopping_item_id')->unique();

        $belowMinimum = ShoppingItem::query()
            ->where('next_purchase', false)
            ->whereNotNull('min_stock')
            ->whereColumn('stock', '<', 'min_stock')
            ->orderBy('name')
            ->get();

        $priceItem = $this->priceItemId
            ? ShoppingItem::where('user_id', auth()->id())->where('next_purchase', true)->withOffers()->find($this->priceItemId)
            : null;

        return view('livewire.meal.meal-shopping', ($this->showForm ? $this->marketData() : []) + [
            'items' => $items,
            'priceItem' => $priceItem,
            'grouped' => $grouped,
            'neededItems' => $neededItems,
            'neededItemIds' => $neededItemIds,
            'neededCost' => $neededItems->sum(fn ($needed) => $needed['cost'] ?? 0),
            'belowMinimum' => $belowMinimum,
            'places' => Store::orderBy('name')->pluck('name', 'id'),
            'totalItems' => $items->total(),
            'neededCount' => $neededItemIds->count(),
            'estimatedTotal' => $estimatedTotal,
            'unpricedCount' => $unpricedCount,
            'sources' => ShoppingItemPrice::SOURCES,
        ]);
    }
}
