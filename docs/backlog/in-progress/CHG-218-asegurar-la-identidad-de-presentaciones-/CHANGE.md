# CHG-218 · Asegurar la identidad de presentaciones, tiendas y conversiones del catálogo
**Estado:** En desarrollo
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-207, CHG-213, CHG-215, CHG-216, CHG-217

## 0. En palabras simples
- Una presentación se registra una vez, aunque se venda en varias tiendas. El stock se mantiene en la unidad base del ingrediente.
- La factura conserva cómo se compró y cuánto entró realmente al inventario.

## 1. Resumen
Conservar la separación existente entre producto base, presentación y precio por tienda. Unificar las reglas de identificación entre web, MCP e importaciones. Evitar que una conversión inválida se guarde como si el valor ya estuviera en unidad base. Hacer explícita la conversión de compra, sin reconstruir inventario histórico.

## 2. Producto
| Concepto | Ejemplo y regla |
| --- | --- |
| Producto base | Aceite vegetal, manzana o leche. Agrupa uso, recetas, existencias y una unidad base estable. |
| Presentación comercial | Imatá 900 ml, Colgate 75 g, leche individual, six-pack. La identifican marca, variedad, empaque, tamaño, unidades y código si existe, nunca la tienda. |
| Tienda / precio | Colgate 75 g en Ara y en Éxito son observaciones distintas de una presentación; fecha y fuente distinguen observaciones legítimas. |
| Cantidad de compra | La factura conserva cantidad y unidad comercial, equivalencia empleada y cantidad base que ingresó. |

- Manzana: 0,350 kg son 350 g; dos piezas pasan a gramos con peso real o una equivalencia conocida y marcada como estimada. Si no se conoce, no inventar gramos ni confirmar sin resolver.
- Leche: un envase de 1 L suma 1.000 ml; un six-pack suma 6.000 ml si registra volumen o 6 unidades si cuenta envases. Contenido total y cantidad de envases son datos distintos: no multiplicar el contenido total otra vez.
- Cocina, Patio o Baño identifican la ubicación habitual; Aseo es categoría. Son filtros distintos y no cambian la identidad del producto ni abren saldos por ubicación.

## 3. UX/UI
### 3.1 Experiencia
Plantilla: Documento de inventario y listado de comparación existentes.
Buscar primero la presentación por código o descripción exacta; elegir la tienda para registrar el precio. Si hay conflicto o faltan datos, ofrecer la presentación existente o permitir completar los datos; no asignar a la primera coincidencia.
### 3.2 Visual
Reutilizar editor de Ingredientes y factura; no agregar un mantenedor distinto. Ejemplo:
```text
Colgate 75 g
  Precios: Ara | Éxito
Leche 1 L
  Individual | Six-pack
```
### 3.3 Conteo doméstico y comparaciones
- Mantener el campo directo disponible; ofrecer en la misma fila una opción secundaria discreta «Contar por envase». El selector permite indicar presentación y cantidad en envases o porcentaje. No usar una presentación preferida sin mostrarla. Si solo hay una, precargarla de forma visible; si hay varias o el contenido no se conoce, pedir elección/contenido. No abrir campos extra para las demás filas ni añadir columnas permanentes. El selector usa componentes existentes.
- Una lata de 330 ml al 50 % = **aprox. 165 ml**. Una botella de 450 ml al 30 % = **aprox. 135 ml**. Una bolsa de leche en polvo de 400 g a la mitad = **aprox. 200 g**. Es inspección visual, no peso medido. Guardar captura original, presentación/contenido aplicado, total normalizado y calidad medida/estimada. Una cantidad directa o un envase sellado de contenido conocido no se marca como estimación por defecto.
- Si hay envases completos y abiertos: sumar sus equivalencias dentro de una sola fila de ingrediente. Dos latas cerradas de 330 ml más media lata de 330 ml = aprox. 825 ml. Confirmar un total; no crear otra línea por envase. Cero explícito sigue siendo cero; dejar en blanco no modifica saldo. Distinguir lata de six-pack: un 50 % de una lata no es 50 % de seis latas.
- Comparar la misma presentación entre tiendas y productos equivalentes entre marcas/formatos son dos vistas del mismo dato. Mostrar precio final por litro, por 100 g o por unidad según dimensión común, y junto al mismo: empaque, precio del paquete, tienda, fecha y si fue pagado u observado. No cruzar peso con volumen ni monedas sin equivalencia explícita. Marcas propias se muestran como tales si hay evidencia; su titular no reemplaza al vendedor ni excluye del comparador. Si no se conoce el contenido, mostrar el precio registrado sin clasificarlo como «más barato» por medida.
- El conteo puede mostrar «media botella» o «30 %» como referencia de la captura; no inferir después cuántos envases están abiertos ni su distribución a partir de un saldo agregado. Para decidir qué reponer, una estimación sigue siendo útil; mantener el umbral de reposición en unidades comparables.

### 3.4 Escritura
«Ya existe esa presentación. Selecciónala para registrar un precio en otra tienda». Si la presentación cambia mientras hay borrador, indicar la diferencia antes de confirmar, sin recalcular compras confirmadas.

