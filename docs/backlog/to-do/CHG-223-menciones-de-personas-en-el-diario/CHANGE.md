# CHG-223 · Menciones de personas en el Diario
**Estado:** Borrador
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-10 · **Aprobado:** — · **Cerrado:** —
**Relacionado:** docs/QUICK-CAPTURE.md · depende de CHG-221 · CHG-222 · CHG-185 (patrón `mood_entry_relationship`)

## 0. En palabras simples
- Qué vas a ver distinto: mientras escribes en el diario, al poner `@` aparece la lista de tus contactos, como al etiquetar a alguien en un chat. La persona elegida queda resaltada en el texto y la entrada de ese día aparece en su ficha.
- Cómo comprobarlo tú: escribe «Almorcé con @mamá y hablamos del viaje», elige a tu mamá en la lista y guarda. Abre su ficha: en Historial aparece la entrada del diario de ese día.

## 1. Resumen
El Diario no tiene vínculo con personas. Este cambio reutiliza el componente de captura de CHG-221 en modo «conservar»: las menciones se quedan en el texto, que es narrativa, y solo crean el vínculo entre la entrada y la persona. Para eso hace falta una tabla pivote `journal_entry_relationship`, con el mismo patrón que `mood_entry_relationship`.

## 2. Producto (product-manager)
- Problema / usuario: lo que se escribe sobre alguien en el diario no se ve después en su ficha, y hay que repetirlo como interacción o como mood.
- Incluye:
  - Búsqueda inline con `@` en el editor del diario (`JournalEntries` y el editor rápido de Inicio).
  - Menciones resaltadas al leer la entrada, con enlace a la ficha.
  - Vínculo entrada↔persona.
  - Las entradas del diario aparecen en el Historial de la ficha de la persona.
- No incluye:
  - `#`, `!`, `~` ni fechas en el Diario: quedan como texto, porque la entrada ya es de un día.
  - Crear interacciones o mood automáticamente a partir de una mención.
  - Resolver `@texto` escrito sin elegir de la lista: queda como texto y no se adivina.
- Criterios de aceptación:
  - Dado que escribo `@ma` en el diario, cuando aparece la lista y elijo «Mamá», entonces el texto muestra «Mamá» resaltada y, al guardar, la entrada queda vinculada a esa persona.
  - Dado que borro la mención del texto y guardo, entonces el vínculo se retira (los vínculos reflejan las menciones del texto).
  - Dada una entrada con menciones, cuando abro la ficha de la persona, entonces el Historial muestra la entrada de ese día con su resumen o las primeras líneas.
  - Dado `@juan` escrito sin elegir, entonces se guarda como texto y no se crea vínculo.
  - Dado que se elimina la entrada o la persona, entonces el vínculo desaparece y lo demás sigue intacto.
  - Dado otro usuario, entonces nunca ve ni vincula mis contactos.
  - Dado que menciono a Ana en tres entradas, cuando un asistente consulta `get-person-context-tool` para Ana, entonces la respuesta incluye esas entradas: las 5 más recientes, con fecha y resumen o primeras líneas, y las menciones como `@Nombre`.
  - Dada la app Android, cuando escribo y leo el diario, entonces la lista de `@` funciona con el teclado virtual y nunca se ve el formato interno `@[Nombre](rel:id)`.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
Plantilla: diálogo canónico de creación (`x-ui.form-dialog` abierto desde el FAB) sobre la pantalla actual, con un campo de captura arriba del formulario existente. En el Diario, el editor de la entrada del día en su pantalla actual.

- Flujo y cantidad de pasos: escribir en el diario → `@` → elegir → seguir escribiendo. No hay pasos nuevos: el guardado sigue como hoy, incluido el autoguardado.
- Qué contiene cada pantalla y qué es lo más importante: el área de texto del diario conserva su tamaño y su foco. En lectura, las menciones se ven como enlaces discretos. No hay fila de chips, porque el texto se conserva; debajo del área solo aparece «Personas en esta entrada: Mamá, Juan Pablo».
- Estados:
  - Sin contactos: la lista dice «Aún no tienes contactos» con el enlace «Agregar contacto».
  - Error del índice: el `@` queda como texto.
  - El borrador se conserva al cerrar la lista con Esc.
- Información necesaria y momento de presentación: la ayuda ⓘ solo menciona `@` en el Diario.
- Accesibilidad de uso: área de texto con `role="combobox"` mientras la lista está abierta, y lista con `aria-activedescendant`. En lectura, cada mención es un enlace con su nombre completo.

