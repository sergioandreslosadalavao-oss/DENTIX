<?php

/**
 * Despachador polimórfico de reportes: elige el exportador según el formato
 * y lo invoca únicamente por el contrato ExportableInterface.
 */
final class ExportadorReportes
{
    public static function desdeFormato(string $formato): ExportableInterface
    {
        return $formato === 'pdf' ? new ReportePdf() : new ReporteExcel();
    }

    /**
     * @param array<string, mixed> $datos
     */
    public static function despachar(ExportableInterface $exportador, array $datos): mixed
    {
        return $exportador->generar($datos);
    }
}
