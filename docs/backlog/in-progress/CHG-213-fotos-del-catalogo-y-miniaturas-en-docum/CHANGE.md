# CHG-213 · Fotos del catálogo y miniaturas en documentos de compra
**Estado:** En desarrollo
**Nivel:** S
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-211, CHG-212

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: la foto real junto al nombre del producto, cuando esté disponible.
- Cómo comprobarlo tú: prueba una línea con foto y otra sin foto en Nueva compra y Detalle.

## 1. Resumen
<!-- Qué y por qué, 2-3 líneas. Agrega solo la sección del rol afectado (## 3. UX/UI

### 3.1 Experiencia
Plantilla: Documento de compra (ticket de compra dedicado, CHG-205)., ## 4. Diseño técnico o ## 5. Pruebas) si hace falta. Si hay UI, §3 lleva un boceto ASCII de la zona que cambia. -->

Reutilizar la foto administrada del producto e incorporar una referencia opcional para la presentación. En compra se prioriza la foto de la presentación exacta, luego la foto genérica del mismo producto si existe. Nunca se usa la foto de otra presentación o una coincidencia por nombre.

## 3. UX/UI

### 3.1 Experiencia
Plantilla: Documento de compra (ticket de compra dedicado, CHG-205).
```text
Producto
[foto]  Chocolatina
        Presentación y cantidad
```
Una sola miniatura junto al nombre. Si no hay foto, no reservar un hueco ni inventar un reemplazo. La foto no sustituye el nombre.

## 4. Diseño técnico
- La foto de la presentación se convierte a WebP y queda en el disco privado. El documento consume una URL del propio MiSo; la ruta requiere sesión y comprueba que la presentación pertenezca exactamente al producto de la cuenta. La referencia se guarda en el catálogo, no en el histórico de la compra.
- El comando php artisan market:image variant <id-cuenta> <id-presentacion> <archivo-local> previsualiza. Usar --apply solo con una coincidencia verificada y una fuente que se pueda usar. --replace es explícito si ya hay otra foto.
- Ausencia o error de archivo: se muestra el nombre sin hueco ni icono que imite el producto. No se modifican precios, cantidades ni documentos confirmados.

## 5. Pruebas
- Selección de presentación exacta, cambio a producto sin foto, borrador, detalle, archivo roto, pertenencia y cuenta ajena.
- Chromium a 390 y 1440 px: miniatura de 24 px en la misma línea; el campo de producto no se descuadra si el precio tiene una nota. Sin solicitud de cámara ni conexión a terceros.

## 7. Tareas
<!-- Primero lo que cambia para el usuario; el detalle técnico después. Formato:
- [x] T1 · qué cambia (en simple) — Resp: developer — Modelo: perfil — Archivos: … — Hecho cuando: … -->

- [x] T1 · Asociar una foto opcional a la presentación y mostrarla en Nueva compra y Detalle — Resp: developer — Hecho cuando: ambas vistas conservan la alineación con y sin foto; ninguna imagen de otro usuario es accesible.

- [x] T2 · Permitir el enlace de foto del ingrediente y de cada variante desde el editor existente, con vista previa y miniatura en catálogo y documentos.

- [x] T3 · Mostrar la foto representativa junto al ingrediente en el listado, ficha 360, catálogo para agregar al mercado y lista de compras.

## 8. Bitácora de implementación (developer)
- Miniaturas implementadas en Nuevo documento, edición de borrador y detalle. Validación: 19 pruebas PHP con 157 aserciones, build y dos pruebas Chromium (390 y 1440 px) con imagen simulada. Se probó la entrega WebP real, prioridad de presentación, ausencia/archivo roto, coherencia entre formulario y detalle, y aislamiento de cuenta. Nada desplegado.
- D1: fuente del empaque de [Tocineta sándwich Viandé 200 g](https://www.d1.com.co/tocineta-sandwich-viande-200g-12000770/p), PLU 12000770 y EAN-13 7700304407996 visible en el empaque (dígito verificado). WebP de 480 × 480 preparado en almacenamiento local no público. Se encontró Tocineta como ingrediente general, sin esa presentación en la copia local. No se creó la variante ni se vinculó/publicó la imagen; el PLU del comercio no sustituye al código de barras.

- Editor: «Enlace de la foto» en Información básica y «Agregar foto» en Variantes. Acepta HTTPS o un WebP/JPEG/PNG preparado en /images/market/. El navegador muestra la vista previa; el servidor no descarga URLs externas. Borrar el enlace vuelve a usar la foto anterior almacenada, si existe. A nivel de variante se prefiere su foto antes de la genérica.
- Dos archivos WebP optimizados quedaron en public/images/market/productos: Ainoa de frutos rojos 300 g y Viandé sándwich 200 g. Laragon conserva la foto privada ya existente de Ainoa; el respaldo local no tiene la variante exacta de Viandé. La imagen Crachos no se publicó por discrepancia de empaque. No se modificó el catálogo de producción.

- Verificación del editor: 32 pruebas PHP (216 aserciones) y Chromium a 390, 768 y 1440 px, con vista previa antes de guardar y comprobación de que la foto vuelve a cargar al recargar la ficha. Build correcto. Migración aplicada únicamente a la base restaurada de Laragon; la publicación requiere incluir la migración.

- Las vistas generales usan la foto del ingrediente; si falta, la foto de su presentación preferida o de la única presentación que tenga foto. Si hay varias fotos y no hay preferida, no se elige al azar. Las filas de oferta/documento conservan la foto de la presentación exacta, con la foto general como respaldo. No hay migración adicional ni cambios a datos de producción.

- Ampliación de catálogo: 44 WebP nuevos para 42 ingredientes, fuente y nivel del vínculo en [catalogo-fotos-d1.csv](../../../catalogo-fotos-d1.csv). Se vinculó en la copia restaurada de Laragon solo cuando coincidió una única presentación: 40 vínculos verificados. No se crearon presentaciones ni se cambió producción. Faltan el despliegue, vinculación de este lote en producción y fuentes para el resto del catálogo.

- Ajuste de alcance (pedido por el usuario): en el listado de Ingredientes, el carrito de «En la lista de compras» había quedado solo en su propia línea al agregar la miniatura. Ahora va dentro de la fila de miniatura + nombre, junto al nombre. Solo cambian la vista y el CSS; se mantienen el texto, el `aria-label` y la clase `.ingredient-in-cart`.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Creado en to-do/ (Borrador, nivel S)
- 2026-12-08 — Aprobado por el usuario (Compuerta 2)
- 2026-12-08 — Movido a in-progress/ (En desarrollo)
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Completar el alta de fotos desde el editor del catálogo y verificarla en Laragon
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Mostrar la foto del producto en listado, ficha y carrito
- 2026-12-08 — Implementación terminada → En verificación
- 2026-12-08 — Reabierto: Preparar las fotos WebP de todo el catálogo con fuente identificada
