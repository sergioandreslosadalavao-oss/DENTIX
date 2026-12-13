# POO — Reportes polimórficos (Excel/PDF) e integración

Branch: `feature/poo-reportes-polimorfismo` (desde `feature/poo-servicios-reportes-polimorfismo` @ 49fc69d, que ya contiene `ExportableInterface`). Delivery: work-unit commits en la rama; sin push ni PR sin autorización. Test runner: `php tests/run.php` (verificado: 62 passed, 0 failed).

## Specs

S1. Solicitud original del usuario (verbatim): "perfecto, entonces ahora quiero que hagamos lo mismo pero con la issue #6 (o #7 en el repo)"

S2. Título del issue en GitHub #7 (verbatim del documento `MILESTONE_GITHUB_POO_DENTIX.docx`): "Implementar ReporteExcel y ReportePdf polimórficos e integrar en catalogo_publico.php y reportes.php", asignado a "Sergio Andres Losada Lavao", rama del milestone "feature/poo-servicios-reportes-polimorfismo".

S3. Exportadores (verbatim del documento):
"ReporteExcel implements ExportableInterface: Envuelve la lógica existente de app/xlsx_writer.php para generar el .xlsx."
"ReportePdf implements ExportableInterface: Genera la estructura imprimible para el módulo de reportes."
"Función/método despachador que recibe cualquier objeto ExportableInterface $exportador sin importar si es PDF o Excel (Polimorfismo real)."

S4. Integración (verbatim del documento):
"Conectar ReporteExcel / ReportePdf en view/recepcionista/reportes.php."
"Usar ServicioBase / subclases en app/logica_servicio.php y view/servicio/catalogo_publico.php para mostrar precios y categorías." (ya cubierto en la rama base para categoría y COP; aquí se evalúa el faltante USD).

S5. Criterios de aceptación (verbatim):
"☐ view/servicio/catalogo_publico.php renderiza los servicios usando los objetos POO (COP/USD y categoría)."
"☐ La exportación de reportes en view/recepcionista/reportes.php funciona consumiendo ExportableInterface."

S6. Supuesto: `app/oop/contracts/ExportableInterface.php` ya existe en la rama base con `generar(array $datos): mixed`, `obtenerNombreArchivo(): string`, `obtenerTipoContenido(): string`. No se duplica ni se modifica su firma.

S7. Artefacto externo: mismo patrón que la entrega anterior — comentario suelto fuera del repositorio para añadir al commit del usuario.

## Tasks

- T1 (S1-S3, S6): `ReporteExcel`, `ReportePdf` y `ExportadorReportes` bajo `app/oop/reports/`, con tests RED→GREEN. Ruta: inline. Estado: completado (RED: 3 fallas → GREEN: 62 passed).
- T2 (S4-S5): integración en `app/Controllers/ReportesController.php` (la vista solo tiene anchors y `window.print()`; el export real vive en el controlador) y `data-usd-price` en el catálogo usando `ServicioBase::TASA_CAMBIO_COP_USD = 4000.0`, igual que `dentix-i18n.js`. Ruta: inline. Estado: completado (RED: 1 falla → GREEN).
- T3 (S1, S7): comentario externo fuera del proyecto. Ruta: inline. Estado: completado en `/tmp/opencode/dentix-comentario-commit-issue7.md` (fuera del repositorio).

## Log

L1 (verbatim): "perfecto, entonces ahora quiero que hagamos lo mismo pero con la issue #6 (o #7 en el repo)"

L2: La rama anterior `feature/poo-servicios-reportes-polimorfismo` ya fue pusheada por el usuario (`49fc69d` en `origin`), así que esta rama hija reutiliza sus contratos sin duplicarlos.

L3: Risk: none (exportadores y despachador nuevos; el controlador conserva el flujo xlsx/csv y solo agrega `pdf`, sin tocar plantillas ni esquema). `php -l` limpio en los 6 archivos PHP tocados; `php tests/run.php` → 62 passed, 0 failed. La ruta Excel real no se ejecuta en CLI porque `DentixXlsxWriter::download()` hace `exit`; se verificó la delegación con `formatoExport` vacío. Evaluación nativa RDD: `risk: medium`, `review_due: false` (`under_budget`), sin ciclo de revisión. Sin push ni PR.

L4: Commit de implementación `4c44ddb`. Comentario externo generado en `/tmp/opencode/dentix-comentario-commit-issue7.md`. El alcance se limitó al issue #7: no se tocó ningún archivo de los issues de los compañeros y `ExportableInterface` se reutilizó sin modificar su firma.
