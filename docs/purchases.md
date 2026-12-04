# Facturas de compra, impuestos y precios por proveedor

CHG-202 a CHG-205.

## Flujo
- **Registrar compra** (FAB de Compras o Mercado) abre la pantalla `meals.purchases.create` (`/meals/purchases/new`). No es un modal: un documento con N líneas no cabe en un diálogo. Esta excepción a «crear = form-dialog» está registrada en `docs/UX-DESIGN.md`.
- La pantalla tiene la misma estructura de ticket que el detalle (`.purchase-invoice`) y usa el parcial común `livewire/meal/partials/purchase-totals.blade.php`.
- **Edición (CHG-206)**: tabla desde 1200 px y tarjetas plegables por debajo. «Agregar producto» crea una fila en blanco; Enter en el precio con impuestos también.
- **Cantidad**: muestra la unidad de la presentación y cuánto suma al inventario. Un producto en g o ml sin presentación con contenido no suma inventario, y la fila lo avisa.
- **Precios**: se escriben con separador de miles; a Livewire viaja el número plano.
- **Impuestos**: se eligen en un panel fijo a la ventana que no cambia el alto de la fila.
- **Estados**:
  - **Borrador**: se puede editar en `meals.purchases.edit` y eliminar. No mueve inventario ni precios.
  - **Confirmada**: suma el inventario (movimiento `purchase`) y alimenta el histórico de precios. Ya no se edita.
  - **Anulada**: revierte el inventario con `InventoryLedger::compensate` y sus precios dejan de contar.
- Servicio: `PurchaseRecorder::saveDraft()`, `confirm()`, `void()` y `deleteDraft()`. `save()` sin borrador se reserva para la compra rápida (`mark-purchased-tool`), que confirma de una vez.
- Las compras anteriores a CHG-204 se migraron como confirmadas, sin impuestos.

## Impuestos
- El catálogo global `taxes` no pertenece a ningún usuario y se organiza por país. Se administra en `/admin/taxes`, solo con el gate `admin` (usuario id 1).
- Colombia viene precargado con `Database\Seeders\ColombiaTaxCatalog`, una carga idempotente que no pisa ediciones:
  - IVA 19 %, IVA 5 % e IVA 0 %;
  - INC 8 % y ultraprocesados 20 %;
  - bolsa plástica $73 (valor de 2026);
  - bebidas azucaradas $40 y $68 (valor por cada 100 ml: ajusta el valor de la línea según el volumen).
- **Tipos**:
  - porcentual: se aplica sobre el precio sin impuestos;
  - fijo: un valor por unidad.
- Varios porcentuales se calculan todos sobre la misma base, nunca sobre otro impuesto.
- **Cálculo**: lo hace `App\Services\Meal\PurchaseTaxCalculator`, en sentido directo e inverso. En el inverso, el redondeo lo absorbe el neto para que neto + impuestos = bruto exacto. Los impuestos por unidad se redondean a pesos enteros en CO y a 2 decimales en el resto.
- **Snapshot**: `purchase_line_taxes` copia el nombre, la tarifa y los valores de cada impuesto al guardar. Por eso un cambio en el catálogo no altera facturas confirmadas.
- **Impuestos habituales**: el producto los guarda en `shopping_item_tax`. Se precargan en la factura si son del país del proveedor (`stores.country_code`, CO por defecto) y se pueden cambiar en cada línea.

## Precios por proveedor
`ShoppingItem::lastPurchasePrice($storeId, $variantId)` devuelve el último precio con ese proveedor, tomado solo de facturas confirmadas. La factura lo precarga al elegir el producto. Sin histórico, el precio queda vacío y se escribe a mano.

## MCP
- `create-purchase-tool` y `update-purchase-tool` solo crean o editan **borradores**.
- No crean productos: exigen un `shopping_item_id` existente.
- Aceptan `tax_ids`, `price_input` y `unit_price_net`.
- `list-purchases-tool` filtra por `status`.
- La respuesta incluye `review_url` para que el usuario revise y confirme.
