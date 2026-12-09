<?php

namespace App\Livewire\Meal;

use App\Livewire\Concerns\WithCatalogBarcode;
use App\Models\Purchase;
use App\Models\ShoppingItem;
use App\Models\ShoppingItemVariant;
use App\Models\Store;
use App\Models\Tax;
use App\Services\Meal\CatalogBarcode;
use App\Services\Meal\CatalogNames;
use App\Services\Meal\ProductTaxes;
use App\Services\Meal\PurchaseRecorder;
use App\Services\Meal\PurchaseTaxCalculator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * CHG-205: pantalla de factura de compra (crear y editar borradores) con la misma estructura
 * de ticket que el detalle. Las líneas se editan sobre el documento; el servidor recalcula
 * con PurchaseTaxCalculator, la misma regla que se guarda.
 */
#[Layout('layouts.app')]
#[Title('Factura de compra')]
class PurchaseInvoice extends Component
{
    use WithCatalogBarcode;

    #[Locked]
    public ?string $purchaseId = null;

    #[Locked]
    public string $operationKey = '';

    #[Url]
    public array $history = [];

    public string $storeId = '';

    public string $purchasedAt = '';

    public string $reference = '';

    public array $lines = [];

    public string $notice = '';

    public bool $showQuickProduct = false;

    #[Locked]
    public ?string $quickProductBarcode = null;

    public array $quickProduct = ['line' => null, 'name' => '', 'base_unit' => 'unit', 'tax_ids' => []];

    public function mount(?string $purchase = null): void
    {
        $this->operationKey = (string) Str::uuid();
        $this->purchasedAt = now()->format('Y-m-d\TH:i');
        if (! $purchase) {
            return;
        }
        $model = Purchase::where('user_id', auth()->id())->with('lines.taxes')->findOrFail($purchase);
        abort_unless($model->isDraft(), 403, 'Solo se editan compras en borrador.');
        $this->purchaseId = $model->id;
        $this->storeId = (string) $model->store_id;
        $this->purchasedAt = $model->purchased_at->format('Y-m-d\TH:i');
        $this->reference = (string) $model->ticket_reference;
        $this->lines = $model->lines->map(fn ($line) => [
            'key' => (string) Str::uuid(), 'id' => $line->id,
            'product' => $line->shopping_item_id.($line->shopping_item_variant_id ? ':'.$line->shopping_item_variant_id : ''),
            'packages' => (string) $line->packages,
            'net' => $line->unit_price_net === null ? '' : $this->plain($line->unit_price_net),
            'gross' => $line->unit_price_gross === null ? '' : $this->plain($line->unit_price_gross),
            'tax_ids' => $line->taxes->pluck('tax_id')->filter()->values()->all(),
            'hint' => '',
        ])->all();
        foreach (array_keys($this->lines) as $index) {
            $this->applyLastPrice($index, keepPrice: true);
        }
    }

    public function addLine(?int $after = null): void
    {
        $line = ['key' => (string) Str::uuid(), 'id' => null, 'product' => '', 'packages' => '1', 'net' => '', 'gross' => '', 'tax_ids' => [], 'hint' => ''];
        $position = $after === null ? count($this->lines) : $after + 1;
        array_splice($this->lines, $position, 0, [$line]);
        $this->dispatch('purchase-line-added', key: $line['key']);
    }

    public function addPurchaseBarcodeProduct(string $variantId): ?int
    {
        $variant = $this->barcodeVariant($variantId);
        if (! $variant || ! $variant->shoppingItem->base_unit) {
            return null;
        }

        $product = $variant->shopping_item_id.':'.$variant->id;
        foreach ($this->lines as $index => $line) {
            if ($line['product'] === $product) {
                $this->notice = 'La presentación ya está en la factura.';
                $this->dispatch('purchase-line-added', key: $line['key']);

                return (int) $index;
            }
        }

        $index = count($this->lines);
        foreach ($this->lines as $position => $line) {
            if ($line['product'] === '' && $line['id'] === null && $line['packages'] === '1'
                && $line['net'] === '' && $line['gross'] === '' && $line['tax_ids'] === []) {
                $index = $position;
                break;
            }
        }
        if (! isset($this->lines[$index])) {
            $this->addLine();
        } else {
            $this->dispatch('purchase-line-added', key: $this->lines[$index]['key']);
        }
        $this->lines[$index]['product'] = $product;
        $this->productChanged($index);

        return $index;
    }

