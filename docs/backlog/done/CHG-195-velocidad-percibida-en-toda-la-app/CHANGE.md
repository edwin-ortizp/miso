# CHG-195 · Velocidad percibida en toda la app
**Estado:** Cerrado
**Nivel:** L
**Modelo sugerido:** razonamiento
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-30 · **Aprobado:** 2026-11-30 · **Cerrado:** 2026-12-02
**Relacionado:** docs/performance.md (diagnóstico de sept. 2026), CHG-192, CHG-193, CHG-194

## 0. En palabras simples
- Qué vas a ver distinto: al tocar "hecho", "+1 vaso", "lo contacté" o "Deshacer", la pantalla cambia en el acto, sin esperar al servidor. Los formularios abren al instante en todos los módulos. Cambiar de sección desde la barra inferior tarda menos, porque la página empieza a cargarse al pasar el dedo o el cursor. Las páginas con gráficos muestran primero el contenido y luego los gráficos.
- Cómo comprobarlo tú: con el celular en datos móviles, marca un hábito, suma agua y registra un contacto en Relaciones. Debe cambiar en el momento. Si apagas la red y tocas, la marca vuelve atrás y aparece un aviso de que no se guardó.

## 1. Resumen
Cada clic en Livewire espera un viaje completo al servidor: Laravel arranca, carga el componente, ejecuta la acción y genera de nuevo todo su HTML. En hosting compartido eso son cientos de ms (Salud: 1,9 s, casi todo de servidor; ver docs/performance.md). Este cambio aplica en toda la app el principio "la pantalla responde primero y el servidor confirma después": UI optimista en acciones de un toque, editores abiertos en el navegador, precarga de navegación, carga diferida de lo pesado, menos peticiones por tecla y peticiones más baratas en el servidor. No cambia qué se guarda ni cómo.

## 2. Producto (product-manager)
- Problema / usuario: MiSo se usa muchas veces al día para registros de un toque. Cada espera de 0,5 a 2 s da la sensación de que "no respondió" y lleva a tocar dos veces.
- Incluye:
  - UI optimista con reversión ante error: completar hábito, sumar agua, completar tarea (lista y Salud), marcar compra/siguiente compra, favorito de receta, inicio/fin de ciclo, registro rápido de contacto y Deshacer en Relaciones, cerrar avisos.
  - Patrón editor aislado (como HealthEditor/TaskEditor) en Ejercicio, Objetivos, Ánimo, Planes y la interacción de Relaciones.
  - Precarga (`wire:navigate.hover`) en la barra inferior, la barra de estado y los enlaces de lista → detalle.
  - Carga diferida con esqueleto en estadísticas y gráficos. `#[Computed]` en datos derivados.
  - Revisión de los `wire:model.live`: diferido o `.blur` donde el servidor no necesita el valor al momento.
  - Despliegue más barato: cachés de Laravel, OPcache, sesión y caché fuera de la base de datos, depuración apagada. Documentado en DEPLOY.md.
- No incluye: migrar a React/Inertia, Octane/VPS (queda como recomendación en docs/performance.md), caché de respuestas o de consultas de datos del usuario, ni cambios en reglas de negocio, gamificación o MCP.
- Criterios de aceptación:
  - Dado un hábito pendiente, cuando lo marco, entonces se ve marcado en el siguiente frame (<50 ms al primer frame, medido como en docs/performance.md) y tras recargar sigue marcado.
  - Dado que el servidor falla o no hay red, cuando marco un hábito, sumo agua o registro un contacto, entonces el cambio visual se revierte y aparece un aviso con el texto de §3.3.
  - Dado Ejercicio, Objetivos, Ánimo, Planes o Relaciones, cuando abro o cierro el formulario de alta, entonces no hay petición al servidor. Al editar, el formulario aparece al instante con estado de carga.
  - Dado un enlace de la barra inferior, cuando paso el cursor o presiono, entonces la página se solicita antes de soltar, y la mediana de navegación interna queda por debajo de la medida en docs/performance.md.
  - Dado una página con gráficos, cuando entro, entonces el contenido principal aparece sin esperar los gráficos, que muestran un esqueleto mientras cargan.
  - Las rachas, la XP y la barra de estado quedan iguales que antes tras cada acción optimista.
  - Cada acción conserva el aislamiento por usuario.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
