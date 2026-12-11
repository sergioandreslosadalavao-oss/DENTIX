# Migración pragmática a POO — reglas de negocio a entidades/repositorios

Branch: `refactor/poo-dominio-reglas` (desde `origin/feature/arquitectura_mvc` @ 3588b3b). Delivery: work-unit commits en la rama; sin push ni PR sin autorización. Test runner: `php tests/run.php` (verificado: 72 passed, 0 failed).

## Specs

S1. Solicitud original del usuario (verbatim): "nescesito que migremos eso bien a POO"

S2. Alcance aceptado por el usuario (verbatim de la opción elegida): "Pragmática (recomendada) — Mover reglas de negocio y validaciones de controladores/modelos a entidades y repositorios OOP, manteniendo el SQL y las firmas públicas. AuthService sigue siendo el dueño de la autenticación. Bajo riesgo, no rompe flujos."

S3. Restricciones derivadas: no modificar `AuthService` ni los helpers `*_auth.php`; no cambiar firmas públicas de modelos/controladores (los tests actuales las consumen); no tocar esquema SQL; cada regla movida debe quedar con una sola implementación y ser verificada por tests RED→GREEN.

S4. Alcance ampliado por el usuario el 2026-12-11: "nescesito que me ayudes a solventar esos problemas" — se incluyen los puntos que antes quedaron fuera (auth sin callers, validaciones de OdontologoController, consumo de `ExportableInterface` en `reportes.php`, textos repetidos en `CitaController`). Siguen requiriendo decisión humana explícita: borrar/mover `app/poo/` del worktree principal, merge a `main`, cierre del milestone y cualquier push.

S5. Criterio de cierre: `php tests/run.php` con 62 o más pruebas y 0 fallas; reglas de negocio antes duplicadas en controladores/modelos delegan en las entidades `Cita`/`ServicioBase`/`Consultorio` o en repositorios OOP; ninguna firma pública cambiada; diffs revisados con `git diff --check`.

## Tasks

- T1 (S1-S3): `Cita::normalizarHorario()`/`esHorarioValido()` y `validarMotivoCancelacion()` son la única definición; `PacienteController::requestAppointment()` y `CitaModel::cancel()` delegan en ellas. Ruta: inline. Estado: completado, RED 4 fallas → GREEN.
- T2 (S1-S3): `ServicioFormulario::validar()` concentra el validador del formulario (mensajes, límites y normalización idénticos); `ServicioController::validateService()` delega conservando su firma. Ruta: inline. Estado: completado.
- T3 (S1-S3): `Consultorio::validarNombre()` concentra normalización y validación de nombre; `ConsultorioController` delega conservando mensajes y flujo. Ruta: inline. Estado: completado.
- T4 (S5): verificación completa y documento ODD. Ruta: inline. Estado: completado (`php -l` limpio en 7 archivos; suite 66/0). No se generó comentario externo porque el usuario no lo pidió en esta tarea.
- T5 (S4, L8): `Cita::mensajeErrorBaseDatos()` y `validarIdentificadores()`; `CitaController` y `CitaModel` delegan. Ruta: inline. Estado: completado.
- T6 (S4, L8): `OdontologoFormulario` centraliza las validaciones puras; `OdontologoController` conserva solo SQL (slug/correo/ocupante). Ruta: inline. Estado: completado.
- T7 (S4, L8): `ReportesController` consume `ExportadorReportes` con importación explícita y pasa el objeto a la vista; `reportes.php` lee `obtenerTipoContenido()`/`obtenerNombreArchivo()` sin llamar `generar()`. `Recepcionista` se usa como objeto de presentación en la vista. Ruta: inline. Estado: completado.
- T8 (S4, L8): corregidos los 5 `require` rotos de `boton_cerrar_sesion.php` en plantillas MVC. Ruta: inline. Estado: completado.
- T9 (S5): suite final 72/0 con tests de render de reportes y de `xlsx_writer::build()`. Ruta: inline. Estado: completado.

## Log

L1 (verbatim): "nescesito que migremos eso bien a POO"

L2: Ante la pregunta "¿Hasta dónde querés llevar la migración a POO?", el usuario eligió "Pragmática (recomendada)": reglas de negocio y validaciones a entidades/repositorios, SQL y firmas públicas intactos, `AuthService` como dueño de autenticación.

L3: La auditoría previa (`3588b3b`) concluyó migración PARCIAL: capa POO delgada sobre modelos SQL y validaciones en controladores; duplicación en `CitaModel.php:118,130,149` y regla de horario en `PacienteController.php:493`. El mapeo detallado se hizo con un explorador antes de escribir código.

L4: Risk: none (la capa POO gana métodos estáticos nuevos; los controladores delegan sin cambiar firmas, mensajes ni SQL; `AuthService` y `*_auth.php` intactos). `tests/migracion_reglas.test.php` escrito primero: RED 4 fallas → GREEN 66 passed, 0 failed. `php -l` limpio en los 7 archivos PHP tocados. Efecto colateral menor y aceptable: `Cita::esHorarioValido()` acepta `HH:MM:SS` con segundos `00`, igual que `Cita::setHora()`, mientras el regex anterior del controlador solo aceptaba `HH:MM`.

L5: Fuera de esta unidad, documentado para el cierre del milestone: `CitaModel::markNoShow()`/`confirmPending()` conservan la guarda de estado en SQL (no tienen callers de producción y cambiar sus UPDATE rompería `tests/cita.test.php`); `CitaController::translateDatabaseError()` repite textos de la entidad; `OdontologoController` valida campos sin entidad de dominio; la autoridad de autenticación sigue en `AuthService` por decisión del usuario.

L6: Commit `6be7a06`. Evaluación nativa RDD: `risk: medium`, `review_due: false` (`under_budget`), sin ciclo de revisión. Sin push ni PR.

L7 (verbatim): "bueno, nescesitamos solventar todos los errores, para poder hacer un push,no vas a hacer nada hasta que me digas que ya se solventaron los problemas". El agente se detuvo y no ejecutó ninguna acción hasta el siguiente mensaje.

L8 (verbatim): "nescesito que me ayudes a solventar esos problemas". Se reabre el trabajo sobre los puntos pendientes de L5, con el alcance ampliado de S4.

L9: Segunda unidad: `tests/migracion_pendiente.test.php` escrito primero (RED 3 fallas) y luego implementado: mensajes de BD e ids en `Cita`, `OdontologoFormulario`, objeto `Recepcionista`, consumo de `ExportableInterface` en `reportes.php`, xlsx real vía `build()` y corrección de 5 includes rotos. `php -l` limpio en todos los archivos tocados; suite 72 passed, 0 failed. Se corrigió además un bug latente: `ReportesController` usaba `ExportadorReportes` sin importarlo en su namespace.

L10: Quedan fuera de lo ejecutable sin autorización humana: borrar/mover `app/poo/` del worktree principal (datos del usuario), merge a `main`, cierre del milestone y push/PR. Sin base de datos real ni credenciales en el repo (`config/database.php` gitignored), así que no se agregó un test con PostgreSQL. Las guardas de estado de `CitaModel::confirmPending()/markNoShow()` permanecen en SQL: hidratar la entidad exigiría un SELECT previo que rompe `tests/cita.test.php` y cambiaría la firma pública.
