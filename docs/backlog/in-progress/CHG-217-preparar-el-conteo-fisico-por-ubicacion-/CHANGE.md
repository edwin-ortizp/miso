# CHG-217 · Preparar el conteo físico por ubicación o categoría
**Estado:** En verificación
**Nivel:** XS
**Modelo sugerido:** rapido
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-209, CHG-218

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: En Conteo físico se cargan en un paso los ingredientes de una ubicación habitual, categoría o ambas.
- Cómo comprobarlo tú: Carga una categoría, registra cero para un producto, y deja otro en blanco. Comprueba que solo el primero aparezca en el documento.

## 7. Tareas
- [x] T1 · Preparar el conteo físico por ubicación o categoría — Resp: developer — Hecho cuando: Incluye subgrupos activos, evita duplicados, conserva lo ya anotado y no trunca grupos; no crea inventario separado por sitio.
## 8. Bitácora de implementación (developer)

- PHP: 14 pruebas / 148 aserciones. Chromium: 390 y 1440 px; carga grupos, preserva filas manuales, registra cero y omite blancos. Build Vite correcto. Verificación en datos ficticios, sin tocar stock real.

- Segunda verificación: acciones manual y por grupo al pie y fuera de la cabecera; selector canónico separado, ubicación en línea y unidad dentro del campo. Pruebas de navegador 390/1440 validan orden y accesibilidad de los botones, unidad alineada, grupos repetidos y cruzados, cero preservado y líneas en blanco omitidas. PHP 14 pruebas/152 aserciones.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Cambio rápido (XS) aprobado por solicitud directa del usuario → in-progress/
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Alinear la acción Agregar por grupo al pie de la grilla y reforzar las pruebas de composición
- 2026-12-08 — Implementación terminada → En verificación
