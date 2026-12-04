# CHG-189 · Panel de pared de un vistazo en el celular
**Estado:** Cerrado
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-28 · **Aprobado:** 2026-11-28 · **Cerrado:** 2026-12-02
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: en el celular, el Panel de pared deja de ser una página larga y cabe completo en una sola pantalla, como un planner: anillos de avance, agenda de hoy, lo que sigue, tus 3 prioridades, los hábitos del momento y una franja con ánimo, compras y objetivo. Tocar cualquier bloque abre su detalle. Desde Mi día en el celular hay un botón para llegar a esta vista.
- Cómo comprobarlo tú: abre MiSo en el celular → Mi día → «Ver el día de un vistazo» (o menú › Panel de pared). Todo debe verse sin deslizar; toca la agenda, las prioridades y los hábitos.

## 1. Resumen
<!-- Qué se cambia y por qué (3-5 líneas). Entendimiento aprobado por el usuario. -->
Pedido del usuario el 2026-11-28 a partir de un planner diario que cabe completo en la pantalla del teléfono. Mi día en móvil sigue siendo una columna de tarjetas (CHG-136) y el Panel de pared (`/panel`) ya es una vista de un vistazo, pero por debajo de 768 px solo se apila y obliga a deslizar. Se agrega una composición móvil del Panel de pared que cabe en una pantalla, sin scroll vertical, con bloques de altura fija y «+N». Tocar abre el detalle; no hay casillas pequeñas en el vistazo. Escritorio y tablet no cambian; Mi día solo gana un acceso.

## 2. Producto (product-manager)
- Problema / usuario: en el celular no hay forma de ver el día completo de un golpe; todo exige deslizar y el panel de pared se rompe en una columna larga.
- Incluye: composición móvil (< 768 px) del Panel de pared con anillos (Hábitos, Agua, Tareas, Min. foco), Agenda de hoy, Ahora / Lo próximo (con «Iniciar foco»), Prioridades en orden Eisenhower y Hábitos del momento del día, cada uno con tantas filas como quepan completas y «+N más»; «Actualizar panel» y «Modo noche» en la cabecera y una franja de una línea (ánimo, energía, compras pendientes, objetivo principal); consulta de prioridades compartida con Mi día; acceso desde el hero de Mi día en móvil.
- No incluye: acciones de marcar hábitos o tareas dentro del vistazo; modo ambiente en móvil; cambios en la versión de escritorio/tablet del panel; datos nuevos; cambios de esquema; nuevas hojas o diálogos.
- Criterios de aceptación (Dado/Cuando/Entonces):
  - Dado el Panel de pared a 390×844, 360×740 y 320×640, cuando carga, entonces no hay scroll vertical del documento ni desborde horizontal.
  - Dado el vistazo, cuando se toca la Agenda de hoy, entonces se abre la agenda del día; Hábitos abre la hoja de hábitos; un anillo abre su hoja; cada prioridad y la tarea de «Ahora» abren su ficha; compras, agua y objetivos abren su hoja.
  - Dado un día con más ítems de los que caben, cuando se renderiza, entonces cada lista muestra solo filas completas y «+{n} más» con las que no caben.
  - Dadas tareas vencidas y del día con distintas prioridades, cuando se calculan las prioridades, entonces salen en el mismo orden que en Mi día.
  - Dado el panel a 1440 px, cuando carga, entonces se ve igual que antes.
  - Dado Mi día por debajo de 768 px, cuando carga, entonces el hero ofrece «Ver el día de un vistazo» que lleva a `/panel`.

## 3. UX/UI
<!-- Sin pantallas: escribe "No aplica — motivo" en cada parte. Con UI, approve exige un boceto ASCII en un bloque de código. Si hay flujo, agrega un diagrama en un bloque mermaid. -->
### 3.1 Experiencia (ux-designer)
- Plantilla: Panel de pared (vista general), composición móvil propia.
- Flujo y cantidad de pasos: abrir el panel = 0 pasos para leer el día; 1 toque para cualquier detalle. Desde Mi día, 1 toque.
- Qué contiene cada pantalla y qué es lo más importante: (1) hora, fecha y momento del día; (2) anillos de avance; (3) agenda de hoy y, al lado, ahora/lo próximo y prioridades; (4) hábitos del momento; (5) franja de seguimiento.
- Estados (vacío / carga / error / éxito / validaciones): agenda vacía «Sin tareas con hora hoy»; prioridades vacías «Nada prioritario pendiente»; hábitos vacíos «Sin hábitos en este momento del día»; sin ánimo «—»; los de actualización y error del panel se conservan en el menú.
- Información necesaria y momento de presentación: lo que no cabe se resume con «+N» y se ve al tocar el bloque.
- Accesibilidad de uso (teclado, foco, errores): cada bloque es un `<button>` con nombre accesible completo (p. ej. «Agenda de hoy: 8 elementos. Abrir agenda»); áreas táctiles de 44 px o más; orden de foco igual al visual.

