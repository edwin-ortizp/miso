# CHG-210 · Anclar la barra de estado al borde inferior
**Estado:** En verificación
**Nivel:** XS
**Modelo sugerido:** rapido
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: Anclar la barra de estado al borde inferior
- Cómo comprobarlo tú: revisarlo en la pantalla afectada

## 7. Tareas
<!-- Primero lo que cambia para el usuario; el detalle técnico después. Formato:
- [x] T1 · qué cambia (en simple) — Resp: developer — Modelo: perfil — Archivos: … — Hecho cuando: … -->
- [x] T1 · Anclar la barra de estado al borde inferior — Resp: developer — Hecho cuando: el usuario lo confirma
## 8. Bitácora de implementación (developer)

- Antes: Playwright reprodujo un hueco de 94,05 px con una compra corta a 1791×883.
- Después: anclaje por viewport, alineado con la navegación ancha/rail. El panel de impuestos queda por encima y su acción de cierre queda disponible. También pasa al desplazar un documento largo y se oculta en móvil.
- Compilación Vite y prueba status-bar.interaction.spec.js verdes, con base aislada. Sin despliegue.


## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Cambio rápido (XS) aprobado por solicitud directa del usuario → in-progress/
- 2026-12-08 — Implementación terminada → En verificación
