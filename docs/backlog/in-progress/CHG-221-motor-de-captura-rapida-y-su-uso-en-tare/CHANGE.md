# CHG-221 · Motor de captura rápida y su uso en Tareas
**Estado:** En verificación
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-10 · **Aprobado:** 2026-12-10 · **Cerrado:** —
**Relacionado:** docs/QUICK-CAPTURE.md · CHG-222 · CHG-223 · CHG-074 y CHG-099 (descartados: texto libre con IA) · CHG-195 (editores por módulo)

## 0. En palabras simples
- Qué vas a ver distinto: al crear una tarea hay un renglón arriba del formulario. Escribes `Llamar a @ana mañana 3pm #trabajo !1`. Al escribir `@` o `#` aparece una lista para elegir a la persona o la categoría, como al etiquetar a alguien en un chat. Debajo del renglón aparecen chips (Ana · mañana 15:00 · Trabajo · Urgente e importante) y los campos del formulario se llenan solos.
- Cómo comprobarlo tú: crea una tarea con esa línea, revisa los chips, quita uno con la X y guarda. La tarea queda con título, persona, fecha, categoría y prioridad correctos.

## 1. Resumen
Hoy MiSo no entiende `@`, `#` ni fechas escritas en lenguaje natural: cada dato se elige en su propio campo. Este cambio crea un motor transversal y determinista (sin IA) con la sintaxis única definida en `docs/QUICK-CAPTURE.md`, y lo estrena en Tareas. Planes (CHG-222) y Diario (CHG-223) reutilizan el mismo motor y el mismo componente, así ningún módulo inventa su propia convención.

## 2. Producto (product-manager)
- Problema / usuario: Edwin quiere registrar rápido, en un renglón, sin recorrer campo por campo, y sin que cada módulo tenga su propia sintaxis.
- Incluye:
  - Motor de interpretación con los tokens `@`, `#`, `!`, `~`, fechas y horas en español y escape con `\`.
  - Búsqueda inline de personas y categorías.
  - Chips para confirmar o corregir.
  - Integración en el editor de tareas (FAB).
  - Uso del motor en la creación rápida de tareas del chat del compañero.
- No incluye:
  - IA o interpretación libre más allá de la tabla de tokens.
  - Recurrencias (`cada lunes`) ni importación masiva (sigue con `parseObsidianLine()`).
  - Cambios en las herramientas MCP, que ya reciben datos estructurados.
  - Planes y Diario (CHG-222 y CHG-223).
- Criterios de aceptación:
  - Dado un contacto «Ana Gómez», cuando escribo `@an` en la captura, entonces aparece en la lista en el acto, sin esperar al servidor, y al elegirla queda una píldora «Ana Gómez».
  - Dado `Llamar a @ana mañana 3pm #trabajo !1 ~30m`, cuando hago una pausa, entonces se muestran los chips de persona, fecha y hora, categoría, prioridad y duración, y los campos del formulario quedan con esos valores y el título «Llamar a».
  - Dado que tengo dos contactos llamados Juan, cuando escribo `@juan` sin elegir, entonces el chip queda «por confirmar» con ambas opciones y guardar no vincula a ninguno hasta que elija.
  - Dado un chip de fecha, cuando lo descarto, entonces `mañana 3pm` vuelve al título y la fecha se limpia.
  - Dado `correo\@x.com`, cuando guardo, entonces el título conserva `correo@x.com` sin chips.
  - Dado que escribo `@` con el nombre de un contacto de otro usuario, entonces nunca aparece ni se vincula.
  - Dado el chat del compañero, cuando escribo `Comprar pan mañana 7am`, entonces la tarea se crea con esa fecha y hora.
  - Dado `Revisar la tarea número 9 del gestor` o `Revisar tarea 9`, cuando hago una pausa, entonces no aparece ningún chip de fecha ni de hora y el título queda igual.
  - Dado `Gym a las 7`, entonces el chip muestra «7:00 p. m.» con la opción de cambiar a a. m.; dado `Reunión a las 9`, entonces muestra «9:00 a. m.» con la opción de cambiar a p. m.
  - Dado `!urgente` o `!1`, entonces la prioridad es «urgente e importante» en ambos casos.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
Plantilla: diálogo canónico de creación (`x-ui.form-dialog` abierto desde el FAB) sobre la pantalla actual, con un campo de captura arriba del formulario existente. En el Diario, el editor de la entrada del día en su pantalla actual.

