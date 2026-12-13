<?php

/**
 * [AYUDA POO — POLIMORFISMO (`implements ExportableInterface`)]
 * Exportador a PDF: genera el HTML imprimible para que el navegador lo guarde con `window.print()`,
 * cumpliendo los mismos 3 métodos de ExportableInterface que ReporteExcel.
 */
final class ReportePdf implements ExportableInterface
{
    private string $nombreArchivo;

    public function __construct(?string $nombreArchivo = null)
    {
        $this->nombreArchivo = $nombreArchivo ?? ('reporte_dentix_' . date('Y-m-d') . '.pdf');
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function generar(array $datos): string
    {
        $resumen = is_array($datos['resumen'] ?? null) ? $datos['resumen'] : [];
        $desde = (string) ($datos['fechaDesde'] ?? '');
        $hasta = (string) ($datos['fechaHasta'] ?? '');
        $periodo = ($desde !== '' || $hasta !== '')
            ? (($desde !== '' ? $desde : 'Inicio') . ' a ' . ($hasta !== '' ? $hasta : 'Actualidad'))
            : 'Histórico completo';
        $generadoPor = (string) ($datos['recepcionistaNombre'] ?? 'Recepción DENTIX');

        $topServicios = is_array($datos['topServicios'] ?? null) ? $datos['topServicios'] : [];
        $topOdontologos = is_array($datos['topOdontologos'] ?? null) ? $datos['topOdontologos'] : [];
        $topPacientes = is_array($datos['topPacientes'] ?? null) ? $datos['topPacientes'] : [];

        $esc = static fn(mixed $valor): string => htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

        ob_start();
        ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo $esc($this->obtenerNombreArchivo()); ?> — DENTIX</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #1e293b; margin: 28px; font-size: 13px; }
        header { border-bottom: 2px solid #0d9488; padding-bottom: 12px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: flex-end; }
        h1 { margin: 0; font-size: 20px; color: #0f766e; }
        h2 { font-size: 15px; color: #0f766e; margin: 20px 0 8px; border-left: 4px solid #0d9488; padding-left: 8px; }
        .meta { font-size: 12px; color: #475569; text-align: right; }
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 16px; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #f8fafc; }
        .kpi small { display: block; color: #64748b; font-size: 11px; }
        .kpi strong { font-size: 17px; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background: #f1f5f9; font-weight: 700; color: #0f172a; }
        .actions { margin-bottom: 16px; }
        .btn { padding: 7px 14px; border: 1px solid #0d9488; background: #0d9488; color: #fff; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 12px; }
        @media print { .actions { display: none; } body { margin: 10px; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" class="btn" onclick="window.print()">Guardar / Imprimir PDF</button>
    </div>

    <header>
        <div>
            <h1>DENTIX — Reporte Clínico y Operativo</h1>
            <div>Período: <strong><?php echo $esc($periodo); ?></strong></div>
        </div>
        <div class="meta">
            Generado el <?php echo $esc(date('d/m/Y H:i')); ?><br>
            Responsable: <?php echo $esc($generadoPor); ?>
        </div>
    </header>

    <h2>Resumen General de Citas</h2>
    <div class="kpis">
        <div class="kpi"><small>Total Citas</small><strong><?php echo (int) ($resumen['total_citas'] ?? 0); ?></strong></div>
        <div class="kpi"><small>Confirmadas</small><strong><?php echo (int) ($resumen['confirmadas'] ?? 0); ?></strong></div>
        <div class="kpi"><small>Completadas</small><strong><?php echo (int) ($resumen['completadas'] ?? 0); ?></strong></div>
        <div class="kpi"><small>Ingresos Estimados</small><strong>$<?php echo number_format((float) ($resumen['ingresos_estimados'] ?? 0), 0, ',', '.'); ?> COP</strong></div>
    </div>

    <h2>Demanda de Servicios</h2>
    <table>
        <thead><tr><th>Servicio</th><th>Solicitudes</th><th>Completadas</th></tr></thead>
        <tbody>
        <?php if ($topServicios === []): ?>
            <tr><td colspan="3">Sin registros para el período seleccionado.</td></tr>
        <?php else: foreach ($topServicios as $servicio): ?>
            <tr>
                <td><?php echo $esc($servicio['nombre'] ?? ''); ?></td>
                <td><?php echo (int) ($servicio['total_solicitudes'] ?? 0); ?></td>
                <td><?php echo (int) ($servicio['completadas'] ?? 0); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h2>Productividad de Odontólogos</h2>
    <table>
        <thead><tr><th>Odontólogo</th><th>Especialidad</th><th>Total Citas</th></tr></thead>
        <tbody>
        <?php if ($topOdontologos === []): ?>
            <tr><td colspan="3">Sin registros para el período seleccionado.</td></tr>
        <?php else: foreach ($topOdontologos as $odontologo): ?>
            <tr>
                <td><?php echo $esc($odontologo['nombre'] ?? ''); ?></td>
                <td><?php echo $esc($odontologo['especialidad'] ?? ''); ?></td>
                <td><?php echo (int) ($odontologo['total_citas'] ?? 0); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h2>Pacientes Frecuentes</h2>
    <table>
        <thead><tr><th>Paciente</th><th>Total Citas</th><th>Última Cita</th></tr></thead>
        <tbody>
        <?php if ($topPacientes === []): ?>
            <tr><td colspan="3">Sin registros para el período seleccionado.</td></tr>
        <?php else: foreach ($topPacientes as $paciente): ?>
            <tr>
                <td><?php echo $esc($paciente['nombre'] ?? ''); ?></td>
                <td><?php echo (int) ($paciente['total_citas'] ?? 0); ?></td>
                <td><?php echo $esc($paciente['ultima_cita'] ?? 'N/A'); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function () { window.print(); });
    </script>
</body>
</html>
        <?php
        return (string) ob_get_clean();
    }

    public function obtenerNombreArchivo(): string
    {
        return $this->nombreArchivo;
    }

    public function obtenerTipoContenido(): string
    {
        return 'text/html; charset=UTF-8';
    }
}
