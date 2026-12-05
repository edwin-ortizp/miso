# Propuesta: vista 360° del ingrediente en MiSo (validada)

> Propuesta validada el 2026-12-05 con las recomendaciones de §9. Mockup: `docs/mockup-system/dist/meals.html`, pantallas `#/ingredient-show`, `#/ingredient-variants`, `#/ingredient-prices`, `#/ingredient-purchases`, `#/ingredient-inventory` y `#/ingredient-usage` (fuentes en `docs/mockup-system/mockups/meals/screens/ingredient-*.html.jinja` y `components/ingredient-detail.html.jinja`). Siguiente paso: especificar los CHG con `node .claude/team.mjs`.

## 0. Contexto

Hoy el ingrediente no tiene un detalle propio. Su información está repartida en cuatro lugares:

- **Catálogo** (`MealIngredients`, `/meals/ingredients`): un diálogo gigante (`ingredient-dialog`) donde se editan, en el mismo formulario, los datos, las variantes, los precios y los alias.
- **Kardex** (`MealInventoryHistory`, `/meals/ingredients/{item}/inventory`): tabla de solo lectura sin totales.
- **Comparar precios** (`MealProductCompare`, `/meals/ingredients/{item}/compare`): ofertas vigentes por precio comparable y el histórico en un `<details>`.
- **Factura de compra** (CHG-204…207): genera los precios pagados y las entradas al inventario.

La vista 360° une todo en una sola ficha a nivel de **producto genérico** (`shopping_items`), agrupando sus variantes (`shopping_item_variants` = marca + empaque + contenido). Además responde preguntas de precio, gasto, consumo y ahorro con datos que hoy ya existen pero no se usan.

---

## 1. Qué tenemos hoy (análisis del repositorio)

### 1.1 Modelo
| Entidad | Tabla / modelo | Notas clave |
|---|---|---|
| Ingrediente general | `shopping_items` / `ShoppingItem` | `base_unit` (g/ml/unit, **puede ser null**), `grams_per_piece`, `stock` (denormalizado y validado contra el ledger), `min_stock`, `to_buy`, `next_purchase`, `category_id`, `storage_location_id`, `consume_by`, nutrición, impuestos habituales (`shopping_item_tax`), alias |
| Variante / presentación | `shopping_item_variants` | `brand_id`, `packaging`, `flavor`, `content` (en la unidad base, **puede ser null** → “no comparable”), `units_per_pack`, `is_preferred`, `barcode`, nutrición |
| Marca | `brands` | `is_store_brand`, `store_id` |
| Tienda / proveedor | `stores` | país, logo |
| Precio | `shopping_item_prices` | variante + tienda + `amount` + `observed_on` + `source` (manual/ticket/web) + `paid` + `verified_at` + `purchase_line_id`; `STALE_AFTER_DAYS = 60` |
| Compra | `purchases` + `purchase_lines` + `purchase_line_taxes` | estado draft/confirmed/voided, `purchased_at`, tienda; línea con variante (nullable), `packages`, `unit_price_net/gross`, `line_total`, `stock_added` (unidad base), snapshot de `variant_label` y `content` |
| Inventario | `meal_inventory_operations` + `meal_inventory_movements` | tipos opening, purchase, purchase_correction, consume, cook, reversal, count, adjustment, merge, reclassification; `delta`, saldos, `origin` {type: purchase/meal/preparation}. **Sin variante y sin costo** |
| Recetas | `recipes` + `recipe_ingredients` | cantidad + unidad libre por ingrediente; `RecipeCalculator` calcula el costo |
| Preparaciones | `meal_preparations` | `cook()` descuenta ingredientes (movimiento `cook`) |
| Comidas | `meal_plan_entries` (+items) | `consume()` en casa descuenta (`consume`, origin meal) y guarda `consumption_operation_id`; “fuera de casa” no descuenta |
| Fusiones | `inventory_product_successors` | la fusión mueve `purchase_lines` y recetas al destino; el Kardex sigue la cadena |