- Flujo y cantidad de pasos: FAB → «Nueva tarea» → escribir el renglón, con sugerencias al usar `@` o `#` → revisar los chips → Guardar. Mínimo dos pasos (escribir y guardar).
- Qué contiene cada pantalla y qué es lo más importante: el renglón de captura es el primer campo del diálogo y tiene el foco al abrir. Debajo van los chips y luego el formulario habitual, que se mantiene visible y editable.
- Estados:
  - Vacío: placeholder con un ejemplo.
  - Interpretando: sin spinner; los chips se actualizan al hacer una pausa.
  - Por confirmar: chip con contorno de advertencia y menú de opciones.
  - Sin coincidencia: chip «No encontré a …» con «Elegir contacto» o «Dejar como texto».
  - Error de red del índice: la captura sigue funcionando como texto y los `@` se resuelven al guardar.
- Información necesaria y momento de presentación: la ayuda de sintaxis se abre desde un ícono `bi-question-circle` junto al campo, con la tabla corta de tokens. No se muestra por defecto.
- Accesibilidad de uso:
  - El campo es un `combobox` con `aria-expanded` y la lista un `listbox` con `aria-activedescendant`.
  - Teclado: flechas para moverse, Enter o Tab para elegir, Esc para cerrar la lista sin perder el texto.
  - Cada chip es un botón con nombre accesible («Quitar fecha: mañana 15:00»).
  - Los cambios de chips se anuncian en una región `aria-live="polite"`.

```text
┌─ Nueva tarea ─────────────────────────────────────────── ✕ ┐
│ ┌──────────────────────────────────────────────────────┐ ⓘ │
│ │ Llamar a [Ana Gómez] mañana 3pm #tra▌                │   │
│ └──────────────────────────────────────────────────────┘   │
│   ┌──────────────────────┐                                 │
│   │ ● Trabajo        ←   │  (lista anclada al cursor)      │
│   │ ● Trámites           │                                 │
│   └──────────────────────┘                                 │
│ [👤 Ana Gómez ✕] [📅 mañana 15:00 ✕] [⚑ Urgente e imp. ✕]  │
│ [⚠ @juan · por confirmar ▾]                                │
│ ─────────────────────────────────────────────────────────  │
│ Título      [Llamar a                              ]       │
│ Categoría   [Trabajo ▾]   Prioridad [Urgente e imp. ▾]     │
│ Inicio      [11/12/2026 15:00]  Duración [30 min]          │
│ Personas    [Ana Gómez ✕] [+ Agregar]                      │
│                                     [Cancelar] [Guardar]   │
└────────────────────────────────────────────────────────────┘
```

```mermaid
flowchart LR
    A[Escribe en el renglón] -->|@ o #| S[Lista local filtrada]
    S -->|Elige| P[Píldora con id]
    A -->|Pausa ~300 ms| V[previewCapture en servidor]
    V --> C[Chips: ok / por confirmar / sin coincidencia]
    P --> C
    C --> F[Campos del formulario]
    F -->|Guardar| T[TaskEditor::persistDraft]
```

### 3.2 Visual (ui-designer)
- Distribución: el renglón ocupa todo el ancho del diálogo. Los chips van en una fila que se envuelve. El formulario existente queda debajo, sin cambios de orden.
- Componentes existentes a reutilizar:
  - `resources/views/components/ui/form-dialog`, `x-ui.popover` (lista anclada), los chips de `x-ui.multi-select` (estilo de píldora) y `x-ui.category-select` (color de categoría).
  - Patrón de teclado de `actionSuggestions()` en `resources/js/companion-chat.js`.
- Jerarquía, color, tipografía y espaciado: solo tokens de `resources/css/m3`. Persona con avatar o inicial, categoría con su color, prioridad con el color de prioridad existente. El chip por confirmar usa el token de advertencia, no un color nuevo.
- Responsive y contraste:
  - En móvil la lista se abre debajo del campo a todo el ancho, sin salirse del viewport, y se reposiciona tras cada actualización de Livewire (`docs/TESTING.md`).
  - Contraste AA en chips y píldoras.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: placeholder del renglón, ayuda ⓘ, chips y mensajes de chip.
- Textos finales:
  - Placeholder: «Escribe tu tarea: Llamar a @Ana mañana 3pm #Trabajo !1»
  - Ayuda (título): «Atajos para escribir más rápido»
  - Ayuda (filas): «@ persona · # categoría · !1 a !4 prioridad · ~30m duración · fechas como mañana, vie 3pm o 15 dic · \@ para escribir el símbolo»
  - Chip por confirmar: «¿Cuál {nombre}?»
  - Sin coincidencia: «No encontré a {texto}» con acciones «Elegir contacto» y «Dejar como texto».
  - Accesible del chip: «Quitar {tipo}: {valor}».
