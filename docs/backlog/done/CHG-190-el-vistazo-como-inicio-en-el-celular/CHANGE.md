# CHG-190 · El vistazo como Inicio en el celular
**Estado:** Cerrado
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-29 · **Aprobado:** 2026-11-29 · **Cerrado:** 2026-12-02
**Relacionado:** CHG-189

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: en el celular, al abrir MiSo (Inicio) ves todo tu día en la primera pantalla, con un diseño más cuidado: fecha como título, anillos con ícono, «Ahora» a todo el ancho con tiempo restante y botón de foco, agenda como línea de tiempo, prioridades con su color y chip «Vencida», hábitos con su emoji y la franja de ánimo, compras y objetivo. El compañero y las tarjetas de siempre siguen al deslizar. El Panel de pared en el celular usa el mismo diseño.
- Cómo comprobarlo tú: abre MiSo en el celular; sin deslizar ves el día completo; toca la agenda, una prioridad, ▶ y los hábitos.

## 1. Resumen
<!-- Qué se cambia y por qué (3-5 líneas). Entendimiento aprobado por el usuario. -->
Pedido del usuario el 2026-11-29 tras CHG-189, con una referencia visual (no 1:1) y foco en atención al detalle de UI/UX. Decisiones: Inicio en móvil abre el vistazo (con la barra inferior de la app), se conserva la franja y las prioridades no llevan casillas (tocar abre el detalle). El vistazo pasa a ser un componente compartido por Mi día y el Panel de pared, con datos solo de hoy. Escritorio sin cambios.

## 2. Producto (product-manager)
- Problema / usuario: el vistazo de CHG-189 vive escondido en /panel y su acabado visual es básico (reloj grande que duplica el del teléfono, bloques planos, agenda sin jerarquía, chips pequeños).
- Incluye: vistazo como primera pantalla de Mi día en móvil cuando la fecha es hoy; componente compartido con el panel; rediseño visual (cabecera, anillos, «Ahora» con progreso, agenda en línea de tiempo, prioridades, hábitos con emoji, franja); «day-summary» oculto en móvil; se retira el enlace «Ver el día de un vistazo».
- No incluye: casillas para completar desde el vistazo; cambios en la barra inferior; cambios en escritorio; datos o esquema nuevos.
- Criterios de aceptación (Dado/Cuando/Entonces):
  - Dado Mi día hoy a 390×844, 360×740 y 320×640, cuando carga, entonces el vistazo ocupa la primera pantalla entre la barra superior y la inferior, sin desborde horizontal, y el FAB no tapa ningún bloque.
  - Dado Mi día en otra fecha, cuando carga en móvil, entonces no aparece el vistazo.
  - Dada una tarea en curso, cuando se ve «Ahora», entonces muestra horario, minutos restantes y progreso; ▶ inicia foco con esa tarea.
  - Dado el vistazo en Mi día, cuando se toca agenda, prioridad, hábitos, agua/ánimo, compras u objetivo, entonces lleva a la agenda del calendario, al editor de la tarea, a la tarjeta de hábitos, al registro rápido, a compras y a objetivos.
  - Dado el panel en móvil, cuando se tocan los bloques, entonces abren sus hojas como en CHG-189.
  - Dado escritorio (≥ 768 px), cuando carga Mi día o el panel, entonces se ven como antes.

## 3. UX/UI
<!-- Sin pantallas: escribe "No aplica — motivo" en cada parte. Con UI, approve exige un boceto ASCII en un bloque de código. Si hay flujo, agrega un diagrama en un bloque mermaid. -->
### 3.1 Experiencia (ux-designer)
- Plantilla: Mi día (página de una columna); el vistazo es su primera pantalla en móvil.
- Flujo y cantidad de pasos: leer el día = 0 pasos; cualquier detalle = 1 toque; «⌄ detalle» desliza al compañero.
- Qué contiene cada pantalla y qué es lo más importante: lo que pasa ahora y lo que sigue; luego agenda y prioridades; avance (anillos y hábitos); seguimiento (franja).
- Estados (vacío / carga / error / éxito / validaciones): «Día libre: nada programado», «Sin tareas con hora hoy» (▶ inicia foco libre), «Nada prioritario pendiente», «Sin hábitos en este momento del día», ánimo «—».
- Información necesaria y momento de presentación: «+N más» resume lo que no cabe; el detalle completo está a un toque.
- Accesibilidad de uso (teclado, foco, errores): cada destino es un enlace o botón con nombre completo; color de prioridad con texto accesible; progreso con `role=progressbar` y valores; áreas táctiles ≥ 44 px; sin animación con `prefers-reduced-motion`.