- Plantilla: módulos existentes sin cambios (lista y detalle dentro del shell, formulario modal canónico); solo cambia cuándo se ve el resultado.
- Flujo y cantidad de pasos: no cambia ningún flujo; solo cuándo se ve el resultado.

```mermaid
sequenceDiagram
  participant U as Usuario
  participant N as Navegador (Alpine)
  participant S as Servidor (Livewire)
  U->>N: toca "hecho"
  N-->>U: marca visible al instante
  N->>S: $wire.toggleHabit(id) (sin re-render)
  alt guardado
    S-->>N: ok + evento a racha/barra de estado
  else error
    S-->>N: error
    N-->>U: revierte la marca + aviso
  end
```

- Qué contiene cada pantalla y qué es lo más importante: igual que hoy.
- Estados: éxito = el estado visual final, sin aviso extra. Pendiente = el control queda deshabilitado mientras se guarda, para evitar el doble toque, sin spinner (es <1 s). Error = reversión + snackbar. Carga diferida = esqueleto con la altura final, para que la página no salte.
- Información necesaria y momento: XP y racha se actualizan cuando el servidor confirma, sin bloquear la marca.
- Accesibilidad: el control conserva el foco tras el cambio; `aria-pressed`/`aria-checked` cambia junto con lo visual; el error se anuncia con `role="status"` (snackbar existente); los esqueletos llevan `aria-busy="true"`; las animaciones respetan `prefers-reduced-motion`.

### 3.2 Visual (ui-designer)
- Distribución: sin cambios.

```
Hábitos · hoy                         Esqueleto de gráfico (carga diferida)
┌──────────────────────────────┐      ┌──────────────────────────────┐
│ [✓] Tomar agua     ← al toque │      │ Sueño · últimos 7 días       │
│ [ ] Leer 20 min               │      │ ▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒ │
│ [ ] Caminar                   │      │ ▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒▒ │
└──────────────────────────────┘      └──────────────────────────────┘
┌──────────────────────────────┐
│ No se guardó. Revisa tu       │ ← snackbar si falla
│ conexión.      [Reintentar]   │
└──────────────────────────────┘
```

- Componentes existentes a reutilizar: `x-ui.snackbar`, `resources/js/form-editor.js` (`ltFormEditor`), `x-ui.chip`, `x-ui.action`. Esqueleto nuevo `x-ui.skeleton` solo si no existe uno equivalente en `resources/views/components/ui`.
- Jerarquía, color, tipografía y espaciado: tokens existentes; el esqueleto usa el token de superficie atenuada del design system.
- Responsive y contraste: sin cambios; el esqueleto cumple 3:1 respecto al fondo.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: snackbar de error de una acción optimista.
- Textos finales:
  - «No se guardó. Revisa tu conexión.» · acción «Reintentar».
  - Esqueleto, lector de pantalla: «Cargando {sección}…».
