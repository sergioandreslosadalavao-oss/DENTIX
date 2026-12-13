# MVC refactor (URL-preserving) — DENTIX
Branch: `refactor/mvc-url-preserving` | Delivery: work-unit commits on the feature branch (about 400 authored changed lines per unit) | Test runner: `php tests/run.php`
Objective: turn the existing procedural PHP app into a structured MVC without changing any public `.php` URL.

## Specs

**S1** — Original request, verbatim:
> bueno, nescesito que me ayudes en algo grande, te voy a pasar un proyecto que llevo realizando con un equipo de trabajo, y nescesito que me ayudes a modificar la estructura de este proyecto para que sea MVC bien estructurado, y resolviendo problemas de codigo espaguetti o algo asi, nescesito que la remoldees /opt/lampp/htdocs/DENTIX

**S2** — Architecture decision selected by the user, verbatim: `Preservar URLs (Recomendado)`.
Decision derived from that choice (not a user quote): every existing `.php` path stays reachable at the same URL; each becomes a thin front script delegating to a controller. No links, form actions or redirects are renamed. `public/` and a rewrite/front-controller are explicitly out of scope.

**S3** — Assumption (derived from S1 + codebase diagnosis, not a user quote): "MVC bien estructurado" means:
- `app/Core/` infrastructure (bootstrap, database wrapper, controller base, view renderer, flash service).
- `app/Models/` own all SQL, one query definition per rule; duplicated queries are reused, not re-implemented.
- `app/Controllers/` own request handling (method checks, input, auth, CSRF, redirects, session flashes).
- `view/` templates receive prepared arrays and contain no SQL, no ` $_POST` handling and no business decisions.
- `app/Services/` hold cross-cutting code: auth/CSRF, catalog rules (RN-21/RN-22), XLSX export, shared layout partials.
- Existing global helper function names remain available as thin compatibility wrappers until their callers are migrated.

**S4** — Acceptance criteria (observable):
- `git diff` keeps every existing `.php` path; no file is deleted or renamed except dead stubs explicitly recorded in `## Log`.
- `grep` shows zero SQL keywords (`SELECT|INSERT|UPDATE|DELETE|ALTER`) and zero `$_POST`/`REQUEST_METHOD` in `view/**/*.php`.
- Every entry point is at most a bootstrap `require` plus one controller call.
- All PHP files pass `php -l`.
- `php tests/run.php` passes, covering: URL/link surface unchanged, CSRF/session behavior unchanged, model query behavior for one rule per module, and the cita include/redirect bug.
- Behavior-sensitive paths preserved verbatim: role session keys, flash keys, CSRF field name `csrf_token`, CSRF helper signatures, RN-21/RN-22 rules, DDL side effects (`asegurarTablaConsultorio`, `ALTER TABLE paciente`), XLSX output bytes.

**S5** — Assumption: no Composer/PHPUnit is installed (`composer: command not found`), so tests use a plain-PHP runner with a fake database wrapper. `pdo_pgsql` exists locally; no `config/database.php` exists in this checkout (gitignored), so tests must not depend on a live database.

**S6** — Out of scope / follow-ups (observed, not authorized here):
- `docker-compose.yml` sets `APACHE_DOCUMENT_ROOT=/var/www/html/public` but no `public/` directory exists; fixing that needs a separate decision because preserving URLs removes the need for `public/`.
- `?export=csv` in `view/recepcionista/reportes.php` currently still produces XLSX; preserve behavior, do not "fix" it.
- Pre-existing session-cookie hardening difference in `recepcionista_auth.php` (bare `session_start()`); preserve during refactor, report as follow-up.

**S7** — Spaghetti defects explicitly in scope (found in diagnosis, path:line evidence):
- 28 files issue SQL directly (~101 `prepare/query/exec` sites); views embed raw SQL and fallback query pairs (`view/cita/lista_citas.php:29-80`).
- POST handling inside views (`view/paciente/portal_paciente.php:38-108`, `view/odontologo/panel_odontologo.php:16-74`, `view/recepcionista/lista_recepcionista.php:15-42`, `view/servicio/form_servicio.php:11-33`).
- Duplicate logic: `generarSlug()` (`app/logica_odontologo.php:12-23`) vs `generarSlugOdontologo()` (`view/odontologo/form_odontologo.php:8-19`); duplicate login/name-check queries (`app/logica_recepcionista.php:62` vs `view/recepcionista/form_recepcionista.php:18`; `app/logica_servicio.php:109` vs `view/servicio/form_servicio.php:21`).
- Broken relative redirect: `view/cita/lista_citas.php:21-23` includes `app/logica_cita.php`, whose `header('Location: ../view/cita/lista_citas.php')` resolves against the browser URL.
- Dead code behind unconditional `exit`: `view/cita/form_cita.php:6-9`, `view/cita/editar_cita.php:6-9`, `view/paciente/editar_paciente.php:7-10`, `view/paciente/agendar_cita.php:10-11`, `view/recepcionista/login_recepcionista.php:2`.

## Tasks

