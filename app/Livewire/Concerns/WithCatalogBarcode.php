<?php

namespace App\Livewire\Concerns;

use App\Models\ShoppingItemVariant;
use App\Services\Meal\CatalogBarcode;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

trait WithCatalogBarcode
{
    #[Locked]
    public ?string $marketBarcode = null;

    public function findMarketBarcode(string $barcode): void
    {
        abort_unless(auth()->id(), 403);
        if ($this->barcodeAllowed()) {
            $this->marketBarcode = Str::limit(trim($barcode), 31, '');
        }
    }

    public function clearMarketBarcode(): void
    {
        $this->reset('marketBarcode');
    }

    protected function barcodeMatches(): Collection
    {
        return $this->marketBarcode !== null && $this->barcodeAllowed()
            ? app(CatalogBarcode::class)->find((int) auth()->id(), $this->marketBarcode)
            : collect();
    }

    protected function barcodeVariant(string $variantId): ?ShoppingItemVariant
    {
        abort_unless(auth()->id(), 403);
        $matches = $this->barcodeMatches();

        return $matches->count() > 25 ? null : $matches->firstWhere('id', $variantId);
    }

    protected function barcodeAllowed(): bool
    {
        return true;
    }
}