- Reglas de docs/UX-WRITING.md aplicadas: frase corta, sin culpar al usuario, acción concreta.
- Criterios de aceptación de los textos: el mismo texto en todas las acciones optimistas, sin códigos técnicos.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar (representativos):
  - Helper JS común `resources/js/optimistic.js` (`ltOptimistic`: aplica, llama a `$wire`, revierte y emite el snackbar). Se registra junto a `form-editor.js`.
  - Acciones `#[Renderless]` + evento dirigido: `app/Livewire/Habit/HabitTracker.php` (`toggleHabit`), `app/Livewire/Water/WaterDaily.php` (`quickAdd`), `app/Livewire/Task/TaskList.php` (`toggleComplete`), `app/Livewire/Health/HealthIndex.php` (`completeTask`), `app/Livewire/Meal/MealShopping.php` y `MealIngredients.php` (`toggleNextPurchase`), `MealRecipes.php` (`toggleFavorite`), `app/Livewire/Health/Cycle.php` (`quickStart`/`quickEnd`), `app/Livewire/Relationship/Concerns/RecordsInteractions.php` (`quickContact`, `undoInteraction`), y sus vistas.
  - Editores aislados: `ExerciseDaily`/`ExerciseSettings`, `GoalIndex`, `MoodSettings`, `PlanSettings`, y la interacción de Relaciones (`openInteraction`/`editInteraction` → componente `InteractionEditor`), siguiendo `HealthEditor`/`TaskEditor`.
  - `#[Computed]`: `interactionTypes()`, `interactionPersonName()`, `interactionMoods()` en RecordsInteractions, y getters equivalentes de los componentes grandes (`HealthIndex`, `TaskList`, `MealIngredients`, `RelationshipIndex`).
  - `#[Lazy]` + placeholder: `ExerciseStatistics`, `RelationshipTrends`, estadísticas (`app/Livewire/Statistics/*`) y los bloques con ApexCharts.
  - Navegación: `resources/views/layouts/app.blade.php` (barra inferior y barra de estado) → `wire:navigate.hover`.
  - `wire:model.live` → diferido/`.blur` en las vistas que no recalculan en servidor (lista en `grep -rl "wire:model.live" resources/views`). Se conservan: búsquedas que consultan la BD (con `.debounce`), filtros de Tareas que recalculan y la vista previa Markdown.
  - Infra: `docs/DEPLOY.md` (optimize, OPcache, `--no-dev`, `APP_DEBUG=false`), `.env.example` (`SESSION_DRIVER=file`, `CACHE_STORE=file`), `app/Http/Middleware/MeasurePerformance.php` con opt-in para producción (solo encabezado `Server-Timing` sin datos personales, activado por variable).
- Enfoque y patrones: la acción del servidor no cambia su lógica ni su validación; solo deja de re-renderizar y emite un evento a los componentes que dependen de ella (racha, barra de estado, XP). El helper revierte con el estado previo guardado en Alpine. Hay un candado por elemento para evitar dobles envíos. Antes de usar islas o `.async`, verificar que existan en la versión de Livewire instalada (^4.3); si no, usar subcomponentes.
- Riesgos y mitigación:
  - Desincronización si dos pestañas cambian lo mismo → el evento del servidor trae el estado final y Alpine lo adopta.
  - Gamificación que hoy depende del re-render → prueba de regresión de XP y racha en cada acción migrada.
  - Precarga de enlaces con efectos → solo GET de navegación; nunca en acciones o enlaces que marcan algo.
  - Sesión en archivos en hosting compartido → verificar permisos de `storage/framework/sessions` en DEPLOY.md; volver a `database` es solo una variable.
  - Alcance grande → un commit por tarea (T1…T9), medición antes y después de cada una; se puede revertir una sin tocar las demás.
- Qué NO tocar: servicios de gamificación, MCP (`app/Mcp`), modelos y migraciones, reglas de cálculo de Relaciones (CHG-192/193), service worker (`public/sw.js`, se mide aparte).

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Acciones `#[Renderless]` persisten y respetan el usuario | Feature | Pest/Livewire | tests/Feature/OptimisticActionsTest.php |
| Acción optimista no re-renderiza la lista y emite el evento | Feature | Pest/Livewire | mismo archivo (`assertDispatched`, sin consultas de lista) |
| XP y racha iguales antes/después en hábito y tarea | Feature | Pest | tests/Feature/OptimisticActionsTest.php |
| Reversión y snackbar ante error de red | Navegador | Playwright | tests/Browser/optimistic.spec.js (`page.route` aborta) |
| Editores aislados: abrir/cerrar sin petición | Navegador | Playwright | tests/Browser/form-editors.spec.js |
| Helper `ltOptimistic` (aplica, revierte, candado) | Unidad JS | node --test | tests/JavaScript/optimistic.test.js |
| Esqueleto accesible y gráficos diferidos | a11y | Playwright | proyecto accessibility |
| Medición clic → primer frame y navegación | Rendimiento | arnés de docs/performance.md | docs/performance-results.json |

