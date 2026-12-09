# CHG-216 · Retirar la compra individual de la lista y proteger la compatibilidad
**Estado:** En verificación
**Nivel:** XS
**Modelo sugerido:** rapido
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-204, CHG-211, CHG-218

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: La lista deja de comprar por producto. Se puede quitar un ítem sin modificar existencias y registrar una compra desde su documento.
- Cómo comprobarlo tú: Quita un producto de la lista y revisa que no cambien stock, compras ni precios.

## 7. Tareas
- [x] T1 · Retirar la compra individual de la lista y proteger la compatibilidad — Resp: developer — Hecho cuando: Web principal/panel sin confirmación directa. MCP compatible únicamente con conversiones válidas y orientado al borrador de compra.
## 8. Bitácora de implementación (developer)

- Verificación local: 22 pruebas PHP / 140 aserciones en los flujos afectados. Chromium a 390 y 1440 px en la lista principal: no hay compra individual, quitar persiste al recargar y el botón de registro abre Nueva compra. Base de prueba aislada; sin cambiar compras reales ni publicar.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Cambio rápido (XS) aprobado por solicitud directa del usuario → in-progress/
- 2026-12-08 — Implementación terminada → En verificación