- Reglas de docs/UX-WRITING.md aplicadas: español neutro, tuteo, frases cortas, sin jerga técnica («token» y «parser» no aparecen en la UI).
- Criterios de aceptación de los textos: ningún texto visible menciona «sintaxis», «token» ni «parser», y todos caben en una línea en 360 px, salvo la ayuda.

## 4. Diseño técnico (software-architect)
- Archivos a crear:
  - `app/Support/QuickCapture/QuickCaptureParser.php`: puro; devuelve `ParsedCapture` (texto limpio y tokens con tipo, texto, posición y valor crudo). Admite comillas en `@"…"`/`#"…"`, el formato elegido `@[Nombre](rel:id)` y escapes con `\`.
  - `app/Support/QuickCapture/SpanishDateExpression.php`: Carbon con `America/Bogota`; formas y reglas en `docs/QUICK-CAPTURE.md`; distingue fecha sola de fecha con hora.
  - `app/Support/QuickCapture/CaptureSchema.php` (interfaz) y `TaskCaptureSchema.php` (tokens aceptados, modo consumir y salida de prefill del borrador de `TaskEditor`).
  - `app/Support/QuickCapture/QuickCaptureResolver.php`: chips `{type, label, value, state: ok|ambiguous|unmatched, options[]}`, con el scope del usuario.
  - `app/Support/Relationships/ContactMatcher.php`: extraído de `matchContacts()` en `app/Mcp/Tools/Relationship/Concerns/ResolvesContact.php`, sin depender de `Auth` ni de `Response`.
  - Resolución de categoría compartida, extraída de `resolveCategory` en `app/Mcp/Tools/Task/Concerns/InteractsWithTaskFields.php`.
  - `app/Http/Controllers/QuickCaptureIndexController.php` y la ruta `GET /quick-capture/index` (auth). Responde un índice compacto ordenado con `app/Services/Catalog/CatalogPicker.php`, con versión cacheada por usuario, `ETag` y `304`.
  - `resources/views/components/ui/quick-capture.blade.php` y `resources/js/quick-capture.js` (Alpine): token bajo el cursor, filtro local sin tildes, lista, píldoras, chips y llamada debounced a `previewCapture`.
- Archivos a modificar:
  - `app/Mcp/Tools/Relationship/Concerns/ResolvesContact.php` delega en `ContactMatcher` sin cambiar su comportamiento.
  - `app/Livewire/Task/TaskEditor.php` y su vista: método `previewCapture(string $text): array` y aplicación del prefill al borrador. `validatedDraft()`/`persistDraft()` no cambian. Las personas se vinculan con `TaskAssociation::link` en la transacción existente.
  - `app/Livewire/Task/TaskList.php::quickCreateTasks()` usa el parser para fecha y hora cuando el texto las trae. Los chips del chat siguen funcionando.
  - `routes/web.php`.
  - Observers o eventos de `Relationship`, `RelationshipAlias` y `TaskCategory` para cambiar la versión del índice.
- Enfoque y patrones a seguir:
  - Un solo parser, en PHP. JS solo detecta el token bajo el cursor y filtra el índice local.
  - Nada de `wire:model.live` en el renglón (CHG-195): la vista previa es una llamada explícita con debounce de unos 300 ms.
  - Por encima de unos 2.000 contactos, el índice pasa a modo remoto: debounce de 150 ms, `AbortController`, `limit 8`. La columna normalizada e indexada se agrega solo si se activa ese modo.
- Riesgos y mitigación:
  - Números que no son hora («tarea 9», «cap 12»): un número solo nunca es hora; se exige un marcador (`am`/`pm`, `:`, `h`, «a las», «de … a …»), y hay una lista de palabras que anulan la interpretación (`docs/QUICK-CAPTURE.md`).
  - Hora sin a. m./p. m.: del 1 al 7 se lee p. m. y del 8 al 12 a. m. El chip siempre muestra la hora completa con un botón para cambiar a. m./p. m. Se prueba con una tabla de casos y `Carbon::setTestNow`.
  - Teclado virtual en Android (WebView): la lista se ancla por encima del teclado y se reposiciona con `visualViewport`.
  - Nombres comunes que parecen fechas («Abril», «Domingo»): solo cuentan como persona con `@`, y la fecha exige contexto de palabra completa.
  - Un índice desactualizado: `ETag` más la invalidación por `*-changed`.
  - Fuga entre usuarios: toda consulta pasa por `BelongsToUser`, y hay pruebas con dos usuarios.
- Qué NO tocar: `parseObsidianLine()` y la creación masiva, las herramientas MCP (salvo la delegación interna de `ResolvesContact`), el esquema de `tasks` y la validación de `TaskEditor`.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Tokens, comillas, escapes, píldora con id, token no aceptado | Funcional | Unit | tests/Unit/QuickCapture/QuickCaptureParserTest.php |
| Hoy, mañana, día de la semana pasado o actual, hora pasada, `15 dic`, `el 5`, rangos, `~1h30` | Funcional | Unit | tests/Unit/QuickCapture/SpanishDateExpressionTest.php |
| Números que no son hora (`tarea número 9`, `tarea 9`, `cap 12 mañana`) y regla 1–7 p. m. / 8–12 a. m. (`a las 3`, `a las 7`, `a las 9`) | Funcional | Unit | tests/Unit/QuickCapture/SpanishDateExpressionTest.php |
| Lista de `@`/`#` con el teclado virtual en la app Android (WebView) | Interacción | Manual en dispositivo y Playwright con viewport móvil | tests/Browser/quick-capture.spec.js y registro en la bitácora |
| Chips ok, ambiguo y sin coincidencia; aislamiento entre dos usuarios | Funcional | Feature | tests/Feature/QuickCapture/QuickCaptureResolverTest.php |
| Índice: forma, orden, `ETag` y `304`, invalidación al crear un contacto, sin fuga | Funcional | Feature | tests/Feature/QuickCapture/QuickCaptureIndexTest.php |
| Guardar desde `TaskEditor` con persona, categoría, prioridad, fecha y duración | Funcional | Feature | tests/Feature/TaskEditorQuickCaptureTest.php |
| Chat del compañero con `mañana 7am` | Funcional | Feature | tests/Feature/CompanionChatTest.php |
| MCP de contactos sin regresión tras extraer `ContactMatcher` | Regresión | Feature | tests/Feature/Mcp/* |
| Token bajo el cursor, filtro sin tildes, 2.000 contactos en menos de 5 ms | Funcional | JS | tests/JavaScript/quick-capture.test.js |
| Teclado, foco, `aria-*`, lista anclada en móvil, sin peticiones al teclear `@an` | Interacción y accesibilidad | Navegador | tests/Browser/quick-capture.spec.js |

- Comando para verificar: `timeout 600 php artisan test --filter='QuickCapture|TaskEditor|CompanionChat|Mcp'`, `npm run test:js`, `npm run build`, la configuración de Playwright de quick-capture, `php artisan ui:conformance` y `git diff --check`. Repetir las pruebas PHP con `DB_CONNECTION=mysql`.
- Regresión a vigilar: el editor de tareas sin captura, creación desde contacto, meta y plan (CHG-185), el chat del compañero y las herramientas MCP de contactos.

## 6. Documentación (tech-writer)
- Docs a actualizar:
  - `docs/QUICK-CAPTURE.md`: pasar a «vigente» y ajustar detalles finales.
  - `docs/ARCHITECTURE.md`: sección corta que apunte al motor.
  - `docs/design-system.md`: componente `x-ui.quick-capture` en «Acciones de creación».
  - `docs/companion-chat.md`: hoy dice «sin interpretación»; precisar que entiende fechas y horas de la sintaxis común, sin IA.

## 7. Tareas
- [x] T1 · Escribir una tarea en un renglón y ver chips de persona, fecha, categoría, prioridad y duración — Resp: developer — Modelo: estandar — Archivos: app/Support/QuickCapture/*, app/Livewire/Task/TaskEditor.php, resources/views/livewire/task — Hecho cuando: los criterios de aceptación 2 a 5 pasan con pruebas unitarias y feature.
- [x] T2 · Buscar personas y categorías al escribir @ o # sin que el sistema se ponga lento — Resp: developer — Modelo: estandar — Archivos: app/Support/Relationships/ContactMatcher.php, app/Http/Controllers/QuickCaptureIndexController.php, routes/web.php, resources/views/components/ui/quick-capture.blade.php, resources/js/quick-capture.js — Hecho cuando: el índice responde con `ETag`/`304`, el filtro es local y el MCP de contactos no tiene regresiones.
- [x] T3 · El chat del compañero entiende fechas y horas — Resp: developer — Modelo: estandar — Archivos: app/Livewire/Task/TaskList.php, docs/companion-chat.md — Hecho cuando: el criterio 7 pasa.
- [x] T4 · Documentar la sintaxis y el componente — Resp: developer — Modelo: estandar — Archivos: docs/QUICK-CAPTURE.md, docs/ARCHITECTURE.md, docs/design-system.md — Hecho cuando: la sección 6 está aplicada.
- [ ] T5 · Verificar recorridos, accesibilidad, responsive y rendimiento — Resp: qa-tester — Archivos: tests/Browser/quick-capture.spec.js — Hecho cuando: pasan las comprobaciones de la sección 5.

## 8. Bitácora de implementación (developer)

- T1 · Motor en `app/Support/QuickCapture` (parser, `SpanishDateExpression`, `QuickCaptureResolver`, `TaskCaptureSchema`). `TaskEditor` incorpora `previewCapture` mediante `InteractsWithQuickCapture`: llena el borrador y solo limpia los campos que la línea había puesto y nadie cambió a mano. Las personas quedan en el título con su nombre («Llamar a Ana Gómez») y se vinculan en `relations`. Los nombres ambiguos o sin coincidencia nunca se vinculan.
- T2 · `ContactMatcher` extraído de `ResolvesContact`; el MCP delega en él sin cambios de comportamiento. Ruta `GET /quick-capture/index` (auth, throttle) con versión por conteos y última fecha de cambio, `ETag` y `304`; modo remoto con `?q=` por encima de 2.000 contactos. `x-ui.quick-capture` + `resources/js/quick-capture.js`: filtro local sin tildes, lista accesible (combobox/listbox), chips, cambio a. m./p. m., ayuda tras un botón.
- T3 · `quickCreateTasks` interpreta fecha y hora en una tarea suelta cuando el chat no trae día elegido.
- T4 · `docs/QUICK-CAPTURE.md` vigente para Tareas; referencias en ARCHITECTURE, design-system y companion-chat.
- Desviación del boceto: al elegir una sugerencia el renglón muestra `@"Ana Gómez"` (texto) en lugar de una píldora dentro del campo; el id viaja aparte y el chip muestra la persona. Evita un campo `contenteditable`. El parser ya admite `@[Nombre](rel:id)` para el Diario.
- Hora sin marcador `9h` no se implementó: generaba falsos positivos («Leer 2h»); se quitó de la especificación.
- Carreras corregidas en navegador: Esc mientras carga el índice ya no abre la lista ni llega al diálogo; una sola petición de vista previa a la vez (la última siempre corresponde al texto actual); elegir una sugerencia actualiza el campo en el acto para no perder la tecla siguiente.
- Validación · PHP 8.4: `tests/Unit/QuickCapture` y `tests/Feature/QuickCapture` 44/44; con `tests/Feature/Mcp`, TaskEditorRelations, CompanionChat, TaskListQuickActions y TaskBulkEditor 308/309. La falla `TaskBulkEditorTest::test_shared_individual_dialog_uses_canonical_sections_without_bulk_controls` se reproduce en el código base. JS `npm run test:js` 78/78 (incluye `quick-capture.test.js`, filtro de 2.000 contactos < 5 ms). Playwright `tests/Browser/quick-capture.config.js` 3/3 en cinco corridas en frío (escritorio, móvil 390 px, axe sin violaciones en el componente, sin peticiones al teclear `@an`). `npm run build` y `git diff --check` pasan. `ui:conformance`: 11 desviaciones antes y después, ninguna nueva. Pendiente: probar en la app Android (WebView) en un dispositivo y la suite contra MySQL (no hay MySQL en este contenedor).

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-10 — Creado en to-do/ (Borrador, nivel M)
- Decisión (Edwin): motor determinista con chips para confirmar o corregir; sin IA.
- Decisión (Edwin): MVP en Tareas, Diario y Planes, con una sola sintaxis y un solo motor.
- Decisión (Edwin): búsqueda inline estilo chat al escribir `@`/`#`, eficiente: índice precargado, filtro local y `ETag`.
- 2026-12-10 — Decisión (Edwin): `!` acepta números y palabras (`!1`…`!4`, `!urgente`, `!importante`).
- 2026-12-10 — Decisión (Edwin): sin a. m./p. m., del 1 al 7 se lee p. m. y del 8 al 12 a. m. El chip muestra la hora y permite cambiarla.
- 2026-12-10 — Decisión (Edwin): un número solo nunca es hora («revisar la tarea 9» no crea fecha). Solo cuenta con un marcador explícito.
- 2026-12-10 — Decisión (Edwin): la app Android (WebView) debe quedar funcionando; se verifica en el dispositivo.
- 2026-12-10 — Aprobado por el usuario (Compuerta 2)
- 2026-12-10 — Movido a in-progress/ (En desarrollo)
- 2026-12-11 — Implementación terminada → En verificación
