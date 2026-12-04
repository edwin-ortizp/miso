# CHG-191 · Filas de Relaciones con el patrón de Tareas
**Estado:** Cerrado
**Nivel:** S
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-30 · **Aprobado:** 2026-11-30 · **Cerrado:** 2026-12-02
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: en Relaciones cada persona es una fila separada por líneas (sin recuadro), el nombre tiene más espacio, las etiquetas van en su propia fila y las acciones están en un menú ⋮ (celular) o en un botón dividido «Registrar contacto ▾» (escritorio), igual que en Tareas.
- Cómo comprobarlo tú: abre Relaciones en el celular y en el computador y usa el menú de una persona.

## 1. Resumen
<!-- Qué y por qué, 2-3 líneas. Agrega solo la sección del rol afectado (## 3. UX/UI, ## 4. Diseño técnico o ## 5. Pruebas) si hace falta. Si hay UI, §3 lleva un boceto ASCII de la zona que cambia. -->

Las filas de Personas usaban tarjetas con borde y 4 botones de icono que le quitaban espacio al nombre. Se alinean con el listado de Tareas reutilizando `x-ui.row-actions` y el grid de filas `md-list-item`, sin componentes nuevos.

## 3. UX/UI
### 3.1 Pantalla
- Plantilla: Gestión (lista con filtros y columna lateral); solo cambian las filas del listado de Personas.
```
[👤] Adriana Poloche · Mami          [⋮]      ← celular (escritorio: [Registrar contacto|▾])
     ✉ adriana@…
[Familia muy cercana] [🎂 8 de agosto de 1976]
──────────────────────────────────────────
```
Acción principal: Registrar contacto (markContact). Menú: Editar, Archivar/Desarchivar, —, Eliminar (con confirmación).

## 7. Tareas
- [x] T1 · Filas sin borde, separadores, etiquetas en fila propia y acciones con row-actions — Resp: developer — Modelo: estandar — Archivos: resources/views/livewire/relationship/relationship-index.blade.php, resources/css/m3/modules/_relationships.css, tests/Feature/RelationshipModuleTest.php — Hecho cuando: celular muestra ⋮ con todas las acciones, escritorio el botón dividido, sin desbordes y axe sin violaciones.

## 8. Bitácora de implementación (developer)
- 2026-11-30 — Filas `md-list-item relationship-row` con grid summary/actions/tags (igual que `.task-row`), `x-ui.row-actions` con «Registrar contacto» como principal y Editar, Archivar/Desarchivar, Eliminar (con la misma confirmación) en el menú. Sin bordes por persona: separador inferior. Chips en fila propia reutilizando `task-card__footer` y `task-row__chip-icon`. En el detalle, «Marcar contacto» pasa a «Registrar contacto».
- Verificado con la página renderizada (PHP 8.4 WASM) y Playwright: 390 oscuro, 360 claro, 1280 y 1680 claro/oscuro. Celular: un ⋮ con las 4 acciones; escritorio ancho: botón dividido (con la tarjeta estrecha por la columna lateral, a 1280, colapsa a ⋮ como en Tareas). Sin scroll horizontal, nombres en una línea, axe 0 violaciones en la lista.
- Prueba nueva en `RelationshipModuleTest` (no ejecutada aquí: sin PHP 8.4 nativo).

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-30 — Creado en to-do/ (Borrador, nivel S)
- 2026-11-30 — Aprobado por el usuario (Compuerta 2)
- 2026-11-30 — Movido a in-progress/ (En desarrollo)
- 2026-11-30 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
