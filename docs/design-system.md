# Sistema de experiencia de MiSo

## Dirección

La interfaz se comporta como una cabina serena: alta densidad de información, jerarquía clara y pocas decoraciones sin función. Material 3 aporta tokens, color, forma y estados; Bootstrap queda limitado a utilidades de transición y grids existentes.

## Tipografía

La interfaz web y los mockups usan Nunito, alojada localmente, en pesos 400, 500, 600 y 700. La familia se define en el token `--md-sys-typescale-font-family`; iconos y código conservan sus fuentes específicas.

## Anatomía de un módulo

1. `x-module-shell` genera la identidad del módulo desde `config/modules.php`.
2. `x-module-tabs` representa vistas con rutas reales y conserva únicamente los query params declarados por el módulo.
3. `x-action-bar` contiene navegación temporal, filtros principales y acciones de creación.
4. `.md-module-workspace` divide contenido principal y rail contextual.
5. `x-context-widget` contiene resúmenes, calendarios o accesos relacionados; no debe duplicar la lista principal.
6. `x-empty-state` unifica pantallas sin datos y debe incluir una siguiente acción cuando exista.

### Identidad en la barra superior

La identidad de la pantalla vive **una sola vez**, en la barra superior: botón de menú → icono del módulo → título.

- El icono del módulo va inmediatamente a la derecha del botón de menú, dentro de un contenedor redondeado con fondo tonal del acento del módulo (`color-mix` del acento sobre `--md-surface-lowest`) y el glifo en el color de acento.
- El título de la barra es el título de la pantalla. Si la vista pertenece a una entidad, la incluye: `Combustible · Mazda 3`, `Camila Rojas`.
- No se repite el título dentro del contenido: no hay bloque de encabezado con icono, título grande ni subtítulo descriptivo debajo de la barra. El contenido empieza con las pestañas o las métricas; el regreso de un detalle sigue la [navegación de detalle](#navegación-de-detalle) y nunca ocupa una fila propia.
- Los datos que antes iban en el subtítulo y que sí aportan información (fecha del registro, placa, periodo) se trasladan a un control o métrica visible, nunca a texto decorativo.
- En móvil se conserva el mismo orden; el icono se reduce a 36 px y el título se trunca con elipsis.

Referencia visual: macro `shell` en `docs/mockup-system/components/life-shell.html.jinja` (clase `.lt-topbar__icon`).

## Categorías y color de módulo

Cada módulo tiene un color de énfasis simbólico (`--lt-accent`) que se usa en su pantalla y en su ítem del menú lateral; los módulos de una misma categoría comparten familia de color. Tokens en `resources/css/m3/tokens/_tokens.css` (`[data-module]` → `--md-module-accent`); cada ítem de `modules.navigation` declara su `module`. Referencia visual en `docs/mockup-system/project-assets/mockups.css`.

| Categoría | Módulos y acento |
| --- | --- |
| Vista general | Mi día #3949AB · Estadísticas #3949AB · Ajustes #5B5F97 |
| Salud y cuerpo | Salud #C62828 · Ejercicio #E65100 · Hidratación #0277BD · Comidas #558B2F |
| Hábitos | Hábitos #2E7D4F · Hábitos a evitar #8A5A00 |
| Productividad | Tareas #2F53C8 · Pomodoro #4527A0 · Objetivos #00786E |
| Vida personal | Diario #6A1B9A · Relaciones #8E24AA · Planes #AD1457 · Ánimo y energía #7B1FA2 |
| Vehículos | Vehículos #455A64 |

## Reglas de navegación

- Una vista funcional equivale a una ruta; no se usan pestañas para alternar contenido importante solo en memoria.
- Los enlaces preservan estado compartible con nombres estables: `date`, `week`, `period`, `status`, `category` y equivalentes registrados.
- Un módulo con una sola vista no muestra pestañas.
- Los ajustes específicos pertenecen al módulo. Ajustes generales conserva perfil, seguridad y preferencias transversales.
- Las rutas históricas se mantienen como redirects cuando cambia la URL canónica.

### Navegación de detalle

Regla transversal para producción y mockups: **el regreso de una vista de detalle está integrado en la navegación existente; nunca añade una fila solo para «Volver».**

- **Detalle con pestañas** (persona, vehículo): `x-module-shell` recibe `:tabs` y `:back`. La fila de pestañas empieza con un icon button ← de 44 px (`aria-label="Volver a <destino>"`, `title` igual), seguido de un divisor vertical de 1 px y las pestañas del detalle, que reemplazan a las del módulo en esa pantalla. En móvil las pestañas se desplazan en horizontal y el ← queda fijo.
- **Detalle sin pestañas** (plan, objetivo, catálogo): `x-module-shell` recibe solo `:back` y el ← aparece en la barra superior, antes del ícono del módulo.
- **Vistas hermanas** alcanzables desde las pestañas del módulo (ajustes, semanal, calendario) no llevan regreso: las pestañas ya lo resuelven.
- **No permitido**: enlace de texto «Volver a…» en una fila propia, acción «Volver» dentro de ⋮ o del menú de acciones, y navegación de pestañas hecha a mano por módulo.
- Referencias: `resources/views/components/module-tabs.blade.php` (prop `back`), `App\Support\Ui\Tabs\PersonTabs` y `VehicleTabs`; en mockups, `detail_nav()` y `shell(back=…)` de `life-shell.html.jinja`.

## Tema claro y oscuro

- La preferencia del usuario (`system`, `light`, `dark`; por defecto `system`) vive en `users.theme_preference` y se cambia desde Ajustes → Perfil (tarjeta «Apariencia», debajo de «Perfil público») y desde el menú del avatar, ambos con `x-theme-picker`.
- `partials/theme-init` fija `data-theme="light|dark"` en `<html>` antes del primer pintado; `resources/js/theme.js` lo mantiene al cambiar la preferencia, el modo del dispositivo o tras `wire:navigate`, y emite `miso:theme`.
- El tema oscuro solo redefine tokens en `:root[data-theme='dark']` (`resources/css/m3/tokens/_tokens.css`). Los componentes usan tokens `--md-sys-*`, `--md-custom-*` y `--md-accent-*`; no se añaden colores hex fijos por tema en componentes. Los acentos de módulo son más claros en oscuro para cumplir contraste AA como texto e icono.
- Los gráficos leen tokens al crearse: se repintan al recibir `miso:theme`.

## Responsive y accesibilidad

Existe **un solo marco de aplicación para todos los anchos**. No hay variante por dispositivo: ni capa de vistas paralela, ni detección de user-agent, ni una clase que JavaScript alterne para simular un breakpoint. El ancho del viewport es el único interruptor, y quien lo lee es el CSS. JavaScript decide comportamiento (qué hace el botón de menú, qué etiqueta accesible le corresponde), nunca visibilidad.

- Desde 1200 px, el workspace usa contenido flexible más un rail de 320 px.
- Desde 1024 px, la barra lateral se muestra expandida y puede colapsarse a raíl.
- Entre 768 y 1023 px, la barra lateral se queda en raíl y el rail contextual baja, con hasta dos widgets por fila.
- Por debajo de 768 px, la barra lateral se superpone, los destinos principales bajan a la barra inferior, todo fluye en una columna y las pestañas tienen desplazamiento horizontal.
- La barra de estado de escritorio permanece fija al borde inferior de la ventana y arranca donde empieza el contenido, incluso en pantallas cortas o con paneles abiertos. El contenido conserva espacio inferior para no quedar tapado. En móvil se oculta; la barra de destinos mantiene su propio espacio.
- El marco se sirve con `viewport-fit=cover`, así que todo lo que toca un borde devuelve el notch y la barra de gestos con los tokens `--lt-safe-*`.
- Controles interactivos nuevos: mínimo 44 px, foco visible, etiqueta accesible y contraste AA.
- El contenido debe seguir siendo operable con `prefers-reduced-motion`.

## Capas del sistema

El CSS se organiza en `resources/css/m3` con dependencias unidireccionales. Cada capa puede consumir las anteriores y ninguna puede depender de una posterior.

| Capa | Directorio | Contenido |
| --- | --- | --- |
| 1. Tokens | `tokens/` | Color, tipografía, espacio, forma, elevación, movimiento, breakpoints y z-index. |
| 2. Primitives | `primitives/` | Botón, icon button, campo, chip, card, badge, progress y tratamiento de foco. |
| 3. Patterns | `patterns/` | Búsqueda y filtros, métricas, listas, diálogos, hojas, snackbars y estados de datos. |
| 4. Archetypes | `archetypes/` | Layout, navegación, shell y composición de arquetipos de pantalla. |
| 5. Modules | `modules/` | Estilos exclusivos de un dominio que componen las capas anteriores. |

Los archivos de módulo no redefinen selectores base. Los overrides heredados están inventariados en `resources/ui/css-layer-baseline.json` y se retiran al migrar cada módulo. `tests/Feature/Ui/CssLayerContractTest.php` verifica el orden de importación, la ausencia de dependencias hacia capas posteriores y que no se agreguen overrides nuevos.

El prefijo de clases del sistema es `md-`. La API Blade de los componentes canónicos vive en el namespace `x-ui.*`.

## Variantes semánticas admitidas

Las diferencias legítimas se expresan eligiendo una variante enumerada, nunca redefiniendo estructura o estilo en la vista.

- **Énfasis de acción**: `filled` (acción primaria única por contexto), `tonal`, `outlined`, `text`.
- **Tono semántico**: `neutral`, `primary`, `success`, `warning`, `danger`, `info`.
- **Tamaño de acción**: `sm`, `md`, `lg`.
- **Estado de control**: `normal`, `hover`, `focus-visible`, `pressed`, `disabled`, `loading`, `error`.
- **Estado de datos**: `initial`, `loading`, `content`, `empty`, `filtered-empty`, `error`.
- **Arquetipo de pantalla**: `list`, `detail`, `dashboard`, `daily-log`, `settings`, `guided-flow`.

Un componente canónico solo acepta propiedades semánticas y slots; no acepta colores, paddings ni tamaños arbitrarios.

## Incorporar un token o una variante

1. Comprobar que la necesidad no se resuelve con un token o variante existente.
2. Confirmar que existe al menos un caso real que la consuma; no se agregan variantes especulativas.
3. Declarar el token en `resources/css/m3/tokens/_tokens.css` o la variante en la capa que le corresponde.
4. Añadir el caso al catálogo interno para que quede documentado y cubierto por las pruebas visuales.
5. Registrar la variante en la lista anterior y consumirla desde la pantalla.

Los valores calculados que no pueden expresarse con variantes discretas se transmiten mediante las custom properties declaradas en `config/ui-conformance.php`; cualquier otra declaración `style` incumple la conformidad.

## Conformidad

- `php artisan ui:conformance` compara las vistas Blade contra el contrato y contra el inventario de deuda de `resources/ui/conformance-baseline.json`.
- `php artisan ui:conformance --list` enumera cada desviación con archivo, línea, regla y región.
- `php artisan ui:conformance --update-baseline` regenera el inventario; solo debe reducirlo.
- Las excepciones duraderas se declaran en `config/ui-conformance.php` con motivo y alcance, nunca como comentarios dispersos.

## Sin banner de módulo

Las pantallas no llevan banner (`md-module-header`). La identidad vive en la barra superior (`x-module-shell` envía el `title` de detalle, como el nombre de una persona, a esa barra) y el `<h1>` queda oculto para lectores de pantalla. Las acciones de crear son el FAB, las secundarias van al menú ⋮ y la navegación temporal o los filtros de período van en el slot `controls`, nunca en `actions`.

## Acciones de creación

Regla transversal y obligatoria para producción y mockups: **el FAB canónico es el acceso principal para crear, registrar o agregar elementos. Por defecto, abre el modal de formulario estándar sobre la pantalla actual.** La variante del compañero aprobada en CHG-100 se describe a continuación.

- **Variante del compañero (CHG-100)**: el mismo `x-ui.fab` puede presentar `x-ui.companion-chat` según el ajuste personal; sin colección o en modo tradicional conserva el FAB habitual. El chat permite los registros rápidos aprobados de Tareas, Agua y Ánimo; «Más opciones» y las acciones complejas abren los formularios canónicos. En Tareas también permite consultar/ordenar la lista y actuar sobre una propuesta validada por el servidor. No añade otro punto flotante ni habilita formularios inline arbitrarios en otros módulos.
- **Captura rápida (CHG-221)**: el diálogo de creación puede abrir con un renglón `x-ui.quick-capture` encima del formulario; llena los mismos campos, que siguen visibles y editables, y muestra chips para confirmar o quitar lo entendido. Es la única pieza para escribir en un renglón; la sintaxis vive en [docs/QUICK-CAPTURE.md](QUICK-CAPTURE.md).
- **Componente único**: `x-ui.fab` (o `x-module-actions`, que lo renderiza como acción `primary`). En mockups, la macro `fab()` de `life-shell.html.jinja`. Posición, espaciado, tamaño, estados y responsive viven solo ahí; ningún módulo los redefine.
- **Escritorio**: FAB extendido, rectángulo redondeado con ícono y texto de la acción en infinitivo + objeto: «Registrar evento», «Agregar objetivo», «Crear receta».
- **Móvil (< 768 px)**: solo ícono, con `aria-label` igual al texto; se sitúa por encima de la barra inferior.
- **Varias opciones**: las creaciones alternativas del mismo contexto se despliegan desde el FAB (menú FAB) con el mismo patrón visual. En `x-module-actions`, marca la secundaria con `'create' => true`; en `x-ui.fab`, pásalas en `actions`. Las acciones secundarias de módulo (archivar, navegar, configurar) van al menú ⋮.
- **Menú de tabla**: el ⋮ del encabezado de una tabla de gestión ofrece también las altas existentes de esa tabla. Cada opción usa el mismo destino que el FAB. El FAB y la variante del compañero conservan sus accesos.
- **FAB dividido** (`:split="true"`): un solo FAB de 56 px con radio 16 px, sombra única y dos zonas: acción principal con su padding completo y zona de 50 px con chevron de .95rem, separadas por un divisor de 1 px. El menú se despliega hacia arriba, por encima del FAB. En móvil no hay split: un único FAB de ícono despliega hacia arriba todas las opciones, incluida la principal. Posición y medidas salen solo de los tokens `--md-sys-fab-*` (`offset-inline`, `offset-block`, `height`, `radius`, `padding-inline`, `icon-size`, `split-toggle-width`, `split-icon-size`, `menu-gap`); ninguna pantalla los define.
- **Jerarquía**: se teletransporta a `<body>` con `--md-sys-z-fab-floating`; queda sobre acordeones, menús, ⋮ y paneles, bajo los diálogos, y se oculta mientras hay un modal abierto.
- **Estados**: hover, foco visible, presionado y deshabilitado vienen del componente.
- **Excepción: documentos de inventario de varias líneas (Compras, Conteo físico y Ajuste).** El mismo FAB o menú abre una pantalla de documento, no un modal. Reutiliza el arquetipo de Nueva compra: cabecera, grilla de líneas en escritorio, tarjetas de líneas en móvil y acciones del documento en su pie.
- **Detalle de documentos:** usar `x-ui.document-header` para agrupar ruta, título, estado existente y acciones. Mostrar split solo si hay una acción principal real; lo destructivo va en un menú con confirmación. No inventar exportaciones ni estados. La ruta preserva el contexto del listado y no se trunca en móvil.
- **Enlaces de entidades en Comidas:** `miso-entity-link` usa el acento del módulo y subrayado solo al enfocar o pasar el cursor. Se aplica al nombre que efectivamente abre el detalle, no a texto simple ni a controles.
- **Menús:** sitúa las acciones destructivas al final. El menú marca con un borde superior la transición desde acciones normales a destructivas, sin duplicar un separador existente. Se mantiene el tono de peligro y la confirmación según el impacto.
- **Acciones de línea en documentos de inventario:** «Agregar» vive una sola vez debajo de las líneas, antes de las acciones del documento; no se repite en la cabecera ni ocupa un bloque sobre la grilla. Una opción de agregar en grupo acompaña al agregar manual en la misma zona y abre el selector canónico solo al solicitarla. El conteo conserva una fila por ingrediente y su cantidad capturada aunque aparezca en varios grupos. La verificación en navegador debe comprobar el orden de la grilla y los botones, y agregar dos grupos superpuestos en escritorio y móvil.
- **Conteo por envase:** mantiene el campo directo y abre controles solo dentro de la fila elegida. No agrega una columna, no cambia la unidad del ingrediente y no abre otro documento. Los porcentajes parciales se reflejan como aproximaciones. Verificar el acceso a Aplicar en móvil con el pie fijo y que la fila guarde la estimación en el documento.
- **Destino**: al activarse abre `x-ui.form-dialog` (ver abajo) sin navegar a otra vista, salvo la excepción documental anterior. Editar un elemento reutiliza el mismo modal.
- **No permitido**: botones `filled`/`tonal`/`outlined` sueltos en el encabezado o en secciones para crear, `x-ui.dialog` o `md-dialog` artesanales para formularios de alta, y páginas dedicadas de creación fuera de la excepción documental. Los estados vacíos pueden repetir la acción como recuperación. `php artisan ui:conformance` lo vigila con la regla `create-action-pattern`.

## Modales con formulario

Componente: `x-ui.form-dialog` con `x-ui.form-dialog-section`. Campos: `x-ui.field`, `x-ui.select`, `x-ui.textarea` y `x-ui.multi-select`, todos con prop `icon` opcional.

En los editores aislados de Salud y Tareas, la visibilidad y los borradores se controlan en Alpine (`ltFormEditor`): abrir o cerrar no requiere una petición. `x-ui.form-dialog` admite `state` y `title-expression`; el modo existente con `open` sigue disponible para los demás módulos. La edición muestra primero la superficie con carga/error y obtiene el registro en el componente hijo; guardar valida en el servidor y notifica a la lista. Usa `wire:model` para campos sin dependencias de servidor. `x-ui.multi-select` admite `:live="false"` para diferir sincronización y `model-expression` para un borrador Alpine que solo se envía al aplicar filtros. El formulario admite `validation-state="submitted"` para reiniciar visualmente los errores de un borrador sin otra petición. Los campos admiten `label-expression` cuando su etiqueta depende de ese estado local. Consulta [el diagnóstico y las mediciones](performance.md) antes de extender este patrón a otro módulo.

Patrón común y obligatorio para todo modal que crea o edita información, y destino de todo FAB de creación. Usa secciones cuando el formulario tiene más de un grupo de campos.

- **Cabecera** separada del contenido por una línea divisoria. En orden: control del panel de secciones (solo si hay secciones), ícono de contexto, título, acciones opcionales de cabecera, expandir/restaurar y cerrar. El título nunca se oculta.
- **Panel de secciones** a la izquierda para formularios largos (por ejemplo: Información básica, Detalles adicionales, Archivos y adjuntos, Resumen). Es un menú, no un wizard: se entra a cualquier sección sin completar la anterior, sin números, progreso ni subtítulos. En escritorio es colapsable; al contraerlo solo desaparece la navegación y el formulario gana ancho. En móvil (< 768 px) no se colapsa: pasa a una franja horizontal siempre visible bajo la cabecera, con scroll horizontal local, una sola fila y la sección activa a la vista (CHG-108).
- **Información básica** contiene solo los datos esenciales; notas, contexto y adjuntos van en las demás secciones.
- **Footer** separado por una línea divisoria: `Cancelar` (text) completamente a la izquierda y `Guardar` (filled) completamente a la derecha. Sin otras variantes de texto.
- **Expandir** ocupa casi todo el viewport manteniendo el overlay; no usa el fullscreen del navegador. Restaurar conserva los datos y la sección activa.
- Se cierra con la ×, Cancelar, clic en el overlay o Esc.
- Las directivas con efectos externos (`md-surface`, `dirty-guard` y `dialog-viewport`) omiten la clonación especulativa de Alpine durante el morph de Livewire mediante `Alpine.skipDuringClone`. Solo el DOM real adquiere bloqueos de scroll, listeners y registros de navegación; cerrar un formulario no deja bloqueada la pantalla. La capa de una confirmación se ordena por activación, por encima del formulario que la abrió. Los diálogos nativos de error HTTP de Livewire conservan su propio foco y Escape antes de volver al formulario subyacente.
- En móvil, cabecera y acciones permanecen fuera del scroll; solo se desplaza el contenido central. La capa usa la altura y el desplazamiento de `visualViewport` mientras está abierta, con respaldo `100dvh`, y respeta las áreas seguras. El teclado no debe desplazar las acciones fuera del área visible. Este ajuste no cambia las dimensiones de escritorio.
- **Selección de opciones cortas** (días de la semana, síntomas, escalas 1-5): `x-ui.choice-chips` (variantes `pill` y `round`), enlazado a una propiedad de Livewire (arreglo con `multiple`, valor simple sin él). Cada opción es un botón con `aria-pressed` y mínimo 44 px; no se usan checkboxes sueltos para estas listas. Los horarios se eligen con un selector de hora por fila (`type="time"`) y «Agregar hora», nunca con texto libre. Los errores se agrupan por sección con `error` en `:sections`; no se esconden detrás de `<details>`.
- `submit-action` conserva el guardado Livewire habitual. Para borradores Alpine que deben enviarse juntos, `submit-expression` declara la expresión de envío en el formulario; el servidor sigue validando y calculando los valores persistidos.

El editor individual de Tareas usa Información básica, Privacidad, Programación, Recordatorios y Relacionado, con propiedades editables a la derecha (apiladas en pantallas estrechas). Una tarea existente abre en consulta y el botón «Editar», con etiqueta visible y lápiz, activa los campos y la escritura Markdown en una sola acción; la consulta conserva Vista previa y durante la edición se puede volver a ella manualmente. Los cambios de ambas áreas forman un único borrador: Guardar los aplica y vuelve a consulta; Cancelar, cerrar, overlay o Esc descartan y cierran. El FAB dividido abre Nueva tarea o Crear múltiples tareas; la creación múltiple conserva un borrador independiente, un título por línea y campos comunes, sin Estado ni Recurrencia. La columna incorpora [Foco vinculado a tareas](integrations/task-focus.md) cuando la base tiene la migración requerida. El [mockup de Tareas](mockup-system/dist/tasks.html) es una referencia visual.

En el Calendario de Tareas, la cabecera agrupa fecha y vista en la primera fila; navegación, Ahora y Filtros en una segunda fila delimitada por divisores sutiles. La fecha usa icono de calendario y negrita, con divisor vertical antes de la vista. En móvil el selector canónico presenta «Vista:» junto al valor en una pastilla tonal de 44 px; en escritorio se muestran las opciones como botones. Filtros reutiliza `x-ui.action` outlined con fondo tonal y `x-ui.badge` circular dentro del botón; Ahora usa la variante tonal. Los filtros aplicados ocupan un bloque independiente con etiqueta visible y chip outlined removible. Estos acabados son propios de la cabecera y no modifican los campos de formulario globales. La selección de tipos se aplica con Filtrar y se guarda en el navegador por cuenta. Hábitos permite elegir cada hábito desde su editor, Reservas presenta los bloques de estudio, Evaluaciones muestra los hitos académicos con fecha propia y Salud se activa explícitamente para ver eventos y periodos registrados; cerrar descarta la selección provisional. Las tareas usan el color de su categoría y la sección Sin fecha ofrece búsqueda y acciones de programación, estado y edición mediante el editor compartido.

En móvil, los controles de esa cabecera conservan 44 px de área táctil y dibujan su superficie en los 32 px centrales; así disminuye su peso visual sin reducir el área de toque. El icono de fecha mide 18 px y la tarjeta conserva 12 px de padding lateral. El texto «Filtros aplicados» se omite en móvil: basta el icono y el chip «Ocultos: {tipos}». Todos los tipos están activos por defecto; el chip y el contador solo aparecen si hay exclusiones, incluidas las guardadas por la persona. Limpiar restaura todos los tipos y elimina esa indicación.

La barra superior móvil agrupa búsqueda, ajustes, notificaciones y perfil en cuatro celdas contiguas de 44 px. Los tres glifos comparten tamaño; la imagen o iniciales del perfil ocupan un círculo visual de 28 px dentro de su control. No se acumulan márgenes del avatar y separaciones distintas entre búsqueda y el resto. La identidad del módulo usa un icono compacto de 28 px y el título aprovecha el espacio restante.

Las variantes `sm` y `lg` de `.md-btn-icon` no heredan el padding de los botones de texto: el ancho declarado debe incluir todo el control. Esa herencia forzaba 64 px de ancho en la campana aunque el marco declarara 44 px.

### Compañeros y registro de hábitos

- Los guardianes de módulo, el compañero de bienvenida de Mi día y el compañero de foco sitúan el mensaje a la izquierda y el personaje a la derecha en sus composiciones horizontales; la punta del globo apunta al personaje. La variante vertical del escenario de Pomodoro conserva el personaje sobre el mensaje y la punta superior.
- En Hábitos, el guardián recibe el progreso de la fecha consultada mediante `displayProgress` reactivo (`done`, `total`), reutilizando `x-ui.progress`. El padre es la fuente del conteo y las actualizaciones no dependen del refresco periódico del consejo. Sin guardián se conserva la tarjeta orientadora con progreso.
- La navegación diaria de Hábitos muestra anterior, fecha centrada en negrita con icono de calendario y siguiente, sin «Hoy» ni selector emergente. Reutiliza las acciones y la fecha de URL; el calendario contextual permite saltar a un día concreto.
- El guardián de Hábitos ubica «Otro consejo» en el encabezado y el progreso en una franja integrada a todo el ancho del pie, sin otro recuadro blanco. Solo el mensaje tiene globo. `displayDate` reactivo distingue hoy de otras fechas: fuera de hoy se muestra un resumen neutro del cumplimiento consultado y se omiten Otro consejo y la sugerencia actual; la ficha del personaje sigue disponible. La composición se conserva en el lateral de escritorio.
- Los grupos por franja usan una cabecera táctil, un divisor entre cabecera y contenido y separadores sutiles entre hábitos. «Empezar rutina» pertenece al contenido desplegado. Las estadísticas detalladas mantienen su ubicación en el panel contextual de escritorio.

### Campos (outlined, Material Design 3)

Base visual de **todos** los formularios, no solo de los modales:

- Borde de 1 px, radio 8 px, altura 56 px (textarea desde 120 px).
- El label va sobre el borde e interrumpe el outline; no se coloca como texto separado encima del campo.
- Ícono inicial opcional; los select muestran chevron propio.
- Estados: hover (borde on-surface), focus (borde 2 px del acento y label del mismo color), error (borde, label y ayuda en rojo), disabled (opacidad .38).
- Obligatorio: asterisco rojo junto al label.
- **Formulario modal** (`x-ui.form-dialog`): `closeExpression` permite centralizar el cierre en el cliente; el slot opcional `actions` reemplaza las acciones predeterminadas. En el registro de bebidas, el descarte se confirma dentro de la misma superficie modal, conservando los datos y el foco.
- **Select con buscador** (`x-ui.combobox`): recibir foco no abre la lista. Clic/toque en el campo o su flecha alterna la apertura; escribir o usar las flechas del teclado abre. Seleccionar, pulsar fuera, Tab o salir del campo cierra y restaura la etiqueta seleccionada. Escape cierra primero la lista sin cerrar el diálogo. El modo `multiple` con `search-model` recibe las coincidencias, el término resuelto y las etiquetas de selección por separado. Permite seleccionar varias opciones con la lista abierta y muestra chips removibles. El editor define el alcance y el límite de la consulta en el servidor.

## Menús, filtros y botón flotante

- **Más opciones (⋮)**: `x-ui.menu` con `x-ui.menu-item` y `x-ui.menu-divider`. La acción principal queda visible (tonal o filled) y las secundarias van al menú, con las destructivas al final tras un divisor y `tone="danger"`. Nunca un grupo de botones grandes sueltos.
- **Acciones por fila** (vistas de gestión): `x-ui.row-actions`. En escritorio es un botón dividido rectangular (esquinas `--md-sys-shape-corner-small`, sin ícono) con la acción principal visible y el resto tras ▾; en card compacta o móvil se colapsa a un único ⋮ que incluye también la acción principal. No se usan gestos de deslizar. Si la acción principal navega, declara su enlace en el slot principal; debe funcionar igual dentro de ⋮. No repitas la acción principal entre las opciones secundarias.
- **Tonos de opciones de menú**: `x-ui.menu-item` admite `neutral`, `danger` (acciones destructivas) y `success` (acciones de finalización, como Completar); el tono se aplica al texto y al icono con tokens semánticos.
- **Filtros**: un único botón "Filtros" (outlined) que abre `x-ui.popover` con todas las opciones, incluido el rango de tiempo; no se duplica el concepto con un selector aparte. Con filtros activos el botón lleva `x-ui.badge placement="corner"` con el número. Debajo se listan como chips removibles y, si hay al menos uno, el enlace "Limpiar filtros".
- **Hojas (`x-ui.sheet`)**: se teletransportan a `<body>`, igual que los diálogos, para quedar sobre la barra superior, la barra inferior y el FAB o el compañero (CHG-106). No las coloques dentro de un contenedor que dependa de heredar estilos por ancestro: llevan su propio `data-module`.
- **Bandeja de notificaciones**: usa `x-ui.sheet` con lista compacta y separadores, sin alturas iguales ni tarjetas genéricas por aviso. El nombre abre el origen; marcar leído es una acción independiente. El estado de lectura y la urgencia tienen señales distintas; la fecha del evento se separa de la fecha del aviso. Los filtros mantienen borrador y selección aplicada separados. Véase [el contrato de notificaciones](notifications.md#bandeja-compacta-chg-085).
- **Filtros en móvil (< 768 px)**: el mismo `x-ui.popover` se presenta como hoja inferior: scrim, bordes superiores redondeados, indicador de arrastre, título «Filtros», contenido con scroll y footer fijo con línea divisoria. El footer lleva solo «Limpiar» (outlined, izquierda) y «Filtrar» (filled, derecha); no hay Cancelar ni ✕. Se cierra deslizando hacia abajo, tocando fuera o con Escape. En escritorio sigue siendo popover anclado al botón.
- **Acciones breves ancladas**: `x-ui.popover variant="anchored"` conserva la superficie junto al disparador también en móvil. Se usa en la cuenta (Mi perfil / Cerrar sesión), sin scrim ni indicador de arrastre de filtros. El contenedor declara posición relativa; quien lo abre gestiona foco inicial y retorno con Escape. El valor predeterminado `responsive` mantiene la hoja de filtros existente.
- **Opciones simples y múltiples**: `x-ui.select` para una opción, `x-ui.multi-select` (checkboxes) para varias.
- **Botón flotante**: ver [Acciones de creación](#acciones-de-creación).
- **Pestañas de módulo**: sin fondo ni pastilla; el estado activo es el color de acento con un indicador inferior de 3 px.

- **Comidas:** el carril de pestañas va debajo de la barra superior, antes de las acciones de cada vista, y conserva la misma altura al cambiar de pestaña. En Compras, «Agregar varios» vive en el menú del botón flotante y en el menú de «Por comprar», nunca en una fila independiente.

- **Lista de Compras:** «Por comprar» da título a una tabla con encabezados Producto, Cantidad, Subtotal estimado y Acciones. El total y los productos sin precio pertenecen al panel contextual, no al encabezado de la tabla. En móvil las filas pasan a fichas con etiquetas y el panel queda debajo.

- **Precios por tienda:** en Por comprar, el subtotal se queda en una sola línea junto a un badge pulsable con el número de tiendas distintas (nunca un cero). El menú de la fila conserva «Quitar de la lista». Abre un diálogo independiente con los precios agrupados por tienda, logo o icono de respaldo y «Comparar precios» en el pie. No expande la celda ni desplaza las demás columnas.

- **Detalle de compra:** usa regreso en la barra superior, sin pestañas si no hay otras secciones. Las acciones se ubican fuera del comprobante. «Anular compra» se distingue como acción destructiva y requiere confirmación. Los importes mantienen símbolo y cifra juntos; en espacio estrecho las líneas pasan a fichas con etiquetas, sin desplazamiento horizontal.

## Elementos con posición fija

- Los componentes con `position: fixed` (como `md-snackbar`) no se anidan dentro de un contenedor con `transform`: el `transform` crea un nuevo bloque contenedor y el hijo fijo queda desplazado y estrecho.

## Definición de terminado para una superficie nueva

Una pantalla o componente no está terminado hasta que cumple todo lo siguiente:

1. **Compone el shell y declara su arquetipo.** `x-module-shell` con `archetype` propio o declarado en `config/modules.php`. Nunca una composición aislada.
2. **Reutiliza los componentes canónicos.** Búsqueda, filtros, métricas, secciones, listas, campos, diálogos, hojas, snackbars, chips y estados vienen de `x-ui.*`.
3. **Cubre sus estados de datos.** Inicial, cargando, con contenido, vacío, sin resultados filtrados y error recuperable, distinguiendo vacío de filtrado con `App\Support\Ui\DataState`.
4. **Aparece en el catálogo.** Todo componente canónico nuevo se publica en `/ui-catalog` con al menos un ejemplo en la misma contribución.
5. **Pasa la conformidad estática.** `php artisan ui:conformance` sin deuda nueva; si toca una región inventariada, la migra y reduce el baseline.
6. **Es responsive a 390, 768 y 1440 px.** Sin desplazamiento horizontal de página ni pérdida de acciones esenciales.
7. **Es accesible.** Nombre accesible en cada control, foco visible, orden lógico, diálogos con foco contenido y retorno al activador, y `npm run test:a11y` en verde.
8. **Tiene referencia visual.** `npm run test:visual` en verde; actualizar un baseline es explícito (`npm run test:visual:update`) y se revisa junto al cambio.

## Comandos de calidad de interfaz

```bash
php artisan ui:conformance          # conformidad estática contra el inventario
php artisan ui:conformance --list   # cada desviación con archivo y línea
npm run test:browser                # teclado y foco
npm run test:a11y                   # accesibilidad automatizada (axe)
npm run test:responsive             # 390, 768 y 1440 px
npm run test:visual                 # regresión visual
npm run test:visual:update          # actualización deliberada de baselines
```

CI ejecuta ese orden de fallo rápido en `.github/workflows/ui-quality.yml`.

## Datos y configuración

- No se crea una segunda fuente de verdad por conveniencia visual.
- La meta manual de hidratación permanece en `users.daily_water_goal`; su interfaz principal vive en `/water/settings`.
- `module_settings` se reserva para preferencias que no tienen una columna o entidad propia, como metas de Pomodoro.

## Card de gestión (vistas de gestión de registros)

Toda pantalla cuyo propósito principal sea consultar y administrar varios registros (tablas, historiales, catálogos, listados) usa **un único contenedor**: `x-ui.management-card` (`resources/views/components/ui/management-card.blade.php`), con el estado de paginación del trait `App\Livewire\Concerns\WithManagementCard`. Es el mismo arquetipo aprobado en el mockup de Salud (`manage_card` en `docs/mockup-system/components/life-shell.html.jinja`); no se crean variantes por módulo.

- **Header**: ícono en contenedor tonal con `--md-module-accent`, título, contador `(visibles / total)`, divisor, búsqueda (`search`), botón Ordenar (props `sort-model`, `sort-options`, `sort-value`; mismo aspecto que Filtros y a su izquierda), botón Filtros con badge (slot `filters` + `filterActions`, abre `x-ui.popover`), divisor y ⋮ (prop `createActions` y slot `menu`). Ordenar y Filtros usan 14 px / 500. División horizontal inferior.
- **Franja de filtros aplicados** (slot `strip`): `x-ui.applied-filters` con los chips removibles (`removeFilter(key, value)`) y «Limpiar filtros» (`clearFilters`). El componente Livewire expone `activeFilters()` como lista `key/value/label/icon`.
- **Filtro por defecto**: cuando una tabla parte acotada (p. ej. el registro diario al día seleccionado), ese criterio es un filtro real: aparece como chip («Fecha: Hoy»), cuenta en el badge y se puede quitar para ver todos los registros paginados. Para fechas se usa el trait `App\Livewire\Concerns\WithDefaultDateFilter` (`?scope=all`); las métricas del día no dependen de él.
- **Actualizar tabla**: el menú ⋮ incluye por defecto esta acción (`bi-arrow-clockwise`), junto a las acciones del slot `menu`. Ejecuta `$refresh` de Livewire sin navegación completa, conserva el estado de la vista y se deshabilita durante la petición. Usa `:refreshable="false"` en ejemplos estáticos sin Livewire.
- **Contenido** (slot por defecto; `flush` para listas de borde a borde): columnas, filas, acciones por fila y estados vacío / filtrado vacío propios del módulo.
- **Footer** (automático con `paginator`): «Mostrando a–b de N», filas por página 10/25/50/100 (25 por defecto, `?per_page=`) y paginación con página activa en el color del módulo; anterior/siguiente se deshabilitan en los extremos.
- **Responsive**: se compacta por el ancho de la propia card (container query de 640 px): búsqueda y Filtros pasan a ícono, la búsqueda se expande sobre el header al tocarla y se cierra con ✕ o Escape; el footer muestra «1 / 3».
- **Acción por fila**: botón split **outline** (acción principal, p. ej. «Editar», + chevron con menú; en compacto se reemplaza por ⋮). Nunca con relleno. En mockups se usa la macro `row_split` de `life-shell.html.jinja`.
- **Creación**: el acceso principal usa `x-module-actions` / `x-ui.fab`. La prop `createActions` ofrece en ⋮ los formularios de alta de esa tabla, antes de «Actualizar tabla». Con varias creaciones relacionadas, FAB dividido (`:split="true"` y secundarias con `'create' => true`). No se duplican botones de crear en estados vacíos ni en barras.
- **No usar** en dashboards, calendarios, Kanban/Gantt, formularios ni checklists diarios. Dentro de un detalle se usa para los registros que se gestionan (por ejemplo «Pendientes y próximos» e «Historial reciente» de una persona): sin búsqueda ni paginación, con el slot `headerAction` para «Ver todas» hacia la pestaña completa.
- **Tablas**: `<table class="md-table md-table--stack">` (`resources/css/m3/patterns/_table.css`), con columnas compactas, chips tonales canónicos para tipo y estado, y ⋮ (`x-ui.menu size="sm"`) al final de cada fila. Bajo 640 px de ancho de la card cada fila se apila como tarjeta; cuando un menú de acciones (`x-ui.row-actions`) está abierto, su fila se eleva para que el menú no quede debajo de las filas siguientes.

### Inventario de pantallas migradas

| Módulo | Pantalla (Livewire) | Mockup | Particularidades conservadas |
|---|---|---|---|
| Salud | `Health/HealthIndex` | Estándar | Acordeones con evolución, filtros por rango/estado/tipo/zona con chips, FAB dividido (evento + pendiente); se añade búsqueda por título y notas |
| Ejercicio | `Exercise/ExerciseDaily` | Estándar | Tabla con filtro por defecto «Fecha» y tipo; totales del día independientes del filtro; editar un registro de otra fecha conserva su fecha |
| Ejercicio | `Exercise/ExerciseSettings` | Estándar | Búsqueda, categoría, agrupación por categoría por página, reasignar antes de eliminar, restaurar predeterminados en ⋮ |
| Comidas | `Meal/MealShopping` | Estándar | Vista compacta/agrupada, agrupar por categoría o tienda, tienda, necesarios de la semana |
| Comidas | `Meal/MealIngredients` | Estándar | Categoría, acordeones por categoría, resumen del rail sobre todo el catálogo |
| Comidas | `Meal/MealRecipes` | Pendiente | Grid de tarjetas, favoritos, tipo y dificultad |
| Tareas | `Task/TaskList` | Estándar | Cuándo/categoría/estado/prioridad/tamaño, acciones por fila (`x-ui.row-actions`), recurrencia, editor por evento; Planificación y Progreso en ⋮ |
| Tareas | `Task/TaskSettings` | Estándar | Navegación local de secciones (Categorías y Estados) junto a la card; orden jerárquico en categorías y por tipo en estados con Subir/Bajar derivados del catálogo completo; búsqueda por nombre o ruta visible; reasignar antes de eliminar; estados protegidos (terminado y último «por hacer») |
| Relaciones | `Relationship/RelationshipIndex` | Estándar | Archivadas, círculo, etiqueta, acciones por fila, FAB dividido (persona, círculo, etiqueta) |
| Relaciones | `Relationship/RelationshipEvents` | Pendiente | Periodo, archivados, sensibles, relación, categoría |
| Relaciones | `Relationship/RelationshipBirthdays` | Pendiente | Filtro por mes, orden por próxima fecha, crear tarea |
| Relaciones | `Relationship/RelationshipPlans` | Pendiente | Estados con conteo, Sorpréndeme y filtros avanzados en ⋮ |
| Planes | `Plan/PlanIndex` | Estándar | Grupos, estado, ciudad, tipos, círculos, personas y orden en Filtros; chips aplicados; Sorpréndeme en ⋮ |
| Objetivos | `Goal/GoalIndex` | Estándar | Estado, menú completar/abandonar/reactivar/eliminar |
| Hidratación | `Water/WaterDaily` | Estándar | Tabla con filtro por defecto «Fecha» y bebida; progreso del día independiente del filtro; agregar rápido fuera de la card |
| Hidratación | `Water/WaterSettings` | Estándar | Tipos de bebida con búsqueda, factor, uso y orden; FAB «Nueva bebida» y el mismo diálogo para editar; eliminar bloqueado con registros; meta diaria en el rail |
| Hábitos a evitar | `NegativeHabit/NegativeHabitWeekly` | Estándar | Navegador de semana, agrupación por categoría, registrar incidencia por fila |
| Vehículos | `Vehicle/VehicleIndex` | Pendiente | Grid del garaje; catálogo en ⋮ |
| Vehículos | `Vehicle/VehicleFuel` | Estándar | Tabla en escritorio y tarjetas en móvil |
| Vehículos | `Vehicle/VehicleMaintenance` | Pendiente | Card de planes de cuidado + card de historial; «Activar plan» pasa al FAB |
| Vehículos | `Vehicle/VehicleCatalog` | Pendiente | Cinco filtros del catálogo y estados vacío / filtrado vacío |
| Ánimo | `Mood/MoodSettings` | Pendiente | Estado, categoría, fijar/reordenar/activar; restaurar en ⋮ |
| Ánimo | `Mood/MoodTracker` | Pendiente | Dos cards (estados y energía) con paginación independiente; promedio sobre todo el día |
| Diario | `Journal/JournalEntries` | Pendiente | Entradas recientes junto al editor; campo «Resumen del día» |
| Diario | `Journal/JournalSummary` | Estándar | Solo entradas con resumen, fecha desc; periodo 1 mes / 6 meses / 1 año / todo / personalizado; clic abre la entrada completa |

### Panel de pared

`/panel` es una pantalla autenticada con marco compacto propio y el menú compartido `x-app-navigation`, alimentado desde `config/modules.php` y situado a la derecha. Usa una sola estructura responsive. Por decisión de producto, sus controles de registro rápido de bebidas, ánimo y energía permiten guardar con un toque; el resto de altas usa el FAB y `x-ui.form-dialog`. Los indicadores siempre se calculan con datos del usuario y las reglas de cada módulo.

Su paleta contextual usa los tokens `--md-custom-color-panel-*`: crema para el fondo, índigo para «Ahora», verde para «Lo próximo» y cuatro acentos para los anillos. El catálogo de Cards muestra los modos claro y noche; estos tokens no cambian los demás módulos.

El marco declara `--md-sys-layout-inset-inline-end` cuando la navegación ocupa el borde derecho; el posicionamiento canónico del FAB suma ese espacio a su separación habitual.

La tarjeta de hábitos muestra hasta tres chips del bloque actual y «cualquier momento»: pendientes por hora y, al final, únicamente el último completado hoy para poder deshacerlo. Sin completados muestra hasta tres pendientes. El modal permite completar y deshacer todos los hábitos sin salir del panel.

El panel consulta datos cada cinco minutos mientras está visible, al cambiar de día y después de guardar. El botón «Actualizar panel» permite consultar antes; la hora de última actualización solo avanza tras una carga correcta. El reloj es local y no genera peticiones por segundo.

### Diálogos de consulta del panel

En `/panel`, `x-ui.dialog standard` reutiliza la cabecera, el cuerpo desplazable y el pie del modal canónico de formulario. Incluye cierre visible y expansión/restauración también en pantalla completa, sin añadir acciones de guardado a consultas. `close-expression` permite conservar las acciones de cierre del módulo. Los editores mantienen `x-ui.form-dialog`. Para contenido accionable que debe actualizarse con Livewire mientras sigue abierto, `persistent-content` conserva el DOM con `x-show`; el modal de hábitos utiliza esta opción.

Las tarjetas del panel usan `--md-sys-shape-corner-medium` (12 px); los objetivos son filas de texto sin forma de píldora. La agenda muestra hoy y los cuatro días siguientes, con fechas en español independientes del idioma global.

### Colores de catálogos de tareas

`x-ui.catalog-chip` representa etiquetas informativas de categorías y estados; admite una clave `color` de `App\Support\Ui\CatalogColors`, `icon` opcional y `tone` como fallback cuando no hay color. Usa un `span`, sin interacción ficticia. La paleta ofrece gris, azul, índigo, violeta, rosa, rojo, naranja, amarillo, verde y turquesa con tokens de fondo/texto para claro y oscuro; no admite CSS ni hexadecimales arbitrarios. `x-ui.catalog-color-select` es un campo visual único: muestra el chip actual y el nombre del color, y cada opción contiene una muestra con el nombre e ícono actuales. Conserva la paleta y claves almacenadas; «Predeterminado» corresponde a `null` y usa `tone="accent"` (énfasis del módulo, fondo tonal y texto contrastante). Usa un combobox de selección con listado Popover en la capa superior para evitar recortes por el diálogo: flechas, Inicio/Fin, Enter/Espacio, Escape, Tab, clic y tacto. Nombre e ícono se actualizan con Livewire; sin nombre se muestra «Vista previa». No añade una segunda vista previa. La variante `tone="accent"` es explícita y no cambia los tonos semánticos de otros consumidores. Las etiquetas de categorías de Tareas, Planes y gastos de Vehículos reutilizan el chip con su ícono; Planes y Vehículos usan el énfasis del módulo sin nuevos campos de color. Cada subcategoría tiene color propio. El color personaliza la etiqueta, nunca el comportamiento del tipo de estado ni la prioridad.

### Acciones en tarjetas del calendario de tareas
Las cuatro vistas de FullCalendar ofrecen un disparador ⋮ por tarea: aparece con hover/foco y permanece visible en dispositivos táctiles o mientras su menú está abierto. Un único menú fuera de la rejilla evita recortes. Incluye el avance de estado y las acciones de la lista, con las mismas condiciones y confirmación de eliminación. Escape/exterior/cambio de vista cierran; teclado permite recorrer opciones. Las acciones conservan vista, fecha y filtros; errores permiten reintentar. Las otras capas mantienen su navegación.


### Navegación Android y protección de edición (CHG-101)

`x-md-surface` registra la superficie activa en una pila compartida. Android solicita cerrar solo la superior; Escape y el foco pertenecen a esa superficie. Los menús y selectores comparten el contrato. `.nonmodal` registra un desplegable sin apropiarse del foco del campo. Los cierres reutilizan `md-surface-close`.

`x-ui.form-dialog` protege por defecto los formularios con `submit-action` o `submit-expression`, comparando campos en memoria. Cancelar, X, scrim, Atrás y navegación piden «Tienes cambios sin guardar» antes de descartar. Validaciones fallidas conservan la referencia anterior; guardar correctamente reinicia la referencia. Para autoguardado usar `:protect-changes="false"`. Para un cierre que ya tiene confirmación propia usar `handles-discard`: se mantiene su flujo de cierre y la protección general de navegación (Agua es el caso existente). Si un guardado exitoso ocurre fuera del submit Livewire, emitir `miso-form-saved` en el formulario.

No se guardan borradores persistentes ni se envían valores del formulario al puente Android. Los navegadores sin puente conservan el flujo web; una recarga completa puede utilizar el aviso estándar del navegador. Al cambiar de editor, `ltFormEditor` consulta el mismo protector antes de reemplazar datos.

### Ficha de ingrediente

El nombre identifica la ficha desde la barra superior; no se repite debajo de las pestañas. El resumen compacto agrupa stock, ubicación y foto general si existe. «Editar» usa la acción principal rectangular con acento del módulo (`x-ui.action` con `variant="filled" shape="rectangle" accent="module"`). La foto de una presentación va junto a su nombre en la tabla; no se inventa una imagen ni se deja un hueco si falta.

Precios muestra lo que se conoce en una tabla, aunque una presentación no pueda compararse; la restricción se lee en su fila. Solo los registros anteriores se muestran en el historial, sin acordeón. En precios, las acciones simples y divididas tienen la misma altura; el menor valor comparable se destaca junto al valor normalizado con texto y un icono, no solo color. Editar un precio independiente abre el editor canónico directamente en Precios por tienda. El registro elegido queda primero y enfocado. Los importes originados en compras no se editan desde la ficha. La cobertura de inventario acompaña el Kardex como metadato, no como una tarjeta independiente. En Ingredientes, el enlace a la ficha usa el acento de Comidas y se subraya al pasar el cursor o enfocar, no en reposo. En el catálogo, «Estado» conserva el ancho de su etiqueta de stock, centrada en una sola línea, con esquinas cortas.

### Verificación de vistas reales

- Un único título de identidad, metadatos agrupados y acción principal contextual. No uses FAB para editar un registro ni fuerces un botón principal si el flujo no lo tiene.
- Una colección con total cero muestra el estado canónico y no necesita paginación. Si un pie personalizado tiene una acción útil, se conserva.
- Para etiquetas de estado de tabla, usa el badge con contexto de estado; no apliques su formato a contadores. Verifica los textos largos a 390, 768 y 1440 px, el menú dentro de su contexto, los filtros vacíos y el retorno de foco.
