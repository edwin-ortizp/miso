<?php

namespace App\Livewire\Meal;

use App\Models\Recipe;
use App\Models\ShoppingItem;
use App\Services\Meal\InventoryHistory;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Ficha de ingrediente')]
class MealIngredientShow extends Component
{
    #[Locked]
    public string $itemId;

    #[Locked]
    public string $section;

    #[Url(as: 'return')]
    public array $returnTo = [];

    public function mount(ShoppingItem $item): void
    {
        $this->itemId = $item->id;
        $this->section = match (request()->route()->getName()) {
            'meals.ingredients.movements' => 'movements',
            'meals.ingredients.usage' => 'usage',
            default => 'prices',
        };
    }

    public function render()
    {
        $item = ShoppingItem::where('user_id', auth()->id())->with(['storageLocation', 'variants:id,user_id,shopping_item_id,is_preferred,photo_url,photo_path'])->findOrFail($this->itemId);
        $returnTo = ['screen' => 'ingredients', 'filters' => $this->returnTo['filters'] ?? []];
        $params = ['item' => $item->id, 'return' => $returnTo];
        $tabs = [
            ['label' => 'Precios y tiendas', 'icon' => 'bi-shop', 'route' => 'meals.ingredients.show', 'params' => $params],
            ['label' => 'Movimientos', 'icon' => 'bi-journal-text', 'route' => 'meals.ingredients.movements', 'params' => $params],
            ['label' => 'Recetas y comidas', 'icon' => 'bi-book', 'route' => 'meals.ingredients.usage', 'params' => $params],
        ];
        $recipes = $this->section === 'usage'
            ? Recipe::whereHas('recipeIngredients', fn ($query) => $query->where('shopping_item_id', $item->id))
                ->withCount('mealPlanItems')->orderBy('name')->get()
            : collect();

        return view('livewire.meal.meal-ingredient-show', [
            'item' => $item,
            'tabs' => $tabs,
            'recipes' => $recipes,
            'backUrl' => app(InventoryHistory::class)->returnUrl((int) auth()->id(), $returnTo),
            'currentRoute' => match ($this->section) {
                'movements' => 'meals.ingredients.movements',
                'usage' => 'meals.ingredients.usage',
                default => 'meals.ingredients.show',
            },
        ]);
    }
}