### 1.2 Lógica reutilizable
- **Precios:** `ShoppingItem::offers()` (último precio por variante y tienda), `bestOffer()`, `costPerBaseUnit()`, `lastPurchasePrice()` y `purchaseHistorySummary()` (30/60/90 días); `ShoppingItemVariant::pricePerBase()`, `pricePerPiece()`, `isComparable()` y `label()`; `ShoppingItemPrice::isStale()` e `isVerified()`; `UnitConverter::comparisonSize()`, `comparisonLabel()`, `toBase()` y `format()`.
- **Kardex:** `App\Services\Meal\InventoryHistory` (`product()`, `movements()`, `filters()` y `returnUrl()`), de solo lectura, con alcance por usuario y compartido con el MCP. Es el patrón a seguir para el nuevo servicio de análisis.
- **Edición:** `IngredientMergeService`, `CatalogNames::brand()` y `InventoryLedger::count()/adjust()`.
- **UI:**
  - `x-module-shell :tabs :back` para el detalle con pestañas. El patrón está en `App\Support\Ui\Tabs\VehicleTabs` y `PersonTabs`: una ruta y un componente por pestaña.
  - Componentes de contenido: `x-ui.metric` y `metric-grid`, `management-card` (en un detalle, sin búsqueda y con “Ver todas”), `row-actions`, `md-table--stack`, `state` (DataState), `skeleton`, `form-dialog`, `fab`, `choice-chips`, `popover`/`sheet` y `applied-filters`.
  - Gráficos: ApexCharts con `chartRenderers` en `resources/js/app.js`, tokens del tema y repintado con `miso:theme`. También existe el SVG del servidor `components/health/trend-chart`.
- **MCP:** `CompareProductPricesTool`, `ListInventoryMovementsTool`, `UpdateVariantTool`, `ManagePriceTool` y `MergeIngredientTool`.

### 1.3 Datos que ya tenemos y no aprovechamos
1. **Gasto real** por ingrediente: `purchase_lines.line_total` de las compras confirmadas, con fecha, tienda y variante. Nadie lo agrega por período.
2. **Cantidad comprada** en la unidad base (`stock_added`), por marca, presentación y tienda.
3. **Precio pagado vs. observado:** el campo `paid` existe, pero la comparación lo ignora (`bestOffer` no filtra por `paid`, fuente ni antigüedad).
4. **Consumo real:** los movimientos `consume` y `cook` en la unidad base, enlazados a la comida o preparación de origen.
5. **Merma:** los conteos y ajustes negativos (`count` y `adjustment`) muestran lo que se perdió sin consumirse.
6. **Recetas que usan el ingrediente** (`recipeIngredients`) y su costo (`RecipeCalculator`).
7. **Frecuencias:** días entre compras y días con consumo.

### 1.4 Limitaciones reales (no asumir lo que no se registra)
| Limitación | Efecto en la vista |
|---|---|
| Los movimientos no tienen variante | Kardex y consumo **solo por ingrediente**, nunca por marca |
| Los movimientos no tienen costo | El “costo de lo consumido” es una **estimación** (precio promedio pagado × cantidad) |
| `content` null en la variante | Su precio no se normaliza y su compra no suma stock en g o ml (`stock_added = 0`) |
| `base_unit` null en el ingrediente | No hay comparación por medida ni cantidades agregables |
| Línea de compra sin variante | El gasto no se atribuye a marca ni presentación (“Sin presentación”) |
| Comidas “fuera de casa” | No descuentan ingredientes, así que el consumo real queda subestimado |
| Precios observados (`paid = false`) | No hay registro de promociones ni descuentos; tampoco del precio por kg de la etiqueta |
| Recetas con unidad libre no convertible | `toBase` devuelve null, así que esa cantidad no se suma |
| Compras previas a CHG-204 | Se migraron como confirmadas sin impuestos (el bruto es igual al neto) |

---

## 2. Arquitectura de información: 6 pestañas

Se fusionan las 8 pestañas propuestas para no fragmentar ni duplicar:

