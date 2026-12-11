# POO — Interfaces y jerarquía polimórfica de Servicios y Consultorios

Branch: `feature/poo-servicios-reportes-polimorfismo` (desde `origin/feature/arquitectura_mvc` @ 130eb79). Delivery: work-unit commits en la rama; sin push ni PR sin autorización. Test runner: `php tests/run.php` (verificado: 58 passed, 0 failed).

## Specs

S1. Solicitud original del usuario (verbatim):
"quiero que me ayudes a resolver una tarea importante, nescesito que me digan como resolver una issue que tengo que hacer, nescesito que descargues todo lo que hay en la rama feature/arquitectura_mvc y trabajes en ella ya que ahi es donde se estan agregando y solucionando todos los issues de los demas integrantes, nescesito que por favor resuelvas el primer issue de sergio andres losada lavao [POO] Crear interfaces y jerarquía polimórfica de Servicios y Consultorios, y crees una rama donde lo soluciones, seguido de esto, quisiera que me generaras un comentario APARTE en otro lugar afuera de el proyecto, para añadirlo al commit echo por mi"

S2. Título del issue (verbatim): "[POO] Crear interfaces y jerarquía polimórfica de Servicios y Consultorios", asignado a "Sergio Andres Losada Lavao", rama del milestone "feature/poo-servicios-reportes-polimorfismo". Verificado en la API pública de GitHub: es el issue abierto **#6**; el documento del milestone lo numeraba #5, pero en GitHub #5 es el CitaRepository cerrado de Jose. Los issues de los compañeros son #2/#3 (Michael) y #4/#5 (Jose), todos cerrados.

S3. Contratos (verbatim del documento `MILESTONE_GITHUB_POO_DENTIX.docx`):
"TarifaCalculableInterface.php: Define calcularPrecioCop(): float, calcularPrecioUsd(float $tasaCambio): float, obtenerEtiquetaCategoria(): string."
"ExportableInterface.php: Define generar(array $datos): mixed, obtenerNombreArchivo(): string, obtenerTipoContenido(): string."

S4. Jerarquía de servicios (verbatim del documento):
"abstract class ServicioBase implements TarifaCalculableInterface:"
"Propiedades privadas/protegidas: $id, $nombre, $precioBase, $duracionMinutos."
"Setter setPrecioBase(float $precio) que impide precios menores o iguales a 0 (Encapsulamiento)."
"ServicioGeneral extends ServicioBase (ej. Limpieza, Valoración): Implementa el cálculo estándar y etiqueta "Odontología General"."
"ServicioEspecializado extends ServicioBase (ej. Ortodoncia, Endodoncia, Cirugía): Sobrescribe obtenerEtiquetaCategoria() → "Especialidad Clínica" y permite aplicar recargo o detalle clínico especializado (Polimorfismo)."

S5. Consultorio (verbatim del documento):
"Clase Consultorio (app/oop/models/Consultorio.php): Encapsula $id, $codigo, $sede, $ocupado (booleano)."
"Método puedeEliminarse(): bool que valida la regla RN-20 (solo se elimina si está libre y sin odontólogo asignado)."

S6. Criterio de aceptación aplicable (verbatim): "☐ Existen al menos 2 interface reales implementadas mediante implements." Nota: las implementaciones de `ReporteExcel`/`ReportePdf` pertenecen al issue abierto **#7** de GitHub ("Implementar ReporteExcel y ReportePdf polimórficos..."), fuera del alcance de este issue #6; aquí se entregan los dos contratos y la jerarquía de servicios.

S7. Supuesto a verificar: la convención vigente en la rama es `app/oop/` (autoloader existente), no `app/poo/` (directorio sin trackear del worktree principal). Se reutilizó `app/poo/` solo como referencia, nunca como fuente copiada sin adaptar.

S8. Artefacto externo: "un comentario APARTE en otro lugar afuera de el proyecto, para añadirlo al commit echo por mi" — archivo de texto fuera del repositorio, no dentro de `odd/` ni del árbol de código.

## Tasks

- T1 (S2-S5, S7): contratos, jerarquía de servicios y Consultorio bajo `app/oop/`, con tests RED→GREEN. Ruta: inline. Estado: completado en `2fbeb48` (RED: 8 fallas → GREEN: 57 passed).
- T2 (S4-S5): integración mínima en `view/templates/servicio/catalogo_publico.php` y `app/Controllers/ConsultorioController.php` sin romper flujos existentes, con test de render del catálogo. Ruta: inline. Estado: completado en `2fbeb48` (RED: 1 falla → GREEN: 58 passed). No se tocó `app/logica_consultorio.php`: la guarda RN-20 vive en el controlador, según `app/Controllers/ConsultorioController.php:61-79`.
- T3 (S1, S8): generar el comentario suelto fuera del proyecto. Ruta: inline. Estado: completado en `/tmp/opencode/dentix-comentario-commit.md` (fuera del repositorio).

## Log

L1 (verbatim): "quiero que me ayudes a resolver una tarea importante, nescesito que me digan como resolver una issue que tengo que hacer, nescesito que descargues todo lo que hay en la rama feature/arquitectura_mvc y trabajes en ella ya que ahi es donde se estan agregando y solucionando todos los issues de los demas integrantes, nescesito que por favor resuelvas el primer issue de sergio andres losada lavao [POO] Crear interfaces y jerarquía polimórfica de Servicios y Consultorios, y crees una rama donde lo soluciones, seguido de esto, quisiera que me generaras un comentario APARTE en otro lugar afuera de el proyecto, para añadirlo al commit echo por mi"

L2: Usuario aportó `/home/sergio/Descargas/MILESTONE_GITHUB_POO_DENTIX.docx` como fuente del alcance del issue.

L3: `gh` no está instalado; el issue se toma del documento. Fetch de `origin/feature/arquitectura_mvc` trajo 8 commits (POO de usuarios y citas). El pull directo se abortó por cambios locales en `app/bootstrap.php`; se preservó el worktree del usuario y se creó un worktree limpio en `/tmp/opencode/dentix-poo-servicios` sobre la nueva rama.

L4: Risk: none (clases y contratos nuevos; la integración solo reemplaza lecturas y la guarda existente, sin cambiar firmas públicas ni esquema). `php -l` limpio en los 7 archivos PHP tocados; `php tests/run.php` → 58 passed, 0 failed. Evaluación nativa RDD: `risk: medium`, `review_due: false` (`under_budget`), sin ciclo de revisión. Commit de implementación: `2fbeb48`. Sin push ni PR.

L5: Verificación de alcance a pedido del usuario: `git diff --name-status 130eb79..HEAD` muestra 10 archivos, ninguno de los módulos de Michael (usuarios/auth) ni de Jose (citas). Smoke de autoload: 13 clases/interfaces (las de los compañeros más las nuevas) cargan juntas; suite 58/0. Numeración corregida contra la API pública de GitHub: este trabajo cierra el issue #6, no el #5; el comentario externo fue ajustado. No se hizo ningún cambio de código adicional.