### 3.2 Visual (ui-designer)
- Distribución:

```
Panel de pared (< 768 px, sin scroll)
┌ 14:47  sáb 28 nov · Tarde          [⋮] ┐
│ (◔ 5/8)  (◔ 60%)  (◔ 2/6)  (◔ 20/50)    │
│ Hábitos  Agua     Tareas   Min. foco    │
├ Agenda de hoy ──────┬ Ahora ─────────────┤
│ 08:00 Reunión  ✓    │ 10:30 Diseño UI    │
│ 10:30 Diseño UI     │ Sigue 13:00 Almuer.│
│ 13:00 Almuerzo      ├ Prioridades ───────┤
│ 15:00 Clase         │ 1 Tarea urgente    │
│ 18:00 Gimnasio      │ 2 Tarea B          │
│ +3 más              │ 3 Tarea C    +4    │
├ Hábitos · Tarde  3/5 ────────────────────┤
│ ● Leer ○ Estirar ● Meditar ○ Agua  +1    │
├ 🙂 Ánimo · ⚡3 · 🛒 4 · 🎯 Correr 40%  ───┤
└──────────────────────────────────────────┘   (+) FAB existente

Mi día (< 768 px): hero con [⊞] «Ver el día de un vistazo»
```

- Componentes existentes a reutilizar (ruta): `resources/views/components/ui/icon-action.blade.php`, estilos `.wall-ring` de `resources/css/m3/modules/_wall-panel.css`, hojas de `resources/views/livewire/home/panel/sheets.blade.php`, `x-ui.task-schedule-lock`, `x-ui.fab`.
- Jerarquía, color, tipografía y espaciado (tokens): tokens de `resources/css/m3`; bloques sobre `surface-container-low` con radio y espaciado del panel; títulos en `label-large`, filas en `body-small`, hora en tabular; anillos con los tonos que ya usa el panel.
- Responsive y contraste: solo por debajo de 768 px; altura `100dvh` menos cabecera y área segura; por debajo de ~640 px de alto se oculta primero la franja inferior; textos truncados con elipsis; contraste de superficies existentes.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: títulos de bloque del vistazo, estados vacíos, acceso desde Mi día.
- Textos finales (variables y variantes): «Agenda de hoy», «Ahora» / «Lo próximo», «Sigue», «Prioridades», «Hábitos · {momento}», «{hechos}/{total}», «+{n} más», «Sin tareas con hora hoy», «Nada prioritario pendiente», «Sin hábitos en este momento del día», «{n} compras», «Ver el día de un vistazo».
- Reglas de docs/UX-WRITING.md aplicadas: mayúscula solo inicial, sin punto final en etiquetas, números antes que adjetivos.
- Criterios de aceptación de los textos: plurales correctos con 1 y con varios; ningún texto del panel de escritorio cambia.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar: nuevo `app/Support/DayTaskPriority.php`; `app/Livewire/Home/Dashboard.php`; `app/Livewire/Home/WallPanel.php`; `resources/views/livewire/home/wall-panel.blade.php`; nuevo `resources/views/livewire/home/partials/wall-glance.blade.php`; `resources/css/m3/modules/_wall-panel.css`; `resources/views/livewire/home/dashboard.blade.php` (o el hero `components/game/daily-buddy`, solo el slot de acciones); CSS publicado; pruebas.
- Enfoque y patrones a seguir: la consulta Eisenhower de Mi día pasa a `DayTaskPriority` (lista limitada + total) y la usan Dashboard (5) y WallPanel (3). El vistazo reutiliza `WallPanelData::forToday()` y los estados Alpine del panel (`agendaOpen`, `habitsOpen`, `waterOpen`, `moodOpen`, `goalsOpen`, `shoppingOpen`, `panel-focus`, `openDetail`). Los anillos se calculan una vez y los usan ambas composiciones. La composición móvil se muestra con CSS (< 768 px) y oculta las secciones de escritorio; los límites se aplican en el servidor.
- Riesgos y mitigación: doble DOM → el vistazo es liviano (sin componentes Alpine nuevos); alturas distintas por teléfono → filas `1fr` con `overflow: hidden` y prueba a 320×640; regresión en escritorio → captura a 1440 px y pruebas existentes de WallPanel.
- Qué NO tocar: esquema, `WallPanelData`, hojas y editores del panel, Mi día salvo el acceso y la consulta compartida, gamificación.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Prioridades en orden Eisenhower con vencidas, límite y total | Unit/Feature | Servicio | `tests/Feature/Home/DayTaskPriorityTest.php` |
| El panel renderiza el vistazo con prioridades, agenda limitada y «+N» | Feature | Livewire | `tests/Feature/WallPanelTest.php` |
| Mi día sigue mostrando 5 tareas y ofrece el acceso al vistazo | Feature | Página | `tests/Feature/HomeDashboardTest.php` |
| Sin scroll a 390, 360 y 320 px; filas completas; FAB sin tapar; bloques abren su hoja; axe | E2E | Navegador | `tests/Browser/panel.interaction.spec.js` (`mobile glance fits one screen`) |
| Acceso desde Mi día solo en móvil | E2E | Navegador | `tests/Browser/panel.interaction.spec.js` (`mi día offers the glance only on mobile`) |
| Pruebas existentes a 390 px usan los abridores del vistazo | E2E | Navegador | `tests/Browser/panel.interaction.spec.js` |
- Comando para verificar: `php artisan test --filter='WallPanel|DayTaskPriority|HomeDashboard|DashboardQueryBudget'`, `npx playwright test -c tests/Browser/panel.config.js`, `npm run build` y `git diff --check`.
- Regresión a vigilar: presupuesto de consultas de Mi día; panel de escritorio; hojas y editores del panel.