    public function duplicateLine(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }
        $line = ['key' => (string) Str::uuid(), 'id' => null] + $this->lines[$index];
        array_splice($this->lines, $index + 1, 0, [$line]);
        $this->resetValidation();
        $this->dispatch('purchase-line-added', key: $line['key']);
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        // Los errores van por posición: al quitar una línea quedarían en otra.
        $this->resetValidation();
    }

    public function updated(string $property): void
    {
        if ($property === 'storeId') {
            $this->storeChanged();

            return;
        }
        if (! preg_match('/^lines\.(\d+)\.(product|packages|net|gross|tax_ids)/', $property, $match)) {
            return;
        }
        $index = (int) $match[1];
        if (! isset($this->lines[$index])) {
            return;
        }
        match ($match[2]) {
            'product' => $this->productChanged($index),
            'gross' => $this->recalculate($index, 'gross'),
            default => $this->recalculate($index, 'net'),
        };
    }

    private function storeChanged(): void
    {
        $allowed = $this->availableTaxes()->pluck('id')->all();
        $removed = false;
        foreach ($this->lines as $index => $line) {
            $kept = array_values(array_intersect($line['tax_ids'], $allowed));
            $removed = $removed || count($kept) !== count($line['tax_ids']);
            $this->lines[$index]['tax_ids'] = $kept;
            $this->recalculate($index, 'net');
            // El último precio depende del proveedor; un precio ya escrito se conserva.
            $this->applyLastPrice($index, $line['net'] !== '' || $line['gross'] !== '');
        }
        $store = $this->store();
        $this->notice = $removed && $store ? 'Quitamos impuestos que no aplican en '.($store->country?->name ?? $store->country_code).'.' : '';
    }

    private function productChanged(int $index): void
    {
        $this->resetValidation("lines.$index.packages");
        [$itemId, $variantId] = $this->parseProduct($this->lines[$index]['product']);
        $item = $itemId ? ShoppingItem::where('user_id', auth()->id())->with('taxes')->find($itemId) : null;
        if (! $item) {
            return;
        }
        $store = $this->store();
        $this->lines[$index]['tax_ids'] = $store ? $item->taxes->where('country_code', $store->country_code)->where('active', true)->pluck('id')->values()->all() : [];
        $this->applyLastPrice($index);
    }

    private function applyLastPrice(int $index, bool $keepPrice = false): void
    {
        [$itemId, $variantId] = $this->parseProduct($this->lines[$index]['product']);
        $item = $itemId ? ShoppingItem::where('user_id', auth()->id())->find($itemId) : null;
        if (! $item) {
            return;
        }
        $store = $this->store();
        $last = $store ? $item->lastPurchasePrice($store->id, $variantId) : null;
        $this->lines[$index]['hint'] = match (true) {
            $last !== null => 'Último precio en '.$store->name.': $ '.number_format($last['unit_price_gross'], 0, ',', '.'),
            $store !== null => 'Sin compras previas en '.$store->name.'; escribe el precio.',
            default => 'Elige el proveedor para ver el último precio.',
        };
        if ($keepPrice) {
            return;
        }
        $this->lines[$index]['net'] = $last ? $this->plain($last['unit_price_net']) : '';
        $this->lines[$index]['gross'] = '';
        $this->recalculate($index, 'net');
    }

    /** Recalcula una línea desde el neto (por defecto: conserva la base) o desde el bruto. */
    private function recalculate(int $index, string $from): void
    {
        $line = $this->lines[$index];
        $value = $line[$from === 'gross' ? 'gross' : 'net'];
        if ($from === 'net' && ($value === '' || $value === null) && $line['gross'] !== '') {
            [$from, $value] = ['gross', $line['gross']];
        }
        if ($value === '' || $value === null || ! is_numeric($value)) {
            return;
        }
        $result = $this->calculate((float) $value, $from, $line['tax_ids'], $this->quantity($line));
        $this->lines[$index]['net'] = $this->plain($result['unit_net']);
        $this->lines[$index]['gross'] = $this->plain($result['unit_gross']);
    }

    private function calculate(float $value, string $from, array $taxIds, float $quantity): array
    {
        $taxes = $this->taxInputs($taxIds);
        $precision = ($this->store()?->country_code ?? 'CO') === 'CO' ? 0 : 2;

        return $from === 'gross'
            ? PurchaseTaxCalculator::fromGross($value, $taxes, $quantity, $precision)
            : PurchaseTaxCalculator::fromNet($value, $taxes, $quantity, $precision);
    }

    private function taxInputs(array $ids): array
    {
        $taxes = Tax::whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $taxes->get($id))->filter()
            ->map(fn (Tax $tax) => ['id' => $tax->id, 'code' => $tax->code, 'name' => $tax->name, 'type' => $tax->type, 'rate' => $tax->rate, 'amount' => $tax->amount])
            ->values()->all();
    }

    public function openQuickProduct(int $line, string $name): void
    {
        $this->quickProductBarcode = null;
        $this->resetValidation();
        $store = $this->store();
        $this->quickProduct = ['line' => $line, 'name' => trim($name), 'base_unit' => 'unit', 'tax_ids' => []];
        $this->showQuickProduct = true;
        if (! $store) {
            $this->notice = 'Elige el proveedor para ver los impuestos de su país.';
        }
    }


    public function prepareBarcodeProduct(): bool
    {
        abort_unless(auth()->id(), 403);
        if (! $this->marketBarcode || CatalogBarcode::equivalents($this->marketBarcode) === []
            || $this->barcodeMatches()->isNotEmpty()) {
            return false;
        }

        $this->openQuickProduct(count($this->lines), '');
        $this->quickProductBarcode = $this->marketBarcode;
        $this->quickProduct += ['existing_item' => '', 'content' => '', 'packaging' => ''];

        return true;
    }

    private function saveBarcodeProduct(): void
    {
        $owner = auth()->user();
        abort_unless($owner, 403);
        $code = $this->quickProductBarcode;
        $this->quickProduct['name'] = Str::squish((string) ($this->quickProduct['name'] ?? ''));
        try {
            $data = $this->validate([
                'quickProduct.existing_item' => ['nullable', Rule::exists('shopping_items', 'id')->where('user_id', $owner->id)],
                'quickProduct.name' => ['required_without:quickProduct.existing_item', 'string', 'max:255'],
                'quickProduct.base_unit' => ['required', Rule::in(array_keys(ShoppingItem::BASE_UNITS))],
                'quickProduct.packaging' => ['required', Rule::in(array_keys(ShoppingItemVariant::PACKAGINGS))],
                'quickProduct.content' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:999999999.999'],
                'quickProduct.tax_ids' => ['array'],
                'quickProduct.tax_ids.*' => ['string', 'exists:taxes,id'],
            ], attributes: [
                'quickProduct.existing_item' => 'producto del catálogo', 'quickProduct.name' => 'nombre',
                'quickProduct.base_unit' => 'unidad base', 'quickProduct.packaging' => 'envase',
                'quickProduct.content' => 'contenido',
            ])['quickProduct'];

            $variant = DB::transaction(function () use ($owner, $code, $data) {
                $owner->newQuery()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                if (app(CatalogBarcode::class)->find($owner->id, $code)->isNotEmpty()) {
                    throw ValidationException::withMessages(['quickBarcode' => 'Ese código ya está registrado. Cierra esta ventana y vuelve a escanearlo.']);
                }

                $catalog = ShoppingItem::where('user_id', $owner->id);
                if (filled($data['existing_item'] ?? null)) {
                    $item = (clone $catalog)->findOrFail($data['existing_item']);
                    if (! $item->base_unit) {
                        throw ValidationException::withMessages(['quickProduct.existing_item' => 'Define primero la unidad de inventario de este producto.']);
                    }
                } else {
                    $name = CatalogNames::normalize($data['name']);
                    $duplicate = $catalog->with('aliases:id,shopping_item_id,normalized_alias')->get(['id', 'name'])
                        ->first(fn ($item) => CatalogNames::normalize($item->name) === $name || $item->aliases->contains('normalized_alias', $name));
                    if ($duplicate) {
                        throw ValidationException::withMessages(['quickProduct.name' => 'Ya tienes ese producto. Elígelo en «Producto del catálogo».']);
                    }
                    $item = ShoppingItem::create([
                        'name' => $data['name'], 'base_unit' => $data['base_unit'], 'stock' => 0, 'to_buy' => 0, 'status' => 'available',
                    ]);
                    ProductTaxes::sync($item, $data['tax_ids'] ?? []);
                }

                return $item->variants()->create([
                    'barcode' => $code, 'packaging' => $data['packaging'], 'content' => $data['content'],
                ]);
            }, 3);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->clearMarketBarcode();
        $this->marketBarcode = $code;
        $this->addPurchaseBarcodeProduct($variant->id);
        $this->clearMarketBarcode();
        $this->closeQuickProduct();
        $this->notice = 'Guardamos la presentación en el catálogo y la agregamos a la factura.';
    }

    public function closeQuickProduct(): void
    {
        $this->showQuickProduct = false;
        $this->quickProductBarcode = null;
    }

    /** Creación rápida de producto desde la factura: queda en el catálogo y seleccionado en la línea. */
    public function saveQuickProduct(): void
    {
        if ($this->showQuickProduct && $this->quickProductBarcode !== null) {
            $this->saveBarcodeProduct();

            return;
        }
        $data = $this->validate([
            'quickProduct.name' => ['required', 'string', 'max:255'],
            'quickProduct.base_unit' => ['required', 'in:'.implode(',', array_keys(ShoppingItem::BASE_UNITS))],
            'quickProduct.tax_ids' => ['array'],
            'quickProduct.tax_ids.*' => ['string', 'exists:taxes,id'],
        ], [], ['quickProduct.name' => 'nombre', 'quickProduct.base_unit' => 'unidad'])['quickProduct'];
        $normalized = CatalogNames::normalize($data['name']);
        $existing = ShoppingItem::where('user_id', auth()->id())->get(['id', 'name'])->first(fn ($item) => CatalogNames::normalize($item->name) === $normalized);
        $item = $existing ?? ShoppingItem::create(['name' => trim($data['name']), 'base_unit' => $data['base_unit'], 'stock' => 0, 'to_buy' => 0, 'status' => 'available']);
        if (! $existing) {
            ProductTaxes::sync($item, $data['tax_ids'] ?? []);
        }
        $index = (int) $this->quickProduct['line'];
        if (isset($this->lines[$index])) {
            $this->lines[$index]['product'] = $item->id;
            $this->productChanged($index);
        }
        $this->showQuickProduct = false;
        $this->notice = $existing ? "Ya tenías «{$existing->name}»; lo seleccionamos." : "Creamos «{$item->name}» en tu catálogo.";
    }

    public function saveDraft(): void
    {
        $purchase = $this->persist();
        if ($purchase) {
            $this->redirectRoute('meals.purchases.show', $this->detailParams($purchase->id), navigate: true);
        }
    }

    public function confirm(): void
    {
        $purchase = $this->persist();
        if (! $purchase) {
            return;
        }
        try {
            app(PurchaseRecorder::class)->confirm($purchase->id);
        } catch (ValidationException $exception) {
            $this->purchaseId = $purchase->id;
            $this->setErrorBag($exception->validator->errors());

            return;
        }
        $this->redirectRoute('meals.purchases.show', $this->detailParams($purchase->id), navigate: true);
    }

    private function detailParams(string $purchaseId): array
    {
        $history = array_filter(Arr::only($this->history, ['q', 'from', 'to', 'storeId', 'itemId', 'page', 'per_page']), fn ($value) => is_scalar($value));

        return ['purchase' => $purchaseId, 'history' => $history];
    }

    private function persist(): ?Purchase
    {
        $this->resetValidation();
        if ($this->storeId === '') {
            $this->addError('storeId', 'Elige el proveedor.');
        }
        if ($this->lines === []) {
            $this->addError('lines', 'Agrega al menos un producto.');
        }
        foreach ($this->lines as $index => $line) {
            if ($line['product'] === '') {
                $this->addError("lines.$index.product", 'Elige el producto o quita la línea.');
            }
            if (! is_numeric($line['packages']) || (float) $line['packages'] <= 0) {
                $this->addError("lines.$index.packages", 'La cantidad debe ser mayor que cero.');
            }
            if ($line['gross'] === '' && $line['net'] === '') {
                $this->addError("lines.$index.gross", 'Escribe el precio.');
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return null;
        }
        $input = [
            'operation_key' => $this->purchaseId ? (string) Str::uuid() : $this->operationKey,
            'store_id' => $this->storeId, 'purchased_at' => str_replace('T', ' ', $this->purchasedAt).(strlen($this->purchasedAt) === 16 ? ':00' : ''),
            'ticket_reference' => $this->reference ?: null,
            'lines' => collect($this->lines)->map(function ($line) {
                [$itemId, $variantId] = $this->parseProduct($line['product']);

                return array_filter([
                    'id' => $line['id'], 'shopping_item_id' => $itemId, 'shopping_item_variant_id' => $variantId,
                    'packages' => (float) $line['packages'], 'price_input' => $line['net'] !== '' ? 'net' : 'gross',
                    'unit_price_net' => $line['net'] !== '' ? (float) $line['net'] : null,
                    'unit_price' => $line['gross'] !== '' ? (float) $line['gross'] : null,
                    'tax_ids' => array_values($line['tax_ids']),
                ], fn ($value) => $value !== null);
            })->all(),
        ];
        if ($this->purchaseId) {
            $existing = Purchase::where('user_id', auth()->id())->with('lines')->find($this->purchaseId);
            $input['lines'] = collect($input['lines'])->map(function ($line) use ($existing) {
                // Una línea de la compra solo conserva su id si sigue siendo del mismo producto.
                if (isset($line['id']) && ! $existing?->lines->contains('id', $line['id'])) {
                    unset($line['id']);
                }

                return $line;
            })->all();
        }
        try {
            $purchase = app(PurchaseRecorder::class)->saveDraft($input, $this->purchaseId);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return null;
        }
        $this->purchaseId = $purchase->id;
        foreach ($purchase->lines->values() as $index => $line) {
            if (isset($this->lines[$index])) {
                $this->lines[$index]['id'] = $line->id;
            }
        }

        return $purchase;
    }

    private function parseProduct(string $value): array
    {
        if ($value === '') {
            return [null, null];
        }
        [$item, $variant] = array_pad(explode(':', $value, 2), 2, null);

        return [$item, $variant ?: null];
    }

    private function quantity(array $line): float
    {
        return is_numeric($line['packages']) && (float) $line['packages'] > 0 ? (float) $line['packages'] : 1.0;
    }

    private function plain(float|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    private function store(): ?Store
    {
        return $this->storeId !== '' ? Store::where('user_id', auth()->id())->with('country')->find($this->storeId) : null;
    }

    private function availableTaxes()
    {
        $store = $this->store();

        return $store ? Tax::active()->forCountry($store->country_code)->orderBy('type')->orderBy('code')->get() : collect();
    }

    public function render()
    {
        $store = $this->store();
        $items = ShoppingItem::where('user_id', auth()->id())->with('variants.brand')->orderBy('name')->get();
        $productOptions = [];
        $productPhotos = [];
        $units = [];
        foreach ($items as $item) {
            $productOptions[$item->id] = $item->name;
            $productPhotos[$item->id] = \App\Services\Meal\PurchaseThumbnail::url($item);
            // Misma regla que PurchaseRecorder: sin presentación solo suman los productos por unidad.
            $units[$item->id] = $item->base_unit === 'unit'
                ? ['label' => 'und', 'content' => 1, 'base' => 'unit']
                : ['label' => 'paq.', 'content' => null, 'base' => $item->base_unit];
            foreach ($item->variants as $variant) {
                /** @var ShoppingItemVariant $variant */
                $productOptions[$item->id.':'.$variant->id] = $item->name.' · '.$variant->label($item->base_unit);
                $productPhotos[$item->id.':'.$variant->id] = \App\Services\Meal\PurchaseThumbnail::url($item, $variant);
                $units[$item->id.':'.$variant->id] = [
                    'label' => ($variant->packaging === 'suelta' ? 'und' : mb_strtolower(ShoppingItemVariant::PACKAGINGS[$variant->packaging] ?? 'paq.')),
                    'content' => PurchaseRecorder::inventoryContent($item, $variant), 'base' => $item->base_unit,
                ];
            }
        }
        $taxes = $this->availableTaxes();
        $computed = [];
        foreach ($this->lines as $index => $line) {
            $value = $line['net'] !== '' ? $line['net'] : $line['gross'];
            $computed[$index] = is_numeric($value)
                ? $this->calculate((float) $value, $line['net'] !== '' ? 'net' : 'gross', $line['tax_ids'], is_numeric($line['packages']) ? (float) $line['packages'] : 0)
                : null;
        }
        $totals = PurchaseTaxCalculator::totals(array_values(array_filter($computed)));

        return view('livewire.meal.purchase-invoice', [
            'marketBarcodeMatches' => $this->barcodeMatches(),
            'barcodeProductOptions' => $this->quickProductBarcode ? $items->whereNotNull('base_unit')->pluck('name', 'id')->all() : [],
            'barcodeExistingUnit' => $this->quickProductBarcode ? $items->firstWhere('id', $this->quickProduct['existing_item'] ?? null)?->baseUnitLabel() : null,
            'store' => $store,
            'stores' => Store::where('user_id', auth()->id())->orderBy('name')->pluck('name', 'id')->all(),
            'productOptions' => $productOptions,
            'productPhotos' => $productPhotos,
            'units' => $units,
            'taxOptions' => $taxes->mapWithKeys(fn (Tax $tax) => [$tax->id => $tax->code.' · '.$tax->valueLabel()])->all(),
            'taxNames' => $taxes->pluck('code', 'id')->all() + Tax::whereIn('id', collect($this->lines)->pluck('tax_ids')->flatten()->unique())->pluck('code', 'id')->all(),
            'computed' => $computed,
            'totals' => $totals,
            'complete' => ! in_array(null, $computed, true),
            'backUrl' => $this->purchaseId ? route('meals.purchases.show', $this->detailParams($this->purchaseId)) : route('meals.purchases'),
        ]);
    }
}
