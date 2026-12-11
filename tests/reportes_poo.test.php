<?php

declare(strict_types=1);

/**
 * Pruebas de los exportadores polimórficos de reportes (issue #7 del milestone POO).
 * La ruta Excel real termina en DentixXlsxWriter::download() (headers + exit),
 * así que en CLI se comprueba la delegación con formato vacío.
 */

test('ReporteExcel implementa ExportableInterface y describe el archivo xlsx', function (): void {
    $reflection = new ReflectionClass(ReporteExcel::class);
    assert_true($reflection->implementsInterface(ExportableInterface::class), 'ReporteExcel debe implementar ExportableInterface');

    $exportador = new ReporteExcel();
    assert_true(str_ends_with($exportador->obtenerNombreArchivo(), '.xlsx'));
    assert_same('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $exportador->obtenerTipoContenido());

    ob_start();
    $resultado = $exportador->generar(['formatoExport' => '', 'error' => '', 'seccionExport' => 'todos']);
    $salida = (string) ob_get_clean();
    assert_same(true, $resultado);
    assert_same('', $salida, 'Sin formato de exportación no debe emitir salida');
});

test('ReportePdf implementa ExportableInterface y genera HTML imprimible con los datos', function (): void {
    $reflection = new ReflectionClass(ReportePdf::class);
    assert_true($reflection->implementsInterface(ExportableInterface::class), 'ReportePdf debe implementar ExportableInterface');

    $exportador = new ReportePdf('reporte_prueba.pdf');
    $html = $exportador->generar([
        'fechaDesde' => '2026-12-01',
        'fechaHasta' => '2026-12-10',
        'recepcionistaNombre' => 'Recepción DENTIX',
        'topServicios' => [['nombre' => 'Limpieza', 'total_solicitudes' => 3, 'completadas' => 2]],
    ]);

    assert_true(is_string($html));
    assert_true(str_contains($html, 'DENTIX'));
    assert_true(str_contains($html, 'Limpieza'));
    assert_true(str_contains($html, 'window.print()'));
    assert_same('reporte_prueba.pdf', $exportador->obtenerNombreArchivo());
    assert_same('text/html; charset=UTF-8', $exportador->obtenerTipoContenido());
});

test('El despachador trata a ambos exportadores como ExportableInterface', function (): void {
    assert_true(ExportadorReportes::desdeFormato('xlsx') instanceof ReporteExcel);
    assert_true(ExportadorReportes::desdeFormato('csv') instanceof ReporteExcel, 'csv debe conservar el comportamiento previo');
    assert_true(ExportadorReportes::desdeFormato('pdf') instanceof ReportePdf);

    $excel = ExportadorReportes::desdeFormato('xlsx');
    $pdf = ExportadorReportes::desdeFormato('pdf');

    ob_start();
    $resultadoExcel = ExportadorReportes::despachar($excel, ['formatoExport' => '', 'error' => '']);
    $salida = (string) ob_get_clean();
    assert_same(true, $resultadoExcel);
    assert_same('', $salida);

    $html = ExportadorReportes::despachar($pdf, ['topServicios' => [['nombre' => 'Ortodoncia', 'total_solicitudes' => 1, 'completadas' => 0]]]);
    assert_true(is_string($html) && str_contains($html, 'Ortodoncia'));
});