| # | Pestaña | Ruta | Absorbe | Pregunta que responde |
|---|---|---|---|---|
| 1 | **Resumen** | `meals.ingredients.show` `/meals/ingredients/{item}` | Información general | ¿Qué es, cuánto tengo, cuánto me cuesta y qué le falta? |
| 2 | **Presentaciones** | `…/{item}/variants` | Variantes | ¿Qué marcas y tamaños existen, cuál prefiero y cuál está incompleto? |
| 3 | **Precios** | `…/{item}/prices` (`meals.compare` redirige aquí) | Comparar precios + **Tiendas** | ¿Dónde y qué presentación es más barata hoy? ¿Cómo evolucionó el precio? |
| 4 | **Compras y gasto** | `…/{item}/purchases` | Compras + gasto + ahorro | ¿Cuánto gasto, dónde compro, cada cuánto y cuánto podría ahorrar? |
| 5 | **Inventario** | `…/{item}/inventory` (la ruta del Kardex actual) | Kardex | ¿Qué entró, qué salió y qué se perdió? |
| 6 | **Uso** | `…/{item}/usage` | Recetas + Consumo | ¿En qué recetas va, cuánto y cada cuánto lo consumo, en qué comidas? |

Por qué así:
- **Tiendas** no tiene datos propios: son los precios agrupados por tienda. Se integra como modo “Por tienda” dentro de Precios.
- **Recetas y Consumo** se juntan porque responden lo mismo (“¿cómo uso este ingrediente?”) y por separado quedarían casi vacías.
- **Compras y gasto** reúne el ahorro porque el ahorro potencial depende de los hábitos de compra.
- En el catálogo de UI se llama **“Presentaciones”**, el término que ya usa el usuario en CHG-207. En el código sigue siendo `variants`.

Navegación (design-system, § Navegación de detalle):
- `x-module-shell :tabs="IngredientTabs::for($item)" :back="IngredientTabs::back($return)"` con ← “Volver a Ingredientes”, que restaura los filtros del catálogo mediante el `return` que ya usa el Kardex (`InventoryHistory::returnUrl`).
- Título de la barra: `Ingredientes · Leche`, sin encabezado dentro del contenido.
- En móvil las pestañas se desplazan de lado y la ← queda fija.
- **Carga bajo demanda:** cada pestaña es su propia ruta y su propio componente, como en Vehículos, así que solo se consulta lo de esa pestaña. Los bloques pesados de Resumen (gráfico de precio y gasto) usan `#[Defer]` con `x-ui.skeleton` de alto final.
- `navigate` queda en `false` en las pestañas con gráfico (precedente de VehicleTabs), o se agrega un renderer al `chartRenderers` que se redescubre tras `wire:navigate`. Se recomienda lo segundo.

### Acciones globales
- **⋮ de la barra:** Editar ingrediente · Agregar a compras / Quitar de compras · Convertir en variante de… · (divisor) · Eliminar.
- **FAB contextual por pestaña** (regla transversal: crear abre un `form-dialog` sin navegar):
  - Resumen: split con “Registrar precio” · Agregar presentación · Contar inventario.
  - Presentaciones: “Agregar presentación”.
  - Precios: “Registrar precio”.
  - Compras y gasto: “Registrar compra”. Navega a la factura, que es la excepción documentada de pantalla dedicada, y precarga la línea con el producto.
  - Inventario: “Contar inventario” (conteo físico o ajuste con `InventoryLedger::count/adjust`).
  - Uso: sin FAB, o “Planear comida”. Queda como decisión pendiente.

---

## 3. Contenido por pestaña

### 3.1 Resumen
Su propósito es la respuesta en 5 segundos más los pendientes. No repite tablas: cada bloque lleva “Ver todas” hacia su pestaña.

```
PC (≥1200)                                              rail 320 px
┌ Datos que faltan (solo si hay) ─────────────────────┐ ┌ Ficha ───────────────┐
│ ! 2 presentaciones sin contenido. [Completar]       │ │ Categoría  Lácteos   │
└─────────────────────────────────────────────────────┘ │ Ubicación  Nevera    │
┌ Stock ──────┐┌ Precio hab. ┐┌ Gasto 30 d ┐┌ Cobertura┐ │ Unidad     ml        │
│ 1,8 L       ││ $3.950 /L   ││ $31.600    ││ ≈ 6 días │ │ Mínimo     2 L       │
│ Por agotarse││ pagado 90 d ││ ▲ 12 % vs… ││ estimada │ │ Impuestos  IVA 0 %   │
└─────────────┘└─────────────┘└────────────┘└──────────┘ │ Alias      leche ent.│
┌ Mejor opción hoy ───────────────────────────────────┐ │ Nutrición  62 kcal…  │
│ 🏆 Alquería · Bolsa 1.000 ml · D1  $3.900 /L         │ │ [Editar ingrediente] │
│ Tu habitual: Colanta 900 ml · Éxito $4.000 /L (+3 %) │ └──────────────────────┘
│ Ahorro estimado si cambias: ~$1.100 / mes  [Ver]    │ ┌ Presentaciones (4) ──┐
└─────────────────────────────────────────────────────┘ │ ★ Colanta 900 ml     │
┌ Evolución del precio pagado (/L) ─ 12 meses ────────┐ │   Alquería 1.000 ml  │
│  línea por tienda o marca, puntos = compras reales  │ │   …        Ver todas │
└─────────────────────────────────────────────────────┘ └──────────────────────┘
┌ Últimas compras (3) ───────── Ver todas ┐┌ Últimos movimientos (5) ─ Ver todos ┐
```

