# Revisión de interfaz antes de producción

## Qué se revisó

- Barrido estático de 25 carpetas de vistas Livewire (aprox. 213 plantillas al inicio). Se buscaron estados vacíos improvisados, estados de tabla que pueden partirse, menús flotantes sin cabecera y detalles con jerarquía o acciones inconsistentes.
- Lectura enfocada de 23 rutas de detalle o secciones en Comidas, Vehículos, Relaciones, Planes, Formación y Objetivos, además de la ficha 360.
- La revisión de código no equivale a recorrer ni certificar visualmente todos los módulos. Los casos de navegador se registran por ruta y tamaño en la bitácora.

## Hallazgos y controles

| Prioridad | Patrón | Control de salida |
| --- | --- | --- |
| Alta | Ficha con identidad repetida, datos sueltos o acciones con jerarquía incorrecta | Un título de entidad; resumen de datos y foto solo si existe; acción principal contextual. El FAB crea cuando corresponde, nunca edita. Usar ficha de Ingredientes y detalle de Relaciones como referencias complementarias. |
| Alta | Lista vacía con avisos duplicados, paginación inactiva o icono/título propios | Un estado centrado del sistema. El pie automático solo aparece si el total es mayor que cero. Conservar pies personalizados y controles para recuperar filtros. |
| Alta | Una etiqueta de estado envuelve o queda aplastada aunque haya espacio | Usar el badge de contexto de estado y una columna que tome su ancho. En la vista real medir que los textos de estado ocupen una sola línea en 390, 768 y 1440 px. |
| Alta | Menú secundario aislado o duplicado con el de la tarjeta | Ubicar el menú en la cabecera que controla. Probar un disparador por contexto, teclado, anclaje y regreso del foco. |
| Media | Datos conocidos escondidos en acordeones o replicados en varios avisos | Mostrar el último precio incluso sin comparación, con el motivo en su fila. Historial solo con registros anteriores. No tocar el cálculo de precios ni el inventario. |
| Media | Diferencias antiguas no cubiertas por el verificador estático | Revisar visualmente, con fondos claro/oscuro cuando aplique y datos con texto largo. No borrar alertas de la línea base para aparentar conformidad. |

## Antes de desplegar

1. Repetir en una copia de prueba las rutas críticas: Ingredientes → 360, Movimientos, compra en borrador, Calendario/Lista de Tareas, Salud, Garaje y detalle, y Planes/Objetivos.
2. Aislar el fallo de la prueba de vencimiento de Planes (28 de 29 en su suite completa), sin dar por concluida la salida. Validar también Objetivos en móvil.
3. Completar la pasada visual de pantallas fuera de esas rutas; Las pruebas visuales de ejemplos no cubren por sí solas estos flujos. Inventariar antes de normalizar los detalles heredados que todavía resuelven el arquetipo de lista, para no cambiar la navegación de documentos o pantallas sin pestañas.
4. El cambio es local. Esta revisión no autoriza ni equivale a un despliegue.
