<?php

namespace App\Livewire\Home\Panel;

use App\Livewire\Meal\MealShopping;
use App\Models\ShoppingItem;
use App\Models\Store;
use Livewire\Attributes\On;

class ShoppingEditor extends MealShopping
{
    public function boot(): void
    {
        abort_unless(auth()->check(), 403);
    }

    #[On('panel-shopping')]
    public function openPanelShopping(): void
    {
        $this->openForm();
    }

    public function save(): void
    {
        parent::save();
        if (! $this->showForm) {
            $this->dispatch('panel-changed');
        }
    }

    public function render()
    {
        // CHG-136: el panel abre con una petición (`panel-shopping`); las listas solo hacen falta con el formulario abierto.
        $open = $this->showForm;

        return view('livewire.home.panel.shopping-editor', [
            'places' => $open ? Store::orderBy('name')->pluck('name', 'id') : collect(),
            'catalogNames' => $open ? ShoppingItem::orderBy('name')->pluck('name') : collect(),
            ...($open ? $this->marketData() : []),
        ]);
    }
}
