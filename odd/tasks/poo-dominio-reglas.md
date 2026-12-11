# Migración pragmática a POO — reglas de negocio a entidades/repositorios

Branch: `refactor/poo-dominio-reglas` (desde `origin/feature/arquitectura_mvc` @ 3588b3b). Delivery: work-unit commits en la rama; sin push ni PR sin autorización. Test runner: `php tests/run.php` (verificado: 66 passed, 0 failed).

## Specs

S1. Solicitud original del usuario (verbatim): "nescesito que migremos eso bien a POO"

S2. Alcance aceptado por el usuario (verbatim de la opción elegida): "Pragmática (recomendada) — Mover reglas de negocio y validaciones de controladores/modelos a entidades y repositorios OOP, manteniendo el SQL y las firmas públicas. AuthService sigue siendo el dueño de la autenticación. Bajo riesgo, no rompe flujos."

S3. Restricciones derivadas: no modificar `AuthService` ni los helpers `*_auth.php`; no cambiar firmas públicas de modelos/controladores (los tests actuales las consumen); no tocar esquema SQL; cada regla movida debe quedar con una sola implementación y ser verificada por tests RED→GREEN.

S4. Fuera de alcance (corresponde a la opción "Integral", no aceptada): que los objetos de usuario sean la autoridad del login; unificar `get*`/`obtener*`; eliminar `app/poo/` del worktree principal; merge a `main` o cierre del milestone.

S5. Criterio de cierre: `php tests/run.php` con 62 o más pruebas y 0 fallas; reglas de negocio antes duplicadas en controladores/modelos delegan en las entidades `Cita`/`ServicioBase`/`Consultorio` o en repositorios OOP; ninguna firma pública cambiada; diffs revisados con `git diff --check`.

## Tasks

- T1 (S1-S3): `Cita::normalizarHorario()`/`esHorarioValido()` y `validarMotivoCancelacion()` son la única definición; `PacienteController::requestAppointment()` y `CitaModel::cancel()` delegan en ellas. Ruta: inline. Estado: completado, RED 4 fallas → GREEN.
- T2 (S1-S3): `ServicioFormulario::validar()` concentra el validador del formulario (mensajes, límites y normalización idénticos); `ServicioController::validateService()` delega conservando su firma. Ruta: inline. Estado: completado.
- T3 (S1-S3): `Consultorio::validarNombre()` concentra normalización y validación de nombre; `ConsultorioController` delega conservando mensajes y flujo. Ruta: inline. Estado: completado.
- T4 (S5): verificación completa y documento ODD. Ruta: inline. Estado: completado (`php -l` limpio en 7 archivos; suite 66/0). No se generó comentario externo porque el usuario no lo pidió en esta tarea.

## Log

L1 (verbatim): "nescesito que migremos eso bien a POO"

L2: Ante la pregunta "¿Hasta dónde querés llevar la migración a POO?", el usuario eligió "Pragmática (recomendada)": reglas de negocio y validaciones a entidades/repositorios, SQL y firmas públicas intactos, `AuthService` como dueño de autenticación.

L3: La auditoría previa (`3588b3b`) concluyó migración PARCIAL: capa POO delgada sobre modelos SQL y validaciones en controladores; duplicación en `CitaModel.php:118,130,149` y regla de horario en `PacienteController.php:493`. El mapeo detallado se hizo con un explorador antes de escribir código.

L4: Risk: none (la capa POO gana métodos estáticos nuevos; los controladores delegan sin cambiar firmas, mensajes ni SQL; `AuthService` y `*_auth.php` intactos). `tests/migracion_reglas.test.php` escrito primero: RED 4 fallas → GREEN 66 passed, 0 failed. `php -l` limpio en los 7 archivos PHP tocados. Efecto colateral menor y aceptable: `Cita::esHorarioValido()` acepta `HH:MM:SS` con segundos `00`, igual que `Cita::setHora()`, mientras el regex anterior del controlador solo aceptaba `HH:MM`.

L5: Fuera de esta unidad, documentado para el cierre del milestone: `CitaModel::markNoShow()`/`confirmPending()` conservan la guarda de estado en SQL (no tienen callers de producción y cambiar sus UPDATE rompería `tests/cita.test.php`); `CitaController::translateDatabaseError()` repite textos de la entidad; `OdontologoController` valida campos sin entidad de dominio; la autoridad de autenticación sigue en `AuthService` por decisión del usuario.
