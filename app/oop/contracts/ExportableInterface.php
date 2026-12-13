<?php

/**
 * [AYUDA POO — PILAR 4: POLIMORFISMO CON INTERFACES]
 * Contrato obligatorio para los exportadores de reportes de DENTIX (Excel, PDF, etc.).
 * Cualquier clase que use `implements ExportableInterface` garantiza tener estos 3 métodos.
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