```text
Diario · miércoles 10 dic                               ⓘ
┌─────────────────────────────────────────────────────────┐
│ Almorcé con [Mamá] y @ju▌                               │
│   ┌──────────────────────┐                              │
│   │ ● Juan Pablo     ←   │                              │
│   │ ● Julián             │                              │
│   └──────────────────────┘                              │
│ hablamos del viaje a Cartagena.                         │
└─────────────────────────────────────────────────────────┘
Personas en esta entrada: Mamá
                                              [Guardar]

Ficha de Mamá › Historial
10 dic   📓 Diario    «Almorcé con Mamá y Juan Pablo…»   ⋮
```

```mermaid
flowchart LR
    D[Editor del Diario] -->|@| L[Lista local del índice de CHG-221]
    L --> T["Token @[Nombre](rel:id) en el texto"]
    T -->|Guardar| S[Sincroniza journal_entry_relationship según las menciones]
    S --> H[Historial de la ficha]
    T --> R[Lectura: mención resaltada con enlace]
```

### 3.2 Visual (ui-designer)
- Distribución: igual que hoy, más la línea «Personas en esta entrada» bajo el área de texto.
- Componentes existentes a reutilizar:
  - `x-ui.quick-capture` en variante multilínea (CHG-221) y `x-ui.popover`.
  - El ítem de Historial de `app/Support/Relationships/RelationshipHistoryEntries.php`.
- Jerarquía, color, tipografía y espaciado: la mención usa el color primario con peso medio, sin fondo, para no romper la lectura. Solo tokens de `resources/css/m3`.
- Responsive y contraste: la lista se ancla al cursor dentro del área de texto y no se sale del viewport en móvil. El teclado virtual no tapa la lista. Contraste AA.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: lista vacía, línea de personas, ítem de Historial y ayuda.
- Textos finales:
  - Lista vacía: «Aún no tienes contactos» con «Agregar contacto».
  - Línea de personas: «Personas en esta entrada: {nombres}».
  - Etiqueta en Historial: «Diario».
  - Ayuda: «Escribe @ para mencionar a alguien. La entrada aparecerá en su ficha.»
- Reglas de docs/UX-WRITING.md aplicadas: tuteo, voz cercana, sin jerga («mención» sí; «token» no).
- Criterios de aceptación de los textos: ningún texto visible usa «vínculo», «pivote» ni «token».

## 4. Diseño técnico (software-architect)
- Archivos a crear:
  - Migración `journal_entry_relationship`: `user_id`, `journal_entry_id` (del mismo tipo que `journal_entries.id`), `relationship_id` (uuid) y timestamps. Llaves foráneas compuestas con `user_id` y `cascadeOnDelete`, índice único y por persona, igual que `database/migrations/2026_08_04_000008_create_mood_entry_relationship_table.php`.
  - `app/Support/QuickCapture/JournalCaptureSchema.php`: solo `@`, en modo conservar.
  - `app/Support/Journal/JournalMentions.php`: extrae los ids de `@[Nombre](rel:id)`, valida que pertenezcan al usuario y sincroniza la tabla pivote.
- Archivos a modificar:
  - `app/Models/JournalEntry.php`: relación `relationships()`.
  - `app/Models/Relationship.php`: relación inversa.
  - `app/Livewire/Journal/JournalEntries.php::save()` y `app/Livewire/Home/Panel/QuickEditor.php` (tipo journal): llamar a `JournalMentions::sync()` en la misma transacción. Las vistas usan `x-ui.quick-capture` en variante multilínea y renderizan las menciones como enlaces, escapando el resto del texto.
  - `app/Support/Relationships/RelationshipHistoryEntries.php`: agregar el tipo «Diario».
  - `app/Mcp/Tools/Journal/WriteJournalEntryTool.php` y `ListJournalEntriesTool` si aplica: al leer, devolver el texto con las menciones como nombre legible (`@Mamá`) y la lista de personas. Al escribir por MCP, sincronizar solo los tokens con id; los `@texto` sueltos no se resuelven.
- Enfoque y patrones a seguir:
  - El texto es la fuente de verdad: los vínculos se recalculan en cada guardado a partir de las menciones con id.
  - El autoguardado (`saveIfChanged`) pasa por el mismo `save()`.
- Riesgos y mitigación:
  - El formato `@[Nombre](rel:id)` visible en otras superficies (resumen, exportación, MCP, Android): un helper `JournalMentions::plain()` lo convierte en `@Nombre`, y se usa en todas las lecturas. Se revisa con `grep` dónde se muestra `journal_entries.text`.
  - XSS al renderizar enlaces: se escapa el texto y solo se convierten los tokens válidos del usuario.
  - Un contacto renombrado: el enlace muestra el nombre actual del contacto, no el guardado en el texto.
