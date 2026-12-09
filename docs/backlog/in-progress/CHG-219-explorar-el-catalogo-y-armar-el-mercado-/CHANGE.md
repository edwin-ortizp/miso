# CHG-219 · Explorar el catálogo y armar el mercado desde el celular
**Estado:** En verificación
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-08 · **Aprobado:** 2026-12-08 · **Cerrado:** —
**Relacionado:** CHG-213, CHG-216, CHG-218

## 0. En palabras simples
- **Agregar al mercado** abre un catálogo visual. Toca Frutas, busca Manzana, pulsa + y sigue explorando. **Ver lista** muestra lo ya agregado. Es la lista actual, no un carrito paralelo ni una compra real.
- **Escanear** busca un producto por código de barras. Lo que pasa después depende de si estás armando el mercado, contando existencias o registrando una compra.

## 1. Resumen
En Compras ya existe una lista con producto genérico, cantidad y estado (next_purchase / to_buy). La entrada actual es un formulario manual que mezcla el alta o edición, la lista y campos opcionales de tienda/precio. En el código inspeccionado, un precio sin presentación explícita puede terminar en la preferida o en una variante genérica. Separar los contextos: el catálogo visual usa el inventario de ingredientes existente; elegir la presentación o la tienda solo cuando sea necesario. Ya existe el campo barcode en la presentación; no se encontró captura de cámara en la web ni en los fuentes Android inspeccionados. Las categorías no tienen campo de imagen.

## 2. Producto (product-manager)
- **A. Catálogo visual sin cámara:** categorías ilustradas, búsqueda global por nombre y alias, productos genéricos, cantidades editables y un acceso persistente a la lista. Categoría activa conserva estado y posición al volver de la lista. Al buscar todo el catálogo indicar que la búsqueda no está restringida a la categoría.
- Una línea por producto. Primer + agrega una cantidad de lista; +/− modifica esa misma línea. La cantidad de lista no se interpreta como gramos, mililitros, paquetes ni inventario a menos que el usuario seleccione explícitamente la unidad en un flujo posterior. Si ya está en lista, la tarjeta muestra su cantidad real. Una sugerencia de la lista o despensa no se agrega sola.
- No pedir marca, tienda, variante, unidad de inventario ni precio para productos existentes. Mantener el alta explícita y separada cuando todavía no exista un producto; no inventar marcas o presentaciones para resolver una búsqueda sin resultados. No cambiar recetas, precios, stock, compras o historial al editar la lista.
- **B. Un lector reutilizable con búsqueda exacta:** guardar el código como texto, preservar ceros iniciales; normalizar formatos equivalentes UPC/EAN explícitamente, validar dígito de control y separar los códigos internos o de peso variable. No abrir QR como URL. Aislar búsqueda por cuenta.
- **Lista:** el código encuentra la presentación y muestra el producto genérico con opción de agregar. **Conteo:** enfoca la fila existente del producto o la agrega una vez; si la presentación es válida puede ofrecer el conteo por envase del CHG-218, sin registrar cantidades al escanear. **Factura:** precarga producto y presentación exactos en una línea del borrador; si no existe, deja el código prellenado en alta explícita de presentación o producto, sin guardar automáticamente. **Catálogo:** consulta o alta explícita según resultado.
- Código ambiguo: mostrar las opciones y pedir elección/revisión; nunca escoger ni crear un duplicado automáticamente. Código desconocido: buscar por nombre o asociar a existente antes de ofrecer crear.
- No incluye pago, sincronización con almacenes, catálogo público central, scraping ni sugerir precios sin datos. Exponer cámara por contexto en fases, no bloquear A mientras se valida B.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
Plantilla: listas del módulo Comidas (Compras), con vista de exploración y acceso a la lista actual.
- Compras → Agregar al mercado → Categoría o Buscar → + en la tarjeta → Ver lista. Conservar edición de cantidad y quitar de la lista. Indicador inferior informa cantidad de productos distintos, no monto.
- Solicitar cámara solo al tocar Escanear. Mostrar un código detectado por intento; pausar tras lectura, evitar repeticiones involuntarias y requerir una acción para agregar o volver a leer. Si se niega el permiso, no hay cámara, no hay soporte, o el código está dañado, dejar a un toque Escribir código o Buscar por nombre. Cerrar y liberar cámara al irse o pasar a segundo plano.
- Estados separados: sin lista, sin coincidencia, código no registrado, varias coincidencias, imagen ausente y cámara no disponible; mantener el contexto, anunciar resultados y confirmar que agregar o quitar no saca del catálogo.