## 4. Diseño técnico
- **Evidencia actual:** la tabla de precios ya admite una presentación en varias tiendas. El editor web no impide repetidos. El registro vía MCP busca por marca, sabor y contenido, pero omite código, empaque y unidades por paquete y luego puede sobrescribir esos atributos. No alcanza con imponer una clave única sobre datos existentes.
- **Fase 1, prevenir:** resolver identidad en común por ID explícito o GTIN válido como texto con ceros iniciales; si lo demás contradice, exigir revisión. Separar códigos internos/PLU de GTIN. Sin código confiable, comparar propietario, producto, marca/variedad, empaque, contenido total normalizado y número de envases. No asignar por parecido de nombre, por tienda, ni usar la preferida para precios ambiguos. El vendedor no es el titular de la marca propia.
- **Fase 2, conciliar:** generar un diagnóstico de solo lectura por dueño y entorno, separar equivalencias comprobadas y conflictos. Ensayar en copia y respaldar; aplicar restricciones por dueño solo al resolver los conflictos. Auditar referencias e idempotencia, preservar precios/snapshots y comprobar que no varíen las existencias. No aplicar el flujo de fusión de ingredientes a una deduplicación de presentaciones.
- **Fase 3, convertir:** conservar la unidad comercial, contenido total, procedencia de la equivalencia y cantidad base en cada línea. Migración aditiva si hace falta, sin recalcular históricos ni tomar una estimación como medición real. No convertir entre gramos y mililitros por inferencia. No introducir stock por marca, presentación o ubicación sin un requerimiento separado.

## 5. Pruebas
| Caso | Tipo | Nivel | Test |
| --- | --- | --- | --- |
| Colgate idéntico en dos tiendas | Funcional | Integración | Una presentación, dos precios |
| Igual contenido, distintos packs/códigos | Regresión | Web/MCP | Nunca sobrescribe el otro formato |
| Manzana por peso o pieza | Conversión | Unitario | Exacta, estimada o pendiente según evidencia |
| Envase 1 L y six-pack | Conversión | Integración | 1.000 / 6.000 ml sin doble multiplicación |
| Conflictos de identidad o reimportación | Regresión | Integración | No asigna a ciegas ni duplica un mismo documento |
| Media lata, 30 % de aceite, bolsa a la mitad | Conversión y UI | Integración | Muestra total aproximado y conserva captura original |
| Completo + abierto en una fila | Inventario | Integración | Suma en unidad base sin repetir ingrediente; blanco y cero distintos |
| Colgate y marca propia de distintos tamaños | Comparación | Integración | Precio final por la misma medida y moneda; fuente/fecha visibles |
| Limpieza de catálogo | Migración | Copia | Saldos, precios y snapshots confirmados intactos |

## 6. Documentación
Actualizar contratos de compra e inventario y ayudas MCP al implementar. Fotos y ficha 360 usarán la misma identidad.

## 7. Tareas
- [ ] T1 · Unificar validación de presentaciones para web, MCP e importaciones — Resp: developer — Hecho cuando: reusa identidades comprobadas y señala ambigüedades.
- [ ] T2 · Diagnosticar repetidos y ensayar restricciones/conciliación en una copia — Resp: developer — Hecho cuando: cantidades e histórico coinciden antes y después.
- [ ] T3 · Capturar unidades comerciales y equivalencias auditables — Resp: developer — Hecho cuando: granel, unidades y paquetes coinciden entre vista previa y confirmación.

- [x] T4 · Contar por envases y porcentajes en web y MCP y comparar presentaciones equivalentes — Resp: developer — Hecho cuando: una misma conversión conserva entrada original y precisión, y las comparaciones excluyen tamaños sin equivalencia verificable.

## 8. Bitácora de implementación (developer)
- 2026-12-08, diagnóstico local de solo lectura y acotado a la cuenta verificada: 226 productos, 234 variantes, 276 precios. Cinco presentaciones ya tienen precios en más de una tienda. No aparecieron duplicados exactos por descriptor completo ni por nombre genérico normalizado.
- Un mismo código con dígito de control válido aparece en dos variantes con sabores distintos; ambas tienen precios. Un código plausible no prueba identidad: revisar antes de fusionar. La búsqueda débil del MCP agruparía seis casos que se distinguen por código y/o empaque, incluidos campos vacíos que no equivalen a coincidencia confirmada.
- Cien variantes locales no tienen contenido. Los 226 productos tienen categoría y ninguno tiene ubicación habitual asignada. No extrapolar estos resultados a producción.

- Conteo web opcional por fila con presentación visible, envases sueltos completos y porcentaje de uno abierto; 25/50/75 % como atajos. Web y MCP comparten conversión y guardan la captura original junto al total. El contenido de un six-pack se divide por el número de envases para contar una lata, no seis. No se crea stock por presentación.
- El comparador web y MCP muestran precio de paquete, unidad, tienda, fecha y fuente. Los precios sin contenido o sin moneda verificable quedan visibles fuera del ranking. El catálogo no registra moneda explícita: se conserva la convención COP para tiendas colombianas y no se ordena contra tiendas extranjeras.
- Prevención parcial: registro MCP usa ID o descriptor exacto e incluye empaque y unidades; si un GTIN plausible contradice el catálogo devuelve error. El editor detecta duplicados de descripción completa y rechaza conversiones inválidas. No se aplicaron migraciones ni conciliación de históricos. Quedan por verificar otros caminos de importación y los snapshots de compra antes de cerrar T1–T3.

- QA local: 54 pruebas PHP (464 aserciones), Vite y diff limpios. El verificador estático general sigue reportando 186 desviaciones, sin incidencias de las tres vistas intervenidas en esta fase.

## 9. Preguntas abiertas, decisiones e historial
- Este borrador no ejecuta migraciones ni fusiona registros. La presencia de duplicados en nube no se presume.
- 2026-12-08 — Aprobado por el usuario (Compuerta 2)
- 2026-12-08 — Movido a in-progress/ (En desarrollo)
