# CHG-209 · Conteos y ajustes en movimientos de inventario
**Estado:** En verificación
**Nivel:** S
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
- Qué vas a ver distinto: el botón Crear movimiento abre un conteo o ajuste, con documento y Kardex al guardar.
- Cómo comprobarlo tú: cuenta cero, suma y resta; una compra sigue entrando solo al confirmar.

## 1. Resumen
Exponer en MiSo web las operaciones de inventario que ya soporta el ledger. Tomar de Siigo la distinción entre total contado y cambio de cantidad sin crear almacenes contables nuevos. Ubicación sigue siendo un dato del ingrediente.

## 3. UX/UI
Plantilla: documento de ancho completo siguiendo Nueva compra. El FAB navega a una pantalla independiente en lugar de abrir un diálogo: la captura tiene múltiples líneas y una acción de confirmación documental. En escritorio las líneas forman una grilla con columnas alineadas; en móvil se muestran como fichas con etiquetas, sin duplicar controles.
```text
[ Movimientos de inventario ]   [+ Registrar movimiento]
[ Registrar conteo | Registrar ajuste ]
[ Ingrediente | Existencias contadas / Cantidad ]
[ Agregar línea ] [ Motivo ]
[ Cancelar ] [ Registrar conteo / ajuste ]
```
Usar FAB, diálogo y controles MiSo. Una compra conserva su flujo propio.

## 4. Diseño técnico
- Archivos a crear / modificar: app/Livewire/Meal/MealInventoryDocuments.php, resources/views/livewire/meal/meal-inventory-documents.blade.php, tests/Feature/Meal/InventoryDocumentsTest.php, tests/Browser/purchases.interaction.spec.js, docs/integrations/meal-inventory.md.
- Sin migraciones ni cambios en el saldo por producto; reusar InventoryLedger con lote atómico y clave idempotente.

## 5. Pruebas
- Comando para verificar: php artisan test --filter=InventoryDocumentsTest
- Validar también escritorio y móvil con Playwright y base aislada; probar compra y conformance.

## 7. Tareas
- [x] T1 · Registrar y consultar conteos y ajustes — Resp: developer — Modelo: estandar — Archivos: componente, vista, pruebas y guía — Hecho cuando: pasa ledger, ruta web y flujo local en ambos anchos.

## 8. Bitácora de implementación (developer)

- Conteo y ajuste desde el FAB y diálogo compartido; lote atómico en el ledger, ubicación habitual visible en el selector, vista del documento al confirmar. Sin migraciones ni cambios de compra.
- Laravel: 23 pruebas y 183 aserciones (conteo cero, vacío, lote de dos productos, ajuste entrada/salida, propietario, duplicados y no negativo; compra borrador y confirmar dos veces). Playwright en SQLite: 2 recorridos positivos en 390 y 1440 px, sin errores de página. Ejecutar con: npx playwright test --config tests/Browser/purchases.config.js --grep 'web inventory count and adjustment'.
- git diff --check limpio. ui:conformance global reportó desviaciones previas en vistas ajenas; no señaló la vista de inventario modificada. Sin despliegue o cambios de existencias reales.

## 9. Preguntas abiertas, decisiones e historial
- La ubicación no tiene saldo propio; una futura división del saldo requiere una decisión de producto y de datos.
- 2026-12-08 — Aprobado por el usuario (Compuerta 2)
- 2026-12-08 — Movido a in-progress/ (En desarrollo)
- 2026-12-08 — Implementación terminada → En verificación
