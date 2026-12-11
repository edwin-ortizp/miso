# CHG-222 · Captura rápida en Planes
**Estado:** Borrador
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-10 · **Aprobado:** — · **Cerrado:** —
**Relacionado:** docs/QUICK-CAPTURE.md · depende de CHG-221 · CHG-223

## 0. En palabras simples
- Qué vas a ver distinto: al crear un plan hay el mismo renglón de Tareas. Escribes `Pizza en Zona G con @ana @"Juan Pablo" sáb 8pm #restaurantes` y el formulario queda con título, personas, fecha, hora y categoría.
- Cómo comprobarlo tú: crea un plan con esa línea, revisa los chips y guarda. El plan aparece con las dos personas en su ficha y en la fecha correcta.

## 1. Resumen
Reutilizar el motor y el componente de captura rápida de CHG-221 en el diálogo de planes, sin crear sintaxis nueva. Solo se agrega el esquema de Planes (`PlanCaptureSchema`): qué tokens acepta y a qué campos del formulario van. El guardado sigue pasando por `SavePlan`.

## 2. Producto (product-manager)
- Problema / usuario: crear un plan con personas, fecha y hora exige abrir varias secciones del diálogo.
- Incluye:
  - `@` para las personas del plan.
  - `#` para la categoría del plan.
  - Fecha y hora (inicio y, si hay rango, fin).
  - El resto del texto va al título.
  - Si `#` no coincide con ninguna categoría, se ofrece crearla, como ya hace `SavePlan` con un nombre nuevo.
- No incluye:
  - Círculos, lugar o ciudad, enlaces, imágenes ni recordatorios por sintaxis.
  - Prioridad (`!`) y duración (`~`): Planes no las acepta y quedan como texto.
- Criterios de aceptación:
  - Dado `Pizza con @ana sáb 8pm #restaurantes`, cuando hago una pausa, entonces veo los chips de Ana, sábado 20:00 y Restaurantes, y el formulario queda con el título «Pizza», `planPeople` con Ana, `planScheduledOn` del sábado, `planStartsAtTime` 20:00 y la categoría.
  - Dado `Cine vie de 7 a 10pm`, entonces el plan tiene hora de inicio 19:00 y de fin 22:00.
  - Dado `#nuevacategoria` sin coincidencia, entonces el chip ofrece «Crear categoría nuevacategoria» y, si lo acepto, la categoría se crea al guardar.
  - Dado `!1` en un plan, entonces queda como texto en el título y no aparece chip.
  - Dado un `@juan` ambiguo, entonces guardar no vincula a nadie hasta que elija.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
Plantilla: diálogo canónico de creación (`x-ui.form-dialog` abierto desde el FAB) sobre la pantalla actual, con un campo de captura arriba del formulario existente. En el Diario, el editor de la entrada del día en su pantalla actual.

- Flujo y cantidad de pasos: FAB de Planes → «Nuevo plan» → renglón con el foco → chips → Guardar. Igual que en Tareas (CHG-221).
- Qué contiene cada pantalla y qué es lo más importante: el renglón va arriba de la sección «Básico» del diálogo. Las secciones (lugar, enlaces, imágenes, recordatorios) no cambian.
- Estados: los mismos de CHG-221, más el chip «Crear categoría {nombre}» para `#` sin coincidencia.
- Información necesaria y momento de presentación: la misma ayuda ⓘ, que muestra solo los atajos que Planes acepta.
- Accesibilidad de uso: la misma de CHG-221 (combobox, listbox, chips como botones, `aria-live`).

```text
┌─ Nuevo plan ───────────────────────────────────────────── ✕ ┐
│ ┌──────────────────────────────────────────────────────┐ ⓘ  │
│ │ Pizza en Zona G con [Ana] [Juan Pablo] sáb 8pm #rest▌│    │
│ └──────────────────────────────────────────────────────┘    │
│ [👤 Ana ✕] [👤 Juan Pablo ✕] [📅 sáb 13 dic · 20:00 ✕]      │
│ [🏷 Restaurantes ✕]                                         │
│ ──────────────────────────────────────────────────────────  │
│ Básico | Lugar | Enlaces | Imágenes | Recordatorios         │
│ Título     [Pizza en Zona G                      ]          │
│ Categoría  [Restaurantes ▾]  Fecha [13/12/2026] [20:00]     │
│ Personas   [Ana ✕] [Juan Pablo ✕] [+ Agregar]               │
│                                     [Cancelar] [Guardar]    │
└─────────────────────────────────────────────────────────────┘
```

```mermaid
flowchart LR
    A[Renglón en Nuevo plan] --> M[Motor de CHG-221 con PlanCaptureSchema]
    M --> C[Chips]
    C --> F[Campos planTitle, planPeople, planScheduledOn, planStartsAtTime, planCategory]
    F -->|Guardar| S[SavePlan::handle]
```

