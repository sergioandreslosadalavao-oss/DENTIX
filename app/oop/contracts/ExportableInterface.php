<?php

/**
 * Contrato polimórfico para los exportadores de reportes de DENTIX (Excel, PDF, etc.).
 */
interface ExportableInterface
{
    /**
     * @param array<string, mixed> $datos
     */
    public function generar(array $datos): mixed;

    public function obtenerNombreArchivo(): string;

    public function obtenerTipoContenido(): string;
}
