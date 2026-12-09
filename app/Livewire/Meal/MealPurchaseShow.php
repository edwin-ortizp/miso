<?php

namespace App\Livewire\Meal;

use App\Models\Purchase;
use App\Models\ShoppingItem;
use App\Models\ShoppingItemVariant;
use App\Services\Meal\PurchaseThumbnail;
use Illuminate\Support\Arr;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detalle de compra')]
class MealPurchaseShow extends Component
{
    #[Locked]
    public string $purchaseId;

    #[Url]
    public array $history = [];

    public function mount(string $purchase): void
    {
        $this->purchaseId = $purchase;
        Purchase::where('user_id', auth()->id())->findOrFail($purchase);
    }

    #[On('purchase-saved')]
    public function refreshPurchase(): void
    {
        // Render reads the saved historical values again.
    }

    /** CHG-204: anular revierte el inventario que sumó la compra. */
    public function void(): void
    {
        try {
            app(\App\Services\Meal\PurchaseRecorder::class)->void($this->purchaseId);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->addError('purchase', collect($exception->errors())->flatten()->first());

            return;
        }
        $this->dispatch('purchase-saved');
    }

    public function deleteDraft(): void
    {
        app(\App\Services\Meal\PurchaseRecorder::class)->deleteDraft($this->purchaseId);
        $this->redirectRoute('meals.purchases', navigate: true);
    }

    public function render()
    {
        $purchase = Purchase::where('user_id', auth()->id())->with('store', 'lines.taxes')->findOrFail($this->purchaseId);
        $history = array_filter(Arr::only($this->history, ['q', 'from', 'to', 'storeId', 'itemId', 'page', 'per_page']), fn ($value) => is_scalar($value));

        $ingredients = ShoppingItem::where('user_id', auth()->id())
            ->whereIn('id', $purchase->lines->pluck('shopping_item_id')->filter())->get()->keyBy('id');
        $presentations = ShoppingItemVariant::where('user_id', auth()->id())
            ->whereIn('id', $purchase->lines->pluck('shopping_item_variant_id')->filter())->get()->keyBy('id');
        $linePhotos = $purchase->lines->mapWithKeys(fn ($line) => [$line->id => PurchaseThumbnail::url(
            $ingredients->get($line->shopping_item_id), $presentations->get($line->shopping_item_variant_id),
        )]);

        return view('livewire.meal.meal-purchase-show', [
            'purchase' => $purchase,
            'summary' => $purchase->summary(),
            'complete' => $purchase->lines->every(fn ($line) => $line->unit_price_gross !== null || $line->unit_price !== null),
            'subtotal' => $purchase->lines->sum(fn ($line) => (float) ($line->line_net ?? 0)),
            'taxTotal' => $purchase->lines->sum(fn ($line) => (float) $line->line_tax),
            'total' => $purchase->lines->sum(fn ($line) => (float) ($line->line_total ?? 0)),
            'ingredientIds' => $ingredients->keys()->all(),
            'linePhotos' => $linePhotos,
            'backUrl' => route('meals.purchases', $history),
            'editUrl' => route('meals.purchases.edit', ['purchase' => $purchase->id, 'history' => $history]),
        ]);
    }
}
