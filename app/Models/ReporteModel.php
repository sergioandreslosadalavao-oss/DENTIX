<?php

declare(strict_types=1);

namespace Dentix\Models;

use Dentix\Core\DatabaseInterface;
use PDO;

final class ReporteModel
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<string,mixed> */
    public function dashboard(string $from, string $to): array
    {
        $conditions = [];
        $params = [];
        if ($from !== '') {
            $conditions[] = 'c.fecha >= :desde';
            $params[':desde'] = $from;
        }
        if ($to !== '') {
            $conditions[] = 'c.fecha <= :hasta';
            $params[':hasta'] = $to;
        }
        $where = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $and = $conditions !== [] ? 'AND ' . implode(' AND ', $conditions) : '';

        $summary = $this->db->prepare(
            "SELECT
                COUNT(c.id) AS total_citas,
                COUNT(c.id) FILTER (WHERE c.estado = 'pendiente') AS pendientes,
                COUNT(c.id) FILTER (WHERE c.estado = 'confirmada') AS confirmadas,
                COUNT(c.id) FILTER (WHERE c.estado = 'completada') AS completadas,
                COUNT(c.id) FILTER (WHERE c.estado = 'cancelada') AS canceladas,
                COUNT(c.id) FILTER (WHERE c.estado = 'no_show') AS no_show,
                COALESCE(SUM(s.precio) FILTER (WHERE c.estado IN ('confirmada', 'completada')), 0) AS ingresos_estimados
             FROM cita c
             INNER JOIN servicio s ON s.id = c.servicio_id
             {$where}"
        );
        $summary->execute($params);

        $patients = $this->db->prepare(
            "SELECT p.id, p.nombre, p.cedula, p.telefono,
                    COUNT(c.id) AS total_citas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'completada') AS completadas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'confirmada') AS confirmadas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'pendiente') AS pendientes,
                    COUNT(c.id) FILTER (WHERE c.estado = 'cancelada') AS canceladas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'no_show') AS no_show,
                    MAX(c.fecha) AS ultima_cita
             FROM paciente p
             INNER JOIN cita c ON c.paciente_id = p.id
             {$where}
             GROUP BY p.id, p.nombre, p.cedula, p.telefono
             ORDER BY total_citas DESC, completadas DESC, p.nombre ASC"
        );
        $patients->execute($params);

        $services = $this->db->prepare(
            "SELECT s.id, s.nombre, s.duracion_min, s.precio,
                    COUNT(c.id) AS total_solicitudes,
                    COUNT(c.id) FILTER (WHERE c.estado = 'completada') AS completadas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'confirmada') AS confirmadas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'pendiente') AS pendientes,
                    COALESCE(SUM(s.precio) FILTER (WHERE c.estado IN ('confirmada', 'completada')), 0) AS ingresos_estimados
             FROM servicio s
             LEFT JOIN cita c ON c.servicio_id = s.id {$and}
             GROUP BY s.id, s.nombre, s.duracion_min, s.precio
             ORDER BY total_solicitudes DESC, completadas DESC, s.nombre ASC"
        );
        $services->execute($params);

        $odontologists = $this->db->prepare(
            "SELECT o.id, o.nombre, o.especialidad, o.consultorio, o.activo,
                    COUNT(c.id) AS total_citas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'completada') AS finalizadas,
                    COUNT(c.id) FILTER (WHERE c.estado = 'confirmada') AS confirmadas,
                    MAX(c.fecha) AS ultima_fecha
             FROM odontologo o
             LEFT JOIN cita c ON c.odontologo_id = o.id AND c.estado <> 'cancelada' {$and}
             GROUP BY o.id, o.nombre, o.especialidad, o.consultorio, o.activo
             ORDER BY total_citas DESC, finalizadas DESC, o.nombre ASC"
        );
        $odontologists->execute($params);

        $hours = $this->db->prepare(
            "SELECT to_char(c.hora, 'HH24:MI') AS franja, COUNT(c.id) AS total
             FROM cita c
             {$where}
             GROUP BY franja
             ORDER BY total DESC, franja ASC
             LIMIT 6"
        );
        $hours->execute($params);

        return [
            'summary' => $summary->fetch(PDO::FETCH_ASSOC) ?: [],
            'patient_count' => (int) $this->db->query('SELECT COUNT(*) FROM paciente')->fetchColumn(),
            'active_odontologist_count' => (int) $this->db->query(
                'SELECT COUNT(*) FROM odontologo WHERE activo IS TRUE'
            )->fetchColumn(),
            'patients' => $patients->fetchAll(PDO::FETCH_ASSOC),
            'services' => $services->fetchAll(PDO::FETCH_ASSOC),
            'odontologists' => $odontologists->fetchAll(PDO::FETCH_ASSOC),
            'hours' => $hours->fetchAll(PDO::FETCH_ASSOC),
        ];
    }
}
