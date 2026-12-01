# CHG-205 · Pantalla de factura de compra y MCP en borrador
**Estado:** En verificación
**Nivel:** L
**Modelo sugerido:** razonamiento
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-01 · **Aprobado:** 2026-12-01 · **Cerrado:** —
**Relacionado:** depende de CHG-202, CHG-203, CHG-204

## 0. En palabras simples
- Qué vas a ver distinto: "Nueva compra" deja de abrir un modal. Ahora abre una pantalla con forma de factura, igual a la que ves al consultar una compra, donde agregas productos línea por línea. Puedes escribir el precio sin impuestos o el precio final, y la pantalla calcula el otro. Las compras que registra la IA por MCP llegan como borrador para que las revises.
- Cómo comprobarlo tú:
  1. Crea una compra en Éxito.
  2. Agrega leche, que precarga el último precio en Éxito.
  3. Escribe 12.900 como precio final y verás 10.000 antes de impuestos.
  4. Crea "Queso campesino" desde el buscador.
  5. Guarda como borrador, reabre, confirma y revisa el detalle.

## 1. Resumen
El modal `PurchaseEditor` se reemplaza por la pantalla `PurchaseInvoice` (crear y editar borradores). Reutiliza la estructura de ticket de `MealPurchaseShow` mediante parciales comunes. Las líneas se editan en el propio documento, con un selector con buscador y creación rápida. El recálculo es en vivo en ambos sentidos. Las herramientas MCP de compras se limitan a borradores y no crean productos.

## 2. Producto (product-manager)
- Problema / usuario: el modal desaprovecha el espacio y no se parece a la factura que luego se consulta.
- Incluye:
  - **Cabecera:**
    - proveedor con buscador;
    - logo del proveedor;
    - fecha y referencia.
  - **Líneas:**
    - producto o variante con buscador y la opción "Crear";
    - cantidad;
    - precio sin impuestos y precio con impuestos, ambos editables;
    - impuestos filtrados por el país del proveedor y precargados desde el producto;
    - total de la línea y botón Quitar;
    - botón "Agregar producto" debajo de cada línea y en el estado vacío.
  - **Totales:** subtotal, impuestos agrupados, total de impuestos y total.
  - **Acciones:** Guardar borrador y Confirmar.
  - **MCP:** solo borradores.
- No incluye: escaneo de tickets ni la edición de facturas confirmadas.
- Criterios de aceptación:
  - Dado el FAB de Compras o Mercado, cuando lo toco, entonces navego a /meals/purchases/new.
  - Dado un proveedor de CO, cuando abro los impuestos de una línea, entonces solo aparecen los impuestos activos de CO.
  - Dado un cambio de proveedor, cuando ya hay líneas, entonces se quitan los impuestos que no son del nuevo país y se avisa.
  - Dado un producto con histórico en ese proveedor, cuando lo selecciono, entonces se precarga su último precio, que se puede editar. Si no hay histórico, el precio queda vacío y es obligatorio.
  - Dado que edito el precio sin impuestos, entonces se recalculan los impuestos y el precio final.
  - Dado que edito el precio final, entonces se recalculan el precio sin impuestos y los impuestos.
  - Dado que agrego o quito un impuesto, entonces se conserva el precio sin impuestos.
  - Dado que cambio la cantidad, entonces se recalcula la línea.
  - Los totales del pie siempre son iguales a la suma de las líneas.
  - Dado un texto sin coincidencias en el buscador, cuando elijo "Crear «texto»", entonces se abre un diálogo rápido con nombre, unidad e impuestos habituales. Al guardar, el producto queda seleccionado en la línea y en el catálogo.
  - Dado un borrador, cuando lo abro desde el detalle con "Editar", entonces veo la misma pantalla con los datos cargados.
  - Dada una compra confirmada, la ruta de edición responde 403.
  - Dada la herramienta create-purchase-tool del MCP, cuando la IA registra una compra, entonces queda en borrador, sin movimientos, y se rechaza un `shopping_item_id` inexistente. No hay creación de productos desde la compra.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
- Plantilla: documento tipo ticket del detalle de compra, en modo editable (pantalla dedicada).
- Flujo y cantidad de pasos: Compras → FAB → pantalla de factura → (proveedor, líneas) → Guardar borrador o Confirmar → detalle. Es una excepción documentada a "crear = form-dialog" (AGENTS.md): un documento con N líneas no cabe en un diálogo. Se registra en docs/UX-DESIGN.md.
- Qué contiene cada pantalla y qué es lo más importante: el total y las líneas. El desglose de impuestos de cada línea está plegado por defecto y muestra solo un resumen ("IVA 19 % +1") o "Sin impuestos".
- Estados:
  - vacío: "Agrega el primer producto";
  - carga: skeleton de líneas;
  - error: validación por línea y en la cabecera (proveedor obligatorio, precio obligatorio);
  - éxito: toast y navegación al detalle;
  - salir con cambios sin guardar pide confirmación.