- Qué NO tocar: la regla de una entrada por día, `summary`, `display_time`, `source`/`source_key`, el resto de las herramientas MCP.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Extraer y validar menciones, texto plano, escape | Funcional | Unit | tests/Unit/QuickCapture/JournalMentionsTest.php |
| Guardar, editar y quitar menciones; sincronizar el pivote; borrar entrada o persona | Funcional | Feature | tests/Feature/JournalMentionsTest.php |
| Historial de la ficha con la entrada del diario | Funcional | Feature | tests/Feature/JournalMentionsTest.php |
| Aislamiento entre usuarios e id de otro usuario en el texto | Funcional | Feature | tests/Feature/JournalMentionsTest.php |
| Lectura y escritura por MCP con menciones | Funcional | Feature | tests/Feature/Mcp/* (diario) |
| `@` en el área de texto, teclado, lista en móvil | Interacción | Navegador | tests/Browser/quick-capture.spec.js (caso de Diario) |
| `get-person-context-tool` con entradas del diario, límite de 5, texto plano y aislamiento | Funcional | Feature | tests/Feature/Mcp/* (contexto de persona) |
| Escribir y leer el diario con menciones en la app Android (WebView) | Interacción | Manual en dispositivo | Registro en la bitácora |

- Comando para verificar: `timeout 600 php artisan test --filter='Journal|QuickCapture|RelationshipHistory'`, `npm run build`, `php artisan ui:conformance`, `git diff --check`. Repetir con `DB_CONNECTION=mysql` por la migración con llaves compuestas.
- Regresión a vigilar: autoguardado del diario, editor rápido de Inicio, resumen del diario, Historial de contactos (CHG-185) y la app Android si lee el texto del diario.

## 6. Documentación (tech-writer)
- Docs a actualizar: en `docs/QUICK-CAPTURE.md`, marcar la fila del Diario como vigente y documentar el modo conservar y `JournalMentions::plain()`.

## 7. Tareas
- [ ] T1 · Mencionar personas con @ mientras escribes en el diario — Resp: developer — Modelo: estandar — Archivos: app/Support/QuickCapture/JournalCaptureSchema.php, resources/views/livewire/journal/journal-entries.blade.php, app/Livewire/Home/Panel/QuickEditor.php — Hecho cuando: el criterio 1 pasa en escritorio y móvil.
- [ ] T2 · Guardar el vínculo entre la entrada y la persona — Resp: developer — Modelo: estandar — Archivos: database/migrations/*journal_entry_relationship*, app/Models/JournalEntry.php, app/Models/Relationship.php, app/Support/Journal/JournalMentions.php, app/Livewire/Journal/JournalEntries.php — Hecho cuando: pasan los criterios 2, 4, 5 y 6.
- [ ] T3 · Ver las entradas del diario en la ficha de la persona — Resp: developer — Modelo: estandar — Archivos: app/Support/Relationships/RelationshipHistoryEntries.php — Hecho cuando: pasa el criterio 3.
- [ ] T4 · El asistente ve en el contexto de una persona lo que escribiste sobre ella en el diario — Resp: developer — Modelo: estandar — Archivos: app/Mcp/Tools/Journal/*, app/Mcp/Tools/Context/GetPersonContextTool.php — Hecho cuando: el MCP del diario devuelve `@Nombre` y la lista de personas, y el contexto de persona incluye sus 5 entradas más recientes (criterio 7).
- [ ] T5 · Verificar recorridos y regresiones — Resp: qa-tester — Archivos: tests/Feature, tests/Browser — Hecho cuando: pasan las comprobaciones de la sección 5.

## 8. Bitácora de implementación (developer)

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-10 — Creado en to-do/ (Borrador, nivel M)
- Depende de CHG-221 (motor, índice y componente).
- Decisión: en el Diario las menciones se conservan en el texto; solo `@` está activo.
- 2026-12-10 — Decisión (Edwin): `get-person-context-tool` incluye las entradas del diario donde se menciona a la persona: las 5 más recientes, con resumen o primeras líneas, en texto plano.
- 2026-12-10 — Decisión (Edwin): en la ficha, las entradas aparecen en Historial con el tipo «Diario», gracias a la tabla `journal_entry_relationship`.
- 2026-12-10 — Decisión (Edwin): la app Android es un WebView y hereda la funcionalidad; igual se verifica en el dispositivo (lista con teclado virtual y sin formato interno visible).
