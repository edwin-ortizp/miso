# CHG-202 · Catálogo global de impuestos y backoffice
**Estado:** En verificación
**Nivel:** L
**Modelo sugerido:** razonamiento
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-01 · **Aprobado:** 2026-12-01 · **Cerrado:** —
**Relacionado:** CHG-203, CHG-204, CHG-205

## 0. En palabras simples
- Qué vas a ver distinto: una sección Administración › Impuestos, visible solo para el administrador. Ahí se crean y editan los impuestos de la app (IVA, impoconsumo, bolsas…) por país.
- Cómo comprobarlo tú: entra como administrador, crea "IVA 19 %" para Colombia y "Impuesto a la bolsa $66" fijo, desactiva uno y verifica que otro usuario recibe 403 en esa ruta.

## 1. Resumen
Hoy no existen impuestos ni backoffice. Se crea un catálogo global, que no pertenece a ningún usuario, de impuestos clasificados por país, con dos tipos: porcentual o fijo por unidad. Lo administra solo el usuario con id 1 a través del gate `admin`. Es la base de CHG-203, CHG-204 y CHG-205.

## 2. Producto (product-manager)
- Problema / usuario: para registrar compras con impuestos hace falta un catálogo confiable y común a todos los usuarios.
- Incluye:
  - campos nombre, código, descripción, país, tipo (porcentual|fijo), tarifa (%) o valor, moneda (solo fijos) y activo/inactivo;
  - listar, filtrar por país, crear, editar y activar/desactivar;
  - gate `admin` (`user.id === 1`).
- Catálogo inicial de Colombia (viene cargado; el developer verifica los valores vigentes en la DIAN antes de implementar y anota la fuente en §8):
  | Código | Nombre | Tipo | Valor | Activo |
  |---|---|---|---|---|
  | IVA19 | IVA general | Porcentual | 19 % | Sí |
  | IVA5 | IVA reducido | Porcentual | 5 % | Sí |
  | IVA0 | IVA exento / excluido | Porcentual | 0 % | Sí |
  | INC8 | Impuesto nacional al consumo | Porcentual | 8 % | Sí |
  | INCBOL | Impuesto a la bolsa plástica | Fijo por unidad | valor vigente del año, en COP | Sí |
  | UPA | Impuesto a ultraprocesados comestibles | Porcentual | tarifa vigente (20 % desde 2025) | Sí |
  | IBUA | Impuesto a bebidas ultraprocesadas azucaradas | Fijo por unidad | valor según contenido; se registra manualmente por línea | Sí |
  Nota: el IBUA se cobra por cada 100 ml según el azúcar. En el modelo de fijo por unidad se carga con un valor de referencia, y en la línea se ajusta el valor real. Si se necesita cálculo por volumen, va en otro CHG.
- No incluye: eliminar impuestos con uso (solo desactivar), impuestos compuestos ni impuestos sobre impuestos.
- Criterios de aceptación:
  - Dado el usuario id 1, cuando entra a /admin/taxes, entonces ve el catálogo y puede crear un impuesto.
  - Dado otro usuario, cuando entra a /admin/taxes, entonces recibe 403 y no ve la entrada en el menú.
  - Dado un impuesto porcentual, cuando se guarda sin tarifa o con una tarifa fuera de 0–100, entonces se muestra un error en el campo.
  - Dado un impuesto fijo, cuando se guarda, entonces exige valor > 0 y moneda.
  - Dado un despliegue nuevo o existente, cuando corren las migraciones, entonces el catálogo de Colombia queda cargado sin duplicados, y al ejecutarlas de nuevo no se pisan las ediciones del administrador.
  - Dado un impuesto inactivo, entonces no aparece en los selectores de producto ni de factura, pero sí en las facturas históricas.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
- Plantilla: shell de configuración con lista y FAB + diálogo canónico.
- Flujo y cantidad de pasos: menú Administración → Impuestos → FAB Nuevo impuesto → `form-dialog` → Guardar (3 pasos). Editar se abre desde la fila.
- Qué contiene cada pantalla y qué es lo más importante: lista agrupada por país; cada fila muestra código, nombre, tarifa o valor y estado. Filtro por país arriba.
- Estados: vacío ("Aún no hay impuestos para este país"), error de validación por campo, éxito con toast.
- Información necesaria y momento de presentación: el campo tarifa o valor cambia según el tipo; moneda solo aparece si el tipo es fijo.
- Accesibilidad de uso: el foco vuelve al disparador al cerrar el diálogo; los errores se asocian con `aria-describedby`.

```text
Administración › Impuestos          [País: Colombia ▾]
┌──────────────────────────────────────────────┐
│ IVA19   IVA general          19 %     Activo │
│ IVA5    IVA reducido          5 %     Activo │
│ INCBOL  Impuesto a la bolsa  $66 COP  Activo │
└──────────────────────────────────────────────┘
                                   [+ Nuevo impuesto]
Diálogo: Nombre | Código | Descripción | País | Tipo (Porcentual/Fijo)
         Tarifa % ó Valor + Moneda | [x] Activo     [Cancelar] [Guardar]
```