En móvil, una columna en este orden: Datos que faltan → 4 métricas (grid 2×2) → Mejor opción hoy → Ficha (plegada) → Evolución → Presentaciones → Últimas compras → Movimientos. La ficha ya no queda al final como en el rail (UX-002).

Indicadores del Resumen (fórmulas en §5): stock con estado, precio habitual, gasto en 30 días con variación frente a los 30 anteriores, cobertura estimada, mejor opción vigente y última compra.

### 3.2 Presentaciones (gestión de variantes)
- **Lista de tarjetas** (no una tabla, por UX-004 en móvil). Cada una muestra:
  - `label()` completo, con insignias ★ Preferida, Marca propia y “Falta contenido”.
  - Su mejor precio vigente por medida y en qué tienda.
  - Número de compras, última compra y cantidad comprada en 12 meses.
  - Nutrición si difiere de la del producto.
- **Acciones por tarjeta** (`row-actions`):
  - Principal: Editar.
  - Menú: Marcar como preferida · Registrar precio · Ver precios (lleva a Precios filtrado por la presentación) · Eliminar, bloqueado con explicación si tiene compras.
- **Editor:** un `form-dialog` **independiente**, `meal.variant-editor`, con Marca (combobox + crear), Sabor, Empaque, Contenido + unidad (convertida con `toBase`), Unidades por paquete y, plegados en `inline-fields`, código de barras y nutrición. Se reutiliza en tres lugares:
  1. esta pestaña;
  2. “Completar” en Resumen y Precios;
  3. la fila de la factura de CHG-207 (“Agregar presentación”). Así se evita construirlo dos veces.
- **Incompletas:** grupo superior “Por completar” con la acción directa “Completar contenido”. Sus precios siguen visibles en el histórico.
- **Fuera de la ficha:** el diálogo actual del catálogo deja de editar variantes y precios (ver §4). Crear un ingrediente nuevo sigue permitiendo agregar la primera presentación.

### 3.3 Precios (integra Comparar precios + Tiendas)
- **Controles** (`choice-chips`, con su estado en la URL `?view=`):
  - Vista: **Por medida** (por defecto) · Por tienda · Por marca.
  - Filtros: Tienda, Marca, Presentación y “Solo pagados”.
  - Antigüedad: por defecto **vigentes (≤ 60 días)**, con la opción “Incluir antiguos”.
- **Tabla comparativa “Por medida”** (lo que existe hoy, mejorado). Columnas: Presentación · Tienda · Precio · Por {medida} · Δ vs. más barata · Dato.
  - La columna Dato muestra “Pagado 12 nov” o “Observado 3 oct · Web”, más las insignias “+60 días” y “Sin verificar”.
  - Lleva marcado “El más barato” y, además, “Tu habitual” (la presentación y tienda más compradas).
- **“Por tienda”:** una tarjeta por tienda con las presentaciones que vende, su precio por medida y la fecha. Responde “¿en qué tienda me conviene?”. Sustituye la pestaña Tiendas.
- **“Por marca”:** la mejor presentación de cada marca y su mejor tienda. Responde “¿qué marca es más económica?”.
- **Presentaciones del mismo producto:** se comparan solo por precio por medida, así que el tamaño ya queda normalizado. Las que tienen `units_per_pack` muestran además el precio por unidad.
- **Evolución** (gráfico, porque aquí sí aporta): línea del precio por medida en el tiempo, una serie por tienda o por marca según la vista. Los puntos rellenos son pagados y los huecos observados. Debajo hay una tabla accesible equivalente.
- **Histórico completo:** `management-card` paginada (sale del `<details>`). Acciones por precio: Verificar, Editar, Eliminar (con la lógica de `ManagePriceTool`). Los precios de ticket son de solo lectura y enlazan a su compra.
- **Pendientes:** banner “2 presentaciones no se pueden comparar porque les falta el contenido” con [Completar]. Sus precios aparecen en el histórico con “— por medida”.
- **Ingrediente sin `base_unit`:** estado vacío con la acción “Definir unidad base” (abre el editor del ingrediente). Igual se listan los precios sin normalizar.

