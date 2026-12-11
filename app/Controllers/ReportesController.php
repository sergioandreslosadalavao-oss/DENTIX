<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\ReporteModel;
use Dentix\Services\AuthService;
use DateTimeImmutable;
use ExportadorReportes;
use PDOException;
use Recepcionista;

final class ReportesController extends Controller
{
    private ReporteModel $reportes;
    private AuthService $auth;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->reportes = new ReporteModel($db);
        $this->auth = new AuthService();
    }

    public function index(): void
    {
        $this->auth->requireRole(
            AuthService::RECEPCIONISTA,
            Url::to('view/recepcionista/lista_recepcionista.php')
        );
        $from = $this->validDate((string) $this->queryParam('desde', ''));
        $to = $this->validDate((string) $this->queryParam('hasta', ''));
        if ($from !== '' && $to !== '' && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        $dashboard = [
            'summary' => [
                'total_citas' => 0,
                'pendientes' => 0,
                'confirmadas' => 0,
                'completadas' => 0,
                'canceladas' => 0,
                'no_show' => 0,
                'ingresos_estimados' => 0,
            ],
            'patient_count' => 0,
            'active_odontologist_count' => 0,
            'patients' => [],
            'services' => [],
            'odontologists' => [],
            'hours' => [],
        ];
        $error = '';
        try {
            $dashboard = $this->reportes->dashboard($from, $to);
        } catch (PDOException $exception) {
            error_log('Error al generar reportes en recepción: ' . $exception->getMessage());
            $error = 'No se pudieron cargar los reportes en este momento.';
        }

        $summary = $dashboard['summary'] ?: [
            'total_citas' => 0, 'pendientes' => 0, 'confirmadas' => 0,
            'completadas' => 0, 'canceladas' => 0, 'no_show' => 0,
            'ingresos_estimados' => 0,
        ];
        $patients = $dashboard['patients'];
        $services = $dashboard['services'];
        $odontologists = $dashboard['odontologists'];
        $hours = $dashboard['hours'];
        $leaderPatient = ($patients !== [] && (int) $patients[0]['total_citas'] > 0) ? $patients[0] : null;
        $leaderService = ($services !== [] && (int) $services[0]['total_solicitudes'] > 0) ? $services[0] : null;
        $leaderOdontologist = ($odontologists !== [] && (int) $odontologists[0]['total_citas'] > 0) ? $odontologists[0] : null;

        $viewData = [
            'fechaDesde' => $from,
            'fechaHasta' => $to,
            'resumen' => $summary,
            'totalPacientes' => $dashboard['patient_count'],
            'totalOdontologosActivos' => $dashboard['active_odontologist_count'],
            'topPacientes' => $patients,
            'topServicios' => $services,
            'topOdontologos' => $odontologists,
            'horariosPico' => $hours,
            'error' => $error,
            'liderPaciente' => $leaderPatient,
            'liderServicio' => $leaderService,
            'liderOdontologo' => $leaderOdontologist,
            'maxCitasPaciente' => $leaderPatient ? max(1, (int) $leaderPatient['total_citas']) : 1,
            'totalCitasServicios' => array_sum(array_map(static fn(array $row): int => (int) $row['total_solicitudes'], $services)),
            'maxCitasOdontologo' => $leaderOdontologist ? max(1, (int) $leaderOdontologist['total_citas']) : 1,
            'maxHorario' => $hours !== [] ? max(1, (int) $hours[0]['total']) : 1,
            'formatoExport' => (string) $this->queryParam('export', ''),
            'seccionExport' => (string) $this->queryParam('seccion', 'todos'),
            'exportador' => ExportadorReportes::desdeFormato('xlsx'),
            'recepcionista' => new Recepcionista(0, (string) ($_SESSION['recepcionista_nombre'] ?? '')),
            'recepcionistaNombre' => (string) ($_SESSION['recepcionista_nombre'] ?? 'Recepción DENTIX'),
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
            'queryExportBase' => http_build_query(array_filter([
                'desde' => $from,
                'hasta' => $to,
                'export' => 'xlsx',
            ])),
        ];

        if (in_array($viewData['formatoExport'], ['xlsx', 'csv', 'pdf'], true) && $error === '') {
            $exportador = $viewData['formatoExport'] === 'pdf'
                ? ExportadorReportes::desdeFormato('pdf')
                : $viewData['exportador'];
            $resultado = ExportadorReportes::despachar($exportador, $viewData);
            if (is_string($resultado)) {
                echo $resultado;
                return;
            }
        }

        $this->render(dirname(__DIR__, 2) . '/view/templates/recepcionista/reportes.php', $viewData);
    }

    private function validDate(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }
}
