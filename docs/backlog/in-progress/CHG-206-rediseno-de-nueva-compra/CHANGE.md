# CHG-206 · Rediseño de Nueva compra
**Estado:** En verificación
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-02 · **Aprobado:** 2026-12-02 · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
- Qué vas a ver distinto: Nueva compra se ve como una factura que usa todo el ancho, con una tabla de productos, impuestos en un panel flotante y tarjetas en el celular.
- Cómo comprobarlo tú: abre Nueva compra, elige proveedor, busca dos productos, agrega varios impuestos y guarda el borrador.

## 1. Resumen
Se replantea la composición de la factura editable (CHG-205) sin cambiar el cálculo ni el ciclo de vida de la compra.

## 2. Producto (product-manager)
- Problema / usuario: registrar muchas líneas es incómodo; los campos se cortan y los impuestos desalinean la fila.
- Incluye: cabecera, tabla, impuestos, agregar, duplicar, totales, acciones y móvil.
- No incluye: cambiar valores de impuestos, fotos de productos, estado editable, cálculo, MCP ni base de datos.
- Criterios de aceptación (Dado/Cuando/Entonces):
  - Dado un escritorio, cuando abro la compra, entonces usa todo el ancho del módulo y las columnas están alineadas.
  - Dada una línea, cuando abro sus impuestos, entonces la fila no cambia de alto.
  - Dado el buscador final, cuando elijo un producto, entonces se agrega la línea y el foco pasa a Cantidad.
  - Dada una línea, cuando la duplico, entonces aparece una copia debajo sin compartir su id.
  - Dado un celular, cuando toco una línea, entonces se abre para editar y las demás se cierran.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
Plantilla: documento tipo ticket del detalle de compra, en modo editable (pantalla dedicada).
- Estados: vacío, errores por línea, línea abierta y cerrada, panel de impuestos.
- Accesibilidad: etiquetas en todos los campos, foco visible, Escape cierra paneles y Enter en precio vuelve al buscador.

### 3.2 Visual (ui-designer)
```text
[logo] Comprobante de compra  (Borrador)
Proveedor [Ara ▾]        Fecha [02/12/2026 21:58]      Referencia [FAC-001245]
Impuestos de Colombia
──────────────────────────────────────────────────────────────────────────────
Producto              Cantidad  Sin imp.   Impuestos    Con imp.      Total
Banano                [   2 ]   [ 2950 ]   [IVA 0 % ▾]  [ 2950 ]    $ 5.900  ⧉ 🗑
Huevo AA              [   1 ]   [16800 ]   [IVA19 +1▾]  [20065 ]   $ 20.065  ⧉ 🗑
[🔍 Agregar producto: busca o crea…]
──────────────────────────────────────────────────────────────────────────────
                                                  Subtotal / impuestos / Total
                                          [Guardar borrador] [Confirmar compra]
```
- **Ancho:** ocupa todo el contenido del módulo. El detalle de compra conserva sus 960 px.
- **Tabla:** encabezado fijo arriba al desplazarse. Campos de 44 px (mínimo del Design System), letra de .875rem y borde visible. La etiqueta visible vive en el encabezado; cada campo conserva la suya para lectores de pantalla. Números a la derecha.
- **Ayuda de precio:** "Último precio en…" queda en una línea pequeña bajo el producto.
- **Agregar:** un solo buscador al final. Al elegir un producto se crea la línea y el foco pasa a Cantidad. Enter en Precio con impuestos regresa al buscador. "Crear «texto»" abre el diálogo actual.
- **Impuestos:** un botón con resumen abre un panel flotante (`x-ui.popover`). Dentro hay casillas con todos los impuestos del país, el valor de cada uno y la suma por unidad. La fila no cambia de alto.
- **Duplicar:** copia la línea debajo, sin su `id`. Sirve para otra presentación del mismo producto.

#### Móvil y anchos pequeños
```text
┌ Banano                      $ 5.900 ┐
│ 2 × $ 2.950 · IVA 0 %             ▾ │  ← toca para editar
└─────────────────────────────────────┘
┌ Huevo AA                   $ 20.065 ┐
│ Producto  [Huevo AA              ▾] │
│ Cantidad  [1]   Impuestos [IVA19 +1]│
│ Sin imp.  [16800]  Con imp. [20065] │
│ [Duplicar]                 [Quitar] │
└─────────────────────────────────────┘
[🔍 Agregar producto]
Barra fija: Total · Guardar borrador · Confirmar compra
```
- Se ve el resumen de cada línea y se abre una a la vez.
- Una línea recién agregada o con error se abre sola.
- Los impuestos usan la hoja inferior que ya trae `x-ui.popover`.
- El desglose queda en el contenido; solo el total y las acciones van en la barra fija.
- Es el mismo HTML para ambos tamaños. CSS cambia a tarjetas según el ancho de la factura (container query, unos 960 px).

