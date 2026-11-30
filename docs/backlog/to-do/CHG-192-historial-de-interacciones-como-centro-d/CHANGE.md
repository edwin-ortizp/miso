# CHG-192 · Historial de interacciones como centro de Relaciones
**Estado:** Borrador
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-11-30 · **Aprobado:** — · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
<!-- Para el usuario: sin jerga. Si no se entiende en 30 segundos, reescríbelo. -->
- Qué vas a ver distinto: cada persona tiene un solo botón «Registrar interacción» (mensaje, llamada, nos vimos, plan, momento especial). Todo queda en su Historial y la persona muestra dos fechas: último contacto y última vez que se vieron.
- Cómo comprobarlo tú: registra una llamada a alguien: deja de estar «Por contactar», pero su «última vez que nos vimos» no cambia. Registra un plan con esa persona: cambian las dos.

## 1. Resumen
Hoy ánimo, planes, acontecimientos y «Registrar contacto» se registran desde lugares distintos, y el contacto rápido no deja rastro en el Historial. Se unifica bajo el concepto de interacción: un solo punto de entrada que crea el registro adecuado (acontecimiento, visita a plan, ánimo vinculado), y fechas derivadas del Historial en vez de manuales. Sin tablas nuevas.

## 2. Producto (product-manager)
- Problema / usuario: el usuario siente que lo que vive con una persona (hablar, verse, salir, cómo se sintió) queda disperso y no se conecta.
- Incluye:
  - Acción «Registrar interacción» (principal en el listado y en la ficha) con tipos: Mensaje, Llamada, Nos vimos, Plan (crea visita al plan), Momento especial. Opcional: cómo te sentiste (ánimo vinculado) y nota.
  - Toque rápido desde el listado: registra un contacto de hoy y ofrece «Deshacer» / «Agregar detalle».
  - Llamada/mensaje y verse en persona son dimensiones distintas: «Último contacto» (cualquier interacción) y «Última vez que se vieron» (Nos vimos o Plan), ambas calculadas del Historial.
  - «Por contactar» usa el último contacto; el seguimiento puede configurarse por cualquiera de las dos fechas.
  - El Historial suma las tareas vinculadas completadas.
- No incluye: citar a una persona desde el Diario (queda como cambio futuro, ver §9).
- Criterios de aceptación:
  - Dado una persona, cuando registro una llamada, entonces aparece en su Historial, se actualiza «Último contacto» y no cambia «Última vez que se vieron».
  - Dado una persona, cuando registro un plan con ella, entonces se crea la visita al plan, aparece en el Historial y cambian ambas fechas.
  - Dado un registro rápido, cuando pulso Deshacer, entonces desaparece del Historial y las fechas vuelven a su valor anterior.

## 3. UX/UI
<!-- Sin pantallas: escribe "No aplica — motivo" en cada parte. Con UI, approve exige un boceto ASCII en un bloque de código. Si hay flujo, agrega un diagrama en un bloque mermaid. -->
### 3.1 Experiencia (ux-designer)
- Plantilla: Gestión (listado) y ficha de persona; el registro usa el diálogo canónico de formularios.
```
Registrar interacción · Adriana
( Mensaje )( Llamada )( Nos vimos )( Plan )( Momento )
¿Cómo te sentiste?  😞 😐 🙂 😄   (opcional)
Nota ____________________________
                         [Cancelar] [Guardar]
```
- Flujo y cantidad de pasos:
- Qué contiene cada pantalla y qué es lo más importante:
- Estados (vacío / carga / error / éxito / validaciones):
- Información necesaria y momento de presentación:
- Accesibilidad de uso (teclado, foco, errores):

### 3.2 Visual (ui-designer)
- Distribución:
- Componentes existentes a reutilizar (ruta):
- Jerarquía, color, tipografía y espaciado (tokens):
- Responsive y contraste:

### 3.3 Escritura (ux-writer)
- Ubicación y estado:
- Textos finales (variables y variantes):
- Reglas de docs/UX-WRITING.md aplicadas:
- Criterios de aceptación de los textos:

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
- Enfoque y patrones a seguir:
- Riesgos y mitigación:
- Qué NO tocar:

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
- Comando para verificar:
- Regresión a vigilar:

## 6. Documentación (tech-writer)
- Docs a actualizar:

## 7. Tareas
<!-- Primero lo que cambia para el usuario; el detalle técnico después. Formato:
- [ ] T1 · qué cambia (en simple) — Resp: developer — Modelo: perfil — Archivos: … — Hecho cuando: … -->

## 8. Bitácora de implementación (developer)

## 9. Preguntas abiertas, decisiones e historial
- 2026-11-30 — Decisión del usuario: una llamada no equivale a verse en persona; se manejan como dimensiones distintas.
- 2026-11-30 — Futuro (fuera de alcance): citar a una persona desde el Diario para que la entrada aparezca en su Historial.
- Abierta: ¿«Por contactar» debe poder basarse en «Última vez que se vieron» para algunas personas (p. ej. familia cercana)?
- 2026-11-30 — Creado en to-do/ (Borrador, nivel M)