### 3.2 Visual (ui-designer)
Reusar x-module-shell y componentes x-ui.*, paleta y tipografía existentes. Móvil primero: dos columnas para categorías y productos cuando el ancho lo permita; una en tamaños estrechos o zoom. Sin nuevas barras que compitan con navegación: ubicar el acceso a la lista sobre el pie persistente del shell y probar el área segura. Objetivos táctiles cómodos, imágenes decorativas con nombre escrito, icono de reserva sin desplazar el contenido.

```text
← Agregar al mercado
[ Buscar producto                     ][Escanear]
[ Frutas  · foto ] [ Despensa · foto ]
[ Limpieza· foto ] [ Lácteos  · foto ]
[ Manzana     +  ] [ Aceite    − 1 + ]
[ Ver lista · 2 productos ]
```

```mermaid
flowchart LR
  A[Compras] --> B[Explorar catálogo o buscar]
  B --> C[Agregar producto genérico]
  C --> D[Revisar la lista actual]
  B --> E[Escanear o escribir código]
  E -->|Una coincidencia| F[Mostrar producto para agregar]
  E -->|No registrado o ambiguo| G[Buscar o revisar antes de agregar]
  F --> C
```

### 3.3 Escritura (ux-writer)
«Agregar al mercado», «Buscar producto», «Escanear», «Escribir código», «Ver lista · {n} productos», «Ese código aún no está en tu catálogo» y «Ese código coincide con varias presentaciones». Diferenciar «Agregar a la lista», «Agregar al conteo» y «Agregar a la factura». No usar «comprado» para una intención.

## 4. Diseño técnico (software-architect)
- A: extender la entrada existente de MealShopping sobre catálogo e ingredientes, con prueba de aislamiento y cambios de cantidad resistentes a reintentos. Agregar campo nullable para referencia de imagen de categorías, siguiendo jerarquías existentes. No tocar InventarioLedger al agregar a la lista.
- **Imágenes por URL de entrega, no por enlace arbitrario:** usar almacenamiento administrado por MiSo y resolver a URL HTTPS, como los logos de tiendas (guardan referencia, no bytes en BD). Reutilizar ese patrón para categorías y luego fotos de productos. URL estable o CDN controlado; objetos privados con URL firmada cuando aplique. Imágenes optimizadas, carga diferida, fallback de icono. Si se habilita «pegar URL», validar origen/esquema y tamaño; no hacer fetch de URLs arbitrarias desde el servidor.
- B: separar lectura en dispositivo y resolución en servidor. No subir ni guardar video ni fotos de la cámara; transmitir solamente el código. Usar detección nativa solo si existe y soporta el formato; para compatibilidad real, evaluar un lector local alternativo y teclado como respaldo. HTTPS y permiso requeridos en web. No reutilizar el criterio débil de marca/nombre para resolver un código.
- Enlazar la resolución con CHG-218 y las fotos de producto con CHG-213. La base distingue ingrediente, presentación y precios; no crear otro catálogo. Documentos confirmados no se alteran.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Despensa → Aceite → + → volver → + | Interacción | Navegador móvil | Una línea, cantidad 2, estado preservado, sin tienda o variante |
| Sin foto, URL rota, pantalla estrecha | Visual | Navegador | Reserva estable; lista accesible y sin tapar navegación |
| Usuario A no puede listar/editar ítems, categorías o códigos de B | Acceso | Integración | Alcance por dueño obligatorio |
| Código exacto, desconocido, ambiguo y lectura repetida | Funcional | Servicio/UI | No duplica, no inventa, no muta sin acción |
| Permiso negado o navegador sin lector nativo | Interacción | Móvil real | Teclado disponible; cámara liberada tras cerrar |
| Compra, conteo y lista | Regresión | Integración | Cada destino conserva su semántica y stock no cambia antes de confirmar |