- **T1** — S3,S4,S5: Add `app/Core` infrastructure + plain-PHP test harness, no behavior change. route: inline. status: done — RED was `Interface Dentix\Core\StatementInterface not found`; GREEN `6 passed, 0 failed`, `php -l` clean on app/ and tests/. commit: `af1e3cc`
- **T2** — S2,S4,S7: Consolidate auth/CSRF into `app/Services/AuthService.php` with compatibility wrappers; fix cita redirect. Risk: item 2 (security) + item 3 (shared contract). route: inline. status: checks green (`11 passed, 0 failed`; six relative cita redirects gone); independent verification pending. commit: pending (recorded in next task)
- **T3** — S1,S3,S4,S7: Servicio vertical slice: `ServicioModel`, `ServicioController`, templates, dedupe name check, tests. route: inline. status: done — `16 passed, 0 failed`, all PHP files pass `php -l`; service templates have no SQL/POST handling. commit: —
- **T4** — S1,S3,S4,S7: Cita vertical slice: `CitaModel`, `CitaController`, view fallback queries deduped, dead stubs handled, tests. route: inline. status: done — endpoints delegan al controlador y las plantillas no contienen SQL ni manejo de método HTTP; validaciones del módulo y pruebas preservadas. commit: —
- **T5** — S1,S3,S4,S7: Paciente vertical slice: `PacienteModel`, `PacienteController`, templates, preserve `ALTER TABLE` side effect and cookie flags, tests. Risk: item 1 (persisted schema DDL). route: inline. status: done — registro, login, portal, perfil, directorio y acciones legacy delegan; se conservaron el DDL y las claves de sesión/cookies. commit: —
- **T6** — S1,S3,S4,S7: Odontólogo + Consultorio slice: `OdontologoModel`, `ConsultorioModel`, controllers, RN-21/RN-22 service, DDL preserved, tests. Risk: item 1 (catalog DDL). route: inline. status: done — consultas del catálogo extraídas a `OdontologoCatalogoModel`, DDL y reglas RN-19..22 conservadas; agregadas pruebas de reglas puras. commit: —
- **T7** — S1,S3,S4,S6,S7: Recepcionista + Reportes slice: `RecepcionistaModel`, `ReporteModel`, `ReporteXlsxExporter` service, orphan endpoint resolved, tests. route: inline. status: done — endpoint legacy de registro restaurado, logout delegado y exportador separado sin cambiar la salida XLSX; consultas de reportes en modelo. commit: —
- **T8** — S3,S4: Final integration: URL-surface verification, view-boundary scan, README update and full suite. route: inline. status: done — se conservaron todas las rutas PHP rastreadas; no hay SQL, `$_POST` ni `REQUEST_METHOD` en `view/`; lint y 25 pruebas pasan. La configuración PostgreSQL local no está disponible, así que los flujos con DB real no pudieron ejecutarse. commit: —

## Log

**L1** — User's original request, verbatim:
> bueno, nescesito que me ayudes en algo grande, te voy a pasar un proyecto que llevo realizando con un equipo de trabajo, y nescesito que me ayudes a modificar la estructura de este proyecto para que sea MVC bien estructurado, y resolviendo problemas de codigo espaguetti o algo asi, nescesito que la remoldees /opt/lampp/htdocs/DENTIX

- User selected `Preservar URLs (Recomendado)` when asked whether to preserve current URLs or migrate to a `public/` front controller.
- Diagnosis delegated to a read-only explorer: 41 PHP files, 28 with direct SQL (~101 sites), procedural POST handlers, duplicate logic, broken relative include/redirect, `config/database.php` absent and gitignored, no tests, no Composer, PHP 8.4 CLI with `pdo_pgsql`.
- Original branch `main` -> feature branch `refactor/mvc-url-preserving` (worktree was clean).
- Route declaration: all tasks inline. No writer trigger (no parallel independent units; no context backstop yet). T2, T5 and T6 name high-risk items and therefore get an independent verifier after their own checks, per the Verification trigger.
- Engram mirror: pending. `mem_save` returned `ambiguous_project` with `available_projects: [lavat, sergioandreslosadalavao-oss]`; no project was guessed. Local `odd/tasks/mvc-refactor.md` is the source of truth; resync after the user selects a project or the repo gets `.engram/config.json`.

**L2** — Completed T3 as the first MVC vertical slice:
- Added `app/Models/ServicioModel.php` and `app/Controllers/ServicioController.php`; kept the four existing service page URLs and `app/logica_servicio.php` as thin delegating endpoints.
- Moved service HTML into `view/templates/servicio/`, moved SQL and request/CSRF handling out of those templates, and consolidated the case-insensitive duplicate-name rule in the model.
- Preserved the `odontologo.especialidad` synchronization when a service is renamed, the existing flash messages, CSRF field, URL targets, and public-catalog failure response. Added focused model tests.
- Validation: `php tests/run.php` (`16 passed, 0 failed`), `php -l` across all project PHP files, and `git diff --check`.
- Remaining work: T4–T8 still required before describing the whole project as MVC.

**L3** — Completed module slices T4–T7:
- Citas, pacientes, odontólogos, consultorios, recepción y reportes ahora usan controladores/modelos y plantillas separadas, conservando los endpoints públicos existentes.
- Los helpers globales de catálogo se conservaron como wrappers de compatibilidad; los controladores usan `OdontologoCatalogoModel` directamente.
- `ReporteModel` concentra consultas de reportes y `ReporteXlsxExporter` genera las hojas fuera de la vista. El comportamiento heredado `?export=csv` que entrega XLSX se conserva.
- El endpoint de registro de recepción fue restaurado en `app/logica_recepcionista.php`; el logout y el redirect de login también delegan al controlador.
- README actualizado. La búsqueda de SQL y variables de método HTTP/POST en `view/` no encontró coincidencias.
- Validación: `php tests/run.php` (`25 passed, 0 failed`), lint de archivos PHP en `app/`, `view/` y `tests/`, y `git diff --check`.
- T8 validado: todos los paths PHP previamente rastreados siguen presentes, lint global limpio, suite con 25 pruebas exitosas, búsqueda sin SQL/POST/REQUEST_METHOD en `view/` y `git diff --check` limpio. No se pudo hacer prueba de integración con PostgreSQL porque no hay `config/database.php`; queda como limitación ambiental, no como fallo de test.
