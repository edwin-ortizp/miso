<?php

namespace App\Mcp\Tools\Shopping;

use App\Mcp\Tools\Shopping\Concerns\ResolvesShoppingItem;
use App\Mcp\Tools\Shopping\Concerns\ResolvesStore;
use App\Models\Purchase;
use App\Models\ShoppingItem;
use App\Services\Meal\PurchaseRecorder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Obsoleto; conserva compatibilidad con integraciones existentes. Confirma de inmediato una compra individual con cantidad positiva y una conversión válida a inventario; afecta stock y lista de compras. Para nuevos registros usa create-purchase-tool: guarda la compra en borrador hasta su revisión en MiSo.')]
class MarkPurchasedTool extends Tool
{
    use ResolvesShoppingItem, ResolvesStore;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'item_id' => ['nullable', 'string'],
            'operation_key' => ['nullable', 'uuid'],
            'name' => ['nullable', 'string'],
            'variant_id' => ['nullable', 'string'],
            'packages' => ['nullable', 'numeric', 'gt:0'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'store' => ['nullable', 'string', 'max:255', 'required_with:amount_paid'],
        ]);

        $item = $this->resolveShoppingItem($data['item_id'] ?? null, $data['name'] ?? null);
        if ($item instanceof Response) {
            return $item;
        }

        $store = filled($data['store'] ?? null) ? $this->resolveStore($data['store']) : null;
        if ($store instanceof Response) {
            return $store;
        }

        $item = ShoppingItem::withOffers()->find($item->id);
        $previousLine = ! empty($data['operation_key'])
            ? Purchase::where('user_id', auth()->id())->where('operation_key', $data['operation_key'])->first()
                ?->lines()->where('shopping_item_id', $item->id)->first()
            : null;
        $variant = filled($data['variant_id'] ?? null)
            ? $item->variants->firstWhere('id', $data['variant_id'])
            : ($previousLine ? $item->variants->firstWhere('id', $previousLine->shopping_item_variant_id)
                : ($item->variants->count() === 1 ? $item->variants->first() : null));

        if (filled($data['variant_id'] ?? null) && ! $variant) {
            return Response::error("La variante no pertenece a \"{$item->name}\".");
        }
        if (! $previousLine && ! $variant && $item->variants->count() > 1) {
            return Response::error("\"{$item->name}\" tiene varias presentaciones; indica el variant_id de la que compraste o usa create-purchase-tool para revisar el borrador.");
        }
        if (isset($data['amount_paid']) && ! $variant) {
            return Response::error("\"{$item->name}\" requiere una presentación registrada para guardar el precio pagado.");
        }

        $packages = (float) ($data['packages'] ?? $previousLine?->packages ?? ($item->next_purchase ? $item->to_buy : 0));
        if ($packages <= 0) {
            return Response::error('Indica una cantidad comprada mayor que cero. Para registrar una compra nueva usa create-purchase-tool.');
        }
        $result = app(PurchaseRecorder::class)->record($item, $variant, $packages, isset($data['amount_paid']) ? (float) $data['amount_paid'] : null, $store, $data['operation_key'] ?? null);

        $item->refresh();
        $text = "Compra registrada: {$item->name}";
        $text .= $result['stock_added'] > 0
            ? ', +'.$item->formatQuantity($result['stock_added']).' (stock: '.$item->formatQuantity($item->stock).')'
            : ' (stock sin cambios: la variante no tiene contenido)';
        $text .= $result['price'] ? '; precio pagado $'.number_format((float) $result['price']->amount, 0, ',', '.').' guardado' : '';

        return Response::text($text.'. Ya no está en la lista de compras. Compra: '.$result['purchase']->id);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'operation_key' => $schema->string()->description('UUID estable para reintentar el mismo registro sin duplicarlo.'),
            'item_id' => $schema->string()->description('Id del producto. Alternativa a "name".'),
            'name' => $schema->string()->description('Nombre o alias del producto. Alternativa a "item_id".'),
            'variant_id' => $schema->string()->description('Presentación comprada. Obligatoria si el producto tiene varias; solo se infiere una presentación única.'),
            'packages' => $schema->number()->description('Paquetes comprados (>0). Si se omite, solo se admite una cantidad positiva pendiente en la lista de compras.'),
            'amount_paid' => $schema->number()->description('Precio pagado por paquete. Requiere "store".'),
            'store' => $schema->string()->description('Tienda donde se compró, del catálogo cerrado.'),
        ];
    }
}
