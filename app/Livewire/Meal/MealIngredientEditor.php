<?php

namespace App\Livewire\Meal;

use App\Models\Brand;
use App\Models\ShoppingItem;
use App\Models\Store;
use App\Services\Meal\IngredientImportService;
use Livewire\Attributes\Locked;

class MealIngredientEditor extends MealIngredients
{
    #[Locked]
    public string $ingredientIdToEdit;

    public function mount(string $ingredientId): void
    {
        $this->ingredientIdToEdit = $ingredientId;
    }

    public function openForm(?string $id = null)
    {
        ShoppingItem::where('user_id', auth()->id())->findOrFail($this->ingredientIdToEdit);
        parent::openForm($this->ingredientIdToEdit);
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
