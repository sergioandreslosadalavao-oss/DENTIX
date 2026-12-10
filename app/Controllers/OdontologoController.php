<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\OdontologoCatalogoModel;
use Dentix\Models\OdontologoModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use PDOException;

final class OdontologoController extends Controller
{
    private OdontologoModel $odontologos;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->odontologos = new OdontologoModel($db);
        $this->auth = new AuthService();
        $this->flash = new FlashService();
    }

    public function login(): void
    {
        $this->auth->startSession(AuthService::ODONTOLOGO);
        $loginUrl = Url::to('view/odontologo/login_odontologo.php');
        if ($this->auth->authenticated(AuthService::ODONTOLOGO)) {
            $this->redirect(Url::to('view/odontologo/panel_odontologo.php'));
        }

        $error = '';
        if ($this->isPost()) {
            $email = trim((string) $this->input('email', ''));
            $password = trim((string) $this->input('password', ''));
            if (!$this->auth->validateCsrf(AuthService::ODONTOLOGO)) {
                $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
            } elseif ($email === '' || $password === '') {
                $error = 'Por favor diligencie su correo electrónico y contraseña.';
            } else {
                try {
                    $odontologist = $this->odontologos->findActiveByEmail($email);
                    if ($odontologist && password_verify($password, $odontologist['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['odontologo_id'] = (string) $odontologist['id'];
                        $_SESSION['odontologo_nombre'] = $odontologist['nombre'];
                        $_SESSION['odontologo_especialidad'] = $odontologist['especialidad'];
                        $_SESSION['odontologo_consultorio'] = $odontologist['consultorio'] ?? 'Consultorio asignado';
                        $this->odontologos->recordLogin((int) $odontologist['id']);
                        $this->redirect(Url::to('view/odontologo/panel_odontologo.php'));
                    }
                    $error = 'Credenciales incorrectas o cuenta inactiva. Verifique correo y contraseña.';
                } catch (PDOException $exception) {
                    error_log('Error al iniciar sesión de odontólogo: ' . $exception->getMessage());
                    $error = 'Error al conectar con la base de datos.';
                }
            }
        }
        $this->renderTemplate('login_odontologo.php', [
            'error' => $error,
            'csrfToken' => $this->auth->token(AuthService::ODONTOLOGO),
        ]);
    }

    public function panel(): void
    {
        $this->requireOdontologist();
        $id = (int) $_SESSION['odontologo_id'];
        $message = '';
        $error = '';
        if ($this->isPost() && $this->input('finalizar_cita') !== null) {
            [$message, $error] = $this->finishAppointment($id);
        }
        try {
            $active = $this->odontologos->agenda($id);
        } catch (PDOException $exception) {
            $active = [];
            error_log('Error al cargar citas activas del odontólogo: ' . $exception->getMessage());
        }
        try {
            $completed = $this->odontologos->completedAppointments($id);
        } catch (PDOException $exception) {
            $completed = [];
            error_log('Error al cargar citas finalizadas del odontólogo: ' . $exception->getMessage());
        }
        $search = trim((string) $this->queryParam('buscar_historial', ''));
        $filtered = $this->filterHistory($completed, $search, false);
        $usuarioActual = new \Odontologo(
            $id,
            (string) ($_SESSION['odontologo_nombre'] ?? 'Especialista'),
            isset($_SESSION['odontologo_correo']) && is_string($_SESSION['odontologo_correo']) ? $_SESSION['odontologo_correo'] : null,
            null,
            isset($_SESSION['odontologo_especialidad']) && is_string($_SESSION['odontologo_especialidad']) ? $_SESSION['odontologo_especialidad'] : null,
            $_SESSION['odontologo_consultorio'] ?? null,
            isset($_SESSION['odontologo_slug']) && is_string($_SESSION['odontologo_slug']) ? $_SESSION['odontologo_slug'] : null
        );
        $name = $usuarioActual->obtenerNombreMostrado() !== ''
            ? $usuarioActual->obtenerNombreMostrado()
            : (string) ($_SESSION['odontologo_nombre'] ?? 'Especialista');
        $this->renderTemplate('panel_odontologo.php', [
            'nombreOdontologo' => $name,
            'rolOdontologo' => $usuarioActual->obtenerRol(),
            'especialidadOdontologo' => (string) ($_SESSION['odontologo_especialidad'] ?? 'Odontología'),
            'consultorioOdontologo' => (string) ($_SESSION['odontologo_consultorio'] ?? 'Consultorio'),
            'inicialOdontologo' => mb_strtoupper(mb_substr(preg_replace('/^(Dra?\.\s+)/i', '', $name), 0, 1, 'UTF-8'), 'UTF-8'),
            'mensaje' => $message,
            'error' => $error,
            'citasActivas' => $active,
            'citasFinalizadas' => $completed,
            'citasFinalizadasFiltradas' => $filtered,
            'busquedaHistorial' => $search,
            'csrfToken' => $this->auth->token(AuthService::ODONTOLOGO),
        ]);
    }

    public function history(): void
    {
        $this->requireOdontologist();
        $id = (int) $_SESSION['odontologo_id'];
        $search = trim((string) $this->queryParam('buscar', ''));
        try {
            $completed = $this->odontologos->completedHistory($id);
        } catch (PDOException $exception) {
            error_log('Error al cargar nube de historial de citas: ' . $exception->getMessage());
            $completed = [];
        }
        $name = (string) ($_SESSION['odontologo_nombre'] ?? 'Especialista');
        $this->renderTemplate('historial_finalizadas.php', [
            'nombreOdontologo' => $name,
            'especialidadOdontologo' => (string) ($_SESSION['odontologo_especialidad'] ?? 'Odontología'),
            'consultorioOdontologo' => (string) ($_SESSION['odontologo_consultorio'] ?? 'Consultorio'),
            'inicialOdontologo' => mb_strtoupper(mb_substr(preg_replace('/^(Dra?\.\s+)/i', '', $name), 0, 1, 'UTF-8'), 'UTF-8'),
            'busquedaHistorial' => $search,
            'citasFiltradas' => $this->filterHistory($completed, $search, true),
            'csrfToken' => $this->auth->token(AuthService::ODONTOLOGO),
        ]);
    }

    public function directory(): void
    {
        $this->requireReceptionist();
        $state = OdontologoCatalogoModel::obtenerEstadoConsultorios($this->db);
        try {
            $odontologists = $this->odontologos->allWithAvailability(date('Y-m-d'), date('H:i:s'));
        } catch (PDOException $exception) {
            error_log('Error al cargar odontólogos: ' . $exception->getMessage());
            $odontologists = [];
        }
        $flash = $this->flash->take();
        $this->renderTemplate('lista_odontologos.php', [
            'estadoConsultorios' => $state,
            'todosConsultorios' => $state['todos'],
            'consultoriosOcupados' => $state['ocupados'],
            'consultoriosLibres' => $state['libres'],
            'totalConsultorios' => (int) ($state['total'] ?? count($state['todos'])),
            'siguienteConsultorio' => (string) ($state['siguiente_sugerido'] ?? ('Consultorio ' . ((int) ($state['total'] ?? 0) + 1))),
            'mensaje' => $flash['message'] !== '' ? $flash['message'] : null,
            'tipo_mensaje' => $flash['type'],
            'odontologos' => $odontologists,
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function form(): void
    {
        $this->requireReceptionist();
        $catalogs = $this->catalogs();
        $room = trim((string) $this->queryParam('consultorio', ''));
        $availableRooms = array_column($catalogs['state']['libres'], 'nombre');
        $flash = $this->flash->take();
        $this->renderTemplate('form_odontologo.php', [
            'especialidadesDisponibles' => $catalogs['specialties'],
            'consultoriosLibres' => $catalogs['state']['libres'],
            'consultoriosOcupados' => $catalogs['state']['ocupados'],
            'totalConsultorios' => (int) ($catalogs['state']['total'] ?? count($catalogs['state']['todos'])),
            'nombre' => '',
            'especialidad' => '',
            'consultorio' => in_array($room, $availableRooms, true) ? $room : '',
            'email' => '',
            'error' => $flash['type'] === 'error' ? $flash['message'] : '',
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function edit(): void
    {
        $this->requireReceptionist();
        $id = $this->validId($this->queryParam('id'));
        $listUrl = Url::to('view/odontologo/lista_odontologos.php');
        if ($id === null) {
            $this->flash->set('Error: el ID del odontólogo no es válido.', 'error');
            $this->redirect($listUrl);
        }
        try {
            $odontologist = $this->odontologos->findById($id);
        } catch (PDOException $exception) {
            error_log('Error al consultar odontólogo: ' . $exception->getMessage());
            $odontologist = false;
        }
        if (!$odontologist) {
            $this->flash->set('No se encontró el odontólogo solicitado.', 'error');
            $this->redirect($listUrl);
        }
        $catalogs = $this->catalogs($id);
        $flash = $this->flash->take();
        $specialtyKey = OdontologoCatalogoModel::normalizarClaveCatalogo((string) $odontologist['especialidad']);
        $specialties = array_map(
            static fn(string $specialty): array => [
                'nombre' => $specialty,
                'seleccionada' => OdontologoCatalogoModel::normalizarClaveCatalogo($specialty) === $specialtyKey,
            ],
            $catalogs['specialties']
        );
        $currentRoomKey = OdontologoCatalogoModel::normalizarClaveCatalogo(trim((string) ($odontologist['consultorio'] ?? '')));
        $rooms = array_map(
            static fn(array $room): array => [
                ...$room,
                'es_actual' => $currentRoomKey !== ''
                    && OdontologoCatalogoModel::normalizarClaveCatalogo((string) $room['nombre']) === $currentRoomKey,
            ],
            $catalogs['state']['libres']
        );
        $this->renderTemplate('editar_odontologo.php', [
            'odontologo' => $odontologist,
            'mensaje' => $flash['message'] !== '' ? $flash['message'] : null,
            'tipo_mensaje' => $flash['type'],
            'especialidadesDisponibles' => $specialties,
            'consultoriosDisponiblesEdicion' => $rooms,
            'consultorioActual' => trim((string) ($odontologist['consultorio'] ?? '')),
            'encontradoActual' => in_array(true, array_column($rooms, 'es_actual'), true),
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function handleLegacyAction(): void
    {
        $this->requireReceptionist();
        $listUrl = Url::to('view/odontologo/lista_odontologos.php');
        $method = $this->requestMethod();
        if ($method !== 'POST') {
            if ($method === 'GET' && $this->queryParam('accion') === 'editar') {
                $this->redirect(Url::to('view/odontologo/editar_odontologo.php') . '?id=' . (int) $this->queryParam('id'));
            }
            $this->redirect($listUrl);
        }
        if (!$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
            $this->flash->set('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.', 'error');
            $this->redirect($listUrl);
        }
        $action = (string) $this->input('accion', 'registrar');
        try {
            if ($action === 'eliminar') {
                $id = $this->validId($this->input('id'));
                if ($id === null) {
                    $this->flash->set('Error: el ID del odontólogo no es válido.', 'error');
                } else {
                    $deleted = $this->odontologos->delete($id);
                    $this->flash->set(
                        $deleted ? 'Odontólogo eliminado correctamente.' : 'No se encontró el odontólogo que intentas eliminar.',
                        $deleted ? 'exito' : 'error'
                    );
                }
                $this->redirect($listUrl);
            }

            $id = $action === 'actualizar' ? $this->validId($this->input('id')) : null;
            $name = OdontologoCatalogoModel::formatearNombreOdontologoConTitulo(trim((string) $this->input('nombre', '')));
            $specialty = trim((string) $this->input('especialidad', ''));
            $room = trim((string) $this->input('consultorio', ''));
            $email = trim((string) $this->input('email', ''));
            $active = $this->input('activo', '1') === '1';
            $password = (string) $this->input('password', '');
            $catalogs = $this->catalogs($id);
            $specialty = $this->canonicalSpecialty($specialty, $catalogs['specialties']);
            $target = $id !== null
                ? Url::to('view/odontologo/editar_odontologo.php') . '?id=' . $id
                : Url::to('view/odontologo/form_odontologo.php');
            $error = '';

            if ($action === 'actualizar' && $id === null) {
                $error = 'Error: el ID del odontólogo no es válido.';
            } elseif ($name === '') {
                $error = 'Error: el nombre es obligatorio.';
            } elseif ($specialty === '') {
                $error = 'Error: selecciona una especialidad válida correspondiente a uno de los servicios activos de la clínica (RN-21).';
            } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Error: el correo electrónico es obligatorio y debe ser válido.';
            } elseif ($action === 'registrar' && $room === '') {
                $error = 'Por favor, completa los campos obligatorios (Nombre, Especialidad, Consultorio libre, Correo y Contraseña).';
            } elseif ($action === 'registrar' && ($password === '' || strlen($password) < 6 || strlen($password) > 72)) {
                $error = 'Error: la contraseña debe tener entre 6 y 72 caracteres.';
            } elseif ($action === 'registrar' && !in_array($room, array_column($catalogs['state']['libres'], 'nombre'), true)) {
                $error = 'El consultorio seleccionado no está disponible o ya se encuentra ocupado por otro odontólogo activo (RN-19).';
            } elseif (($slug = $this->slug($name)) === '') {
                $error = 'Error: no se pudo generar el slug del odontólogo.';
            } elseif ($this->odontologos->slugExists($slug, $id)) {
                $error = 'Ya existe otro odontólogo con un nombre que genera el mismo slug.';
            } elseif ($this->odontologos->emailExists($email, $id)) {
                $error = 'Ya existe otro odontólogo registrado con ese correo electrónico.';
            } elseif ($active && $room !== '' && ($occupant = $this->odontologos->activeRoomOccupant($room, $id)) !== false) {
                $error = "El consultorio {$room} ya está asignado a {$occupant} (RN-19). Selecciona un consultorio libre.";
            } elseif ($action !== 'registrar' && $action !== 'actualizar') {
                $error = 'Error: la acción solicitada no es válida.';
            }

            if ($error !== '') {
                $this->flash->set($error, 'error');
                $this->redirect($target);
            }

            if ($action === 'registrar') {
                $this->odontologos->create(
                    $name,
                    $specialty,
                    $room === '' ? null : $room,
                    $slug,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                );
                $this->flash->set('Odontólogo registrado correctamente.', 'exito');
            } else {
                $updated = $this->odontologos->update(
                    $id,
                    $name,
                    $specialty,
                    $room === '' ? null : $room,
                    $slug,
                    $email,
                    $active
                );
                $this->flash->set(
                    $updated ? 'Odontólogo actualizado correctamente.' : 'No se encontró el odontólogo que intentas actualizar.',
                    $updated ? 'exito' : 'error'
                );
            }
        } catch (PDOException $exception) {
            error_log('Error en gestión de odontólogos: ' . $exception->getMessage());
            $message = (string) $exception->getCode() === '23503'
                ? 'No se puede eliminar el odontólogo porque tiene citas asociadas. Puedes desactivarlo desde Gestionar asignación en el panel de Consultorios.'
                : 'No se pudo completar la operación. Verifica los datos y las restricciones de la base de datos.';
            $this->flash->set($message, 'error');
        }
        $this->redirect($listUrl);
    }

    public function logout(): void
    {
        $this->auth->startSession(AuthService::ODONTOLOGO);
        if (!$this->isPost() || !$this->auth->validateCsrf(AuthService::ODONTOLOGO)) {
            http_response_code(400);
            exit('Solicitud no válida.');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
                'samesite' => $cookie['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        $this->redirect(Url::to('view/odontologo/login_odontologo.php'));
    }

    private function finishAppointment(int $odontologistId): array
    {
        if (!$this->auth->validateCsrf(AuthService::ODONTOLOGO)) {
            return ['', 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.'];
        }
        $appointmentId = filter_var($this->input('cita_id'), FILTER_VALIDATE_INT);
        $detail = trim((string) $this->input('detalle', ''));
        $procedure = trim((string) $this->input('procedimiento', ''));
        $note = trim((string) $this->input('nota_clinica', ''));
        $exitDate = trim((string) $this->input('fecha_salida', ''));
        $exitTime = trim((string) $this->input('hora_salida', ''));
        if ($appointmentId === false || $appointmentId <= 0) {
            return ['', 'ID de cita no válido.'];
        }
        if ($detail === '' || $procedure === '' || $exitDate === '' || $exitTime === '') {
            return ['', 'Por favor completa la fecha y hora de salida, el resumen de la cita y el procedimiento realizado.'];
        }
        try {
            $finished = $this->odontologos->finishAppointment(
                (int) $appointmentId,
                $odontologistId,
                $detail,
                $procedure,
                $note,
                $exitDate,
                $exitTime
            );
            return $finished
                ? ['¡Cita marcada como FINALIZADA y detalle clínico con hora de salida registrado!', '']
                : ['', 'No se pudo finalizar la cita. Verifica que siga en estado confirmada y te pertenezca.'];
        } catch (PDOException $exception) {
            error_log('Error al finalizar cita del odontólogo: ' . $exception->getMessage());
            return ['', 'Ocurrió un error al guardar la finalización y detalle clínico en la base de datos.'];
        }
    }

    private function filterHistory(array $appointments, string $search, bool $includeProcedure): array
    {
        if ($search === '') {
            return $appointments;
        }
        $needle = mb_strtolower($search, 'UTF-8');
        return array_values(array_filter($appointments, static function (array $appointment) use ($needle, $includeProcedure): bool {
            $fields = [
                $appointment['paciente_nombre'] ?? '',
                $appointment['paciente_cedula'] ?? '',
                $appointment['servicio_nombre'] ?? '',
            ];
            if ($includeProcedure) {
                $fields[] = $appointment['procedimiento'] ?? '';
            }
            foreach ($fields as $field) {
                if (str_contains(mb_strtolower((string) $field, 'UTF-8'), $needle)) {
                    return true;
                }
            }
            return false;
        }));
    }

    private function requireOdontologist(): void
    {
        $this->auth->requireRole(
            AuthService::ODONTOLOGO,
            Url::to('view/odontologo/login_odontologo.php')
        );
    }

    private function requireReceptionist(): void
    {
        $this->auth->requireRole(
            AuthService::RECEPCIONISTA,
            Url::to('view/recepcionista/lista_recepcionista.php')
        );
    }

    private function renderTemplate(string $name, array $data): void
    {
        $this->render(dirname(__DIR__, 2) . '/view/templates/odontologo/' . $name, $data);
    }

    /** @return array{specialties:list<string>,state:array<string,mixed>} */
    private function catalogs(?int $exceptId = null): array
    {
        return [
            'specialties' => OdontologoCatalogoModel::obtenerEspecialidadesOdontologia($this->db),
            'state' => OdontologoCatalogoModel::obtenerEstadoConsultorios($this->db, $exceptId),
        ];
    }

    private function canonicalSpecialty(string $specialty, array $available): string
    {
        foreach ($available as $option) {
            if (
                OdontologoCatalogoModel::normalizarClaveCatalogo($option)
                === OdontologoCatalogoModel::normalizarClaveCatalogo($specialty)
            ) {
                return $option;
            }
        }
        return '';
    }

    private function slug(string $name): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        $name = $ascii !== false ? $ascii : $name;
        return substr(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-'), 0, 60);
    }

    private function validId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }
}
