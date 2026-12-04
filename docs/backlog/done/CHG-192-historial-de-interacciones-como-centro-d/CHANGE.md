# CHG-192 · Historial de interacciones como centro de Relaciones
**Estado:** Cerrado
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-30 · **Aprobado:** 2026-11-30 · **Cerrado:** 2026-12-02
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: cada persona tiene un solo botón «Registrar interacción» (mensaje, llamada, nos vimos, plan, momento especial). Todo queda en su Historial y la persona muestra dos fechas: último contacto y última vez que se vieron.
- Cómo comprobarlo tú: registra una llamada a alguien: deja de estar «Por contactar», pero su «última vez que nos vimos» no cambia. Registra un plan con esa persona: cambian las dos.

## 1. Resumen
Hoy ánimo, planes, acontecimientos y «Registrar contacto» se registran desde lugares distintos, y el contacto rápido no deja rastro en el Historial. Se unifica bajo el concepto de interacción: un solo punto de entrada que crea el registro adecuado (acontecimiento, visita a plan, ánimo vinculado), y fechas derivadas del Historial en vez de manuales. Sin tablas nuevas.

## 2. Producto (product-manager)
- Problema / usuario: el usuario siente que lo que vive con una persona (hablar, verse, salir, cómo se sintió) queda disperso y no se conecta.
- Incluye:
  - Acción «Registrar interacción» (principal en el listado y en la ficha) con tipos: Mensaje, Llamada, Nos vimos, Plan (crea visita al plan), Momento especial. Opcional: cómo te sentiste (ánimo vinculado) y nota.
  - Toque rápido desde el listado: registra un contacto de hoy y ofrece «Deshacer» / «Agregar detalle».
  - Llamada/mensaje y verse en persona son dimensiones distintas: «Último contacto» (cualquier interacción) y «Última vez que se vieron» (Nos vimos o Plan), ambas calculadas del Historial.
  - «Por contactar» usa solo el último contacto (sin configuración por persona).
  - El Historial suma las tareas vinculadas completadas.
- No incluye: citar a una persona desde el Diario (queda como cambio futuro, ver §9).
- Criterios de aceptación:
  - Dado una persona, cuando registro una llamada, entonces aparece en su Historial, se actualiza «Último contacto» y no cambia «Última vez que se vieron».
  - Dado una persona, cuando registro un plan con ella, entonces se crea la visita al plan, aparece en el Historial y cambian ambas fechas.
  - Dado un registro rápido, cuando pulso Deshacer, entonces desaparece del Historial y las fechas vuelven a su valor anterior.

## 3. UX/UI
<!-- Sin pantallas: escribe "No aplica — motivo" en cada parte. Con UI, approve exige un boceto ASCII en un bloque de código. Si hay flujo, agrega un diagrama en un bloque mermaid. -->
### 3.1 Experiencia (ux-designer)
- Plantilla: Gestión (listado) y ficha de persona; el registro usa el diálogo canónico de formularios.
```
Registrar interacción · Adriana
( Mensaje )( Llamada )( Nos vimos )( Plan )( Momento )
¿Cómo te sentiste?  😞 😐 🙂 😄   (opcional)
Nota ____________________________
                         [Cancelar] [Guardar]
```
- Flujo y cantidad de pasos: listado → botón principal «Registrar interacción» abre el diálogo (1 paso: tipo + Guardar). En el menú ⋮, «Registro rápido de contacto» guarda un Mensaje de hoy en 1 toque con Deshacer.
- Qué contiene cada pantalla y qué es lo más importante: el tipo es lo único obligatorio (por defecto Mensaje); ánimo y nota opcionales. Para planes se usa el flujo existente de visitas (desde Planes de la persona).
- Estados: éxito con snackbar; error de validación en el campo; Historial vacío conserva su estado actual.
- Información necesaria y momento de presentación: fechas de contacto y de verse en la ficha de la persona.
- Accesibilidad de uso: foco al primer chip al abrir, Escape cierra, chips como radiogroup.