### 3.2 Visual (ui-designer)
- Distribución:

```
Mi día (< 768 px), primera pantalla entre la barra superior y la inferior
Sábado, 28 de noviembre                [⌄ detalle]
Tarde · 1 de 11 tareas hechas
┌ ( ✓ 3/5 ) │ ( 💧0% ) │ ( ☰ 1/11 ) │ ( ◎ 0/120 ) ┐
│  Hábitos     Agua       Tareas      Min. foco      │
└──────────────────────────────────────────────────┘
┌ [Ahora] Clase de cálculo                    (▶) ┐
│ 15:00 – 16:30 · 1 h 12 min restantes            │
│ ▓▓▓▓▓▓▓░░░░░░░░                                 │
└─────────────────────────────────────────────────┘
┌ Agenda de hoy (11) › ┐ ┌ Prioridades (11) ────┐
│ ✓ 08:00 Reunión      │ │ ● Entrega…  [Vencida]│
│ ○ [10:30] Diseño UI  │ │ ● Pagar la tarjeta…  │
│ ◉ [15:00] Clase      │ │ ● Preparar presen…   │
│ ○ [16:30] Revisar PR │ │ ● Agendar cita…      │
│ ○  Sin hora …        │ │    ( +6 más ⌄ )      │
└──────────────────────┘ └──────────────────────┘
┌ 🌿 Hábitos · Tarde                       3/5 ┐
│ (📖 Escribir diario) (🤸 Estirar) (✓ Caminar)│
└──────────────────────────────────────────────┘
(🙂 ⚡3) (🛒 4) (◎ Correr una media m…)      (+)
[Inicio] [Hábitos] [Tareas] [Calendario] [Módulos]
── al deslizar: compañero (hero) y tarjetas actuales de Mi día ──
```

- Componentes existentes a reutilizar (ruta): `components/ui/icon-action.blade.php`, `components/ui/action.blade.php`, `components/ui/task-schedule-lock.blade.php`, anillos `.wall-ring`, `x-ui.fab`, barra `.lt-bottom` de `layouts/app.blade.php`.
- Jerarquía, color, tipografía y espaciado (tokens): fecha `title-large`, subtítulo `body-medium` variante; tarjetas `surface-container-low` con `outline-variant`; actual con `secondary-container`; «Ahora» con el verde del panel; «Vencida» con `error-container`; puntos de prioridad con `error`, `warning`, tonos existentes; radios `corner-medium` y pastillas `corner-full`.
- Responsive y contraste: solo < 768 px; altura con `--lt-topbar-height` y `--md-sys-layout-nav-bar-height` más áreas seguras; con poca altura se oculta primero la franja; AA en día y noche.