### 3.2 Visual (ui-designer)
- Distribución: igual que en CHG-221, arriba de las pestañas del diálogo.
- Componentes existentes a reutilizar: `x-ui.quick-capture` (CHG-221) y el diálogo de planes actual.
- Jerarquía, color, tipografía y espaciado: los tokens de `resources/css/m3`. El chip de categoría usa el color de la categoría del plan, si tiene.
- Responsive y contraste: los mismos criterios de CHG-221.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: placeholder, ayuda y chip de crear categoría.
- Textos finales:
  - Placeholder: «Escribe tu plan: Cine con @Ana el viernes 7pm #Salidas»
  - Chip: «Crear categoría {nombre}»
  - La ayuda lista solo `@`, `#` y fechas.
- Reglas de docs/UX-WRITING.md aplicadas: tuteo, español neutro, sin jerga.
- Criterios de aceptación de los textos: los mismos de CHG-221.

## 4. Diseño técnico (software-architect)
- Archivos a crear:
  - `app/Support/QuickCapture/PlanCaptureSchema.php`: acepta `@`, `#` y fecha y hora, en modo consumir.
  - El prefill usa las propiedades actuales del diálogo: `planTitle`, `planPeople`, `planCategory`/`planCategoryId`, `planScheduledOn`, `planEndsOn`, `planStartsAtTime`, `planEndsAtTime`.
- Archivos a modificar:
  - `app/Livewire/Plan/Concerns/ManagesPlanDialogs.php`: `previewCapture()` con el esquema de planes y aplicación del prefill.
  - La vista del diálogo de planes, para insertar `x-ui.quick-capture` con `schema="plan"`.
  - `app/Http/Controllers/QuickCaptureIndexController.php`: incluir las categorías de plan cuando se pide `schema=plan`.
- Enfoque y patrones a seguir:
  - No se cambia `app/Actions/SavePlan.php::handle()`: la captura solo llena el borrador y `savePlan()` sigue igual.
  - Resolver la categoría por nombre, como ya hace `SavePlan`.
- Riesgos y mitigación:
  - El título puede quedar con preposiciones sueltas («Pizza en Zona G con»): limpiar conectores finales (`con`, `a las`, `el`) solo al borde del texto consumido, con pruebas.
  - Personas archivadas: no se sugieren, igual que en el selector actual.
- Qué NO tocar: `SavePlan`, recordatorios, imágenes, el MCP de planes.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Esquema de planes: tokens aceptados, `!` y `~` como texto, rango de horas | Funcional | Unit | tests/Unit/QuickCapture/PlanCaptureSchemaTest.php |
| Guardar un plan con personas, fecha, hora y categoría nueva | Funcional | Feature | tests/Feature/PlanQuickCaptureTest.php |
| Aislamiento entre usuarios y `@` ambiguo | Funcional | Feature | tests/Feature/PlanQuickCaptureTest.php |
| Diálogo de planes en móvil con la lista anclada | Interacción | Navegador | tests/Browser/quick-capture.spec.js (caso de Planes) |
| Crear un plan con captura en la app Android (WebView) | Interacción | Manual en dispositivo | Registro en la bitácora |

- Comando para verificar: `timeout 600 php artisan test --filter='QuickCapture|Plan'`, `npm run build`, `php artisan ui:conformance`, `git diff --check`.
- Regresión a vigilar: crear y editar planes sin captura, y el MCP `create-plan-tool`.

## 6. Documentación (tech-writer)
- Docs a actualizar: en `docs/QUICK-CAPTURE.md`, marcar la fila de Planes como vigente.

## 7. Tareas
- [ ] T1 · Crear un plan en un renglón con personas, fecha, hora y categoría — Resp: developer — Modelo: estandar — Archivos: app/Support/QuickCapture/PlanCaptureSchema.php, app/Livewire/Plan/Concerns/ManagesPlanDialogs.php, resources/views/livewire/plan — Hecho cuando: pasan los criterios de la sección 2.
- [ ] T2 · Documentar la fila de Planes — Resp: developer — Modelo: estandar — Archivos: docs/QUICK-CAPTURE.md — Hecho cuando: la tabla de esquemas refleja lo implementado.
- [ ] T3 · Verificar recorridos y regresiones — Resp: qa-tester — Archivos: tests/Feature, tests/Browser — Hecho cuando: pasan las comprobaciones de la sección 5.

## 8. Bitácora de implementación (developer)

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-10 — Creado en to-do/ (Borrador, nivel M)
- Depende de CHG-221: no se inicia hasta que el motor y el componente estén cerrados.
- 2026-12-10 — Decisión (Edwin): en Planes, `#` es solo la categoría, para que cada símbolo signifique lo mismo en toda la app.
- 2026-12-10 — Decisión (Edwin): las reglas de horas de CHG-221 aplican igual en Planes (un número solo nunca es hora; 1–7 p. m., 8–12 a. m.).