## 6. Documentación (tech-writer)
- Incorporar decisiones en docs/design-system.md y docs de compras/inventario solo al implementar. Probar Android Chrome e iOS Safari con dispositivos o marcar qué soporte no se verificó.
- Referencias web: https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia y https://developer.mozilla.org/en-US/docs/Web/API/Barcode_Detection_API .

## 7. Tareas
- [x] T1 · Catálogo visual conectado a la lista actual, con categorías ilustradas y navegación móvil — Resp: developer — Hecho cuando: se agregan y ajustan varios productos con un toque por ítem sin abrir formulario.
- [x] T2 · Imágenes de categorías a través de referencia administrada y alternativa sin foto — Resp: developer — Hecho cuando: cargan sin saltos y respetan el ámbito de acceso.
- [x] T3 · Crear lector reutilizable y probar búsqueda por código primero en el catálogo/lista — Resp: developer — Hecho cuando: funciona con códigos conocidos y alternativa por teclado, con ambigüedad y permisos cubiertos.
- [x] T4 · Reusar lector en conteo y factura — Resp: developer — Hecho cuando: enfoca la fila sin duplicados y solo prepara contenido de documentos, sin confirmar operaciones.

- [x] T5 · Unificar altura de pestañas y ubicar Agregar varios en el menú de creación — Resp: developer — Hecho cuando: no hay botón aislado sobre la navegación y el asistente abre desde Compras.

- [x] T6 · Separar total estimado de la tabla Por comprar — Resp: developer — Hecho cuando: se lee el subtotal por fila, el total está en el rail de escritorio y el resumen sigue disponible en móvil.

- [x] T7 · Abrir precios por tienda sin expandir la tabla — Resp: developer — Hecho cuando: el conteo es de tiendas y consulta/comparación conservan el contexto.

## 8. Bitácora de implementación (developer)
- T3/T4: un lector EAN-8, EAN-13 y UPC-A en el mercado, Conteo físico y Nueva compra. Búsqueda por cuenta, entrada manual y decisión explícita ante ambigüedad. En factura el código desconocido precarga el alta sin guardarla; en conteo una lectura repetida no duplica ni cambia cantidades.
- Validación local: 26 pruebas PHP (225 aserciones), build y Chromium con cámara simulada, permiso denegado, alta manual, conteo y factura. Falta cámara física en Android e iOS.
- A implementada localmente en el diálogo canónico de Compras: navegación por categorías, búsqueda por nombre o alias, cantidades y creación explícita. La lista usa next_purchase/to_buy; no cambia existencias, historial, precios ni compras.
- Ocho ilustraciones de categorías propias de MiSo servidas como SVG locales, referencias de imágenes para categorías y productos, y reutilización de logo_path para tiendas. market:image valida el dueño y el ID exacto, genera WebP a partir de un archivo local y no escribe nada en modo de vista previa. No se encontró una colección reutilizable de fotos/logos en las pantallas inspeccionadas de producción; queda pendiente obtener y verificar fuentes individuales.
- No se desplegó el código ni se ejecutó la migración en producción.

- Ajuste de revisión: navegación de Comidas antes de las acciones de cada vista. Agregar varios se conserva como opción del FAB y de la tarjeta Por comprar; Tiendas se administra desde Ajustes.

- Por comprar usa la tabla de gestión estándar con subtotales por producto y ofertas desplegables. El total conserva filtros y cubre todas las páginas de los resultados; si no hay precios, no muestra un cero engañoso.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-08 — Aprobado e iniciado. La cámara se mantiene por fuera de la primera entrega del carrito.
- 2026-12-08 — Aprobado por el usuario (Compuerta 2)
- 2026-12-08 — Movido a in-progress/ (En desarrollo)
- 2026-12-08 — Implementación terminada → En verificación
