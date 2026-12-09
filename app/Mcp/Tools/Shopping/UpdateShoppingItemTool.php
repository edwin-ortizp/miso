<?php

namespace App\Mcp\Tools\Shopping;

use App\Mcp\Tools\Shopping\Concerns\InteractsWithInventory;
use App\Mcp\Tools\Shopping\Concerns\RecordsVariantPrices;
use App\Mcp\Tools\Shopping\Concerns\ResolvesShoppingItem;
use App\Models\MealCategory;
use App\Models\MealInventoryOperation;
use App\Models\ShoppingItem;
use App\Models\User;
use App\Services\Meal\InventoryLedger;
use App\Services\Meal\PackageCount;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Actualiza un producto del catálogo de compras: unidad base, cantidad a comprar, categoría, stock total contado, ubicación, mínimo, nutrición, o registra una variante con su precio. Al cambiar base_unit, revisa y envía stock, min_stock y nutrición corregidos en la nueva unidad cuando sea necesario; revisa también el contenido de todas las variantes mediante update-variant-tool. No hay conversión automática entre peso, volumen y unidades: los números omitidos se conservan y el historial de compras mantiene sus unidades originales.')]
class UpdateShoppingItemTool extends Tool
{
    use InteractsWithInventory, RecordsVariantPrices, ResolvesShoppingItem;

    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate([
            'item_id' => ['nullable', 'string'],
            'name' => ['nullable', 'string'],
            'quantity' => ['sometimes', 'numeric', 'min:0'],
            'category_id' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(MealCategory::options()))],
            'count_packages' => ['sometimes', 'array', 'min:1', 'max:12'],
            'stock' => ['sometimes', 'numeric', 'min:0', 'max:999999999.999'],
            ...$this->inventoryWriteRules(),
            'min_stock' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'grams_per_piece' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'kcal' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'protein' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'carbs' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'fat' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            ...$this->variantPriceRules(),
        ]);

        $store = $this->priceStore($data);
        if ($store instanceof Response) {
            return $store;
        }

        $item = $this->resolveShoppingItem($data['item_id'] ?? null, $data['name'] ?? null);
        if ($item instanceof Response) {
            return $item;
        }

        if (isset($data['count_packages'])) {
            if (array_diff(array_keys($request->all()), ['item_id', 'name', 'count_packages', 'operation_key', 'reason'])) {
                return Response::error('Envía el conteo por envases por separado, sin stock ni cambios al catálogo.');
            }
            if (empty($data['item_id'])) {
                return Response::error('Para contar por envases, envía el item_id exacto.');
            }

            $owner = (int) auth()->id();
            $result = DB::transaction(function () use ($owner, $item, $data) {
                User::whereKey($owner)->lockForUpdate()->firstOrFail();
                $current = ShoppingItem::where('user_id', $owner)->findOrFail($item->id);
                $count = app(PackageCount::class)->resolve($current, $data['count_packages']);

                return app(InventoryLedger::class)->record($owner, 'count', [[
                    'shopping_item_id' => $current->id,
                    'quantity' => $count['quantity'],
                    'unit' => $current->base_unit,
                    'mode' => 'count',
                    'package_count' => $count,
                ]], ['channel' => 'mcp', 'reason' => $data['reason'] ?? 'Conteo físico'], $data['operation_key'] ?? null);
            });

            return Response::structured(['item' => $this->inventorySummary($item->refresh()), 'count' => $result]);
        }

        $locationData = $request->validate(['storage_location_id' => $this->storageLocationRules($item)]);

        $updates = collect($data)->only(['category_id', 'stock', 'min_stock', 'grams_per_piece', 'kcal', 'protein', 'carbs', 'fat'])->all();
        $updates = [...$updates, ...$locationData];
        if (array_key_exists('quantity', $data)) {
            $updates['to_buy'] = $data['quantity'];
        }

        if (filled($data['base_unit'] ?? null)) {
            $baseUnit = $this->resolveBaseUnit($data['base_unit']);
            if (! $baseUnit) {
                return Response::error('base_unit debe ser g, ml o unit.');
            }
            $updates['base_unit'] = $baseUnit;
        }

        [$item, $recorded] = DB::transaction(function () use ($item, $updates, $data, $store) {
            User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
            $prior = ! empty($data['operation_key']) ? MealInventoryOperation::where('user_id', auth()->id())->where('operation_key', $data['operation_key'])->first() : null;
            $item = app(InventoryLedger::class)->saveProduct((int) auth()->id(), $updates, $item->id, $data['operation_key'] ?? null,
                ['channel' => 'mcp', 'reason' => $data['reason'] ?? 'Conteo físico', 'request' => $data]);
            $recorded = $prior ? ($prior->result['variant_summary'] ?? null) : $this->recordVariantPrice($item, $data, $store);
            if (! $prior && ! empty($data['operation_key'])) {
                $operation = MealInventoryOperation::where('user_id', auth()->id())->where('operation_key', $data['operation_key'])->firstOrFail();
                $operation->update(['result' => $operation->result + ['variant_summary' => $recorded]]);
            }

            return [$item, $recorded];
        });

        if ($updates === [] && ! $recorded) {
            return Response::error('No se indicó ningún campo para actualizar.');
        }

        return Response::structured(['item' => $this->inventorySummary($item->refresh()), 'message' => "Ítem \"{$item->name}\" actualizado (id: {$item->id})".($recorded ? "; {$recorded}" : '').'.']);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->inventoryWriteSchema($schema),
            'item_id' => $schema->string()
                ->description('Identificador (UUID) del ítem. Alternativa a "name".'),
            'name' => $schema->string()
                ->description('Nombre del ítem. Alternativa a "item_id".'),
            'quantity' => $schema->number()
                ->description('Nueva cantidad de paquetes a comprar.'),
            'category_id' => $schema->string()
                ->description('Identificador de categoría del usuario. Consulta category_options en ListShoppingItemsTool.'),
            'storage_location_id' => $schema->string()->nullable()->description('UUID de ubicación activa propia; null para quitarla. Omitir conserva la actual, incluso archivada.'),
            'count_packages' => $schema->array()->items($schema->object([
                'variant_id' => $schema->string()->required(),
                'whole' => $schema->integer()->description('Envases individuales completos, no paquetes comerciales.'),
                'percent' => $schema->number()->description('Porcentaje restante de un envase individual abierto, de 0 a 100.'),
            ]))->description('Conteo total por envases, en lugar de stock. Requiere item_id exacto, usa el contenido del catálogo y guarda la estimación. Envía por separado de otras ediciones.'),
            'stock' => $schema->number()->description('Total contado en casa en la unidad base. Reemplaza el stock, no suma ni registra compras. Omitir lo conserva.'),
            'min_stock' => $schema->number()->description('Stock mínimo, en la unidad base.'),
            'grams_per_piece' => $schema->number()->description('Gramos por pieza para productos por peso que se cuentan por pieza.'),
            'kcal' => $schema->number()->description('Calorías por 100 g, por 100 ml o por unidad según la unidad base.'),
            'protein' => $schema->number()->description('Proteína (g) por 100 g, 100 ml o unidad.'),
            'carbs' => $schema->number()->description('Carbohidratos (g) por 100 g, 100 ml o unidad.'),
            'fat' => $schema->number()->description('Grasa (g) por 100 g, 100 ml o unidad.'),
            ...$this->variantPriceSchema($schema),
            'base_unit' => $schema->string()->enum(array_keys(ShoppingItem::BASE_UNITS))
                ->description('Nueva unidad base: g, ml o unit. Puede cambiar al editar. Envía también stock, min_stock y nutrición corregidos si corresponde y actualiza los contenidos de las variantes con update-variant-tool. Los números omitidos se conservan; no se deducen equivalencias ni se modifica el historial de compras.'),
        ];
    }
}