### 3.3 Escritura (ux-writer)
- Ubicación y estado: cabecera, «Ahora», listas y franja del vistazo.
- Textos finales (variables y variantes): «{Día}, {d} de {mes}», «{Momento} · {hechas} de {total} tareas hechas», «Ahora» / «Lo próximo», «{inicio} – {fin} · {n} min restantes» / «{h} h {m} min restantes» / «en {n} min», «Agenda de hoy», «Prioridades», «Vencida», «+{n} más», «Hábitos · {momento}», «Ver detalle del día», «Iniciar foco».
- Reglas de docs/UX-WRITING.md aplicadas: mayúscula inicial, sin punto final en etiquetas, números antes que adjetivos.
- Criterios de aceptación de los textos: plurales correctos; «1 de 1 tarea hecha».

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar: nuevos `app/Support/DayGlance.php` y `resources/views/components/home/day-glance.blade.php`; se elimina `resources/views/livewire/home/partials/wall-glance.blade.php`; se modifican `app/Support/WallPanelData.php` (extraer `rowsForDay`), `app/Livewire/Home/{Dashboard,WallPanel}.php`, `resources/views/livewire/home/{dashboard,wall-panel}.blade.php`, `resources/js/wall-panel.js`, `resources/css/m3/modules/{_wall-panel,_home}.css`, CSS/JS publicados.
- Enfoque y patrones a seguir: `DayGlance::fromPanel($data)` sin consultas nuevas y `DayGlance::today()` para Mi día, que reutiliza `WallPanelData::rowsForDay()`; el componente recibe `host` (`home`|`panel`) y resuelve cada destino; Alpine `dayGlanceList` (filas completas) y `dayGlanceNow` (progreso).
- Riesgos y mitigación: consultas extra en Mi día → solo con fecha de hoy y sin crecer por ítem (`DashboardQueryBudgetTest`); regresión del panel → `forToday` intacto y pruebas existentes; alturas variables → prueba a 320×640.
- Qué NO tocar: esquema, barra inferior, hero del compañero, editores, escritorio.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Filas de hoy, actual/siguiente, prioridades y anillos | Feature | Servicio | `tests/Feature/Home/DayGlanceTest.php` |
| Mi día muestra el vistazo hoy y no en otra fecha, con destinos de Mi día | Feature | Livewire | `tests/Feature/HomeDashboardTest.php` |
| `forToday` sin cambios y vistazo del panel con sus hojas | Feature | Livewire | `tests/Feature/WallPanelTest.php` |
| Presupuesto de consultas de Mi día | Feature | Página | `tests/Feature/DashboardQueryBudgetTest.php` |
| Vistazo del panel en móvil | E2E | Navegador | `tests/Browser/panel.interaction.spec.js` |
- Comando para verificar: `php artisan test --filter='DayGlance|HomeDashboard|WallPanel|DashboardQueryBudget|DayTaskPriority'`, `npx playwright test -c tests/Browser/panel.config.js`, `npm run build`, `git diff --check`.
- Regresión a vigilar: Mi día en escritorio, presupuesto de consultas, panel en escritorio y móvil.

## 6. Documentación (tech-writer)
- Docs a actualizar: ninguna guía; bitácora con capturas.

## 7. Tareas
- [x] T1 · Datos del vistazo solo de hoy, compartidos por Mi día y el panel — Resp: developer — Modelo: estandar — Archivos: app/Support/DayGlance.php, app/Support/WallPanelData.php, app/Livewire/Home/Dashboard.php, app/Livewire/Home/WallPanel.php — Hecho cuando: ambos hosts reciben el mismo arreglo y forToday no cambia.
- [x] T2 · Componente del vistazo con el nuevo diseño y destinos por host — Resp: developer — Modelo: estandar — Archivos: resources/views/components/home/day-glance.blade.php, resources/js/wall-panel.js, resources/css/m3/modules/_day-glance.css, resources/css/m3/modules/_wall-panel.css, tests/JavaScript/wall-panel.test.js — Hecho cuando: boceto implementado, axe sin violaciones en día y noche.
- [x] T3 · En el celular, Inicio abre con el vistazo — Resp: developer — Modelo: estandar — Archivos: resources/views/livewire/home/dashboard.blade.php, resources/views/livewire/home/wall-panel.blade.php — Hecho cuando: cabe entre barras a 390, 360 y 320 px y escritorio no cambia.
- [x] T4 · Pruebas y capturas — Resp: developer — Modelo: estandar — Archivos: tests/Feature/Home/DayGlanceTest.php, tests/Feature/HomeDashboardTest.php, tests/Feature/WallPanelTest.php, tests/Browser/panel.interaction.spec.js — Hecho cuando: pruebas escritas, medidas y capturas registradas en la bitácora.

