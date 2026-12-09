# CHG-212 · Alinear el detalle de compra al documento de MiSo
**Estado:** En verificación
**Nivel:** XS
**Modelo sugerido:** rapido
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-211, CHG-213

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: regreso arriba, acciones fuera del comprobante y montos legibles sin desplazamiento lateral en móvil.
- Cómo comprobarlo tú: abre una compra confirmada y comprueba que Anular abre la confirmación y Volver conserva los filtros del historial.

## 7. Tareas
<!-- Primero lo que cambia para el usuario; el detalle técnico después. Formato:
- [x] T1 · qué cambia (en simple) — Resp: developer — Modelo: perfil — Archivos: … — Hecho cuando: … -->
- [x] T1 · Alinear el detalle de compra al documento de MiSo — Resp: developer — Hecho cuando: confirmado en escritorio y en móvil por pruebas de navegador
## 8. Bitácora de implementación (developer)

- Vite compiló. 38 pruebas PHP; Chromium a 390 y 1440 px (regreso filtrado, confirmación y cancelación del aviso, estado anulado, montos de una línea y sin scroll lateral). Todo sobre datos de prueba.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Cambio rápido (XS) aprobado por solicitud directa del usuario → in-progress/
- 2026-12-08 — Implementación terminada → En verificación