### 3.4 Compras y gasto
- **Selector de período** (`choice-chips`): 30 días · 3 meses · 12 meses · Todo, con `?period=` en la URL.
- **Métricas:** Gasto del período · Promedio mensual · Cantidad comprada (unidad base) · Compras (n) y “cada ~X días” · Precio más bajo pagado, con fecha y tienda.
- **Gráfico de gasto** por mes (barras) o por semana si el período es de 30 días. Se apila por tienda solo si hay 2 o más tiendas.
- **Distribución** de dónde y qué compro. Barras horizontales simples (no tortas) por tienda, marca y presentación, con el % del gasto y de la cantidad.
- **Historial de compras:** tabla con Fecha · Tienda · Presentación · Cantidad (paquetes y base) · Precio unitario · Por medida · Total. Enlaza a `meals.purchases.show`. Las anuladas no se muestran; los borradores van en un aviso aparte (“1 compra en borrador”).
- **Ahorro** (§5.3), en dos bloques separados con lenguaje explícito:
  - **“Podrías ahorrar (estimado)”.** Tres escenarios: misma presentación en otra tienda · otra presentación · otra marca. Cada uno muestra el monto mensual y la opción concreta.
  - **“Ahorraste (frente a tu precio habitual)”.** Suma de las compras hechas por debajo del precio habitual de ese momento.

### 3.5 Inventario (Kardex integrado)
- **Se conserva todo el Kardex:** filtros Desde/Hasta/Tipo/Canal, tramos por unidad, sucesores y predecesores de fusiones, enlace al documento con `return` y cobertura desde la apertura.
- **Se agrega:**
  1. **Balance del período:** Entradas (compras) · Salidas por consumo (consume + cook) · Ajustes y conteos (+/−) · Merma (ajustes negativos) · Saldo. Los totales van por tramo de unidad; nunca se suman unidades distintas.
  2. **Mini gráfico de saldo** (opcional, con un umbral en `min_stock`). Decisión pendiente.
  3. **Lectura en móvil:** lista de una línea por movimiento (“+1.000 ml · Compra D1 · 12 nov · saldo 2.800”) en vez de la tabla apilada (UX-004).
- **FAB:** Contar inventario. El Kardex deja de ser solo lectura en la UI; la escritura sigue en el ledger.

### 3.6 Uso (Recetas + Consumo)
- **Métricas del período:** Consumido (unidad base) · Días con consumo · Frecuencia (“~3 veces por semana”) · Costo estimado de lo consumido.
- **Comprado vs. consumido vs. perdido** (12 meses): una barra comparativa por mes. Muestra si se compra de más.
- **Recetas que lo usan:** cantidad por receta (convertida a la unidad base cuando se puede), aporte al costo de la receta y número de veces preparada. Enlaza a la receta.
- **Historial de consumo:** fecha · comida o preparación · cantidad. Las comidas enlazan a la entrada del plan; las preparaciones (`cook`) muestran las porciones y en qué comidas se consumieron.
- **Nota visible:** “Las comidas fuera de casa no descuentan ingredientes.”

---

## 4. Edición del ingrediente y acceso desde el catálogo

**Edición.** Se extrae el diálogo de `MealIngredients` a un editor independiente, `meal.ingredient-editor` (patrón de ARCHITECTURE: se abre con `$dispatch('ingredient-editor', {id})` y emite `ingredient-changed`). Los tres puntos de entrada usan el mismo editor: el catálogo, el ⋮ y la ficha del Resumen.
- Secciones: Información básica · Inventario (unidad base, g por pieza, mínimo, ubicación, consumir antes de) · Nutrición · Impuestos habituales · Alias.
- Las **variantes y los precios salen del diálogo** de editar y pasan a sus pestañas con sus propios editores. Al **crear** un ingrediente sí se mantiene una sección “Primera presentación (opcional)”.
- Cambiar `base_unit` con stock pasa por la reclasificación del ledger que ya existe.

