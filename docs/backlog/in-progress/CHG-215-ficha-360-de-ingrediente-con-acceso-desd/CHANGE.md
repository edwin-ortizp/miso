# CHG-215 · Ficha 360 de ingrediente con acceso desde el catálogo de Comidas
**Estado:** En desarrollo
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-213, CHG-214

## 0. En palabras simples
- Qué vas a ver distinto: el nombre del ingrediente en el catálogo abre una ficha donde puedes consultar su stock, movimientos, precios, variantes y uso en comidas.
- Cómo comprobarlo tú: abre Aceite vegetal desde Ingredientes, cambia de sección y vuelve al catálogo sin perder tu búsqueda.

## 1. Resumen
MiSo tiene Kardex y comparación de precios como pantallas independientes, pero no una ficha de ingrediente. Dar un punto de entrada desde el nombre sin duplicar la lógica de las dos vistas. El ingrediente general es el centro y sus marcas y presentaciones son variantes.

## 2. Producto
- Consulta, edición y gestión de variantes desde la ficha; reutilizar el editor existente. Secciones: precios y tiendas, movimientos, recetas y comidas. Incluir gasto, consumo y ahorro potencial únicamente con datos suficientes y comparables.
- No cambiar el motor de inventario, precios ni compras. No crear rutas o links que prometan datos que todavía no existen.
- Dado un ingrediente propio, abrir la ficha desde su nombre, navegar entre secciones y volver a página y filtros originales. Dado uno ajeno o inexistente, no exponer datos. Dado historial vacío, mostrar una explicación específica por sección.

## 3. UX/UI
Plantilla: detalle con pestañas del shell de MiSo.
El nombre es enlace; Editar queda en el split button. Usar cabecera de MiSo, pestañas cuando hay varias secciones y tablas que se convierten en fichas en móvil.
```text
← Ingredientes       Aceite vegetal          Editar ▾
Stock actual · unidad base · ubicación
Precios y tiendas | Movimientos | Recetas y comidas
Contenido de la sección elegida
```

## 4. Diseño técnico
Reutilizar consultas y componentes de Kardex y comparación de precios; mostrar la variante en el contexto del ingrediente. Preservar permisos por usuario, filtros de regreso y rutas existentes.

## 5. Pruebas
Navegación catálogo/ficha/regreso, permisos, producto sin datos, variantes comparables y sin equivalencia, cifras históricas y diseño adaptable.

## 6. Documentación
Actualizar la guía de Comidas y la navegación del catálogo cuando exista la ficha. Mantener separadas las reglas de inventario y de precios.

## 7. Tareas
- [x] T1 · Crear la ficha de ingrediente y abrirla desde el catálogo — Resp: developer — Hecho cuando: el enlace abre una vista real y conserva búsqueda, filtros y página al regresar.
- [ ] T2 · Integrar consultas, edición y datos económicos existentes — Resp: developer — Hecho cuando: se puede navegar por sus vistas sin duplicar lógica ni mostrar estimaciones sin base.

## 8. Bitácora de implementación (developer)
- Revisión visual: se retiró el título duplicado y se compactó el resumen. La ficha conserva el precio no comparable en la tabla, muestra solo precios anteriores en el historial visible y ubica la cobertura dentro de Movimientos. El catálogo usa enlaces de acento sin subrayado permanente y estados de stock de una sola línea.
- El nombre en Ingredientes abre una ficha con pestañas y regreso con filtros/página. Las secciones integran el comparador y el Kardex existentes sin duplicar consultas. Recetas y comidas muestra recetas propias y usos registrados en el plan; Editar reutiliza el formulario de ingredientes, incluidas sus variantes.
- Validación local: 14 pruebas PHP (81 aserciones) cubrieron catálogo/ficha, regreso con filtros, aislamiento y edición sin cambiar stock. Chromium recorrió las tres secciones y el regreso en 390 y 1440 px.
- Las rutas anteriores de comparación y Kardex se conservan. Las cifras agregadas de gasto, consumo y ahorro potencial no se incluyen en este corte; T2 queda abierta para métricas verificables.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Contexto confirmado: en la aplicación actual no existe una ruta para la ficha 360. No se reemplaza por un enlace engañoso.
- 2026-12-08 — Aprobado por el usuario (Compuerta 2)
- 2026-12-08 — Movido a in-progress/ (En desarrollo)

- Ficha 360: acciones de precio alineadas, menor importe registrado junto al valor por unidad y acceso al editor canónico en Precios por tienda. Los importes de tickets no se ofrecen para editar; el guardado de un observado conserva el ticket, el stock y el resto de precios. No se amplió el alcance de métricas económicas.
