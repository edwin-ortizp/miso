# CHG-214 · Estandarizar movimientos, historial y ajustes de Comidas
**Estado:** En verificación
**Nivel:** XS
**Modelo sugerido:** rapido
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-209, CHG-212, CHG-215

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: menú de registro desde Movimientos, acciones de fila coherentes en escritorio y móvil, historial en tabla, ajustes compactos y catálogo sin fila extra.
- Cómo comprobarlo tú: navega entre Movimientos, Historial, Ingredientes y Tiendas; usa los menús, filtra y vuelve desde un detalle.

## 7. Tareas
<!-- Primero lo que cambia para el usuario; el detalle técnico después. Formato:
- [x] T1 · Movimientos: crear compra, conteo o ajuste desde el menú del listado, y abrir documentos por referencia legible — Resp: developer — Hecho cuando: rutas y regreso conservan contexto.
- [x] T2 · Historial: tabla y acciones coherentes por estado — Resp: developer — Hecho cuando: consultar y editar borrador conservan filtros.
- [x] T3 · Ajustes e Ingredientes: filas compactas, pestaña activa y creación sin fila extra — Resp: developer — Hecho cuando: los controles funcionan igual en escritorio y en móvil.

## 8. Bitácora de implementación (developer)

- Movimientos: encabezado y FAB enlazan las tres operaciones; el nombre legible abre el documento. Origen y copia de enlace se ofrecen como acciones secundarias. El conteo y el ajuste vuelven al registro filtrado; la compra conserva su flujo original.
- Historial: compra confirmada o anulada en consulta; edición solo desde borrador. Conserva búsqueda, fecha y tamaño de página al abrir o editar.
- Ajustes: tabla de gestión en los catálogos; el editor de Tiendas conserva país y logo. PHP: 12 casos incluidas validación de país y persistencia del logo; Chromium 390/1440 para densidad y edición.
- Ingredientes: una sola zona de manejo, con el asistente existente en ⋮ y FAB; no se duplica Tiendas. La navegación de Comidas revela la pestaña activa si queda fuera del área visible, sin desplazar la página.

- Validación final: compilación Vite y diff limpio. Pruebas Chromium a 390 y 1440 px para las cuatro superficies. PHP: 17 pruebas de inventario, 38 de compras y 21 de Ajustes/Ingredientes. Corrige un estado desfasado que impedía reabrir el asistente de ingredientes en móvil después de filtrar. Todo con datos aislados.

La ficha 360 no existe en la aplicación actual; queda separada en el CHG-215. No se hace pasar Kardex o Comparar precios por la ficha.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Cambio rápido (XS) aprobado por solicitud directa del usuario → in-progress/
- 2026-12-08 — Implementación terminada → En verificación
