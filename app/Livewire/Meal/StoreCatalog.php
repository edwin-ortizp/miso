<?php

namespace App\Livewire\Meal;

use App\Models\Store;
use App\Services\Meal\CatalogNames;
use App\Services\Meal\StoreCatalogManager;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Catálogo de tiendas: el único lugar donde se crean, renombran, unen o eliminan.
 * Los formularios de precios solo eligen tiendas de aquí.
 */
class StoreCatalog extends Component
{
    use WithFileUploads;

    /** CHG-203: país (define los impuestos de la factura) y logo del proveedor. */
    public string $editingCountry = 'CO';

    public $editingLogo = null;

    public bool $open = false;

    public string $newName = '';

    public bool $confirmSimilar = false;

    public ?string $editingId = null;

    public string $editingName = '';

    public ?string $mergingId = null;

    public string $mergeTargetId = '';

    #[On('open-store-catalog')]
    public function show(): void
    {
        $this->reset(['newName', 'confirmSimilar', 'editingId', 'editingName', 'mergingId', 'mergeTargetId']);
        $this->resetValidation();
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function updatedNewName(): void
    {
        $this->confirmSimilar = false;
        $this->resetValidation('newName');
    }

    public function create(): void
    {
        $this->resetValidation('newName');

        try {
            CatalogNames::createStore($this->newName, $this->confirmSimilar);
        } catch (\InvalidArgumentException $e) {
            $this->addError('newName', $e->getMessage());
            // Un nombre parecido se puede confirmar con un segundo clic.
            $this->confirmSimilar = str_starts_with($e->getMessage(), 'Ya hay tiendas parecidas');

            return;
        }

        $this->reset(['newName', 'confirmSimilar']);
        $this->dispatch('stores-updated');
    }

    public function startRename(string $id): void
    {
        $store = Store::find($id);
        $this->editingId = $store?->id;
        $this->editingName = $store?->name ?? '';
        $this->editingCountry = $store?->country_code ?? 'CO';
        $this->editingLogo = null;
        $this->mergingId = null;
        $this->resetValidation();
    }

    public function rename(): void
    {
        try {
            $this->validate([
                'editingCountry' => ['required', 'exists:countries,code'],
                'editingLogo' => ['nullable', 'image', 'max:1024'],
            ], [], ['editingCountry' => 'país', 'editingLogo' => 'logo']);
            StoreCatalogManager::rename((string) $this->editingId, $this->editingName);
            $store = Store::findOrFail($this->editingId);
            $store->country_code = $this->editingCountry;
            if ($this->editingLogo) {
                $store->logo_path = $this->editingLogo->store('stores/'.auth()->id(), 'public');
            }
            $store->save();
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->addError('editingName', $exception->getMessage());

            return;
        }

        $this->editingId = null;
        $this->dispatch('stores-updated');
    }

    public function startMerge(string $id): void
    {
        $this->mergingId = $id;
        $this->mergeTargetId = '';
        $this->editingId = null;
        $this->resetValidation();
    }

    public function merge(): void
    {
        $source = Store::find($this->mergingId);
        $target = Store::find($this->mergeTargetId);
        if (! $source || ! $target || $source->is($target)) {
            $this->addError('mergeTargetId', 'Elige la tienda con la que se une.');

            return;
        }

        $source->mergeInto($target);
        $this->mergingId = null;
        $this->dispatch('stores-updated');
    }

    public function delete(string $id): void
    {
        try {
            StoreCatalogManager::delete($id);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->addError('storeName', $exception->getMessage());

            return;
        }
        $this->dispatch('stores-updated');
    }

    public function render()
    {
        return view('livewire.meal.store-catalog', [
            'stores' => $this->open ? Store::withCount('prices')->orderBy('name')->get() : collect(),
            'countries' => $this->open ? \App\Models\Country::orderBy('name')->pluck('name', 'code')->all() : [],
        ]);
    }
}
