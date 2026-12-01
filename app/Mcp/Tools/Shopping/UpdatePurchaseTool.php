<?php

namespace App\Mcp\Tools\Shopping;

use App\Mcp\Tools\Shopping\Concerns\InteractsWithPurchases;
use App\Services\Meal\PurchaseRecorder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Edita una compra en BORRADOR enviando cabecera y TODAS sus líneas; identifica las existentes por id. Las compras confirmadas no se editan (el usuario puede anularlas en MiSo). Solo usa productos existentes.')]
class UpdatePurchaseTool extends Tool
{
    use InteractsWithPurchases;

    public function handle(Request $request): ResponseFactory
    {
        $data = $request->validate(['purchase_id' => ['required', 'uuid']]);

        return Response::structured($this->presentPurchase(app(PurchaseRecorder::class)->saveDraft($request->all(), $data['purchase_id'])));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['purchase_id' => $schema->string()->required()] + $this->purchaseSchema($schema);
    }
}
