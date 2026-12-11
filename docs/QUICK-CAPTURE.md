# Captura rápida: sintaxis única de MiSo

Estado: vigente en Tareas (CHG-221). Planes (CHG-222) y Diario (CHG-223) están pendientes. Este documento es el contrato: cualquier módulo que adopte la captura rápida usa esta sintaxis y este motor. No define una convención propia.

## Objetivo

Registrar algo en un solo renglón: `Llamar a @ana mañana 3pm #trabajo !1 ~30m`. MiSo interpreta la línea mientras escribes y muestra **chips** que confirmas o corriges antes de guardar. No usa IA: el motor es determinista, como pide `docs/PRODUCT.md`.

## Tokens

| Token | Significa | Ejemplos | Se resuelve contra |
|---|---|---|---|
| `@nombre` | Persona | `@ana`, `@"Ana María"` | Contactos (`Relationship`: nombre, apodo y alias) |
| `#nombre` | Clasificación del módulo | `#trabajo`, `#"salidas en familia"` | Categoría de tarea o categoría de plan |
| `!1` … `!4`, `!urgente`, `!importante` | Prioridad (matriz de Eisenhower) | `!1` | `Task.priority` |
| Fecha y hora, sin símbolo | Cuándo | `hoy`, `mañana 3pm`, `pasado mañana`, `vie 15:30`, `el 15`, `15/12`, `15 dic`, `en 3 días`, `de 3 a 5pm` | Fechas y horas del registro |
| `~30m`, `~2h`, `~1h30` | Duración estimada | `~45m` | `estimated_time` |
| `\@`, `\#`, `\!`, `\~` | Texto literal | `correo\@x.com` | — |

### Prioridad

Decidido: se aceptan números y palabras.

| Token | Valor |
|---|---|
| `!1`, `!urgente` | `urgent-important` |
| `!2`, `!importante` | `not-urgent-important` |
| `!3` | `urgent-not-important` |
| `!4` | `not-urgent-not-important` |

### Fechas y horas

- Zona horaria `America/Bogota`. Español neutro, con o sin tildes (`miercoles` y `miércoles`).
- **Un número solo nunca es una hora.** Solo cuenta como hora con un marcador explícito:
  - `9am`, `3pm`, `3 p. m.`
  - `15:30`
  - `a las 9`, `a la 1`
  - `de 3 a 5` (precedido de «de»)
  - Un día seguido de una hora con marcador (`vie 3pm`)
- **Hora sin a. m./p. m.** (`a las 3`, `de 3 a 5`): del 1 al 7 se lee p. m. y del 8 al 12 a. m. (12 es mediodía). El chip muestra la hora completa («3:00 p. m.») con un botón para cambiar a a. m. o p. m. Así la suposición queda a la vista y se corrige en un toque.
- **Números que no son fecha ni hora:** después de «tarea», «número», «nº», «#», «capítulo», «cap», «punto», «paso», «versión», «v» o «x», el número nunca se interpreta como fecha ni hora.
- `el 9` es un día del mes. Siempre sale como chip, así que se puede descartar.
- Una hora sin fecha cae hoy si aún no pasó y mañana si ya pasó.
- Un día de la semana es su próxima ocurrencia. Si es hoy, se toma hoy.
- `15 dic` o `15/12` sin año toman el año en curso, o el siguiente si la fecha ya pasó.
- Una fecha sin hora es "todo el día" (`start_is_date = true` en Tareas).
- `de 3 a 5pm` define inicio y fin. `3pm ~1h` define inicio y duración.
- Una expresión no reconocida queda como texto. Nunca bloquea el guardado.

## Reglas comunes

1. **Cada módulo declara qué tokens acepta** (su esquema). Un token que el módulo no acepta se queda como texto.
2. **Consumir o conservar.** En Tareas y Planes los tokens se consumen: salen del título y llenan campos. En el Diario se conservan en el texto, porque es narrativa, y solo crean el vínculo.
3. **Nada se adivina.** Si un `@nombre` coincide con varios contactos o con ninguno, el chip queda "por confirmar" y muestra opciones. Guardar no inventa vínculos.
4. **Descartar devuelve el texto.** Quitar un chip regresa su texto original al título o al cuerpo.
5. **Lo elegido no se vuelve a buscar.** Elegir una sugerencia escribe el nombre en el renglón (`@"Ana María"` si tiene espacios) y el navegador envía aparte su identificador. El servidor valida que ese id pertenece al usuario, así dos contactos con el mismo nombre no se confunden. El parser también entiende la forma `@[Ana María](rel:id)` para superficies que guarden la mención con su id (Diario, CHG-223).
7. **Las personas siguen en el texto.** En Tareas y Planes, `@ana` se reemplaza por el nombre de la persona confirmada («Llamar a @ana» queda «Llamar a Ana Gómez»); el resto de tokens sale del título.
6. **El formulario sigue mandando.** La captura llena los mismos campos del editor del módulo, que siguen visibles y editables.

