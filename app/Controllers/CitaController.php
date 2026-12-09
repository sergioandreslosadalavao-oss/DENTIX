<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\CitaModel;
use Dentix\Models\OdontologoCatalogoModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use PDOException;

final class CitaController extends Controller
{
    private CitaModel $citas;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->citas = new CitaModel($db);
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
        $appointment = $this->citas->appointmentForAssignment($appointmentId);
        if (!$appointment) {
            $this->flash->set('No se encontró la cita solicitada.', 'error');
            return;
        }
        $serviceName = trim((string) ($appointment['servicio_nombre'] ?? ''));
        if (!OdontologoCatalogoModel::coincideEspecialidadConServicio((string) ($odontologist['especialidad'] ?? ''), $serviceName)) {
            $this->flash->set(
                sprintf(
                    'Solo puedes asignar un odontólogo especializado en "%s". El especialista seleccionado (%s) tiene la especialidad "%s" (RN-21).',
                    $serviceName,
                    $odontologist['nombre'],
                    $odontologist['especialidad']
                ),
                'error'
            );
            return;
        }

        $date = (string) $appointment['fecha'];
        if ($this->citas->odontologistHasAppointment($odontologistId, $date, $appointmentId)) {
            $this->flash->set(
                "El odontólogo seleccionado ya tiene una cita asignada para el día {$date}. Cada odontólogo solo puede atender máximo 1 cita por día.",
                'error'
            );
            return;
        }

        $updated = $this->citas->confirmPending(
            $appointmentId,
            $odontologistId,
            (int) $_SESSION['recepcionista_id']
        );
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
        } elseif ($reason === '') {
            $this->flash->set('Debes indicar el motivo de cancelación.', 'error');
        } elseif ($this->citas->cancel($id, $reason, $receptionistId)) {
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
        } elseif ($this->citas->markNoShow($id, $receptionistId)) {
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