**Catálogo** (`meal-ingredients.blade.php`):
- El nombre de la fila es un enlace a la ficha (Resumen), con `return` para restaurar los filtros.
- `row-actions`:
  - Principal: **Ver**.
  - Menú: Editar · Agregar/Quitar de compras · Convertir en variante de… · Eliminar.
  - Se **quitan** “Ver Kardex” y “Comparar precios”.
- Los chips de precio de la fila enlazan a la pestaña Precios.

**Redirecciones** (regla: las rutas viejas redirigen):
- `meals.compare` → `…/prices`, conservando `store` y `brand`.
- `meals.inventory.history` se mantiene como pestaña Inventario con la misma URL.
- En `config/modules.php` se agregan las rutas nuevas al `active` de la pestaña Ingredientes.

**Otros accesos a la ficha:**
- la línea de una compra (`meals.purchases.show`) y la de la factura;
- el ingrediente dentro de una receta;
- los ítems de la lista de compras;
- las líneas de un documento de inventario;
- el `review_url` y los enlaces de las respuestas del MCP.

---

## 5. Indicadores: fuentes y criterios

Base común:
- Compras **confirmadas** y no anuladas, con `purchased_at ≤ hoy`.
- Cantidades en `base_unit`; el precio por medida es `pricePerBase()`, con `comparisonSize` de 100 g, 1 L o 1 unidad.
- Todo va con alcance por usuario e incluye los productos fusionados en este (las líneas ya se mueven al destino; el Kardex sigue `successors`).

### 5.1 Precio
| Indicador | Fuente | Criterio |
|---|---|---|
| Precio habitual | `purchase_lines` (precio bruto ÷ content) | **Mediana** del precio por medida pagado en los últimos 180 días. Con menos de 3 compras: “Pocos datos” |
| Precio más bajo pagado | `purchase_lines` | Mínimo del precio por medida pagado (histórico), con fecha, tienda y presentación |
| Último precio pagado | `lastPurchasePrice` / líneas | La compra confirmada más reciente |
| Mejor opción vigente | `offers()` | Mínimo del precio por medida entre precios **≤ 60 días**, pagados u observados, marcando cuál. Si no hay vigentes: “Sin precios recientes” y se muestra el último conocido con su fecha |
| Δ vs. más barata | `offers()` | `(p / min − 1) × 100` |
| Evolución | `shopping_item_prices` | Serie del precio por medida por fecha (`observed_on`); sin `content` no se grafica |

### 5.2 Gasto, compra y consumo
| Indicador | Fuente | Criterio |
|---|---|---|
| Gasto del período | `line_total` (con impuestos) | Suma en el rango. Variación frente al período anterior de igual duración |
| Promedio semanal, mensual y anual | idem | Gasto de los últimos 12 meses ÷ 52, 12 o 1. Con menos de 90 días de historia: “Estimado con X días” |
| Cantidad comprada | `stock_added` | Suma en la unidad base. Las líneas con `stock_added = 0` por falta de contenido se cuentan aparte (“2 compras sin cantidad”) |
| Frecuencia de compra | `purchases.purchased_at` | Mediana de días entre compras distintas |
| Distribución | líneas | % de gasto y de cantidad por tienda, por marca (de la variante) y por presentación. Sin variante: “Sin presentación” |
| Consumido | movimientos `consume` + `cook`, menos sus `reversal` | Suma de −delta en el período, en la unidad base (excluye los movimientos `portion` de preparaciones) |
| Frecuencia de consumo | idem | Días distintos con consumo ÷ semanas del período |
| Merma | `count` y `adjustment` con delta < 0 | Suma, presentada como “Ajustes negativos (posible pérdida)” |
| Cobertura | stock ÷ consumo diario medio de 90 días | Solo con 14 o más días con consumo. Siempre “estimada” |
| Costo estimado consumido | consumido × precio medio ponderado pagado (90 días) | Etiquetado como estimación |