### 3.2 Visual (ui-designer)
- Distribución: diálogo de una columna; chips de tipo arriba, ánimo y nota debajo.
- Componentes existentes a reutilizar (ruta): `x-ui.form-dialog`, `x-ui.choice-chips`, `x-ui.field`, `x-ui.textarea`, `x-ui.row-actions`.
- Jerarquía, color, tipografía y espaciado (tokens): tokens M3 existentes, sin colores nuevos.
- Responsive y contraste: el diálogo usa el comportamiento de hoja inferior en móvil del form-dialog; axe sin violaciones.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: botón principal del listado y de la ficha; diálogo; snackbar tras el registro rápido; ficha (fechas).
- Textos finales: «Registrar interacción» · título «Registrar interacción con {nombre}» · tipos «Mensaje», «Llamada», «Nos vimos», «Momento especial» · «¿Cómo te sentiste? (opcional)» · «Nota (opcional)» · snackbar «Contacto con {nombre} registrado» con «Deshacer» · ficha «Último contacto: {fecha relativa}» y «Última vez que se vieron: {fecha relativa}» / «Aún sin registrar».
- Reglas de docs/UX-WRITING.md aplicadas: verbos en infinitivo para acciones, tono cercano, sin jerga técnica.
- Criterios de aceptación de los textos: cada tipo se entiende sin ayuda; el snackbar dice qué pasó y cómo revertirlo.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - Migración: `relationship_events.interaction_type` (nullable: message|call|met|special) y `relationships.last_seen_at` (datetime, nullable).
  - `app/Models/RelationshipEvent.php`, `app/Models/Relationship.php` (recalcular fechas), `app/Models/PlanVisit.php` y `MoodEntry` (disparan el recálculo).
  - Nuevo `app/Support/RelationshipInteractions.php`: registra una interacción (crea acontecimiento o visita a plan, y el ánimo vinculado opcional) y recalcula `last_contact_at` / `last_seen_at`.
  - `RelationshipIndex`, `RelationshipShow`, `RelationshipHistory` y un diálogo `partials/interaction-dialog.blade.php`.
- Enfoque y patrones a seguir:
  - Los acontecimientos de vida (hito, salud, viaje…) siguen como están; una interacción es un acontecimiento con `interaction_type`.
  - `last_contact_at` y `last_seen_at` quedan como columnas de caché: se recalculan a partir del Historial (acontecimientos con interacción, visitas a planes, ánimos vinculados) al crear, editar o borrar cualquiera de ellos. Así ordenar y filtrar sigue siendo una consulta simple.
  - Contacto = cualquier interacción, visita o ánimo vinculado; visto = `met` o visita a plan.
  - `markContact` pasa a registrar una interacción rápida (tipo message) en lugar de solo tocar la fecha.
  - Reutilizar `x-ui.form-dialog`, `x-ui.choice-chips`, el selector de ánimo existente y el snackbar con acción para Deshacer.
- Riesgos y mitigación:
  - Hay datos existentes con `last_contact_at` puesto a mano sin registro: la migración crea para cada persona un acontecimiento «Contacto» (message) en esa fecha, para no perder la información ni sacar a nadie de su estado actual.
  - El recálculo debe ser por persona y en la misma transacción, sin consultas por fila en el listado.
- Qué NO tocar: la frecuencia de seguimiento ni su cálculo (`isFollowUpDue` sigue usando `last_contact_at`); el módulo Planes y Ánimo fuera de la vinculación; el Diario.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Llamada actualiza último contacto y no «vistos» | Feature | Modelo | tests/Feature/RelationshipInteractionsTest.php |
| Plan crea visita y actualiza ambas fechas | Feature | Livewire | tests/Feature/RelationshipInteractionsTest.php |
| Deshacer el registro rápido restaura las fechas | Feature | Livewire | tests/Feature/RelationshipInteractionsTest.php |
| Borrar una interacción recalcula las fechas | Feature | Modelo | tests/Feature/RelationshipInteractionsTest.php |
| Migración conserva el último contacto existente | Feature | Migración | tests/Feature/RelationshipMigrationTest.php |
| Historial muestra interacciones y tareas completadas | Feature | Livewire | tests/Feature/RelationshipTimelineTest.php |
| Listado: registrar, menú ⋮ y diálogo en móvil | Navegador | Playwright | tests/Browser |
- Comando para verificar: `php artisan test --filter='Relationship'`
- Regresión a vigilar: «Por contactar» y su widget de seguimiento vencido, recordatorios (`RelationshipRemindersTest`), herramientas MCP de relaciones (`log-relationship-event-tool`, `get-person-context-tool`).

