# CHG-207 · Precio comparable y presentación en la factura de compra
**Estado:** Borrador
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-02 · **Aprobado:** — · **Cerrado:** —
**Relacionado:** depende de CHG-206

## 0. En palabras simples
- Qué vas a ver distinto: cada producto de la factura muestra su precio por litro, por 100 g o por unidad, y la opción más barata en otro proveedor.
- Cómo comprobarlo tú: registra leche de 900 ml en D1 a $ 3.600 y de 1.000 ml en Éxito a $ 3.900. MiSo muestra $ 4.000 y $ 3.900 por litro.

## 1. Resumen
La pantalla de comparar ya usa precio por medida. Este cambio lo lleva a la factura, evita sugerir el precio de otro tamaño y pide el contenido antes de confirmar.

## 2. Producto (product-manager)
- Problema / usuario: el precio del paquete no dice qué proveedor es más barato si los tamaños son distintos.
- Incluye: precio comparable por fila, mejor precio en otro proveedor, sugerencia por tamaño exacto, crear o completar presentación desde la fila y validación al confirmar.
- No incluye: escribir el precio por gramo, cambiar impuestos, compras ya confirmadas ni la compra rápida (`mark-purchased-tool`).
- Criterios de aceptación (Dado/Cuando/Entonces):
  - Dados los precios de §0, cuando abro la fila de Éxito, entonces veo "$ 3.900 por litro · D1: $ 4.000".
  - Dado un precio con impuestos, cuando se compara, entonces se usa el precio final.
  - Dado un proveedor sin compras de ese tamaño, cuando elijo el producto, entonces el precio queda vacío y el de otro tamaño solo sale como referencia.
  - Dado un producto en g o ml sin contenido, cuando confirmo, entonces no se confirma y la fila dice qué falta. El borrador sí se guarda.
  - Dado que agrego una presentación desde la fila, entonces queda elegida y se calcula el inventario.
  - Dada una presentación sin contenido, cuando lo completo, entonces el borrador usa el contenido nuevo.
  - Dada una compra a granel, cuando uso una presentación de 1.000 g y cantidad 1,35, entonces suma 1.350 g.
  - Dado un producto por unidad, cuando no elijo presentación, entonces se puede confirmar y cuenta como 1 unidad.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
Plantilla: documento tipo ticket del detalle de compra, en modo editable (pantalla dedicada).
- Flujo: elegir producto → si falta contenido, "Agregar presentación" → escribir precio → ver comparación.
- Estados: con comparación, sin otros proveedores, sin contenido, precio vacío.
- Accesibilidad: el error se asocia a Producto; al guardar el diálogo, el foco va a Cantidad.

```text
PC
Producto                     Cantidad      Sin imp.  Impuestos  Con imp.   Total
[Leche · Bolsa · 1.000 ml ▾] [ 2 | bolsa]  [3.900]   [Sin…  ▾]  [3.900]    $ 7.800
$ 3.900 por litro · D1: $ 4.000
[Aceite                   ▾] [ 1 | paq. ]  [     ]   [Sin…  ▾]  [     ]    —
! Falta el contenido. [Agregar presentación]

Móvil (línea cerrada)
┌ Leche · Bolsa · 1.000 ml     $ 7.800 ┐
│ 2 bolsa × $ 3.900                    │
│ $ 3.900 por litro · D1: $ 4.000    ▾ │
└──────────────────────────────────────┘

Diálogo (hoja completa en móvil)
┌ Agregar presentación de Aceite ┐
│ Empaque [Botella ▾]            │
│ Contenido [900] ml             │
│        [Cancelar] [Guardar]    │
└────────────────────────────────┘
```

### 3.2 Visual (ui-designer)
- Distribución: la comparación va en la ayuda bajo Producto, sin otra columna.
- Componentes: x-ui.form-dialog, x-ui.field, x-ui.select, x-ui.action.
- Color: texto secundario; verde de éxito solo si este proveedor es el más barato, siempre con texto.
- Responsive: igual que CHG-206.