### 5.3 Ahorro
**Ahorro potencial estimado (mensual).**
- `Q` = cantidad mensual habitual, en la unidad base, de las compras de los últimos 90 días (si no hay compras, se usa el consumo).
- Para cada escenario: `ahorro = Q × (P_habitual − P_alternativa) / comparisonSize`, solo si es mayor que 0.
- Escenarios:
  - **Otra tienda:** la misma variante más comprada, al mejor precio vigente en otra tienda.
  - **Otra presentación:** la misma marca con otro tamaño.
  - **Otra marca:** cualquier variante comparable.
- Solo usa precios vigentes (≤ 60 días). Cada escenario muestra la antigüedad y el tipo (pagado u observado) del precio de la alternativa.
- No se muestra si la alternativa solo tiene precios observados sin verificar de más de 30 días. Umbral a confirmar.

**Ahorro realizado.**
- Para cada compra del período: `(P_habitual_previo − P_pagado) × cantidad / comparisonSize`, solo cuando es positivo.
- `P_habitual_previo` es la mediana de los 180 días **anteriores** a esa compra.
- Nunca se mezcla con el potencial; el texto dice “frente a tu precio habitual”.

---

## 6. Cambios técnicos

**Sin cambios de base de datos en la fase 1.** Todo se calcula con el modelo actual.

**Backend**
- Nuevo `App\Services\Meal\IngredientInsights`, de solo lectura, con alcance por usuario y compartido entre Livewire y MCP, igual que `InventoryHistory`. Métodos:
  - `summary()`
  - `priceComparison(filters)` (reemplaza la lógica de `MealProductCompare::render`)
  - `priceHistory()`
  - `purchases(period)`
  - `spending(period, granularity)`
  - `mix(period)`
  - `consumption(period)`
  - `usage()` (recetas)
  - `savings()`
- Consultas agregadas en SQL con índices: revisar `purchase_lines(shopping_item_id)`, `meal_inventory_movements(shopping_item_id, movement_type, created_at)` y `shopping_item_prices(shopping_item_variant_id, observed_on)`.
- Agregar a `ShoppingItem` un `offers()` con filtros (`$fresh`, `$paidOnly`) sin romper `bestOffer()`. Decisión pendiente: si `bestOffer()`, que usa la lista de compras, debe empezar a ignorar los precios viejos.
- Marcar `paid` de forma explícita donde hoy queda implícito en false: `MealShopping`, `MealIngredients::addPrice` y `RecordsVariantPrices` (el MCP).

**Livewire, rutas y UI**
- `App\Support\Ui\Tabs\IngredientTabs::for($item)` y `::back($return)`.
- Componentes nuevos (uno por pestaña):
  - `IngredientShow` (Resumen)
  - `IngredientVariants`
  - `IngredientPrices` (absorbe `MealProductCompare`)
  - `IngredientPurchases`
  - `MealInventoryHistory` (se reutiliza con las tabs y el balance)
  - `IngredientUsage`
- Editores independientes: `meal.ingredient-editor` (extraído de `MealIngredients`) y `meal.variant-editor` (compartido con CHG-207).
- Rutas en `routes/web.php`, redirección de `meals.compare` y `active` en `config/modules.php`.
- Gráficos: un renderer `[data-ingredient-chart]` en `resources/js/app.js` (ApexCharts con tokens y `miso:theme`). Cada gráfico lleva su tabla equivalente para accesibilidad.
- CSS en `resources/css/m3/modules/_meals.css`.
- Agregar al design-system una regla corta de gráficos (cuándo usar línea o barras, tabla equivalente y colores por token). Hoy esa regla no existe.

**MCP (fase posterior):** `get-ingredient-insights-tool`, que devuelve el resumen, el gasto, el consumo y el ahorro, y amplía `compare-product-prices-tool` con los filtros de vigencia y `paid`.

**Cambios opcionales de modelo (fase 3, solo si se valida):**
- `shopping_item_prices.is_promo` o `promo_note`, para no tomar una oferta puntual como precio habitual.
- Precio de etiqueta por kg o litro observado cuando no se conoce el contenido.
- Costo unitario en `meal_inventory_movements` (Kardex valorizado con costo promedio) para que el costo consumido deje de ser una estimación.
- Registrar los ingredientes aproximados de las comidas fuera de casa.

---

## 7. Fases propuestas (CHG)

