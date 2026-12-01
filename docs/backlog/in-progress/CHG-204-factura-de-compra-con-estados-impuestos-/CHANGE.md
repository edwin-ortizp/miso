# CHG-204 · Factura de compra con estados, impuestos y precio por proveedor
**Estado:** En verificación
**Nivel:** L
**Modelo sugerido:** razonamiento
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-01 · **Aprobado:** 2026-12-01 · **Cerrado:** —
**Relacionado:** depende de CHG-202 y CHG-203; habilita CHG-205

## 0. En palabras simples
- Qué vas a ver distinto: las compras pasan a tener estado (borrador, confirmada o anulada). Solo al confirmar se suma el inventario y se guarda el precio de compra con esa tienda. Cada línea guarda sus impuestos tal como estaban ese día.
- Cómo comprobarlo tú: guarda un borrador y verás que el inventario no cambia. Al confirmar, el inventario sube. Si anulas, vuelve a su valor. Si cambias el IVA en el catálogo, la factura vieja no cambia.

## 1. Resumen
Este CHG cubre el motor de la factura sin la nueva pantalla:
- estados y totales en `purchases`;
- precios neto y bruto por línea;
- snapshot de impuestos por línea;
- una calculadora pura en ambos sentidos;
- confirmación y anulación sobre `InventoryLedger`;
- el último precio por producto, variante y proveedor, alimentado solo por facturas confirmadas.

Las compras existentes quedan confirmadas, sin impuestos.

## 2. Producto (product-manager)
- Problema / usuario: hoy guardar una compra afecta el inventario de inmediato, no hay manera de anularla y no hay impuestos.
- Incluye:
  - estados draft, confirmed y voided;
  - las acciones guardar borrador, confirmar y anular;
  - impuestos porcentuales independientes sobre la misma base, impuestos fijos por unidad, y la combinación de ambos;
  - cálculo directo e inverso;
  - el último precio por proveedor.
- No incluye: la pantalla (CHG-205), pagos parciales ni notas crédito.
- Reglas de cálculo, por unidad, con N = neto, P = Σ tarifas porcentuales y F = Σ fijos:
  - Bruto = N·(1+P) + F.
  - Inverso: N = (Bruto − F)/(1+P).
  - Cada impuesto porcentual i = round(N·pᵢ).
  - Línea = valor por unidad × cantidad.
  - Se redondea a la precisión de la moneda (0 en COP, 2 en el resto).
  - En el cálculo inverso, el residuo de redondeo lo absorbe N, de modo que N + Σimpuestos = Bruto exacto.
  - Ningún impuesto se calcula sobre otro.
- Criterios de aceptación:
  - Dado N = 10.000, IVA 19 %, B 5 % y un fijo de 500, cuando la cantidad es 3, entonces:
    - por unidad: impuestos 1.900 / 500 / 500, total de impuestos 2.900, bruto 12.900;
    - por línea: 30.000 / 5.700 / 1.500 / 1.500 / 8.700 / 38.700.
  - Dado un bruto de 12.900 con los mismos impuestos, cuando se calcula el inverso, entonces N = 10.000 y los valores son idénticos.
  - Dado ese mismo caso, cuando se quita el fijo, entonces N sigue en 10.000 y el bruto pasa a 12.400.
  - Dado un borrador, cuando se guarda o se edita, entonces no hay movimientos de inventario ni precios nuevos.
  - Dado un borrador, cuando se confirma, entonces se crean los movimientos `purchase` y los `ShoppingItemPrice` con source `ticket`, store_id y purchase_line_id, y la compra pasa a confirmada y ya no se puede editar.
  - Dada una compra confirmada, cuando se anula, entonces `InventoryLedger::compensate` revierte el stock, los precios que provienen de ella dejan de contar como último precio, y la compra pasa a voided.
  - Dada una factura confirmada, cuando cambia la tarifa de un impuesto en el catálogo, entonces los valores de la factura no cambian.
  - Dados el producto X, la tienda A con último precio 5.000 y la tienda B con 5.400, cuando se pide el último precio por tienda, entonces se devuelve el de cada una; si no hay histórico, null.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
- Plantilla: detalle de compra existente (ticket).
- Flujo y cantidad de pasos: no aplica. Este CHG cubre solo el dominio; la UI está en CHG-205, salvo una etiqueta de estado y el botón Anular en el detalle existente.
- Qué contiene cada pantalla y qué es lo más importante: en el detalle de compra, un chip de estado y la acción "Anular compra" con confirmación.
- Estados: "Borrador", "Confirmada" y "Anulada" (una compra anulada se muestra atenuada).
- Información necesaria y momento de presentación: el diálogo de anulación avisa que se revierte el inventario.
- Accesibilidad de uso: confirmación con foco en Cancelar.

```text
Compra · Éxito · 01/12/2026      [Confirmada]
...ticket existente...
                                 [Anular compra]
```

### 3.2 Visual (ui-designer)
- Distribución: la del detalle existente.
- Componentes existentes a reutilizar: chips de estado y diálogo de confirmación `x-ui.*`.
- Jerarquía, color, tipografía y espaciado: tokens M3; anulada con color neutro.
- Responsive y contraste: sin cambios.