## 6. Documentación (tech-writer)
- Docs a actualizar: `docs/PRODUCT.md` (concepto de interacción en Relaciones) y la descripción de las herramientas MCP de relaciones si exponen el tipo de interacción.

## 7. Tareas
- [x] T1 · Registrar interacción desde el listado y la ficha (diálogo con tipos, ánimo y nota; registro rápido con Deshacer) — Resp: developer — Modelo: estandar — Archivos: RelationshipIndex, RelationshipShow, interaction-dialog — Hecho cuando: cada tipo crea su registro y aparece en el Historial.
- [x] T2 · Último contacto y última vez que se vieron calculados del Historial — Resp: developer — Modelo: estandar — Archivos: migración, Relationship, RelationshipEvent, PlanVisit, MoodEntry, RelationshipInteractions — Hecho cuando: crear, editar o borrar cualquier registro recalcula ambas fechas y la migración conserva los datos.
- [x] T3 · Historial con interacciones y tareas completadas; ficha muestra las dos fechas — Resp: developer — Modelo: estandar — Archivos: RelationshipHistory, relationship-show — Hecho cuando: filtros por tipo incluyen Interacciones y Tareas.
- [x] T4 · Pruebas y documentación — Resp: developer — Modelo: estandar — Archivos: tests/Feature/RelationshipInteractionsTest.php, docs/PRODUCT.md — Hecho cuando: §5 en verde.

## 8. Bitácora de implementación (developer)
- 2026-11-30 — `RelationshipInteractions` (registrar y recalcular), migración con `interaction_type` y `last_seen_at` (conserva el último contacto manual como un «Contacto» de mensaje y toma «vistos» de las visitas a planes). Ganchos: acontecimientos (saved/deleted), `RecordPlanVisit` y borrado de visitas. Trait `RecordsInteractions` + `partials/interaction-dialog` en listado y ficha; registro rápido con snackbar «Deshacer» / «Agregar detalle». Historial con filtros Interacciones y Tareas. Ficha: «Última vez que se vieron». MCP `update-contact` registra un mensaje y `get-person-context` expone `last_seen_at`.
- Desviación del §4: el ánimo vinculado suelto no mueve el «Último contacto» (etiquetar a alguien en un ánimo no significa haber hablado); sí cuenta cuando se registra dentro de la interacción. Las interacciones no aparecen en Acontecimientos, en «Pendientes y próximos» ni en el Panel (scope `lifeEvents`).
- Verificado en PHP 8.4 WASM: migración, llamada (solo contacto), nos vimos/plan (ambas fechas), borrar visita o interacción recalcula, diálogo y Deshacer vía Livewire. Playwright 390/1440 oscuro: sin scroll horizontal, axe 0 violaciones. PHPUnit no ejecutado aquí.

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-30 — Decisión del usuario: una llamada no equivale a verse en persona; se manejan como dimensiones distintas.
- 2026-11-30 — Futuro (fuera de alcance): citar a una persona desde el Diario para que la entrada aparezca en su Historial.
- 2026-11-30 — Decisión del usuario: «Por contactar» usa solo el último contacto; basarlo en «Última vez que se vieron» se descarta por ahora (demasiada complejidad).
- 2026-11-30 — Creado en to-do/ (Borrador, nivel M)
- 2026-11-30 — Aprobado por el usuario (Compuerta 2)
- 2026-11-30 — Movido a in-progress/ (En desarrollo)
- 2026-11-30 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