### 3.3 Escritura (ux-writer)
- Textos finales: "{precio} por litro", "{precio} por 100 g", "{precio} por unidad", "{proveedor}: {precio}", "El más barato", "Falta el contenido.", "Agregar presentación", "Completar contenido", "Otro tamaño: {precio} por {medida}".
- Error al confirmar: "Indica el contenido de {producto} antes de confirmar."
- Reglas: español, segunda persona, frases cortas.
- Criterios: se entiende qué falta y cómo resolverlo.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - `app/Models/ShoppingItem.php`
  - `app/Services/Meal/PurchaseRecorder.php`
  - `app/Livewire/Meal/PurchaseInvoice.php`
  - `resources/views/livewire/meal/purchase-invoice.blade.php`
  - `resources/css/m3/modules/_meals.css`
  - `public/css/app.css`
  - `tests/Feature/Meal/PurchaseInvoiceTest.php`
  - `tests/Browser/purchases.interaction.spec.js`
  - `docs/purchases.md`
- Enfoque y patrones a seguir:
  - Reutilizar `ShoppingItemVariant::pricePerBase`, `ShoppingItem::offers` y `UnitConverter::comparisonLabel`. Cargar precios una vez por pantalla, no por fila.
  - La comparación usa el último precio de cada presentación y proveedor, y excluye el proveedor actual.
  - `lastPurchasePrice` deja de usar otra presentación como reemplazo; devuelve null.
  - `confirm()` valida el contenido de líneas en g o ml. `saveDraft` refresca el contenido copiado aunque la línea no cambie de presentación.
  - Presentación creada con el usuario actual y contenido mayor que cero.
- Riesgos y mitigación: borradores viejos o de la IA sin contenido no se confirman hasta completarlo; la fila ofrece el botón.
- Qué NO tocar: PurchaseTaxCalculator, migraciones, herramientas MCP y compras confirmadas.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| 900 ml contra 1.000 ml, impuestos, sin otros proveedores y datos de otro usuario | Feature | PHP | tests/Feature/Meal/PurchaseInvoiceTest.php |
| Otro tamaño no llena el precio | Feature | PHP | PurchaseInvoiceTest |
| Borrador sí, confirmar no; completar contenido y confirmar; granel 1,35 | Feature | PHP | PurchaseInvoiceTest |
| Agregar presentación en PC y móvil | Browser | Playwright | tests/Browser/purchases.interaction.spec.js |
- Comando para verificar: `php artisan test --filter=PurchaseInvoiceTest`
- Regresión a vigilar: comparar precios, compra rápida, compras por MCP.

## 6. Documentación (tech-writer)
- Docs a actualizar: docs/purchases.md

## 7. Tareas
- [ ] T1 · Sugerir solo el precio del mismo tamaño — Resp: developer — Archivos: app/Models/ShoppingItem.php, app/Livewire/Meal/PurchaseInvoice.php, tests/Feature/Meal/PurchaseInvoiceTest.php — Hecho cuando: otro tamaño solo sale como referencia
- [ ] T2 · Ver el precio comparable y el de otro proveedor en cada fila — Resp: developer — Archivos: app/Livewire/Meal/PurchaseInvoice.php, resources/views/livewire/meal/purchase-invoice.blade.php, resources/css/m3/modules/_meals.css — Hecho cuando: se cumple el ejemplo de leche
- [ ] T3 · Agregar o completar la presentación desde la fila — Resp: developer — Archivos: app/Livewire/Meal/PurchaseInvoice.php, app/Services/Meal/PurchaseRecorder.php, resources/views/livewire/meal/purchase-invoice.blade.php — Hecho cuando: queda elegida y el borrador usa su contenido
- [ ] T4 · Pedir el contenido antes de confirmar — Resp: developer — Archivos: app/Services/Meal/PurchaseRecorder.php, tests/Feature/Meal/PurchaseInvoiceTest.php, tests/Browser/purchases.interaction.spec.js — Hecho cuando: pasan los casos de confirmación
- [ ] T5 · Verificar criterios de aceptación — Resp: qa-tester — Hecho cuando: todos pasan
- [ ] T6 · Explicar la comparación y la presentación obligatoria — Resp: tech-writer — Archivos: docs/purchases.md — Hecho cuando: docs al día

## 8. Bitácora de implementación (developer)

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-02 — Creado en to-do/ (Borrador, nivel M)
- 2026-12-02 — Decisión del usuario: comparar por unidad mínima y preparar este cambio.