### 3.3 Escritura (ux-writer)
- Textos finales: "Borrador", "Confirmada", "Anulada", "Anular compra", "Se revertirá el inventario que sumó esta compra. ¿Anularla?", "Compra anulada".
- Reglas de docs/UX-WRITING.md aplicadas: verbos de acción concretos.
- Criterios de aceptación de los textos: se entiende la consecuencia de anular.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - Migración:
    - `purchases`: status (default confirmed para las existentes; las nuevas inician en draft), confirmed_at, voided_at, subtotal, tax_total y total decimal(14,2), con backfill subtotal = total = total_paid;
    - `purchase_lines`: unit_price_net, unit_price_gross, line_net, line_tax y line_total, con backfill desde unit_price;
    - tabla `purchase_line_taxes` (purchase_line_id, tax_id nullable, name, code, type, rate, amount, currency, unit_value, line_value).
  - `app/Services/Meal/PurchaseTaxCalculator.php`, puro y sin base de datos: `fromNet()` y `fromGross()` devuelven un DTO con el desglose.
  - `app/Services/Meal/PurchaseRecorder.php`: `saveDraft()`, `confirm()` y `void()`. `save()` actual se reusa para la confirmación y el modo quick confirma directo.
  - `app/Models/Purchase.php` y `PurchaseLine.php` (relación taxes, scopes por estado).
  - `ShoppingItem::lastPurchasePrice($storeId, $variantId = null)`.
  - El detalle `MealPurchaseShow` muestra el estado, el botón Anular y el desglose de impuestos.
- Enfoque y patrones a seguir:
  - el servidor siempre recalcula con la calculadora; los valores que envía el cliente se ignoran salvo el campo editado (net o gross) y la lista de impuestos;
  - todo dentro de una transacción, conservando la idempotencia de `operation_key`;
  - las consultas de inventario y de precios ignoran los borradores.
- Riesgos y mitigación:
  - la anulación puede dejar el stock negativo si ya se consumió: se aplica la misma validación de `InventoryLedger` y se informa el error;
  - las vistas de compras, el Kardex y la comparación de precios deben filtrar `status = confirmed`.
- Qué NO tocar: el modal actual (se reemplaza en CHG-205) y los tipos de movimiento existentes.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Sin impuestos; 1 y 2 porcentuales; 1 y 2 fijos; mixto | Unit | PHP | tests/Unit/PurchaseTaxCalculatorTest.php |
| Ejemplo 12.900 directo e inverso; quitar fijo → 12.400 | Unit | PHP | PurchaseTaxCalculatorTest |
| Cambio de cantidad; residuos de redondeo (inverso 9.999, 2 decimales) | Unit | PHP | PurchaseTaxCalculatorTest |
| Borrador sin movimientos ni precios; confirmación con movimientos y precios | Feature | PHP | tests/Feature/Meal/PurchaseLifecycleTest.php |
| Confirmada no editable; anular revierte inventario | Feature | PHP | PurchaseLifecycleTest |
| Último precio por proveedor; sin histórico → null; borradores ignorados | Feature | PHP | tests/Feature/Meal/SupplierPriceHistoryTest.php |
| Cambio en el catálogo no altera la factura confirmada | Feature | PHP | PurchaseLifecycleTest |
| Migración: existentes confirmadas, total intacto | Feature | PHP | PurchaseHistoryTest (ajuste) |
- Comando para verificar: `php artisan test --filter="PurchaseTaxCalculator|PurchaseLifecycle|SupplierPriceHistory|PurchaseHistory|InventoryLedger|ComparablePrices"`
- Regresión a vigilar: Kardex, ComparablePrices, Inventario, XP de consistencia y panel de pared.

## 6. Documentación (tech-writer)
- Docs a actualizar: docs/ARCHITECTURE.md (ciclo de vida de la compra y snapshot de impuestos) y la referencia de Compras.

## 7. Tareas
- [x] T1 · Cálculo de impuestos exacto en ambos sentidos — Resp: developer — Modelo: razonamiento — Archivos: PurchaseTaxCalculator.php — Hecho cuando: pasan los casos unitarios.
- [x] T2 · Borrador, confirmación y anulación con inventario — Resp: developer — Modelo: razonamiento — Archivos: migración, PurchaseRecorder.php, modelos — Hecho cuando: criterios de ciclo de vida.
- [x] T3 · Último precio por proveedor desde las confirmadas — Resp: developer — Modelo: estandar — Archivos: ShoppingItem.php, ShoppingItemPrice.php — Hecho cuando: criterio de último precio.
- [x] T4 · Estado y Anular en el detalle — Resp: developer — Modelo: estandar — Archivos: MealPurchaseShow — Hecho cuando: se ve el chip y se puede anular.
- [ ] T5 · Verificar — Resp: qa-tester — Hecho cuando: pasa §5.
- [ ] T6 · Documentar — Resp: tech-writer — Hecho cuando: §6.

## 8. Bitácora de implementación (developer)
- 2026-12-01 — `PurchaseTaxCalculator` (directo/inverso, residuo en el neto), estados y totales, `purchase_line_taxes`, `PurchaseRecorder::saveDraft/confirm/void/deleteDraft`, `ShoppingItem::lastPurchasePrice`. Las pruebas que editaban compras confirmadas (correcciones) se reescribieron: ahora se edita el borrador o se anula. Pruebas: `PurchaseTaxCalculatorTest` (12), `PurchaseInvoiceTest`, `PurchaseHistoryTest`.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-01 — Creado en to-do/ (Borrador, nivel L)
- 2026-12-01 — Decisión del usuario: las compras existentes se migran como confirmadas sin impuestos; líneas por producto con variante opcional.
- 2026-12-01 — Aprobado por el usuario (Compuerta 2)
- 2026-12-01 — Movido a in-progress/ (En desarrollo)
- 2026-12-01 — Implementación terminada → En verificación
