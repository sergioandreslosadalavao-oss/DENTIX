<?php

use Dentix\Services\ReporteXlsxExporter;

/**
 * [AYUDA POO — POLIMORFISMO (`implements ExportableInterface`)]
 * Exportador a Excel (.xlsx): envuelve `ReporteXlsxExporter` y `app/xlsx_writer.php`
 * cumpliendo exactamente los 3 métodos de ExportableInterface.
 */
final class ReporteExcel implements ExportableInterface
{
    private string $nombreArchivo;

    public function __construct(?string $nombreArchivo = null)
    {
        $this->nombreArchivo = $nombreArchivo ?? ('reporte_dentix_' . date('Y-m-d') . '.xlsx');
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function generar(array $datos): mixed
    {
        $datosExportacion = $datos;
        $datosExportacion['error'] = (string) ($datos['error'] ?? '');
        (new ReporteXlsxExporter())->export($datosExportacion);

        return true;
    }

    public function obtenerNombreArchivo(): string
    {
        return $this->nombreArchivo;
    }

    public function obtenerTipoContenido(): string
    {
        return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    }
}