## 8. Bitácora de implementación (developer)

- `DayGlance` arma los datos del vistazo. `fromPanel()` reutiliza lo que el panel ya consultó; `today()` usa `WallPanelData::agenda($día, 1)`, extraído de `forToday()` sin cambiar su resultado, y los helpers compartidos `timeBlock`, `currentTask` y `nextTasks`. `today()` hace 18 consultas fijas que no crecen por ítem; Dashboard solo lo calcula con la fecha de hoy.
- `<x-home.day-glance host="home|panel">` reemplaza al parcial de CHG-189. En Mi día lleva a Calendario, a las tarjetas (`#home-habits`, `#home-tasks`, `#home-quick`, `#home-detail` en el hero), a compras y a objetivos; en el panel abre sus hojas. Prioridades y «Ahora» abren el editor de tareas compartido; ▶ inicia foco con la tarea.
- Diseño en `_day-glance.css`:
  - cabecera con la fecha como título;
  - anillos con ícono y separadores;
  - «Ahora» a todo el ancho, con tiempo restante y progreso (`dayGlanceNow` y `glanceNowState`, con pruebas JS);
  - agenda en línea de tiempo y prioridades con punto de color y chip «Vencida»;
  - chips de hábitos con su emoji y franja;
  - modo compacto por debajo de 780 px de alto; por debajo de 700 px se oculta la franja.
- Verificado aquí, con `/` y `/panel` reales renderizados (PHP 8.4 en WASM) y medidos con Playwright a 390×844, 360×740 y 320×640, en tema claro y oscuro (y noche del panel):
  - el vistazo cabe sobre la barra inferior y no desborda a lo ancho;
  - el FAB no tapa bloques;
  - las listas muestran solo filas completas;
  - axe no reporta violaciones; se corrigió el contraste del contador y de «+N más».

  En escritorio el vistazo queda oculto y el resumen visible. `DayGlance::today()` coincide con `fromPanel()` en todos los totales. Pasan `npm run test:js` (61/61), `npm run build`, `view:cache`, `php -l` y `git diff --check`.
- Hallazgo previo, no de este cambio: a 320 px `.home-chip` (registro rápido) desborda a lo ancho en las tarjetas de Mi día.
- 2026-11-30, a pedido del usuario: letra más pequeña para ver más. La tipografía baja un escalón (filas de .7rem a .72rem, mínimo .65rem) y se compactan las alturas: agenda de 22 px, prioridades de 36 px, chips de 34 px y pastillas de 40 px (32/30 px en modo compacto). También se corrige `font: inherit` en enlaces y botones del vistazo, que anulaba los tamaños de cada clase; ahora va con `:where()` y especificidad cero.

  Filas visibles (agenda/prioridades): 390×844 pasa de 5/3 a 7/4; 360×740, de 4/2 a 6/4; 320×640, de 3/1 a 4/3. Sigue cabiendo entre las barras, el FAB no tapa bloques y axe no reporta violaciones en claro, oscuro y noche.
- NO ejecutado aquí, porque el contenedor no tiene PHP 8.4 nativo: PHPUnit (`DayGlance|HomeDashboard|WallPanel|DashboardQueryBudget|DayTaskPriority`) y `npx playwright test -c tests/Browser/panel.config.js`. Hay que correrlos antes de cerrar este CHG y CHG-189.

## 9. Preguntas abiertas, decisiones e historial
\g<0>
- 2026-11-29 — Aprobado por el usuario (Compuerta 2)
- 2026-11-29 — Movido a in-progress/ (En desarrollo)
- 2026-11-29 — Implementación terminada → En verificación
- 2026-11-30 — Reabierto: Letra más pequeña para ver más filas en el vistazo
- 2026-11-30 — Implementación terminada → En verificación
- 2026-12-02 — Cerrado por el usuario (Compuerta 3) → done/