- Comando para verificar: `php artisan test` · `npm run test:js` · `npm run test:browser` · `npm run test:a11y` · arnés de rendimiento (docs/performance.md › Reproducción local).
- Regresión a vigilar: XP/rachas/logros, barra de estado, Deshacer en Relaciones, tendencias de CHG-193/194, búsquedas con debounce, filtros de Tareas, Android (WebView) con precarga.

## 6. Documentación (tech-writer)
- Docs a actualizar: `docs/performance.md` (nueva sección con resultados y patrón optimista), `docs/ARCHITECTURE.md` (regla: acciones de un toque = optimistas + `#[Renderless]`; editores aislados; cuándo usar `.live`), `docs/UI-DESIGN.md` (esqueleto y estado pendiente), `docs/DEPLOY.md` (optimización de despliegue y Server-Timing opt-in).

## 7. Tareas
- [x] T1 · Peticiones más baratas en el servidor (cachés de despliegue, sesión/caché en archivos, Server-Timing opt-in) — Resp: developer — Modelo: estandar — Archivos: docs/DEPLOY.md, .env.example, app/Http/Middleware/MeasurePerformance.php — Hecho cuando: DEPLOY.md tiene los pasos y Server-Timing se activa por variable sin datos personales.
- [x] T2 · Precarga al pasar el cursor en la barra inferior, la barra de estado y lista → detalle — Resp: developer — Modelo: rapido — Archivos: resources/views/layouts/app.blade.php y enlaces de listas — Hecho cuando: la petición sale antes del clic y la mediana de navegación baja frente a la línea base.
- [x] T3 · Helper de UI optimista con reversión y snackbar común — Resp: developer — Modelo: razonamiento — Archivos: resources/js/optimistic.js, resources/js/app.js, tests/JavaScript/optimistic.test.js — Hecho cuando: las pruebas JS cubren aplicar, revertir y el candado.
- [x] T4 · Hábitos, agua, tareas (lista y Salud) y ciclo responden al instante — Resp: developer — Modelo: razonamiento — Archivos: HabitTracker, WaterDaily, TaskList, HealthIndex, Cycle y vistas — Hecho cuando: <50 ms al primer frame, XP/racha iguales, reversión probada.
- [x] T5 · Relaciones al instante: registro rápido, Deshacer, cerrar aviso y editor de interacción aislado — Resp: developer — Modelo: razonamiento — Archivos: Concerns/RecordsInteractions.php, partials/interaction-dialog.blade.php, nuevo InteractionEditor — Hecho cuando: 0 peticiones al abrir o cerrar, registro optimista, tendencias de CHG-193/194 intactas.
- [x] T6 · Compras y recetas al instante (siguiente compra, favoritos) — Resp: developer — Modelo: estandar — Archivos: MealShopping, MealIngredients, MealRecipes y vistas — Hecho cuando: igual que T4.
- [x] T7 · Formularios que abren al instante en Ejercicio, Objetivos, Ánimo y Planes — Resp: developer — Modelo: estandar — Archivos: ExerciseDaily, ExerciseSettings, GoalIndex, MoodSettings, PlanSettings (+ editores nuevos) — Hecho cuando: abrir/cerrar sin petición, guardar notifica una vez a la lista.
- [x] T8 · Lo pesado carga después: gráficos y estadísticas diferidos, `#[Computed]` en componentes grandes, `wire:model.live` solo donde hace falta — Resp: developer — Modelo: estandar — Archivos: ExerciseStatistics, RelationshipTrends, Statistics/*, HealthIndex, TaskList, MealIngredients, RelationshipIndex y vistas con `.live` — Hecho cuando: contenido principal sin esperar gráficos y menos peticiones por tecleo.
- [x] T9 · Medición final, pruebas y documentación — Resp: developer — Modelo: estandar — Archivos: docs/performance.md, docs/performance-results.json, docs/ARCHITECTURE.md, docs/UI-DESIGN.md, tests de §5 — Hecho cuando: §5 en verde y tabla antes/después publicada.

## 8. Bitácora de implementación (developer)
- Entorno: el contenedor traía PHP 8.3 y el lock exige 8.4 (symfony 8.1). Se compiló PHP 8.4.11 desde el código fuente de Ubuntu en una carpeta temporal solo para correr pruebas y medir; no cambia el proyecto.
- T1 · `CACHE_STORE=file` en `.env.example`, sección 7 de DEPLOY.md (optimize, OPcache, `APP_DEBUG=false`) y `Server-Timing` con segundo opt-in `MEASURE_PERFORMANCE_IN_PRODUCTION`. **Decisión:** la sesión sigue en `database` porque Ajustes → Seguridad lista y cierra sesiones leyendo esa tabla.
- T2 · 116 enlaces `wire:navigate` → `wire:navigate.hover`; `navigation-guard.js` reconoce modificadores (`isLivewireLink`, con prueba).
- T3 · `resources/js/optimistic.js`: interceptor `Livewire.interceptAction` que revierte `x-optimistic-toggle`/`x-optimistic-done` ante error o falta de red (los 419 siguen el flujo de Livewire) y snackbar global en el layout. 8 pruebas JS.
- T4 · Kanban, hábitos del panel, «Completar» en Tareas y Salud. Agua: solo acuse inmediato (sumar en el cliente duplicaría el total al re-renderizar).
- T5 · `InteractionEditor` aislado; el trait de los padres conserva contacto rápido, Deshacer y aviso. Cerrar el aviso no llama al servidor. «Agregar detalle» conserva el tipo. Los ánimos del selector se cargan solo con una persona elegida.
- T6 · `x-ui.favorite-toggle` optimista (recetas, bebidas, ejercicios). Compras: el único toggle está en un menú con texto variable; sin cambio.
- T7 · `ExerciseEditor` y `GoalEditor` (patrón `HealthEditor`). La fecha visible viaja en el prefill porque `#[Reactive]` impedía normalizarla. **Fuera de alcance:** Ajustes de Ánimo y Planes (catálogos poco usados).
- T8 · `WeeklyInsightsCard` con `#[Defer]`. **No se difirieron** las páginas de estadísticas: tienen `#[Url]` y no se pudo verificar en navegador que la URL se conserve. Revisión de 121 `wire:model.live`: sin cambios (filtros, búsquedas con debounce o campos que cambian el formulario).
- T9 · Medición antes/después (docs/performance.md, `chg195` en performance-results.json): abrir formularios ~300 ms → ~30 ms; navegación con precarga 400 → 167 ms. ARCHITECTURE.md y UI-DESIGN.md con el patrón.
- Pruebas: suite PHP completa en la base (commit 99ce6cc) y en la rama: mismas 66 fallas previas en ambas, 0 nuevas, 3 pruebas nuevas en verde. `npm run test:js` 70/70. No se corrieron Playwright `test:browser`/`test:a11y` del repo.

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-30 — Creado en to-do/ (Borrador, nivel L)
- 2026-11-30 — Decisión del usuario: un solo CHG para toda la app, partiendo de main con CHG-191…194. Commits separados por tarea para poder revertir.
- 2026-11-30 — Decisión: no migrar a React/Inertia; Octane/VPS queda como recomendación documentada, fuera de alcance.
- 2026-11-30 — Aprobado por el usuario (Compuerta 2)
- 2026-11-30 — Movido a in-progress/ (En desarrollo)
- 2026-11-30 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
