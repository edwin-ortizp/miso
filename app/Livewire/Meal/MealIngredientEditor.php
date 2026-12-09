<?php

namespace App\Livewire\Meal;

use App\Models\Brand;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Services\Meal\IngredientImportService;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

class MealIngredientEditor extends MealIngredients
{
    #[Locked]
    public string $ingredientIdToEdit;

    #[Locked]
    public string $initialSection = 'basic';

    #[Locked]
    public ?string $priceTarget = null;

    public function mount(string $ingredientId): void
    {
        $this->ingredientIdToEdit = $ingredientId;
    }

    public function openForm(?string $id = null)
    {
        ShoppingItem::where('user_id', auth()->id())->findOrFail($this->ingredientIdToEdit);
        $this->reset('initialSection', 'priceTarget');
        parent::openForm($this->ingredientIdToEdit);
    }

    #[On('ingredient-price-form-requested')]
    public function openAtPrice(?string $priceId = null, ?string $variantId = null, ?string $storeId = null): void
    {
        $ingredient = ShoppingItem::where('user_id', auth()->id())->findOrFail($this->ingredientIdToEdit);
        if ($priceId !== null) {
            $ingredient->prices()->whereNull('purchase_line_id')->findOrFail($priceId);
        }
        if ($variantId !== null) {
            $ingredient->variants()->findOrFail($variantId);
        }
        if ($storeId !== null && $storeId !== '') {
            Store::findOrFail($storeId);
        }

        $this->openForm();
        $this->initialSection = 'prices';
        $this->priceTarget = $priceId;

        if ($priceId === null && $this->variants !== []) {
            $this->addPrice();
            $index = array_key_last($this->prices);
            $this->priceTarget = 'new-'.$index;
            if ($variantId !== null) {
                $this->prices[$index]['variant_key'] = $variantId;
            }
            if ($storeId !== null) {
                $this->prices[$index]['store_id'] = $storeId;
            }
        }
    }

    public function save(IngredientImportService $importer)
    {
        abort_unless($this->editingId === $this->ingredientIdToEdit, 404);
        parent::save($importer);
        if (! $this->showForm) {
            $this->dispatch('ingredient-detail-updated');
        }
    }

    public function render()
    {
        return view('livewire.meal.meal-ingredient-editor', [
            'embedded' => true,
            'purchaseHistory' => $this->showForm
                ? ShoppingItem::where('user_id', auth()->id())->with('purchaseLines.purchase.store')->findOrFail($this->ingredientIdToEdit)->purchaseHistorySummary()
                : null,
            'stores' => $this->showForm ? Store::orderBy('name')->pluck('name', 'id') : collect(),
            'brands' => $this->showForm ? Brand::orderBy('name')->pluck('name') : collect(),
            'nameSuggestions' => collect(),
        ]);
    }
}