1. **CHG-A (L):** detalle con pestañas, Resumen e integración de Precios e Inventario.
   - `IngredientTabs` y las rutas.
   - El Resumen sin el bloque de ahorro.
   - La pestaña Precios: comparación, vistas por tienda y por marca, histórico y evolución.
   - La pestaña Inventario: el Kardex con el balance.
   - El editor de ingrediente extraído, las acciones del catálogo y las redirecciones.
2. **CHG-B (M):** pestaña Presentaciones y `variant-editor` compartido. Hay que coordinarlo con CHG-207 (Borrador), que necesita el mismo diálogo: se propone que CHG-207 dependa de este.
3. **CHG-C (M):** Compras y gasto: métricas, gráfico, distribución, historial y ahorro potencial y realizado.
4. **CHG-D (M):** Uso: recetas, consumo, comprado vs. consumido y merma.
5. **CHG-E (S):** herramientas MCP de análisis.
6. **(Opcional) CHG-F:** cambios de modelo de la fase 3.

Antes de CHG-A hay que hacer el mockup en `docs/mockup-system/mockups/meals/`: una pantalla nueva `ingredient-detail` por pestaña y la macro `ingredient_tabs`, tomando `vehicle_tabs` y `detail_nav` como base. Se revisa en 390, 768 y 1440 px.

---

## 8. Casos borde
- Ingrediente sin variantes, sin precios o sin compras: cada pestaña tiene su estado vacío con la siguiente acción (“Agrega su primera presentación”, “Registra un precio”, “Aún no lo has comprado”).
- `base_unit` null: no hay comparación ni cantidades. Se muestran los precios sin normalizar y la acción “Definir unidad base”.
- Producto por unidad sin `content`: cuenta como 1 unidad, igual que en CHG-207.
- Cambio de unidad (`reclassification`): el Kardex y el consumo se parten en tramos y las sumas no cruzan unidades.
- Ingrediente fusionado (predecesor): la URL vieja redirige al sucesor con un aviso; su Kardex histórico sigue accesible.
- Compras en borrador: se excluyen de las métricas y se avisan. Compras anuladas: se excluyen.
- Un solo precio o una sola tienda: sin “más barata” ni Δ, solo “Único precio registrado”.
- Precios con diferencias absurdas (por ejemplo, un error de contenido): marcar “Revisa el contenido” si el precio por medida se desvía más de 5× de la mediana.
- Comidas fuera de casa y recetas con unidad no convertible: el consumo queda subestimado y se avisa.
- Datos de otro usuario: todo pasa por `BelongsToUser` y por `withoutGlobalScopes()->where('user_id')` en los servicios, igual que `InventoryHistory`.

## 9. Decisiones (validadas el 2026-12-05)
1. Seis pestañas: Tiendas queda dentro de Precios («Por tienda») y Recetas + Consumo en «Uso».
2. Nombre visible: «Presentaciones» (en código, `variants`).
3. Precio habitual: mediana de lo pagado en 180 días; con menos de 3 compras, «Pocos datos».
4. Vigencia: 60 días para comparar; los precios vistos sin verificar sí cuentan como «la mejor opción», marcados como «Visto» y con su fecha.
5. Ahorro realizado frente al precio habitual previo, desde la primera versión y separado del estimado.
6. La lista de compras (`bestOffer`) sigue igual en esta iniciativa; ignorar precios viejos allí queda para un cambio aparte.
7. No se asigna presentación a compras confirmadas: la línea muestra «No suma litros ni entra en la comparación» (alineado con CHG-207).
8. Uso no lleva FAB. Inventario no lleva gráfico de saldo: usa el balance del período.
9. Sin cambios de modelo de la fase 3 por ahora.

## 10. Verificación (cuando se implemente)
- PHP: `php artisan test --filter=IngredientInsightsTest` (fórmulas con casos de 900 ml frente a 1.000 ml, anuladas, borradores, fusiones, `base_unit` null y otro usuario), más los tests de rutas y redirecciones y `MealProductCompare` y Kardex migrados.
- UI: `php artisan ui:conformance`, `npm run build`, `npm run test:a11y`, `npm run test:visual` y Playwright en 390, 768 y 1440 px (navegación entre pestañas, ← restaura los filtros, editores sin navegar).
- Regresión: lista de compras (`estimatedPrice`), factura (CHG-204…207), herramientas MCP de precios y Kardex.