```mermaid
flowchart LR
M[Menú Administración] --> L[Lista de impuestos]
L -->|FAB| D[Diálogo]
L -->|Fila| D
D -->|Guardar| L
```

### 3.2 Visual (ui-designer)
- Distribución: shell estándar de configuración y lista M3.
- Componentes existentes a reutilizar: `x-ui.fab`, `x-ui.form-dialog`, `x-ui.select`, inputs `x-ui.*`, chips de estado.
- Jerarquía, color, tipografía y espaciado: tokens M3 existentes, sin colores nuevos.
- Responsive y contraste: en móvil la fila pasa a dos líneas (código y nombre / valor y estado).

### 3.3 Escritura (ux-writer)
- Textos finales: "Impuestos", "Nuevo impuesto", "Porcentual", "Valor fijo por unidad", "Tarifa (%)", "Valor por unidad", "Moneda", "Activo", "Aún no hay impuestos para este país", "Impuesto guardado".
- Reglas de docs/UX-WRITING.md aplicadas: español, tono directo, sin jerga técnica.
- Criterios de aceptación de los textos: el tipo se entiende sin ayuda adicional.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - migración `create_taxes_table`: uuid, name, code, description, country_code (FK a `countries.code`), type enum(percent, fixed), rate decimal(9,4) nullable, amount decimal(14,2) nullable, currency char(3) nullable, active bool, timestamps; índice único (country_code, code);
  - `app/Models/Tax.php` con los scopes `active()` y `forCountry()`, sin `BelongsToUser`;
  - gate `admin` en `app/Providers/AppServiceProvider.php`;
  - rutas `/admin/taxes` con middleware `can:admin` en `routes/web.php`;
  - `app/Livewire/Admin/TaxCatalog.php` y su vista;
  - entrada de menú condicionada a `@can('admin')`;
  - factory y **migración de datos idempotente** (upsert por country_code+code, que corre en todos los entornos y no solo en el seed de desarrollo) con el catálogo inicial de Colombia (ver §2, "Catálogo inicial de Colombia").
- Enfoque y patrones a seguir: los del CRUD de catálogos en Settings; validación en el servidor.
- Riesgos y mitigación: hardcodear id 1 es frágil, por eso queda aislado en un solo gate para poder cambiarlo luego.
- Qué NO tocar: compras y productos (otros CHG).

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Admin id 1 accede; otro usuario recibe 403 | Feature | PHP | tests/Feature/Admin/TaxCatalogTest.php |
| Validación porcentual/fijo | Feature | PHP | TaxCatalogTest |
| Scopes active/forCountry | Unit | PHP | tests/Unit/TaxTest.php |
| Catálogo CO cargado, idempotente y sin pisar ediciones | Feature | PHP | tests/Feature/Admin/ColombiaTaxSeedTest.php |
| Diálogo, foco y responsive | Browser | Playwright | tests/Browser/admin-taxes.spec.js |
- Comando para verificar: `php artisan test --filter=Tax && npm run build && php artisan ui:conformance`
- Regresión a vigilar: gates de log-viewer.

## 6. Documentación (tech-writer)
- Docs a actualizar: docs/ARCHITECTURE.md (catálogos globales y gate admin), docs/PRODUCT.md (impuestos).

## 7. Tareas
- [x] T1 · El administrador gestiona impuestos por país — Resp: developer — Modelo: razonamiento — Archivos: migración, app/Models/Tax.php, AppServiceProvider, routes/web.php, app/Livewire/Admin/TaxCatalog.php — Hecho cuando: se cumplen los criterios de §2.
- [ ] T2 · Verificar catálogo y acceso — Resp: qa-tester — Hecho cuando: pasan las pruebas de §5.
- [ ] T3 · Documentar catálogo y gate admin — Resp: tech-writer — Hecho cuando: §6 actualizado.

## 8. Bitácora de implementación (developer)
- 2026-12-01 — Catálogo `taxes`, gate `admin` (id 1), `/admin/taxes` (Livewire `Admin\TaxCatalog`), carga idempotente de Colombia (`ColombiaTaxCatalog`). Fuentes de valores 2026: Circular DIAN 000005/2025 (bolsa $73) y Resolución DIAN 0247/2025 (IBUA $40/$68 por 100 ml). Pruebas: `tests/Feature/Admin/TaxCatalogTest.php` (5).

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-01 — Creado en to-do/ (Borrador, nivel L)
- 2026-12-01 — Decisión del usuario: administra el usuario con id 1.
- 2026-12-01 — Decisión del usuario: el CHG trae precargados los impuestos de Colombia.
- 2026-12-01 — Aprobado por el usuario (Compuerta 2)
- 2026-12-01 — Movido a in-progress/ (En desarrollo)
- 2026-12-01 — Implementación terminada → En verificación
