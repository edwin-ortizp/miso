# CHG-220 · Auditar y corregir patrones de interfaz antes de producción
**Estado:** En verificación
**Nivel:** S
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
Revisar las pantallas de MiSo antes de publicar. Corregir los defectos repetidos en sus componentes y pantallas de mayor uso sin rediseñar flujos ni cambiar datos.

## 1. Resumen
La revisión combina barrido estático del arnés, inventario de vistas y pruebas de navegador en pantallas representativas. Mantener visibles los casos que aún no tengan prueba visual.

## 3. UX/UI
Plantilla: detalle con el shell de MiSo y listas en tarjeta de gestión.
- Una identidad en la barra, un resumen de datos legible y una acción principal solo donde corresponda. No usar un FAB para editar.
- Colección vacía: estado centrado del sistema con icono y sin paginación inactiva. Las etiquetas de estado se centran y conservan una sola línea; no se truncan por estrechez.
- No aplicar normalizaciones globales a botones o contadores que tienen otro propósito. Conservar comportamiento y accesos actuales.

```text
Barra: nombre de la vista
[Resumen de datos]               [Acción principal]
Tarjeta de gestión : título | filtros | menú
                (icono) estado vacío
```

## 5. Pruebas
Verificar reglas comunes, rutas representativas y los flujos modificados en la copia local. No cambiar la línea base del verificador para silenciar fallos.

## 7. Tareas
- [x] T1 · Inventariar hallazgos y cobertura de los módulos — Resp: developer — Hecho cuando: el informe separa evidencia visual de revisión estática.
- [x] T2 · Corregir estados, paginación vacía y controles fuera de su encabezado — Resp: developer — Hecho cuando: los casos representativos usan componentes canónicos.
- [x] T3 · Alinear pantallas de detalle prioritarias — Resp: developer — Hecho cuando: acciones y títulos cumplen el patrón sin alterar la navegación.

- [x] T4 · Unificar cabeceras y enlaces de Comidas y corregir Mi día — Resp: developer — Hecho cuando: historial y documento funcionan en escritorio y móvil, sin cambiar datos.

## 8. Bitácora de implementación (developer)
- Hallazgos y cobertura en [Revisión de interfaz antes de producción](revision-ux-previa-a-produccion.md).

- Componentes compartidos: las tarjetas vacías no muestran paginación automática; se conservan pies personalizados y recuperación de páginas fuera de rango. Etiquetas optativas de estado de tabla sin salto; acción rectangular con acento optativo, sin cambiar botones por defecto.
- Navegador con datos aislados: Ingredientes/360 y cuatro rutas de Tareas/Salud a 390, 768 y 1440 px; Garaje y detalle de Vehículos a 390 y 1440 px, incluyendo foco. Las muestras de Planes, Relaciones y Formación renderizaron a 390 y 1440 px; Objetivos a 1440 px, pendiente su pasada móvil.
- Planes: fecha inválida ya no rompe el historial; pruebas de aislamiento verifican 404 y que no se borre el registro ajeno. Suite de Planes 28/29; queda una prueba de vencimiento sin resolver. No certifica producción.
- PHP enfocado de ficha y componentes, Formación, Vehículos, Objetivos/Planes y casos nuevos de Tareas/Salud. Build y diff correctos. El barrido de arnés sigue encontrando deuda previa; no se relajó su línea base.

- Seguimiento posdespliegue: cabecera documental con ruta, estado y acciones, enlaces de entidades con acento en reposo y Mi día con rotulado neutral, fechas en español y accesos de hidratación sin recorte. Se reparó también la apertura del catálogo desde Mi día: el diálogo ya recibe sus datos al abrirse. Navegador de historial y compra 2/2 a 390 y 1440 px; PHP 68/68. Sin publicar.

- El menú compartido separa acciones destructivas sin duplicar divisores explícitos (Chromium 390/1440). Para el bloqueo observado al categorizar, una compra histórica sin presentación no cuenta como eliminación: se conserva el validador para presentaciones vinculadas. Pruebas de historial de compras: 25/25, incluida la regresión de categoría, historial y stock. Solo en local.

## 9. Historial
- Revisión local de preparación para salida.
- 2026-12-08 — Aprobado por el usuario (Compuerta 2)
- 2026-12-08 — Movido a in-progress/ (En desarrollo)
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Ajustes de cabeceras y enlaces detectados en la revisión posterior al despliegue
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Separar las acciones destructivas en los menús
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Permitir categorizar con compras históricas sin presentación
- 2026-12-08 — Implementación terminada → En verificación
