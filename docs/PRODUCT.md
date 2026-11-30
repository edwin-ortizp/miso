# Producto — MiSo

_Última revisión: 2026-11-11_

## Visión y problema

MiSo es un asistente de crecimiento personal que ayuda a sostener hábitos y avanzar hacia metas mientras se combinan responsabilidades laborales y personales.

Su propósito es convertir las intenciones en acciones sostenidas: organizar lo que se quiere lograr, registrar lo que se hace y revisar el progreso para decidir cómo continuar.

**Dirección confirmada:** hábitos y objetivos son el centro del producto. Los demás módulos aportan contexto y apoyo. La IA es opcional; la experiencia principal debe funcionar sin ella.

## Usuarios y roles

| Rol | Necesidad principal | Tareas clave |
|---|---|---|
| Persona que combina trabajo y metas personales | Mantener constancia entre varias responsabilidades | Definir hábitos y objetivos, organizar acciones, registrar avances y revisar pendientes |

MiSo se orienta a usuarios externos, inicialmente con necesidades similares a las de su creador. No se han definido segmentos adicionales ni roles comerciales o de administración del producto.

## Propuesta de valor

Reunir hábitos, objetivos y acciones cotidianas con el contexto personal necesario para mantener la constancia y reconocer avances.

La amplitud de módulos debe servir a ese propósito. La existencia de una capacidad no implica que deba ocupar el mismo lugar en la experiencia principal.

## Funcionalidades actuales

**Observado en el repositorio:** existen rutas, componentes y modelos para las siguientes capacidades. Esta revisión no certifica estabilidad, despliegue ni adopción; su estado operativo queda pendiente de validación.

| Módulo | Qué permite |
|---|---|
| Mi día y panel | Consultar una vista diaria y acceder al cierre del día |
| Hábitos y hábitos a evitar | Registrar cumplimiento y consultar seguimiento |
| Objetivos | Registrar avances narrativos o numéricos y asociar tareas |
| Formación | Organizar carreras, posgrados, cursos y rutas personales con contenido jerárquico, categorías y accesos directos (CHG-138; conexiones y reservas pendientes) |
| Tareas | Organizar acciones mediante lista, calendario, kanban y otras vistas |
| Pomodoro | Registrar sesiones de concentración |
| Diario, ánimo y energía | Conservar experiencias y registros personales |
| Hidratación, ejercicio y salud | Registrar actividad, consumo, acontecimientos de salud y mediciones personales (presión arterial, glucosa, creatinina, peso, frecuencia cardiaca, saturación, temperatura, sueño, ciclo menstrual y medicamentos) |
| Alimentación | Gestionar planificación, recetas, preparaciones, compras e inventario |
| Relaciones y planes | Organizar personas, eventos, actividades y visitas |
| Vehículos | Registrar consumo, mantenimiento y gastos |
| Amigos | Conectar con otras cuentas de MiSo mediante un código o @usuario; cada persona decide si es visible (nombre y avatar, CHG-122), si comparte una racha de pareja (CHG-123) y si muestra su conteo semanal de acciones (CHG-124) |
| Colección | Reconocer acciones y avances mediante recompensas de juego |
| Estadísticas e integraciones | Consultar información agregada y conectar herramientas externas, incluido MCP |

## Reglas de negocio clave

- Los datos personales deben mantenerse aislados por usuario.
- Lo social es opt-in y mínimo: un amigo solo ve lo que la persona decide mostrar (hoy, nombre de usuario, nombre y avatar). Nunca ve tareas, hábitos, diario, salud ni Relaciones; eliminar o bloquear corta toda lectura. No hay buscador público de cuentas.
- En Relaciones todo lo que pasa con una persona es una interacción en su Historial (mensaje, llamada, nos vimos, momento especial, planes juntos, ánimo vinculado, tareas completadas). «Último contacto» y «Última vez que se vieron» se derivan del Historial: hablar no equivale a verse. El ánimo pertenece a la interacción que lo trajo; con la pareja existe la interacción privada «Intimidad» (sensible, fuera de superficies globales). Cada persona tiene Tendencias de al menos un año para ver la evolución de la relación.
- Hábitos y objetivos guían la priorización del producto.
- La IA complementa la experiencia; no es un requisito para su valor principal.
- La gamificación reconoce avances. Según la documentación vigente del juego, descansar o ausentarse no debe quitar recompensas obtenidas.
- Las mediciones de salud son un registro y una vista de tendencias para la persona. MiSo no es un dispositivo médico, no diagnostica ni recomienda tratamientos: ante valores fuera del rango de referencia informa de forma neutra y remite al profesional de salud. Los datos del ciclo menstrual son los más íntimos: se guardan como sensibles por defecto (el asistente solo los consulta si se lo piden expresamente), con notas y síntomas cifrados, sin recordatorios y con una estimación que no es un método anticonceptivo ni un diagnóstico. Se justifican por su relación con hábitos y objetivos (sueño, hidratación, ejercicio), no como módulo clínico independiente.
- La presencia de registro de cuentas en el código no demuestra que el producto esté preparado para un lanzamiento público.

## Métricas de éxito

**Resultado confirmado:** mayor constancia y avance en hábitos y objetivos.

Se proponen estas señales, pendientes de acordar definiciones, instrumentación y objetivos:

- Cumplimiento de hábitos respecto de lo que cada persona se propone.
- Continuidad del avance registrado hacia objetivos.
- Percepción del usuario sobre si MiSo le ayuda a sostener sus compromisos.

No se dispone de una línea base ni de resultados medidos. Abrir la aplicación o acumular registros no demuestra por sí solo crecimiento personal.

## Fuera de alcance

- Hacer de la IA una dependencia obligatoria.
- Priorizar nuevos módulos sin relación clara con hábitos, objetivos o sus barreras.
- Definir en este documento precios, monetización o compromisos de lanzamiento.
- Presentar capacidades existentes como validadas con usuarios sin evidencia.

## Supuestos e hipótesis abiertas

| Hipótesis | Cómo validarla |
|---|---|
| Personas con responsabilidades similares encuentran dificultades parecidas para sostener hábitos | Entrevistar a posibles usuarios sobre situaciones concretas y herramientas actuales |
| Reunir contexto personal facilita la constancia | Observar si ese contexto ayuda a decidir y actuar durante el uso cotidiano |
| La amplitud de módulos puede acompañar sin abrumar | Probar el recorrido inicial y la selección de capacidades relevantes |
| La gamificación ayuda a mantener continuidad | Recoger feedback y observar su relación con acciones reales, no solo con uso del juego |

Quedan pendientes el modelo de negocio, el canal de adquisición y las condiciones de una primera prueba con terceros.

## Decisiones y lecciones

- 2026-11-11 — Orientar MiSo a terceros con responsabilidades laborales y metas personales — Confirmado en entrevista.
- 2026-11-11 — Priorizar hábitos y objetivos; mantener los demás módulos como apoyo — Confirmado en entrevista.
- 2026-11-11 — Evaluar el éxito por constancia y avance — Confirmado en entrevista.
- 2026-11-11 — Mantener la IA como ayuda opcional — Confirmado en entrevista.
