# CHG-193 · Interacciones con sentimiento, intimidad y tendencias
**Estado:** Cerrado
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-30 · **Aprobado:** 2026-11-30 · **Cerrado:** 2026-12-02
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: el ánimo que registras en una interacción queda dentro de ella (una sola fila en el Historial, editable). Con tu pareja aparece el tipo privado «Intimidad». Cada persona tiene una pestaña «Tendencias» con gráficas de interacciones y de cómo te sientes.
- Cómo comprobarlo tú: registra varias interacciones con ánimo y abre Tendencias en la ficha.

## 1. Resumen
El usuario quiere registrar las interacciones con cada persona y los sentimientos que traen, para graficarlos. El ánimo pasa a pertenecer a la interacción (enlace real), se agrega la intimidad como interacción privada solo para Pareja y una pestaña de tendencias por persona. La pestaña Mood se mantiene.

## 2. Producto (product-manager)
- Problema / usuario: el ánimo se siente desconectado de las interacciones y no hay forma de ver la evolución.
- Incluye: ánimo ligado a la interacción (crear, editar, borrar juntos); tipo «Intimidad» solo para categoría Pareja, sensible; pestaña Tendencias (interacciones por semana y tipo, ánimo promedio por semana, ánimo por tipo, cifras), rango 4/12/26 semanas.
- No incluye: vista global en Estadísticas; quitar la pestaña Mood.
- Criterios de aceptación:
  - Dado una interacción con ánimo, cuando miro el Historial, entonces veo una sola fila con el emoji; si la borro, el ánimo también se borra.
  - Dado una persona que no es Pareja, cuando abro el diálogo, entonces no aparece «Intimidad» y el servidor la rechaza.
  - Dado una intimidad registrada, entonces no aparece en el Panel ni en Acontecimientos por defecto.
  - Dado datos de 12 semanas, cuando abro Tendencias, entonces veo las tres gráficas con los conteos y promedios correctos.

## 3. UX/UI
<!-- Sin pantallas: escribe "No aplica — motivo" en cada parte. Con UI, approve exige un boceto ASCII en un bloque de código. Si hay flujo, agrega un diagrama en un bloque mermaid. -->
### 3.1 Experiencia (ux-designer)
- Plantilla: Ficha de persona (pestañas con shell del módulo).
```
[Inicio][Planes][Historial][Tendencias][Tareas][Mood]
( 4 sem )( 12 sem )( 26 sem )
[Interacciones 18][Se vieron 6][Ánimo 4,2][Último contacto hoy]
▇▇▅▃▇▆  Interacciones por semana (apiladas por tipo)
╱╲_╱‾   Ánimo promedio por semana
━━━━ Nos vimos 4,6 · ━━ Llamada 3,9 · ━ Mensaje 3,5
```
- Flujo y cantidad de pasos: pestaña → elegir rango (1 toque).
- Qué contiene cada pantalla y qué es lo más importante: cifras arriba, luego las gráficas; el ánimo por tipo responde cómo te sientes según lo que hacen juntos.
- Estados: vacío con «Aún no hay interacciones en este periodo» y botón «Registrar interacción»; semanas sin ánimo sin punto.
- Información necesaria y momento de presentación: rango visible siempre; intimidad solo en Pareja.
- Accesibilidad de uso: cada gráfica con aria-label y tabla visualmente oculta con los datos.

