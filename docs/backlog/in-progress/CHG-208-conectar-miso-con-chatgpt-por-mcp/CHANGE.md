# CHG-208 · Conectar MiSo con ChatGPT por MCP
**Estado:** En verificación
**Nivel:** M
**Modelo sugerido:** estandar
<!-- Estados y nivel se cambian SOLO con node .claude/team.mjs. Modelo: un perfil de docs/TEAM_MODELS.md -->
**Creado:** 2026-12-03 · **Aprobado:** 2026-12-03 · **Cerrado:** —
**Relacionado:** —

## 0. En palabras simples
- Qué vas a ver distinto: MiSo deja de rechazar dos tipos de peticiones antes de pedir inicio de sesión, y puede anotar qué intenta ChatGPT.
- Cómo comprobarlo tú: despliega, activa el diagnóstico, conecta ChatGPT y revisa `mcp-diagnostics.log`.

## 1. Resumen
ChatGPT falla antes de abrir MiSo; Claude y Codex conectan. La causa no está confirmada. Se corrigen dos rechazos comprobados en producción (Origin y versión), se separan los límites de peticiones y se agrega un diagnóstico temporal.

## 2. Producto (product-manager)
- Problema / usuario: nunca se ha podido conectar MiSo con ChatGPT.
- Incluye: origen, versión, límites, diagnóstico y documentación.
- No incluye: CIMD, `iss`, cambios en vendor ni en herramientas MCP.
- Criterios de aceptación (Dado/Cuando/Entonces):
  - Dado Origin `https://chatgpt.com` sin token, cuando llama a MiSo, entonces recibe 401 con `WWW-Authenticate`; un origen ajeno recibe 403.
  - Dada una versión desconocida, cuando no hay token recibe 401; en `initialize` con token, 200; en otro método con token, 400.
  - Dado el límite de consultas agotado, cuando se registra un cliente, entonces no queda bloqueado.
  - Dado el diagnóstico activo, cuando llega una petición, entonces no guarda tokens, códigos ni parámetros.
  - Dado el despliegue, cuando ChatGPT conecta, entonces puede ejecutar una herramienta.

## 3. UX/UI
### 3.1 Experiencia (ux-designer)
No aplica — sin pantallas.

### 3.2 Visual (ui-designer)
No aplica — sin pantallas.

### 3.3 Escritura (ux-writer)
No aplica — sin textos de interfaz.

## 4. Diseño técnico (software-architect)
- Archivos a crear / modificar:
  - `config/mcp.php`
  - `config/logging.php`
  - `app/Http/Middleware/ValidateMcpTransport.php`
  - `app/Http/Middleware/LogMcpDiagnostics.php`
  - `app/Providers/AppServiceProvider.php`
  - `bootstrap/app.php`
  - `routes/ai.php`
  - `.env.example`
  - `tests/Feature/Mcp/McpHttpLifecycleTest.php`
  - `tests/Feature/OAuth/McpDiagnosticsTest.php`
  - `tests/Feature/OAuth/OAuthDiscoveryTest.php`
  - `docs/integrations/mcp-oauth.md`
  - `docs/integrations/mcp-review.md`
- Enfoque: limitador con nombre `mcp-oauth`; middleware global que sale enseguida si está apagado; canal de log propio para no depender de LOG_LEVEL.
- Riesgos y mitigación: datos en el log → lista cerrada de campos, sin parámetros; apagado por defecto.
- Qué NO tocar: vendor, Passport, AuthenticateMcpRequest y herramientas MCP.

## 5. Pruebas (qa-tester)
| Caso | Tipo | Nivel | Test |
|---|---|---|---|
| Origen y versión | Feature | PHP | tests/Feature/Mcp/McpHttpLifecycleTest.php |
| Límites separados | Feature | PHP | tests/Feature/OAuth/OAuthDiscoveryTest.php |
| Diagnóstico sin secretos | Feature | PHP | tests/Feature/OAuth/McpDiagnosticsTest.php |
- Comando para verificar: `php artisan test tests/Feature/OAuth tests/Feature/Mcp/McpHttpLifecycleTest.php`
- Regresión a vigilar: Claude, Codex y tokens `lt_ai_`.

## 6. Documentación (tech-writer)
- Docs a actualizar: docs/integrations/mcp-oauth.md, docs/integrations/mcp-review.md

## 7. Tareas
- [x] T1 · ChatGPT llega a la petición de inicio de sesión — Resp: developer — Archivos: config/mcp.php, app/Http/Middleware/ValidateMcpTransport.php, tests/Feature/Mcp/McpHttpLifecycleTest.php — Hecho cuando: pasan las pruebas de origen y versión
- [x] T2 · Consultar cómo conectarse no bloquea el registro — Resp: developer — Archivos: routes/ai.php, app/Providers/AppServiceProvider.php, tests/Feature/OAuth/OAuthDiscoveryTest.php — Hecho cuando: pasa la prueba de límites
- [x] T3 · Anotar los intentos sin guardar secretos — Resp: developer — Archivos: app/Http/Middleware/LogMcpDiagnostics.php, bootstrap/app.php, config/mcp.php, config/logging.php, .env.example, tests/Feature/OAuth/McpDiagnosticsTest.php — Hecho cuando: pasa la prueba de diagnóstico
- [ ] T4 · Conectar ChatGPT en producción y ejecutar una herramienta — Resp: qa-tester — Hecho cuando: ChatGPT lista los hábitos y Claude y Codex siguen funcionando
- [ ] T5 · Explicar la conexión y el diagnóstico — Resp: tech-writer — Archivos: docs/integrations/mcp-oauth.md, docs/integrations/mcp-review.md — Hecho cuando: docs al día

## 8. Bitácora de implementación (developer)
- 2026-12-03 — T1, T2 y T3 listas. Pruebas de OAuth y McpHttpLifecycleTest: 45 pasan. No se corrió la suite completa. Documentos escritos; tech-writer debe revisar T5.

## 9. Preguntas abiertas, decisiones e historial
- 2026-12-03 — Creado en to-do/ (Borrador, nivel M)
- 2026-12-03 — Plan aprobado por el usuario en modo plan (Compuerta 2).
- 2026-12-03 — Aprobado por el usuario (Compuerta 2)
- 2026-12-03 — Movido a in-progress/ (En desarrollo)
- 2026-12-03 — El usuario autorizó start --force con CHG-106, 165, 166 y 167 en desarrollo.
- LECCIÓN: ninguna hasta confirmar la causa en producción.
- 2026-12-03 — Implementación terminada → En verificación