## Esquemas por módulo

| Módulo | `@` | `#` | `!` | Fecha y hora | `~` | Modo |
|---|---|---|---|---|---|---|
| Tareas (CHG-221) | Personas vinculadas (`TaskAssociation`) | `category` | `priority` | `start_date`, `end_date`, `start_is_date` | `estimated_time` | Consume |
| Planes (CHG-222) | Personas del plan | Categoría del plan | — | `scheduled_on`, `starts_at_time`, `ends_at_time` | — | Consume |
| Diario (CHG-223) | Personas mencionadas | — | — | — | — | Conserva |

Para sumar un módulo nuevo basta con escribir su esquema (`CaptureSchema`) y agregar una fila a esta tabla. Un símbolo nuevo o un cambio de significado se discute primero aquí.

## Arquitectura

- **Motor (PHP, única fuente de verdad):** `app/Support/QuickCapture/`. En Tareas lo usa `app/Livewire/Task/Concerns/InteractsWithQuickCapture.php` (método `previewCapture`), y el chat del compañero lo usa para la fecha y la hora de una tarea suelta.
  - `QuickCaptureParser` es puro y no consulta la base de datos.
  - `SpanishDateExpression` interpreta fechas y horas.
  - `QuickCaptureResolver` resuelve los tokens contra los datos del usuario, con su scope.
  - Hay un `CaptureSchema` por módulo.
- **Personas:** `app/Support/Relationships/ContactMatcher.php`, extraído de la búsqueda que ya usa el MCP. Así el MCP y la captura encuentran a las mismas personas.
- **UI:** el componente `x-ui.quick-capture` (`resources/js/quick-capture.js`) es la única pieza visual para cualquier módulo.

### Android

La app de Android es un WebView que carga la interfaz web (`Android/AGENTS.md`). Por eso la captura rápida funciona allí sin código nativo. Cada CHG verifica en el WebView que:
- La lista de `@`/`#` no quede tapada por el teclado virtual.
- Ninguna pantalla muestre el formato interno `@[Nombre](rel:id)`.

### Búsqueda inline (`@` y `#`)

Funciona como etiquetar a alguien en un chat, sin pedir nada al servidor en cada tecla:

1. **Índice precargado.** `GET /quick-capture/index` devuelve un índice compacto: contactos `{id, nombre, apodo, alias, color}` y categorías. Se pide la primera vez que se abre una captura y se guarda en memoria y en `sessionStorage`.
2. **Filtro local.** El filtrado se hace en el navegador: prefijo de palabra, sin tildes ni mayúsculas, 8 resultados como máximo. El orden (favoritos y uso) llega del servidor.
3. **Índice al día.** El índice lleva una versión calculada con conteos y la última fecha de cambio de contactos, alias y categorías, y la respuesta usa `ETag`: si nada cambió, el servidor responde `304` sin leer las listas.
4. **Modo remoto.** Si un usuario tiene más de unos 2.000 contactos, la búsqueda pasa a ser remota: debounce de 150 ms, se cancela la petición anterior y la consulta usa una columna normalizada e indexada.
5. **Fechas.** Se interpretan en el servidor con debounce de unos 300 ms, cuando haces una pausa al escribir. Hay una sola petición a la vez: si el renglón cambió mientras esperaba, se vuelve a pedir con el texto más reciente.

## Ejemplos

| Escribes (Tareas) | Resultado |
|---|---|
| `Llamar a @ana mañana 3pm #trabajo !1` | Título «Llamar a Ana Gómez», persona vinculada, mañana 15:00, categoría Trabajo, urgente e importante |
| `Revisar informe vie ~2h` | Título «Revisar informe», viernes todo el día, 2 h estimadas |
| `Pagar arriendo el 5 #casa` | Título «Pagar arriendo», día 5 del próximo mes si ya pasó |
| `Escribir a soporte\@miso` | Título literal, sin chips |
| `Revisar la tarea número 9 del gestor` | Título literal, sin chips: el 9 no es hora |
| `Revisar tarea 9` | Título literal, sin chips |
| `Llamar a mamá a las 3` | Hoy o mañana a las 15:00; el chip permite cambiar a a. m. |
| `Gym a las 7` | 19:00; el chip permite cambiar a a. m. |
| `Reunión a las 9` | 9:00; el chip permite cambiar a p. m. |
| `Leer cap 12 mañana` | Mañana, todo el día; el 12 queda en el título |

| Escribes (Diario) | Resultado |
|---|---|
| `Almorcé con @mamá y @"Juan Pablo", hablamos del viaje` | El texto se guarda igual; la entrada queda vinculada a ambas personas |