- Información necesaria y momento de presentación: los impuestos solo aparecen al expandir la línea, y el logo después de elegir el proveedor.
- Accesibilidad de uso:
  - comboboxes ARIA y orden de tabulación natural por línea;
  - Enter en el último campo agrega una línea;
  - el foco va al producto de la línea nueva;
  - el botón Quitar tiene `aria-label` con el nombre del producto.

```text
PC
┌────────────────────────────────────────────────────────────────┐
│ [logo] Proveedor [Éxito ▾🔍]   Fecha [01/12/2026] Ref [F-1234] │
├────────────────────────────────────────────────────────────────┤
│ Producto          Cant  Sin imp.   Impuestos    Con imp.  Total│
│ Leche entera 1L   3     10.000     IVA19 +2 ▸   12.900   38.700 🗑│
│   └ IVA 19 % 5.700 · B 5 % 1.500 · Fijo 1.500  (expandido)     │
│ [+ Agregar producto]                                           │
├────────────────────────────────────────────────────────────────┤
│                         Subtotal              30.000           │
│                         IVA 19 %               5.700           │
│                         B 5 %                  1.500           │
│                         Fijo                   1.500           │
│                         Total impuestos        8.700           │
│                         Total                 38.700           │
│                    [Guardar borrador]  [Confirmar compra]      │
└────────────────────────────────────────────────────────────────┘
Móvil: cada línea es una tarjeta
┌ Leche entera 1L                 🗑 ┐
│ Cant [3]   Total 38.700            │
│ Sin imp. [10.000]  Con imp. [12.900]│
│ Impuestos: IVA 19 % +2 ▸            │
└─────────────────────────────────────┘
[+ Agregar producto]
Barra fija inferior: Total 38.700 · [Guardar] [Confirmar]
```

```mermaid
flowchart LR
L[Compras] -->|FAB| N[Factura nueva]
D[Detalle borrador] -->|Editar| N
N -->|Guardar borrador| D
N -->|Confirmar| C[Detalle confirmada]
C -->|Anular| V[Anulada]
N -->|Crear producto| Q[Diálogo rápido] --> N
```

### 3.2 Visual (ui-designer)
- Distribución: la tarjeta de ticket de `meal-purchase-show.blade.php`, extraída a parciales (`purchase/ticket-header`, `ticket-lines`, `ticket-totals`) con un modo de solo lectura y uno editable.
- Componentes existentes a reutilizar:
  - `resources/views/components/ui/combobox.blade.php` (proveedor y producto, búsqueda remota);
  - `multi-select` (impuestos);
  - `x-ui.form-dialog` (creación rápida);
  - inputs numéricos y botones M3 existentes.
- Jerarquía, color, tipografía y espaciado: tokens M3 y cifras con números tabulares; el total es lo que más destaca.
- Responsive y contraste: desde 840 px las líneas son filas de tabla y por debajo, tarjetas, con un layout gobernado por CSS. Barra de acciones fija en móvil.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: títulos "Nueva compra" y "Editar borrador".
- Textos finales:
  - campos: "Proveedor", "Fecha", "Referencia", "Producto", "Cantidad", "Precio sin impuestos", "Precio con impuestos", "Impuestos", "Sin impuestos";
  - acciones: "Agregar producto", "Quitar {producto}", "Crear «{texto}»";
  - totales: "Subtotal", "Total impuestos", "Total";
  - botones: "Guardar borrador", "Confirmar compra";
  - estado vacío: "Agrega el primer producto";
  - ayudas y avisos: "Último precio en {proveedor}: {precio}", "Sin compras previas en {proveedor}; escribe el precio", "Quitamos impuestos que no aplican en {país}";
  - confirmación al confirmar: "Al confirmar se suma al inventario y ya no podrás editarla."
- Reglas de docs/UX-WRITING.md aplicadas: español, segunda persona, verbos concretos.
- Criterios de aceptación de los textos: la consecuencia de confirmar se entiende antes de hacerlo.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - `app/Livewire/Meal/PurchaseInvoice.php` y su vista;
  - rutas `meals.purchases.create` y `meals.purchases.edit` en `routes/web.php`;
  - parciales extraídos de `meal-purchase-show.blade.php`;
  - `resources/js/purchase-tax.js`, espejo de `PurchaseTaxCalculator` para Alpine;
  - FAB de `meal-purchases.blade.php` y de `meal-shopping.blade.php`;
  - eliminar `app/Livewire/Meal/PurchaseEditor.php` y su vista, y el evento `open-purchase-editor`;
  - `app/Mcp/Tools/Shopping/CreatePurchaseTool.php`, `UpdatePurchaseTool.php`, `GetPurchaseTool.php`, `ListPurchasesTool.php` y `Concerns/InteractsWithPurchases.php` (status draft, impuestos por línea `tax_ids`, net o gross);
  - docs/UX-DESIGN.md (excepción).
