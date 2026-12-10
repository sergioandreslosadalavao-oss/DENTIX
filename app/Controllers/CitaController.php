<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Cita;
use CitaRepository;
use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\CitaModel;
use Dentix\Models\OdontologoCatalogoModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use DomainException;
use InvalidArgumentException;
use PDOException;

final class CitaController extends Controller
{
    private CitaModel $citas;
    private CitaRepository $repositorio;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->citas = new CitaModel($db);
        $this->repositorio = new CitaRepository($db);
        $this->auth = new AuthService();
        $this->flash = new FlashService();
    }

    public function index(): void
    {
        $this->requireReceptionist();
        if ($this->isPost()) {
            $this->handleAction();
        }
        $flash = $this->flash->take();
        $error = '';
        $success = '';
        if ($flash['message'] !== '') {
            if ($flash['type'] === 'error') {
                $error = $flash['message'];
            } else {
                $success = $flash['message'];
            }
        }

        try {
            $pending = $this->citas->pendingAppointments();
        } catch (PDOException $exception) {
            $pending = [];
            $error = 'Error al cargar las solicitudes pendientes.';
            error_log('Error al cargar citas pendientes: ' . $exception->getMessage());
        }
        try {
            $confirmed = $this->citas->confirmedAppointments();
        } catch (PDOException $exception) {
            $confirmed = [];
            $error = 'Error al cargar las citas confirmadas.';
            error_log('Error al cargar citas confirmadas: ' . $exception->getMessage());
        }
        try {
            $odontologists = $this->citas->activeOdontologists();
        } catch (PDOException $exception) {
            $odontologists = [];
            $error = 'Error al cargar odontólogos disponibles.';
            error_log('Error al cargar odontólogos activos: ' . $exception->getMessage());
        }

        foreach ($pending as &$appointment) {
            $serviceName = trim((string) ($appointment['servicio_nombre'] ?? ''));
            $appointment['servicio_solicitado'] = $serviceName;
            $appointment['odontologos_compatibles'] = array_values(array_filter(
                $odontologists,
                static fn(array $odontologist): bool => OdontologoCatalogoModel::coincideEspecialidadConServicio(
                    (string) ($odontologist['especialidad'] ?? ''),
                    $serviceName
                )
            ));
            $appointment['sin_especialista'] = $appointment['odontologos_compatibles'] === [];
        }
        unset($appointment);

        // Datos de presentación que provienen de la entidad Cita (badge, etiqueta y fecha/hora legibles).
        $entities = $this->loadCitaEntities();
        $pending = array_map(
            fn(array $row): array => $this->withCitaPresentation($row, $entities, Cita::ESTADO_PENDIENTE),
            $pending
        );
        $confirmed = array_map(
            fn(array $row): array => $this->withCitaPresentation($row, $entities, Cita::ESTADO_CONFIRMADA),
            $confirmed
        );

        $this->render(dirname(__DIR__, 2) . '/view/templates/cita/lista_citas.php', [
            'citasPendientes' => $pending,
            'citasConfirmadas' => $confirmed,
            'odontologosActivos' => $odontologists,
            'mensaje' => $success,
            'error' => $error,
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function handleAction(): void
    {
        $this->requireReceptionist();
        $destination = Url::to('view/cita/lista_citas.php');
        if (!$this->isPost()) {
            $this->redirect($destination);
        }
        if (!$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
            $this->flash->set('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.', 'error');
            $this->redirect($destination);
        }

        $action = $this->input('accion', isset($_POST['actualizar_cita']) ? 'confirmar' : 'registrar');
        $receptionistId = (int) $_SESSION['recepcionista_id'];
        try {
            switch ($action) {
                case 'confirmar':
                    $this->confirm();
                    break;
                case 'cancelar':
                    $this->cancel($receptionistId);
                    break;
                case 'marcar_no_show':
                    $this->markNoShow($receptionistId);
                    break;
                default:
                    $this->rejectUnsupportedAction();
            }
        } catch (PDOException $exception) {
            error_log('Error al gestionar una cita: ' . $exception->getMessage());
            $this->flash->set(
                $this->translateDatabaseError($exception, 'No se pudo completar la operación de la cita.'),
                'error'
            );
        }
        $this->redirect($destination);
    }

    public function blockedCreate(): void
    {
        $this->requireReceptionist();
        $this->flash->set(
            'Por política de agendamiento (RF-038), solo el paciente puede solicitar nuevas citas desde su portal. Recepción gestiona el direccionamiento a odontólogos, confirmación, inasistencia o cancelación con motivo.',
            'error'
        );
        $this->redirect(Url::to('view/cita/lista_citas.php'));
    }

    public function blockedEdit(): void
    {
        $this->requireReceptionist();
        $this->flash->set(
            'Por política de agenda (RF-038), recepción no puede editar citas manualmente. Solo puede direccionar y asignar un odontólogo, confirmar, marcar inasistencia o cancelar con motivo.',
            'error'
        );
        $this->redirect(Url::to('view/cita/lista_citas.php'));
    }

    private function confirm(): void
    {
        $appointmentId = $this->validId($this->input('cita_id'));
        $odontologistId = $this->validId($this->input('odontologo_id'));
        if ($appointmentId === null || $odontologistId === null) {
            $this->flash->set('Selecciona un odontólogo válido para confirmar la cita.', 'error');
            return;
        }

        $odontologist = $this->citas->findActiveOdontologist($odontologistId);
        if (!$odontologist) {
            $this->flash->set('El odontólogo seleccionado no está disponible.', 'error');
            return;
        }
        $appointmentData = $this->citas->appointmentForAssignment($appointmentId);
        $cita = $this->repositorio->buscarPorId($appointmentId);
        if (!$appointmentData || $cita === null) {
            $this->flash->set('No se encontró la cita solicitada.', 'error');
            return;
        }
        $serviceName = trim((string) ($appointmentData['servicio_nombre'] ?? ''));

        try {
            // La entidad Cita valida RN-21 (especialidad 1:1) y que la cita siga pendiente.
            $cita->asignarOdontologo($odontologistId, (string) ($odontologist['especialidad'] ?? ''), $serviceName);
            $cita->confirmar();
        } catch (InvalidArgumentException | DomainException $exception) {
            $this->flash->set($exception->getMessage(), 'error');
            return;
        }

        $date = $cita->getFecha();
        if ($this->citas->odontologistHasAppointment($odontologistId, $date, $appointmentId)) {
            $this->flash->set(
                "El odontólogo seleccionado ya tiene una cita asignada para el día {$date}. Cada odontólogo solo puede atender máximo 1 cita por día.",
                'error'
            );
            return;
        }

        $updated = $this->repositorio->guardarCambioEstado($cita, (int) $_SESSION['recepcionista_id']);
        $this->flash->set(
            $updated
                ? 'La cita fue confirmada y el odontólogo especializado quedó asignado.'
                : 'La cita ya no está pendiente. Actualiza la página para ver su estado.',
            $updated ? 'exito' : 'error'
        );
    }

    private function cancel(int $receptionistId): void
    {
        $id = $this->validId($this->input('id'));
        $reason = trim((string) $this->input('motivo_cancelacion', ''));
        if ($id === null) {
            $this->flash->set('Error: el ID de la cita no es válido.', 'error');
            return;
        }

        $cita = $this->repositorio->buscarPorId($id);
        if ($cita === null) {
            $this->flash->set('No se encontró la cita solicitada.', 'error');
            return;
        }

        try {
            // La entidad Cita exige motivo (RN-06) y solo permite cancelar pendientes o confirmadas.
            $cita->cancelar($reason);
        } catch (InvalidArgumentException | DomainException $exception) {
            $this->flash->set($exception->getMessage(), 'error');
            return;
        }

        if ($this->repositorio->guardarCambioEstado($cita, $receptionistId)) {
            $this->flash->set('La cita fue cancelada correctamente.', 'exito');
        } else {
            $this->flash->set('Solo se pueden cancelar citas en estado pendiente o confirmada.', 'error');
        }
    }

    private function markNoShow(int $receptionistId): void
    {
        $id = $this->validId($this->input('id'));
        if ($id === null) {
            $this->flash->set('Error: el ID de la cita no es válido.', 'error');
            return;
        }

        $cita = $this->repositorio->buscarPorId($id);
        if ($cita === null) {
            $this->flash->set('No se encontró la cita solicitada.', 'error');
            return;
        }

        try {
            $cita->marcarNoAsistio();
        } catch (DomainException $exception) {
            $this->flash->set($exception->getMessage(), 'error');
            return;
        }

        if ($this->repositorio->guardarCambioEstado($cita, $receptionistId)) {
            $this->flash->set('La cita fue marcada como inasistencia (No asistió).', 'exito');
        } else {
            $this->flash->set('Solo se puede registrar inasistencia sobre citas confirmadas.', 'error');
        }
    }

    private function rejectUnsupportedAction(): void
    {
        $this->flash->set(
            'Por política de agendamiento, solo el paciente puede solicitar sus citas. Recepción gestiona exclusivamente el direccionamiento a odontólogos, confirmación, registro de inasistencia o cancelación con motivo.',
            'error'
        );
    }

    /**
     * Entidades Cita de las solicitudes pendientes y confirmadas, indexadas por id.
     * Si no se pueden cargar, el listado sigue funcionando con los datos de la consulta.
     *
     * @return array<int, Cita>
     */
    private function loadCitaEntities(): array
    {
        try {
            return $this->repositorio->listarPorEstados([Cita::ESTADO_PENDIENTE, Cita::ESTADO_CONFIRMADA]);
        } catch (PDOException | InvalidArgumentException $exception) {
            error_log('Error al cargar entidades Cita: ' . $exception->getMessage());
            return [];
        }
    }

    /**
     * Añade a la fila los datos de presentación que expone la entidad Cita.
     *
     * @param array<string,mixed> $row
     * @param array<int, Cita> $entities
     * @return array<string,mixed>
     */
    private function withCitaPresentation(array $row, array $entities, string $fallbackState): array
    {
        $cita = $entities[(int) ($row['id'] ?? 0)] ?? null;

        $row['fecha_hora_formateada'] = $cita !== null
            ? $cita->getFechaHoraFormateada()
            : trim((string) ($row['fecha'] ?? '') . ' ' . substr((string) ($row['hora'] ?? ''), 0, 5));
        $row['estado_badge_css'] = $cita !== null
            ? $cita->getBadgeEstadoCss()
            : Cita::badgeCssDeEstado($fallbackState);
        $row['estado_etiqueta'] = $cita !== null
            ? $cita->getEtiquetaEstado()
            : Cita::etiquetaDeEstado($fallbackState);

        return $row;
    }

    private function requireReceptionist(): void
    {
        $this->auth->requireRole(
            AuthService::RECEPCIONISTA,
            Url::to('view/recepcionista/lista_recepcionista.php')
        );
    }

    private function validId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }

    private function translateDatabaseError(PDOException $exception, string $fallback): string
    {
        $raw = $exception->getMessage();
        return match (true) {
            (string) $exception->getCode() === '23505' =>
                'El odontólogo ya tiene una cita en esa misma fecha y hora.',
            str_contains($raw, 'El paciente ya cuenta con una cita') =>
                'El paciente ya tiene una cita registrada para ese mismo día (máximo 1 cita por día).',
            str_contains($raw, 'Deben pasar al menos 4 días') =>
                'Deben pasar al menos 4 días completos entre citas para el mismo paciente.',
            str_contains($raw, 'El odontólogo ya tiene una cita asignada') =>
                'El odontólogo seleccionado ya tiene una cita asignada ese día (máximo 1 cita por odontólogo al día).',
            str_contains($raw, 'no coincide con el servicio solicitado') || str_contains($raw, 'RN-21') =>
                'Solo puedes asignar un odontólogo cuya especialidad coincida con el servicio solicitado por el paciente (RN-21).',
            str_contains($raw, 'ck_cita_horario') =>
                'El horario debe estar entre 08:00 y 19:30 en intervalos de 30 minutos.',
            str_contains($raw, 'ck_cita_cancelacion') =>
                'Debes ingresar un motivo de cancelación para cancelar la cita.',
            default => $fallback,
        };
    }
}
