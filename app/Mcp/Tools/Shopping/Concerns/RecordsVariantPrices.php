<?php

namespace App\Mcp\Tools\Shopping\Concerns;

use App\Models\ShoppingItem;
use App\Models\ShoppingItemPrice;
use App\Models\ShoppingItemVariant;
use App\Models\Store;
use App\Services\Meal\CatalogNames;
use App\Services\Meal\UnitConverter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Response;

/**
 * Parámetros compartidos para registrar variante (marca, empaque, contenido) y precio con tienda, fecha y fuente.
 */
trait RecordsVariantPrices
{
    use ResolvesStore;

    protected function variantPriceRules(): array
    {
        return [
            'base_unit' => ['nullable', 'string', 'max:20'],
            'variant_id' => ['nullable', 'uuid'],
            'brand' => ['nullable', 'string', 'max:255'],
            'flavor' => ['nullable', 'string', 'max:60'],
            'packaging' => ['nullable', Rule::in(array_keys(ShoppingItemVariant::PACKAGINGS))],
            'content' => ['nullable', 'numeric', 'gt:0'],
            'content_unit' => ['nullable', 'string', 'max:20'],
            'units_per_pack' => ['nullable', 'integer', 'min:1'],
            'barcode' => ['nullable', 'string', 'max:255'],
            'store' => ['nullable', 'string', 'max:255', 'required_with:price'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'price_date' => ['nullable', 'date'],
            'source' => ['nullable', Rule::in(array_keys(ShoppingItemPrice::SOURCES))],
            'verified' => ['nullable', 'boolean'],
        ];
    }

    /** Acepta g/ml/unit o unidades escritas ("kg", "litros") y devuelve la unidad base, o null. */
    protected function resolveBaseUnit(?string $unit): ?string
    {
        if (blank($unit)) {
            return null;
        }

        return array_key_exists($unit, ShoppingItem::BASE_UNITS) ? $unit : UnitConverter::baseUnitOf($unit);
    }

    /** Tienda del precio si viene, o la respuesta de error si no está en el catálogo. */
    protected function priceStore(array $data): Store|Response|null
    {
        return filled($data['price'] ?? null) && filled($data['store'] ?? null) ? $this->resolveStore($data['store']) : null;
    }

    /**
     * Crea o reutiliza la variante descrita y registra el precio si viene, en la tienda ya resuelta.
     * Devuelve un texto con lo hecho o null.
     */
    protected function recordVariantPrice(ShoppingItem $item, array $data, ?Store $store = null): ?string
    {
        $describesVariant = collect(['brand', 'flavor', 'packaging', 'content', 'units_per_pack', 'barcode'])->contains(fn ($key) => filled($data[$key] ?? null));
        if (! $describesVariant && blank($data['variant_id'] ?? null) && blank($data['price'] ?? null)) {
            return null;
        }

        $fail = static function (string $message): never {
            throw ValidationException::withMessages(['variant_id' => $message]);
        };

        if (filled($data['variant_id'] ?? null)) {
            $variant = $item->variants()->whereKey($data['variant_id'])->first();
            if (! $variant || $describesVariant) {
                $fail('Usa el ID de una presentación de este ingrediente, sin mezclarlo con campos para editarla.');
            }
        } elseif (! $describesVariant) {
            $candidates = $item->variants()->limit(2)->get();
            if ($candidates->count() > 1) {
                $fail('Elige la presentación exacta para registrar el precio.');
            }
            // Sin ninguna presentación, un precio genérico queda pendiente y fuera del ranking.
            $variant = $candidates->first() ?? $item->variants()->create([]);
        } else {
            $brand = CatalogNames::brand($data['brand'] ?? null);
            $barcode = trim((string) ($data['barcode'] ?? '')) ?: null;
            $flavor = trim((string) ($data['flavor'] ?? '')) ?: null;
            $content = null;
            if (filled($data['content'] ?? null)) {
                $content = $item->base_unit
                    ? UnitConverter::toBase((float) $data['content'], $data['content_unit'] ?? null, $item->base_unit, $item->grams_per_piece) : null;
                if ($content === null || $content <= 0) {
                    $fail('El contenido no se puede convertir a la unidad base del ingrediente.');
                }
            }
            $attributes = [
                'brand_id' => $brand?->id, 'flavor' => $flavor, 'packaging' => $data['packaging'] ?? null,
                'content' => $content, 'units_per_pack' => $data['units_per_pack'] ?? null, 'barcode' => $barcode,
            ];

            if ($barcode !== null && self::isVerifiedGtinShape($barcode)) {
                $coded = ShoppingItemVariant::where('user_id', $item->user_id)->where('barcode', $barcode)->limit(2)->get();
                $variant = $coded->first();
                if ($coded->count() > 1 || ($variant && ($variant->shopping_item_id !== $item->id
                    || collect(array_filter($attributes, fn ($value) => $value !== null))->contains(fn ($value, $key) => (string) $value !== (string) $variant->{$key})))) {
                    $fail('El código coincide con una presentación distinta o tiene datos contradictorios. Revísalo antes de guardar.');
                }
            } else {
                $variant = null;
            }

            if (! $variant) {
                $query = $item->variants();
                foreach ($attributes as $field => $value) {
                    $query->where($field, $value);
                }
                $exact = $query->limit(2)->get();
                if ($exact->count() > 1) {
                    $fail('Hay más de una presentación que coincide. Indica su ID.');
                }
                $variant = $exact->first();
                if (! $variant && $content === null && filled($data['price'] ?? null)) {
                    $fail('Indica la presentación exacta o su contenido para registrar este precio.');
                }
                $variant ??= $item->variants()->create($attributes);
            }
        }

        if (blank($data['price'] ?? null) || ! $store) {
            return 'variante '.$variant->label($item->base_unit);
        }

        $source = $data['source'] ?? 'manual';
        $verified = (bool) ($data['verified'] ?? $source === 'ticket');
        $variant->prices()->create([
            'store_id' => $store->id,
            'amount' => $data['price'],
            'observed_on' => $data['price_date'] ?? now()->toDateString(),
            'source' => $source,
            'paid' => $source === 'ticket',
            'verified_at' => $verified ? now() : null,
            'verified_by' => $verified ? auth()->id() : null,
        ]);

        return 'precio $'.number_format((float) $data['price'], 0, ',', '.').' en '.$store->name.' ('.$variant->label($item->base_unit).')';
    }

    private static function isVerifiedGtinShape(string $code): bool
    {
        if (! ctype_digit($code) || ! in_array(strlen($code), [8, 12, 13, 14], true)) {
            return false;
        }
        $sum = 0;
        foreach (str_split(strrev($code)) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }

    protected function variantPriceSchema(JsonSchema $schema): array
    {
        return [
            'base_unit' => $schema->string()->enum(array_keys(ShoppingItem::BASE_UNITS))
                ->description('Unidad base del producto: g (peso), ml (volumen) o unit (contado). Obligatoria al crear un producto; no cambia después.'),
            'variant_id' => $schema->string()->description('UUID de una presentación existente para registrar su precio sin editarla.'),
            'brand' => $schema->string()->description('Marca de la variante (Imatá, Latti...). El nombre del producto no lleva marca.'),
            'flavor' => $schema->string()->description('Sabor de la variante (mantequilla, queso). Sabores distintos son variantes distintas.'),
            'packaging' => $schema->string()->enum(array_keys(ShoppingItemVariant::PACKAGINGS))->description('Empaque de la variante.'),
            'content' => $schema->number()->description('Contenido del paquete, por ejemplo 900. Sin contenido la variante no se puede comparar.'),
            'content_unit' => $schema->string()->description('Unidad del contenido (g, kg, libra, ml, L, unidades, docena). Se convierte a la unidad base.'),
            'units_per_pack' => $schema->integer()->description('Unidades por paquete (5 arepas).'),
            'barcode' => $schema->string()->description('Código de barras de la variante.'),
            'store' => $schema->string()->description('Tienda del precio, del catálogo cerrado (consulta manage-store-tool action "list"). Requerida con "price".'),
            'price' => $schema->number()->description('Precio del paquete en esa tienda.'),
            'price_date' => $schema->string()->description('Fecha del precio (YYYY-MM-DD). Por defecto hoy.'),
            'source' => $schema->string()->enum(array_keys(ShoppingItemPrice::SOURCES))->description('De dónde viene el precio: manual, ticket o web. Por defecto manual.'),
            'verified' => $schema->boolean()->description('Si el precio está verificado en tienda. Un ticket se marca verificado por defecto.'),
        ];
    }
}