#### Diferencias con la imagen de referencia
| En la imagen | En el plan | Razón |
|---|---|---|
| Nombre y valor del impuesto editables | Se eligen del catálogo | Hoy el valor viene del catálogo; cambiarlo es otra regla de negocio |
| Estado como lista | Etiqueta "Borrador" | El estado cambia con Confirmar |
| Fotos de productos | Sin fotos | No encontré una imagen en los modelos de producto |
| Precios como texto | Campos editables | Se pidió poder editar ambos |

### 3.3 Escritura (ux-writer)
- Textos finales: "Agregar producto", "Duplicar {producto}", "Quitar {producto}", "Impuestos de {producto}", "Sin impuestos", "Impuestos por unidad", "Listo".
- Reglas: español, segunda persona y verbos concretos.
- Criterios: cada acción de fila nombra su producto para lectores de pantalla.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - `app/Livewire/Meal/PurchaseInvoice.php`
  - `resources/views/livewire/meal/purchase-invoice.blade.php`
  - `resources/css/m3/modules/_meals.css`
  - `public/css/app.css`
  - `tests/Feature/Meal/PurchaseInvoiceTest.php`
  - `tests/Browser/purchases.interaction.spec.js`
  - `docs/purchases.md`
- Enfoque: un solo HTML; container query para tabla o tarjetas; reutilizar `x-ui.*`.
- Riesgos y mitigación: compactar solo dentro de `.purchase-invoice--edit`; panel absoluto sin recorte.
- Qué NO tocar: PurchaseTaxCalculator, PurchaseRecorder, MCP y migraciones.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Agregar, duplicar y crear producto | Feature | PHP | tests/Feature/Meal/PurchaseInvoiceTest.php |
| Flujo completo, alto de fila y responsive | Browser | Playwright | tests/Browser/purchases.interaction.spec.js |
- Comando para verificar: `php artisan test --filter=PurchaseInvoiceTest`
- Regresión a vigilar: detalle de compra y comboboxes de otras pantallas.

## 6. Documentación (tech-writer)
- Docs a actualizar: docs/purchases.md

## 7. Tareas
- [x] T1 · Agregar desde un buscador y duplicar líneas — Resp: developer — Archivos: app/Livewire/Meal/PurchaseInvoice.php, tests/Feature/Meal/PurchaseInvoiceTest.php — Hecho cuando: pasan las pruebas PHP
- [x] T2 · Ver la compra como tabla, con impuestos flotantes y tarjetas móviles — Resp: developer — Archivos: resources/views/livewire/meal/purchase-invoice.blade.php, resources/css/m3/modules/_meals.css, tests/Browser/purchases.interaction.spec.js — Hecho cuando: pasa el navegador y se revisan capturas
- [ ] T3 · Verificar criterios de aceptación — Resp: qa-tester — Hecho cuando: todos pasan
- [ ] T4 · Explicar la nueva interacción — Resp: tech-writer — Archivos: docs/purchases.md — Hecho cuando: docs al día

## 8. Bitácora de implementación (developer)
- 2026-12-02 — T1 y T2 listas. PurchaseInvoiceTest: 12 pasan. Navegador "purchase invoice": pasa a 1440 y 390 px. Capturas con 15 líneas a 1440, 1200, 1024, 768 y 390 px, sin desborde. Sin avisos de ui:conformance en esta vista. No se corrió la suite completa.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-02 — Creado en to-do/ (Borrador, nivel M)
- 2026-12-02 — Plan y bocetos aprobados por el usuario (Compuerta 2).
- 2026-12-02 — Aprobado por el usuario (Compuerta 2)
- 2026-12-02 — Movido a in-progress/ (En desarrollo)
- 2026-12-02 — Ajustes pedidos por el usuario al ver la pantalla: botón «Agregar producto» con fila en blanco (reemplaza el buscador del boceto), unidad junto a la cantidad, separador de miles y barra de foco fija abajo.
- 2026-12-02 — Se usa media query de 1200 px en vez de container query, para no arriesgar la hoja fija de impuestos.
- 2026-12-02 — Se corrigió la ayuda de último precio, que no cambiaba al elegir proveedor. Ahora también llena el precio si estaba vacío.
- LECCIÓN(developer): los paneles flotantes no deben alargar la página — desplazan la barra de estado sticky · destino sugerido: docs/design-system.md
- 2026-12-02 — Implementación terminada → En verificación
