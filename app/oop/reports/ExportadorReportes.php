<?php

/**
 * [AYUDA POO — POLIMORFISMO PURO EN ACCIÓN]
 * Recibe cualquier objeto que cumpla `ExportableInterface` (`ReporteExcel` o `ReportePdf`)
 * y llama `$exportador->generar($datos)` sin importar qué formato sea por dentro.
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