## 6. Documentación (tech-writer)
- Docs a actualizar: ninguna guía; la bitácora de este CHG con capturas a 390 px.

## 7. Tareas
- [x] T1 · En el celular, el Panel de pared cabe en una pantalla con anillos, agenda, ahora, prioridades, hábitos y franja — Resp: developer — Modelo: estandar — Archivos: resources/views/livewire/home/wall-panel.blade.php, resources/views/livewire/home/partials/wall-glance.blade.php, resources/css/m3/modules/_wall-panel.css, resources/js/wall-panel.js, app/Livewire/Home/WallPanel.php, public/css/app.css, public/js/* — Hecho cuando: a 390, 360 y 320 px no hay scroll y cada bloque abre su hoja.
- [x] T2 · Las prioridades del panel salen en el mismo orden que en Mi día — Resp: developer — Modelo: estandar — Archivos: app/Support/DayTaskPriority.php, app/Livewire/Home/Dashboard.php, app/Livewire/Home/WallPanel.php — Hecho cuando: ambos usan el helper y las pruebas pasan.
- [x] T3 · Mi día en el celular tiene un acceso «Ver el día de un vistazo» — Resp: developer — Modelo: estandar — Archivos: resources/views/livewire/home/dashboard.blade.php — Hecho cuando: el botón aparece por debajo de 768 px y lleva a /panel.
- [x] T4 · Pruebas y capturas — Resp: developer — Modelo: estandar — Archivos: tests/Feature/Home/DayTaskPriorityTest.php, tests/Feature/WallPanelTest.php, tests/Feature/HomeDashboardTest.php, tests/Browser/panel.interaction.spec.js — Hecho cuando: pasan las pruebas de §5 y hay capturas a 390 y 1440 px.

## 8. Bitácora de implementación (developer)

- Vistazo en `partials/wall-glance.blade.php`, visible solo por debajo de 768 px; las secciones de escritorio se ocultan con CSS y el escritorio no cambia (captura a 1440 px igual a la anterior). Los anillos se calculan una vez y los comparten ambas composiciones.
- Ajuste sobre el boceto: en vez de límites fijos (5/3/4), el servidor envía hasta 12 filas de agenda y 8 prioridades, y `wallGlanceList` (`resources/js/wall-panel.js`) muestra solo las que caben completas y suma las ocultas al «+N más». Así un teléfono alto no deja espacio vacío y uno pequeño no corta filas. Los chips de hábitos pasan a una segunda línea oculta en vez de verse cortados.
- «Ahora» lleva «Iniciar foco» y la cabecera «Modo noche» para no perder en el celular acciones del panel; el modo ambiente queda solo para pantallas grandes. En el panel móvil el FAB baja a la esquina (no hay barra inferior) para no tapar bloques.
- `DayTaskPriority` concentra la consulta Eisenhower: Mi día pide 5 y el panel 8.
- Verificado en este entorno: HTML real de `/panel` y `/` renderizado con datos de ejemplo (PHP 8.4 en WASM) y medido con Playwright: sin scroll vertical ni horizontal a 390×844, 360×740 y 320×640; agenda, hábitos, agua y compras abren su hoja; axe sin violaciones en día y noche (se corrigieron tres contrastes); acceso de Mi día visible a 390 y oculto a 1280. `npm run build`, compilación de vistas Blade, `php -l` y `git diff --check` pasan.
- NO ejecutado aquí: PHPUnit y el spec `panel.interaction.spec.js`. El contenedor solo tiene PHP 8.3, el proyecto requiere 8.4 y la versión WASM se cae dentro de PHPUnit. Hay que correrlos en un entorno con PHP 8.4 antes de cerrar.

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-28 — Creado en to-do/ (Borrador, nivel M)
- 2026-11-28 — DECISIÓN: tocar una prioridad abre su ficha (no la agenda); listas adaptables a la altura en lugar de límites fijos.
- 2026-11-28 — Aprobado por el usuario (Compuerta 2)
- 2026-11-28 — Movido a in-progress/ (En desarrollo)
- 2026-11-28 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
