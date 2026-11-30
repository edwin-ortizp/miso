# UI Design

## Antes de especificar UI

- Antes de escribir §3 de un CHG con UI, abre las vistas vecinas (hero del compañero, `card-head`, tonos) y boceta escritorio y móvil; valida con una captura antes de entregar. En CHG-070 la primera versión fue una columna de 720 px sin íconos ni temática y hubo que rehacerla.

## Identidad de módulos

- Cuando una UI represente un módulo, toma su ícono de `config/modules.php` y su color de `data-module` (`--md-module-accent`); nunca elijas tonos ni íconos a mano. En CHG-070, Foco tenía un ícono distinto al de Pomodoro y los tonos no coincidían con el menú.

## Responsive del panel lateral

- Antes de decidir dónde vive un elemento del panel lateral, comprueba cómo se reacomoda el panel por debajo de 1200 px: el panel baja debajo de la lista completa, así que lo que quede ahí puede volverse inalcanzable en móvil cuando la lista es larga.

## Capas y pantallas completas

- Las pantallas completas que se rendericen dentro de `x-module-shell` deben teletransportarse a `body` con `x-teleport`. Un `z-index` alto no basta: el shell crea un stacking context y la barra inferior del celular las tapa.
- Cuando teletransportes con `x-teleport`, la raíz teletransportada debe llevar un `wire:key` fijo; las keys dinámicas van en un elemento hijo. Con una key dinámica en la raíz, la pantalla se quedó congelada al navegar (CHG-046).

## Tarjetas y rejillas

- Dimensiona las tarjetas según su contenido: no iguales alturas ni empujes acciones al pie cuando eso deje vacíos sin función; el espacio vacío debe responder a jerarquía, agrupación o interacción. En escritorio, agrupa en horizontal los datos relacionados cuando el ancho conserve su legibilidad, y adapta las columnas de las rejillas al ancho disponible y al contenido en vez de fijar pocas columnas para todos los escritorios. En CHG-083 hizo falta una segunda revisión para compactar racha/reto y mostrar más Pokébolas por fila; los 240 px y las seis columnas de ese caso no son límites universales.
- Chat del compañero (CHG-100): con favorito y presentación «Con mi Pokémon», `x-ui.fab` muestra `x-ui.companion-chat` en lugar del FAB. Los módulos pasan acciones rápidas con `quick` en `x-module-actions` (`compose` escribe y llama un método Livewire que devuelve `{ok, count|message}`; `tap` registra de un toque). El tema sale del tipo (`game-type--*`); anima solo transform/opacity y respeta `prefers-reduced-motion`.

- Conversación guiada en Tareas (CHG-100): `step` cambia de grupo sin cerrar el chat; `tap` puede recibir argumentos exactos como `{id}` desde `lastResult`, siempre con revalidación de usuario y filtros en el servidor. Cambiar de contexto limpia el resultado. Las sugerencias son opcionales: flechas seleccionan y Enter ejecuta solo la seleccionada; Enter sin selección conserva la creación de tareas. El hilo, borradores, foco y conexión Livewire sobreviven al render del módulo. Contrato y revisión: [docs/companion-chat.md](companion-chat.md).

## Respuesta inmediata (CHG-195)

- Un toque que marca, completa o hace favorito cambia la pantalla en el mismo frame: `x-optimistic-toggle` alterna `aria-pressed` y las clases `is-optimistic-on/off` (estilos en `m3/primitives/_skeleton.css`, la estrella en `_chips.css`, los hábitos del panel en `_wall-panel.css`); «Completar» desde un menú usa `x-optimistic-done` y la clase de hecho de la fila (`is-done` o `md-list-item--completed`).
- Si no se guarda, el control vuelve a su estado y aparece un único snackbar `danger` en el layout: «No se guardó. Revisa tu conexión.» con «Reintentar». No se muestran spinners en acciones de menos de un segundo; `wire:loading.attr="disabled"` evita el doble toque.
- Un formulario abre en el acto; si edita un registro existente, el cuerpo muestra «Cargando…» dentro del diálogo (lo pone `x-ui.form-dialog` con `state`).
- Lo que se carga después lleva `x-ui.skeleton` con la altura final o nada si el bloque suele estar vacío, para que la página no salte.
