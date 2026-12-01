# CHG-203 · Proveedor con país y logo e impuestos por producto
**Estado:** En verificación
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-01 · **Aprobado:** 2026-12-01 · **Cerrado:** —
**Relacionado:** depende de CHG-202; habilita CHG-204, CHG-205

## 0. En palabras simples
- Qué vas a ver distinto: cada tienda o proveedor tiene país y logo. Cada producto permite marcar los impuestos que normalmente le aplican.
- Cómo comprobarlo tú: edita una tienda, ponle país Colombia y un logo. Luego edita un producto y márcale IVA 19 % e impuesto a la bolsa.

## 1. Resumen
Se extiende `Store` (el proveedor de la factura) con `country_code` y `logo_path`, y se agrega la relación de muchos a muchos entre producto e impuestos del catálogo global. Los impuestos del producto son solo valores por defecto para precargar en la factura.

## 2. Producto (product-manager)
- Problema / usuario: el país del proveedor decide qué impuestos se ofrecen, y el producto sugiere cuáles aplicar.
- Incluye:
  - país de la tienda (por defecto CO) y logo opcional (imagen ≤ 1 MB);
  - selector múltiple de impuestos en el editor de producto, que admite ninguno, uno o varios, porcentuales y fijos combinados;
  - `manage-store-tool` acepta `country_code`.
- No incluye: impuestos por variante.
- Criterios de aceptación:
  - Dada una tienda sin país, cuando se migra, entonces queda en CO.
  - Dado un producto, cuando marco IVA 19 % y Bolsa, entonces se guardan ambos y al reabrir aparecen marcados.
  - Dado un impuesto inactivo, entonces no se ofrece en el selector, aunque sigue asociado si ya lo estaba.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
- Plantilla: diálogos canónicos existentes de tienda y producto (sin pantalla nueva).
- Flujo y cantidad de pasos: editor de tienda existente con dos campos más; editor de producto existente con un campo "Impuestos habituales".
- Qué contiene cada pantalla y qué es lo más importante: el campo de impuestos es opcional y va al final, para que un producto sin impuestos siga siendo simple.
- Estados: logo inválido (error en el campo); sin impuestos en el país ("No hay impuestos activos para este país").
- Información necesaria y momento de presentación: los impuestos se agrupan por país y muestran tarifa o valor.
- Accesibilidad de uso: multi-select operable con teclado.

```text
Producto: [Leche entera        ]
Unidad:   [ml ▾]
Impuestos habituales (opcional)
[IVA 19 % ×] [Bolsa $66 ×] [+]
Tienda: [Éxito] País: [Colombia ▾] Logo: [Subir imagen]
```

### 3.2 Visual (ui-designer)
- Distribución: campos dentro de los diálogos existentes.
- Componentes existentes a reutilizar: `resources/views/components/ui/multi-select.blade.php`, `x-ui.select`, el input de archivo existente.
- Jerarquía, color, tipografía y espaciado: tokens M3.
- Responsive y contraste: sin cambios de layout.

### 3.3 Escritura (ux-writer)
- Textos finales: "País", "Logo", "Impuestos habituales", "Se precargan en tus facturas; puedes cambiarlos en cada compra.", "No hay impuestos activos para este país".
- Reglas de docs/UX-WRITING.md aplicadas: frases cortas y en segunda persona.
- Criterios de aceptación de los textos: queda claro que los impuestos del producto son una sugerencia.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - migración que agrega a `stores` `country_code` (FK a countries, default CO) y `logo_path`;
  - tabla `shopping_item_tax` (shopping_item_id, tax_id), única por par;
  - `app/Models/Store.php` (relaciones country y logoUrl) y `app/Models/ShoppingItem.php` (`taxes()`);
  - el editor de tienda y el editor de producto en `app/Livewire/Meal/*`;
  - `app/Mcp/Tools/Shopping/ManageStoreTool` (o el equivalente).
- Enfoque y patrones a seguir: logo en el disco `public` bajo `stores/{user}`, validación `image|max:1024`; `Store::mergeInto()` conserva el logo y el país del destino.
- Riesgos y mitigación: el pivote apunta a un catálogo global, pero el producto sigue aislado por usuario; validar que `tax_id` exista y esté activo.
- Qué NO tocar: compras.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| País por defecto CO y edición de país y logo | Feature | PHP | tests/Feature/Meal/StoreCountryLogoTest.php |
| Producto con 0, 1 o varios impuestos mixtos | Feature | PHP | tests/Feature/Meal/ProductTaxesTest.php |
| Impuesto inactivo no ofrecido | Feature | PHP | ProductTaxesTest |
| MCP manage-store con country_code | Feature | PHP | tests/Feature/Mcp/PurchaseMcpTest.php |
- Comando para verificar: `php artisan test --filter="StoreCountryLogo|ProductTaxes|PurchaseMcp"`
- Regresión a vigilar: fusión de tiendas e ingredientes.

## 6. Documentación (tech-writer)
- Docs a actualizar: referencia de Compras/Tiendas y descripción de la herramienta MCP.

## 7. Tareas
- [x] T1 · Tiendas con país y logo — Resp: developer — Modelo: estandar — Archivos: migración, Store.php, editor de tienda, herramienta MCP — Hecho cuando: criterio 1.
- [x] T2 · Impuestos habituales por producto — Resp: developer — Modelo: estandar — Archivos: pivote, ShoppingItem.php, editor de producto — Hecho cuando: criterios 2 y 3.
- [ ] T3 · Verificar — Resp: qa-tester — Hecho cuando: pasa §5.
- [ ] T4 · Documentar — Resp: tech-writer — Hecho cuando: §6.

## 8. Bitácora de implementación (developer)
- 2026-12-01 — `stores.country_code` (CO) y `logo_path`; pivote `shopping_item_tax`; editor de tienda con país y logo; «Impuestos habituales» en el producto; `manage-store-tool` acción `set_country`. Pruebas: `StoreCountryAndProductTaxesTest` (4).

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-01 — Creado en to-do/ (Borrador, nivel M)
- 2026-12-01 — Decisión del usuario: se extiende Store en lugar de crear un modelo Supplier.
- 2026-12-01 — Aprobado por el usuario (Compuerta 2)
- 2026-12-01 — Movido a in-progress/ (En desarrollo)
- 2026-12-01 — Implementación terminada → En verificación
