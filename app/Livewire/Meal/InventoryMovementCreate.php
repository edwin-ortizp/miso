<?php

namespace App\Livewire\Meal;

use App\Livewire\Concerns\WithCatalogBarcode;
use App\Models\MealCategory;
use App\Models\ShoppingItem;
use App\Models\StorageLocation;
use App\Services\Meal\InventoryLedger;
use App\Services\Meal\PackageCount;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class InventoryMovementCreate extends Component
{
    use WithCatalogBarcode;

    private const COUNT_LIMIT = 150;

    private const ADJUSTMENT_LIMIT = 50;

    public string $countLocation = '';

    public string $countCategory = '';

    public string $countBatchNotice = '';

    #[Locked]
    public bool $showCountBatch = false;

    #[Locked]
    public array $preloadedMovementLines = [];

    #[Locked]
    public ?string $movementMode = null;

    #[Locked]
    public string $movementKey = '';

    public array $movementLines = [];

    public string $movementReason = '';

    #[Locked]
    public ?int $packageRow = null;

    #[Locked]
    public array $packageCounts = [];

    public array $packages = [];

    public function openPackages(int $index): void
    {
        abort_unless($this->movementMode === 'count', 404);
        $item = $this->packageItem($index);
        if (! $item) {
            return;
        }
        $this->resetErrorBag('packages');
        $variants = $item->variants()->where('user_id', auth()->id())->where('content', '>', 0)->pluck('id');
        $saved = $this->packageCounts[$index]['packages'] ?? [];
        $this->packages = $saved ? array_map(fn ($part) => array_intersect_key($part, array_flip(['variant_id', 'whole', 'percent'])), $saved) : [
            ['variant_id' => $variants->count() === 1 ? $variants->first() : '', 'whole' => '', 'percent' => ''],
        ];
        $this->packageRow = $index;
    }

    public function setPackagePercent(int $position, int $percent): void
    {
        if ($this->packageRow !== null && isset($this->packages[$position]) && in_array($percent, [25, 50, 75], true)) {
            $this->packages[$position]['percent'] = (string) $percent;
        }
    }

    public function addPackage(): void
    {
        if ($this->packageRow !== null && count($this->packages) < 12) {
            $this->packages[] = ['variant_id' => '', 'whole' => '', 'percent' => ''];
        }
    }

    public function removePackage(int $position): void
    {
        if ($this->packageRow !== null && count($this->packages) > 1) {
            unset($this->packages[$position]);
        }
    }

    public function closePackages(): void
    {
        $this->packageRow = null;
        $this->packages = [];
        $this->resetErrorBag('packages');
    }

    public function applyPackages(PackageCount $converter): void
    {
        $index = $this->packageRow;
        $item = $index === null ? null : $this->packageItem($index);
        if (! $item) {
            return;
        }
        $this->resetErrorBag('packages');
        try {
            $input = array_map(fn ($row) => array_map(fn ($value) => $value === '' ? null : $value, $row), $this->packages);
            $result = $converter->resolve($item, $input);
        } catch (ValidationException $exception) {
            $this->addError('packages', $exception->validator->errors()->first());

            return;
        }
        $this->packageCounts[$index] = $result + ['item_id' => $item->id];
        $this->movementLines[$index]['quantity'] = $result['quantity'];
        $this->resetErrorBag("movementLines.$index.quantity");
        $this->closePackages();
    }

    public function useDirectCount(int $index): void
    {
        if (isset($this->packageCounts[$index])) {
            unset($this->packageCounts[$index]);
            $this->movementLines[$index]['quantity'] = '';
        }
    }

    public function updatedMovementLines(mixed $value, string $key): void
    {
        [$index, $field] = array_pad(explode('.', $key, 2), 2, null);
        if ($field === 'item' && isset($this->packageCounts[$index])) {
            $this->useDirectCount((int) $index);
        }
        if ($field === 'item' && $this->packageRow === (int) $index) {
            $this->closePackages();
        }
    }

    private function packageItem(int $index): ?ShoppingItem
    {
        $id = $this->movementLines[$index]['item'] ?? null;

        return $id && auth()->check() ? ShoppingItem::where('user_id', auth()->id())->find($id) : null;
    }

    #[Locked]
    public array $returnFilters = [];

    public function mount(string $mode): void
    {
        abort_unless(in_array($mode, ['count', 'adjustment'], true), 404);
        $this->returnFilters = array_intersect_key(request()->query(), array_flip(['q', 'from', 'to', 'type', 'channel', 'itemId', 'page', 'per_page']));
        $this->movementMode = $mode;
        $this->movementKey = (string) Str::uuid();
        $this->movementLines = [0 => $this->emptyMovementLine()];
        $this->movementReason = '';
    }

    private function emptyMovementLine(): array
    {
        return ['item' => '', 'quantity' => '', 'direction' => 'in'];
    }

    private function movementLimit(): int
    {
        return $this->movementMode === 'count' ? self::COUNT_LIMIT : self::ADJUSTMENT_LIMIT;
    }

    public function openCountBatch(): void
    {
        abort_unless($this->movementMode === 'count', 404);
        $this->resetErrorBag('countBatch');
        $this->countBatchNotice = '';
        $this->showCountBatch = true;
    }

    public function closeCountBatch(): void
    {
        $this->showCountBatch = false;
        $this->countBatchNotice = '';
        $this->resetErrorBag('countBatch');
    }

    public function addCountBatch(): void
    {
        abort_unless($this->movementMode === 'count' && auth()->check(), 403);
        $this->resetErrorBag('countBatch');
        $this->countBatchNotice = '';
        $owner = (int) auth()->id();

        if ($this->countLocation === '' && $this->countCategory === '') {
            $this->addError('countBatch', 'Elige una ubicación, una categoría o ambas.');

            return;
        }

        $query = ShoppingItem::query()->where('user_id', $owner)->whereNotNull('base_unit')->where('base_unit', '!=', '');
        if ($this->countLocation !== '') {
            $locations = StorageLocation::query()->where('user_id', $owner)->active();
            if (! (clone $locations)->whereKey($this->countLocation)->exists()) {
                $this->addError('countBatch', 'Selecciona una ubicación disponible de tu catálogo.');

                return;
            }
            $ids = $locations->where('parent_id', $this->countLocation)->pluck('id')->all();
            $query->whereIn('storage_location_id', [$this->countLocation, ...$ids]);
            if (! (clone $query)->exists()) {
                $this->countBatchNotice = 'No hay ingredientes con esa ubicación habitual. Prueba por categoría o asigna ubicaciones desde Ingredientes.';

                return;
            }
        }
        if ($this->countCategory !== '') {
            if (! MealCategory::query()->where('user_id', $owner)->whereKey($this->countCategory)->exists()) {
                $this->addError('countBatch', 'Selecciona una categoría de tu catálogo.');

                return;
            }
            $query->whereIn('category_id', MealCategory::expandSelection([$this->countCategory], $owner));
        }

        $existing = collect($this->movementLines)->pluck('item')->filter()->map(fn ($id) => strtolower((string) $id))->all();
        $placeholders = collect($this->movementLines)->filter(fn ($line) =>
            blank($line['item'] ?? null) && blank($line['quantity'] ?? null))->keys()->values();
        $remaining = $this->movementLimit() - count($this->movementLines) + $placeholders->count();
        $ids = $query->whereNotIn('id', $existing)->orderBy('name')->orderBy('id')->limit(max(0, $remaining) + 1)->pluck('id');
        if ($ids->isEmpty()) {
            $this->countBatchNotice = 'No hay ingredientes nuevos para agregar con esta selección.';

            return;
        }
        if ($ids->count() > $remaining) {
            $this->addError('countBatch', 'El grupo no cabe en este conteo (máximo '.self::COUNT_LIMIT.' ingredientes). Elige una sububicación o combina ubicación y categoría para acotarlo. No se agregó ninguno.');

            return;
        }

        foreach ($ids as $id) {
            $line = ['item' => $id] + $this->emptyMovementLine();
            if ($placeholders->isNotEmpty()) {
                $index = $placeholders->shift();
                $this->movementLines[$index] = $line;
            } else {
                $this->movementLines[] = $line;
                $index = array_key_last($this->movementLines);
            }
            $this->preloadedMovementLines[$index] = $id;
        }
        $this->resetValidation();
        $this->showCountBatch = false;
        $this->countBatchNotice = $ids->count() === 1 ? 'Se agregó 1 ingrediente.' : 'Se agregaron '.$ids->count().' ingredientes.';
    }

    protected function barcodeAllowed(): bool
    {
        return $this->movementMode === 'count';
    }

    public function addCountBarcodeProduct(string $variantId): ?int
    {
        $item = $this->barcodeVariant($variantId)?->shoppingItem;
        if (! $item?->base_unit) {
            return null;
        }

        foreach ($this->movementLines as $index => $line) {
            if (($line['item'] ?? null) === $item->id) {
                $this->countBatchNotice = 'El ingrediente ya está en el conteo.';

                return (int) $index;
            }
        }

        foreach ($this->movementLines as $index => $line) {
            if (blank($line['item'] ?? null) && blank($line['quantity'] ?? null)) {
                $this->movementLines[$index]['item'] = $item->id;

                return (int) $index;
            }
        }

        if (count($this->movementLines) >= $this->movementLimit()) {
            $this->countBatchNotice = 'Llegaste al máximo de ingredientes de este conteo.';

            return null;
        }

        $this->movementLines[] = ['item' => $item->id] + $this->emptyMovementLine();

        return (int) array_key_last($this->movementLines);
    }

    public function addMovementLine(): void
    {
        if ($this->movementMode && count($this->movementLines) < $this->movementLimit()) {
            $this->movementLines[] = $this->emptyMovementLine();
        }
    }

    public function removeMovementLine(int $line): void
    {
        $this->useDirectCount($line);
        if ($this->packageRow === $line) {
            $this->closePackages();
        }
        if (count($this->movementLines) > 1) {
            unset($this->movementLines[$line], $this->preloadedMovementLines[$line]);
            $this->resetValidation();
        } elseif (isset($this->preloadedMovementLines[$line])) {
            $this->movementLines[$line] = $this->emptyMovementLine();
            unset($this->preloadedMovementLines[$line]);
            $this->resetValidation();
        }
    }

    public function saveMovement(InventoryLedger $ledger): mixed
    {
        if (! $this->movementMode || $this->movementKey === '') {
            return null;
        }

        $count = $this->movementMode === 'count';
        if ($count && $this->packageRow !== null) {
            $this->addError('packages', 'Aplica el conteo por envase o ciérralo antes de registrar.');

            return null;
        }
        $this->movementReason = trim($this->movementReason);
        $prepared = $this->validate([
            'movementLines' => ['required', 'array', 'min:1', 'max:'.$this->movementLimit()],
            'movementLines.*' => ['array'],
        ])['movementLines'];

        if ($count) {
            $counted = array_filter($prepared, fn (array $line) => filled($line['quantity'] ?? null));
            // Keep one row for a useful required-field error when no quantity was entered.
            $prepared = $counted ?: array_slice($prepared, 0, 1, true);
        }

        $data = Validator::make([
            'movementLines' => $prepared,
            'movementReason' => $this->movementReason,
        ], [
            'movementLines.*.item' => ['required', 'uuid', 'distinct:ignore_case'],
            'movementLines.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'max:999999999.999', $count ? 'min:0' : 'gt:0'],
            'movementLines.*.direction' => ['required', 'in:in,out'],
            'movementReason' => [$count ? 'nullable' : 'required', 'string', 'max:1000'],
        ], [
            'movementLines.*.item.required' => 'Elige un ingrediente.',
            'movementLines.*.item.uuid' => 'Elige un ingrediente de tu catálogo.',
            'movementLines.*.item.distinct' => 'El ingrediente ya está en otra línea.',
            'movementLines.*.quantity.required' => 'Escribe una cantidad. Si no queda nada, escribe 0.',
            'movementLines.*.quantity.min' => 'El total contado no puede ser negativo.',
            'movementLines.*.quantity.gt' => 'Escribe una cantidad mayor que cero.',
            'movementLines.*.quantity.decimal' => 'Usa hasta tres decimales.',
            'movementReason.required' => 'Escribe el motivo del ajuste.',
        ])->validate();
        $owner = (int) auth()->id();
        $items = ShoppingItem::where('user_id', $owner)->whereKey(array_column($data['movementLines'], 'item'))->get()->keyBy('id');
        $lines = [];
        foreach ($data['movementLines'] as $index => $line) {
            $item = $items->get($line['item']);
            if (! $item || ! $item->base_unit) {
                $this->addError("movementLines.$index.item", 'Elige un ingrediente tuyo con unidad base.');
                continue;
            }
            $packageCount = $count ? ($this->packageCounts[$index] ?? null) : null;
            if ($packageCount && ($packageCount['item_id'] !== $item->id
                || $packageCount['quantity'] !== (string) $line['quantity']
                || $packageCount['packages'][0]['unit'] !== $item->base_unit)) {
                $this->addError("movementLines.$index.quantity", 'La captura cambió. Revisa el conteo por envase.');

                continue;
            }
            $lines[] = [
                ...($packageCount ? ['package_count' => array_diff_key($packageCount, ['item_id' => true])] : []),
                'shopping_item_id' => $item->id,
                'quantity' => ! $count && $line['direction'] === 'out' ? '-'.$line['quantity'] : $line['quantity'],
                'unit' => $item->base_unit,
                'mode' => $count ? 'count' : 'delta',
            ];
        }
        if (count($lines) !== count($data['movementLines'])) {
            return null;
        }

        try {
            $result = $ledger->record($owner, $this->movementMode, $lines, [
                'channel' => 'web',
                'reason' => $data['movementReason'] ?: 'Conteo físico',
            ], $this->movementKey);
        } catch (ValidationException $exception) {
            $this->addError('movementError', $exception->validator->errors()->first());

            return null;
        }

        return $this->redirectRoute('meals.inventory.show', [
            'operation' => $result['operation_id'],
            'return' => ['screen' => 'documents', 'filters' => $this->returnFilters],
        ], navigate: true);
    }

    public function render()
    {
        $items = ShoppingItem::where('user_id', auth()->id())->whereNotNull('base_unit')
            ->with(['storageLocation.parent', 'variants' => fn ($query) => $query->where('content', '>', 0), 'variants.brand'])
            ->orderBy('name')->get()->keyBy('id');

        return view('livewire.meal.inventory-movement-create', [
            'movementItems' => $items,
            'hasLocatedItems' => $items->contains(fn (ShoppingItem $item) => $item->storageLocation && ! $item->storageLocation->isArchived()),
            'countLocations' => $this->movementMode === 'count' ? StorageLocation::options() : [],
            'countCategories' => $this->movementMode === 'count' ? MealCategory::options() : [],
            'marketBarcodeMatches' => $this->barcodeMatches(),
            'movementLimit' => $this->movementLimit(),
            'backUrl' => route('meals.inventory', $this->returnFilters),
        ])->title($this->movementMode === 'count' ? 'Conteo físico' : 'Ajuste de inventario');
    }
}
