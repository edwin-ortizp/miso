# CHG-211 · Validar inventario y mejorar las líneas de la factura de compra
**Estado:** En verificación
**Nivel:** XS
**Modelo sugerido:** rapido
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: Validar inventario y mejorar las líneas de la factura de compra
- Cómo comprobarlo tú: revisarlo en la pantalla afectada

## 7. Tareas
<!-- Primero lo que cambia para el usuario; el detalle técnico después. Formato:
- [x] T1 · qué cambia (en simple) — Resp: developer — Modelo: perfil — Archivos: … — Hecho cuando: … -->
- [x] T1 · Validar inventario y mejorar las líneas de la factura de compra — Resp: developer — Hecho cuando: borrador editable, bloqueo de confirmación y último precio en el campo correcto, verificados en pruebas.
## 8. Bitácora de implementación (developer)

- Una compra se puede guardar como borrador sin conocer el contenido de una presentación. Para confirmarla, cada línea debe sumar una cantidad positiva en la unidad base: la compra directa por unidad y la unidad suelta son válidas; no se supone el contenido de un paquete.
- La validación está en el servicio compartido de confirmación y se muestra en la cantidad de la línea. Si la presentación pendiente se completa en catálogo, la compra puede confirmarse sin recrear el borrador ni perder su precio. No se reinterpretan compras confirmadas.
- El último importe pagado se muestra como ayuda accesible de «Precio con impuestos», incluso al reabrir un borrador, sin cambiar los importes escritos.
- La ficha de producto no tiene foto en el catálogo actual. El editor de ingredientes existe, pero su diálogo está integrado en la pantalla de catálogo y no es todavía un editor reutilizable. Quedan fuera de esta corrección: incorporar fotos y compartir el editor completo con la factura sin descartar la captura.

- Validación: 38 pruebas de factura/historial (217 comprobaciones) y dos pruebas Chromium con base de datos aislada (390 y 1440 px). Las capturas verifican la ayuda del precio y las pruebas la confirmación bloqueada de la línea sin presentación. El linter global de diseño informa deuda existente ajena a la factura.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Cambio rápido (XS) aprobado por solicitud directa del usuario → in-progress/
- 2026-12-08 — Implementación terminada → En verificación