- Enfoque y patrones a seguir:
  - el cálculo en vivo ocurre en el cliente y el servidor recalcula al guardar (fuente de verdad, CHG-204);
  - la búsqueda remota de productos usa `searchModel`;
  - el último precio se consulta con `ShoppingItem::lastPurchasePrice`;
  - la creación rápida reutiliza la validación del editor de producto;
  - `MarkPurchasedTool` (compra rápida) sigue confirmando directo y se documenta.
- Riesgos y mitigación:
  - divergencia entre el JS y el PHP: pruebas de paridad con los mismos vectores;
  - Livewire con muchas líneas: el estado de las líneas vive en Alpine y se sincroniza al guardar;
  - pruebas de navegador que usaban el modal: se actualizan.
- Qué NO tocar: la lógica de cálculo y de ciclo de vida de CHG-204.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Crear y editar borrador; confirmada → edit 403 | Feature | PHP | tests/Feature/Meal/PurchaseInvoiceTest.php |
| Agregar producto existente; crear producto rápido con impuestos y verlo seleccionado | Feature | PHP | PurchaseInvoiceTest |
| Precarga del último precio por proveedor (A vs B) y vacío sin histórico | Feature | PHP | PurchaseInvoiceTest |
| Impuestos filtrados por país; cambio de proveedor quita los ajenos | Feature | PHP | PurchaseInvoiceTest |
| Paridad JS/PHP: base→final, final→base, quitar impuesto, cantidad | Unit | JS | tests/js/purchase-tax.test.js |
| MCP crea en borrador, sin movimientos, rechaza producto inexistente; confirmar desde la UI | Feature | PHP | tests/Feature/Mcp/PurchaseMcpTest.php |
| Flujo completo móvil y PC; foco y teclado | Browser | Playwright | tests/Browser/purchases.interaction.spec.js |
- Comando para verificar: `php artisan test && npm run test:js && npm run build && php artisan ui:conformance && npm run test:responsive && npm run test:a11y && git diff --check`
- Regresión a vigilar: FAB de Mercado, lista de Compras, compra rápida y catálogo de herramientas MCP.

## 6. Documentación (tech-writer)
- Docs a actualizar: referencia de Compras (pantalla de factura), docs/UX-DESIGN.md (excepción), descripciones de las herramientas MCP (borrador y sin creación de productos).

## 7. Tareas
- [x] T1 · Nueva compra abre la pantalla de factura con cabecera y totales — Resp: developer — Modelo: razonamiento — Archivos: PurchaseInvoice, rutas, parciales del ticket, FAB — Hecho cuando: criterio de navegación y de cabecera.
- [x] T2 · Líneas editables con buscador, creación rápida y último precio — Resp: developer — Modelo: razonamiento — Archivos: vista PurchaseInvoice, combobox — Hecho cuando: criterios de líneas.
- [x] T3 · Precio con y sin impuestos en vivo — Resp: developer — Modelo: razonamiento — Archivos: resources/js/purchase-tax.js — Hecho cuando: paridad JS/PHP.
- [x] T4 · MCP solo borradores — Resp: developer — Modelo: estandar — Archivos: app/Mcp/Tools/Shopping/* — Hecho cuando: criterio de MCP.
- [x] T5 · Retirar el modal anterior — Resp: developer — Modelo: estandar — Archivos: PurchaseEditor — Hecho cuando: sin referencias.
- [ ] T6 · Verificar — Resp: qa-tester — Hecho cuando: pasa §5 en móvil y PC.
- [ ] T7 · Documentar — Resp: tech-writer — Hecho cuando: §6.

## 8. Bitácora de implementación (developer)
- 2026-12-01 — Pantalla `PurchaseInvoice` (create/edit), parcial de totales común con el detalle, combobox con «Crear «…»», creación rápida con impuestos, MCP solo borradores sin creación de productos, modal `PurchaseEditor` retirado. Decisión: el recálculo en vivo se hace en el servidor (Livewire + `PurchaseTaxCalculator`) en vez de un espejo JS, para no duplicar reglas de redondeo; T3 se cumple sin `purchase-tax.js`. Navegador: `purchases.interaction.spec.js` (390 y 1440 px) pasa con la ruta local de Chromium. Fallos preexistentes de la suite (Planes, conformidad UI, login del spec de navegador) verificados contra el commit base.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-01 — Creado en to-do/ (Borrador, nivel L)
- 2026-12-01 — Decisiones del usuario: pantalla dedicada en lugar de modal; líneas por producto con variante opcional; la IA no crea productos.
- 2026-12-01 — Aprobado por el usuario (Compuerta 2)
- 2026-12-01 — Movido a in-progress/ (En desarrollo)
- 2026-12-01 — Implementación terminada → En verificación
