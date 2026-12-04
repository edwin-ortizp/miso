# CHG-194 · Tarjetas de seguimiento por persona
**Estado:** Cerrado
**Nivel:** S
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-30 · **Aprobado:** 2026-11-30 · **Cerrado:** 2026-12-02
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: en Tendencias, cada tipo de interacción es una tarjeta con «hace X días», cada cuánto suele pasar y cuántas veces en el último mes; + registra en un toque y tocar la tarjeta abre el detalle. Nueva gráfica «Días entre veces».
- Cómo comprobarlo tú: abre Tendencias de tu pareja y toca + en una tarjeta.

## 1. Resumen
Inspirado en las tarjetas de rastreadores de Track & Graph: lo más útil en una relación es «¿hace cuánto?» y si los intervalos se alargan. Se reemplazan los chips de registro rápido por tarjetas con esas estadísticas y se agrega una gráfica de intervalos.

## 3. UX/UI
### 3.1 Pantalla
- Plantilla: Ficha de persona (pestaña Tendencias).
```
┌────────────────────┐ ┌────────────────────┐
│ 👥 Nos vimos     + │ │ ♥ Intimidad      + │
│ hace 3 días        │ │ hace 9 días        │
│ cada 4 días · 6/mes│ │ cada 7 días · 4/mes│
└────────────────────┘ └────────────────────┘
```
Tono de advertencia si el intervalo actual supera 1,5 veces el habitual.

## 7. Tareas
- [x] T1 · Tarjetas por tipo con «hace cuánto», promedio entre veces y últimos 30 días; gráfica de días entre veces — Resp: developer — Modelo: estandar — Archivos: RelationshipTrends, RecordsInteractions, relationship-trends.blade.php, _relationships.css, RelationshipTrendsTest — Hecho cuando: valores correctos con fechas fijas y axe sin violaciones.

## 8. Bitácora de implementación (developer)
- 2026-11-30 — `RelationshipTrends` agrega `cards` (hace cuánto, promedio entre veces en el periodo, últimos 30 días, `stretched` si el intervalo actual supera 1,5× el habitual) y `gapSeries` (Nos vimos + Intimidad en Pareja; Nos vimos + Llamada en otras; suavizado de 4 semanas desde 6 meses). Tarjetas con botón principal (abre el diálogo con el tipo) y + (registro inmediato con Deshacer). Verificado con un año de datos: valores correctos, axe 0 violaciones en 390/360/1440. PHPUnit no ejecutado aquí.

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-30 — Creado en to-do/ (Borrador, nivel S)
- 2026-11-30 — Aprobado por el usuario (Compuerta 2)
- 2026-11-30 — Movido a in-progress/ (En desarrollo)
- 2026-11-30 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