### 3.2 Visual (ui-designer)
- Distribución: una columna; tarjetas por gráfica.
- Componentes existentes a reutilizar (ruta): x-module-shell, x-ui.metric-grid, x-ui.chip, x-empty-state, carga perezosa de ApexCharts en resources/js/app.js.
- Jerarquía, color, tipografía y espaciado (tokens): colores de tokens M3 por tipo.
- Responsive y contraste: altura fija, ancho fluido, modo oscuro; axe sin violaciones.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: pestaña, cifras, títulos de gráficas, diálogo.
- Textos finales: «Tendencias», «Interacciones», «Veces que se vieron», «Ánimo promedio», «Intimidad», «Interacciones por semana», «Cómo te sientes por semana», «Cómo te sientes según lo que hacen», «Aún no hay interacciones en este periodo».
- Reglas de docs/UX-WRITING.md aplicadas: lenguaje cercano, sin jerga.
- Criterios de aceptación de los textos: cada gráfica dice qué mide.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar: migración mood_entries.relationship_event_id; MoodEntry, RelationshipEvent; RelationshipInteractions; RecordsInteractions + interaction-dialog; RelationshipHistoryEntries + history-table; nuevo RelationshipTrends (Support y Livewire) + vista + ruta + PersonTabs; resources/js/app.js (renderRelationshipChart).
- Enfoque y patrones a seguir: el ánimo se enlaza por FK; intimidad sensible usando visibleGlobally; tendencias calculadas en PHP por semana ISO y enviadas como JSON al renderizador de gráficas existente.
- Riesgos y mitigación: datos íntimos: sensibles y fuera de superficies globales; backfill solo con coincidencias únicas.
- Qué NO tocar: pestaña Mood, Estadísticas.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Ánimo ligado, una fila, borrado en cascada | Feature | Modelo | tests/Feature/RelationshipInteractionsTest.php |
| Editar interacción | Feature | Livewire | tests/Feature/RelationshipInteractionsTest.php |
| Intimidad solo Pareja y sensible | Feature | Livewire | tests/Feature/RelationshipInteractionsTest.php |
| Conteos y promedios de tendencias | Feature | Support | tests/Feature/RelationshipTrendsTest.php |
- Comando para verificar: `php artisan test --filter=Relationship`
- Regresión a vigilar: pestaña Mood, Panel de pared, MCP de ánimo.

## 6. Documentación (tech-writer)
- Docs a actualizar: docs/PRODUCT.md (regla de Relaciones).

## 7. Tareas
- [x] T1 · El ánimo vive dentro de la interacción (crear, editar, borrar) — Resp: developer — Modelo: estandar — Archivos: migración, MoodEntry, RelationshipEvent, RelationshipInteractions, RecordsInteractions, historial — Hecho cuando: una fila por interacción y se edita desde el Historial.
- [x] T2 · Intimidad privada solo para Pareja — Resp: developer — Modelo: estandar — Archivos: RelationshipInteractions, diálogo — Hecho cuando: solo Pareja la ve y queda sensible.
- [x] T3 · Pestaña Tendencias con gráficas — Resp: developer — Modelo: estandar — Archivos: RelationshipTrends, vista, ruta, PersonTabs, app.js — Hecho cuando: gráficas correctas en móvil y escritorio.
- [x] T4 · Pruebas y docs — Resp: developer — Modelo: estandar — Archivos: tests, PRODUCT.md — Hecho cuando: §5 escrito.

## 8. Bitácora de implementación (developer)
- 2026-11-30 — `mood_entries.relationship_event_id` con backfill de coincidencias únicas; el ánimo se crea, edita y borra con la interacción; el Historial muestra una fila con el emoji y «Editar» abre el diálogo de interacción (tipo, ánimo, nota, fecha). Tipo `intimacy` solo para categoría `pareja`, sensible y cuenta como verse. Pestaña Tendencias (`RelationshipTrends`) con registro en un toque por tipo, rangos 3 meses / 6 meses / 1 año / 2 años (1 año por defecto, a pedido del usuario: «ver al menos un año»), cifras, barras apiladas por semana, línea de ánimo (promedio móvil de 4 semanas desde 6 meses) y ánimo por tipo. Renderizador `renderRelationshipChart` sobre la carga perezosa de ApexCharts; gráficas `inert` + datos en texto oculto.
- Verificado en PHP 8.4 WASM con un año de datos de una pareja: conteos, promedios, intimidad bloqueada para no-pareja, sensible, sin fuga al Panel, ánimo ligado y borrado en cascada, edición. Playwright 390/360/1440 claro y oscuro: sin scroll horizontal, axe 0 violaciones. PHPUnit no ejecutado aquí.

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-30 — Creado en to-do/ (Borrador, nivel M)
- 2026-11-30 — Aprobado por el usuario (Compuerta 2)
- 2026-11-30 — Movido a in-progress/ (En desarrollo)
- 2026-11-30 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
