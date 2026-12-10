<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\PacienteModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use PDOException;

final class PacienteController extends Controller
{
    private const ALLERGY_CATALOG = [
        'Ninguna registrada' => 'Ninguna alergia conocida',
        'Penicilina / Amoxicilina (Antibióticos)' => 'Penicilina / Amoxicilina (Antibióticos)',
        'Anestesia local (Lidocaína / Articaína)' => 'Anestesia local (Lidocaína / Articaína)',
        'Ibuprofeno / AINEs / Aspirina (Analgésicos)' => 'Ibuprofeno / AINEs / Aspirina (Analgésicos)',
        'Látex (Guantes o insumos)' => 'Látex (Guantes o insumos)',
        'Yodo / Clorhexidina (Antisépticos)' => 'Yodo / Clorhexidina (Antisépticos)',
        'Metales dentales (Níquel / Cromo / Cobalto)' => 'Metales dentales (Níquel / Cromo / Cobalto)',
        'Otra' => 'Otra alergia (Escribir manualmente...)',
    ];

    private PacienteModel $pacientes;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->pacientes = new PacienteModel($db);
        $this->auth = new AuthService();
        $this->flash = new FlashService();
    }

    public function register(): void
    {
        $this->auth->startSession(AuthService::PACIENTE);
        if ($this->queryParam('desde', $this->input('desde', '')) === 'admin') {
            $this->redirect(Url::to('view/paciente/lista_pacientes.php'));
        }
        if ($this->auth->authenticated(AuthService::PACIENTE)) {
            $this->redirect(Url::to('view/paciente/perfil_paciente.php'));
        }

        $values = [
            'nombre' => '',
            'cedula' => '',
            'telefono' => '',
            'correo' => '',
            'fecha_nac' => '',
            'alergia_select' => 'Ninguna registrada',
            'alergia_manual' => '',
        ];
        $error = '';
        if ($this->isPost()) {
            [$values, $error] = $this->registerPatient($_POST, $values);
        }

        $this->renderTemplate('form_paciente.php', [
            'modoAdmin' => false,
            'error' => $error,
            'csrfToken' => $this->auth->token(AuthService::PACIENTE),
            'catalogoAlergias' => self::ALLERGY_CATALOG,
            'nombreVal' => $values['nombre'],
            'cedulaVal' => $values['cedula'],
            'telefonoVal' => $values['telefono'],
            'correoVal' => $values['correo'],
            'fechaNacVal' => $values['fecha_nac'],
            'alergiaSelectVal' => $values['alergia_select'],
            'alergiaManualVal' => $values['alergia_manual'],
        ]);
    }

    public function login(): void
    {
        $this->auth->startSession(AuthService::PACIENTE);
        if ($this->auth->authenticated(AuthService::PACIENTE)) {
            $this->redirect(Url::to('view/paciente/perfil_paciente.php'));
        }

        $next = $this->nextPath();
        $error = '';
        if ($this->isPost()) {
            $cedula = $this->stringInput('cedula');
            $password = $this->stringInput('password', false);
            if (!$this->auth->validateCsrf(AuthService::PACIENTE)) {
                $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
            } elseif ($cedula === '' || $password === '') {
                $error = 'Ingresa tu cédula y contraseña.';
            } else {
                try {
                    $patient = $this->pacientes->findLoginByCedula($cedula);
                    if ($patient && !empty($patient['password_hash']) && password_verify($password, $patient['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['paciente_id'] = (string) $patient['id'];
                        $_SESSION['paciente_nombre'] = $patient['nombre'];
                        $this->redirect(Url::to('view/paciente/' . $next));
                    }
                    $error = 'No pudimos iniciar sesión con esos datos. Verifica tu cédula y contraseña.';
                } catch (PDOException $exception) {
                    error_log('Error al iniciar sesión de paciente: ' . $exception->getMessage());
                    $error = 'No se pudo iniciar sesión. Inténtalo nuevamente más tarde.';
                }
            }
        }

        $this->renderTemplate('login_paciente.php', [
            'error' => $error,
            'next' => $next,
            'csrfToken' => $this->auth->token(AuthService::PACIENTE),
        ]);
    }

    public function bookingPortal(): void
    {
        $this->auth->startSession(AuthService::PACIENTE);
        if (!$this->auth->authenticated(AuthService::PACIENTE)) {
            $this->redirect(Url::to('view/paciente/login_paciente.php') . '?next=portal_paciente.php');
        }
        header('Cache-Control: no-store, private');
        header('Pragma: no-cache');

        try {
            $patient = $this->pacientes->findBasic((int) $_SESSION['paciente_id']);
            if (!$patient) {
                $this->destroyPatientSession();
                $this->redirect(Url::to('view/paciente/login_paciente.php'));
            }
            $services = $this->pacientes->allServices();
        } catch (PDOException $exception) {
            error_log('Error al cargar opciones de cita: ' . $exception->getMessage());
            http_response_code(500);
            exit('No se pudo cargar el portal de citas. Inténtalo nuevamente más tarde.');
        }

        $error = '';
        if ($this->isPost()) {
            $error = $this->requestAppointment($patient);
        }
        $usuarioActual = new \Paciente(
            (int) ($patient['id'] ?? $_SESSION['paciente_id']),
            (string) ($patient['nombre'] ?? $_SESSION['paciente_nombre'] ?? ''),
            isset($patient['email']) && is_string($patient['email']) ? $patient['email'] : null,
            isset($patient['telefono']) && is_string($patient['telefono']) ? $patient['telefono'] : null,
            isset($patient['cedula']) && is_string($patient['cedula']) ? $patient['cedula'] : null,
            isset($patient['fecha_nac']) && is_string($patient['fecha_nac']) ? $patient['fecha_nac'] : null,
            isset($patient['alergias']) && is_string($patient['alergias']) ? $patient['alergias'] : null,
            true
        );
        $this->renderTemplate('portal_paciente.php', [
            'paciente' => $patient,
            'rolPaciente' => $usuarioActual->obtenerRol(),
            'nombrePacienteMostrado' => $usuarioActual->obtenerNombreMostrado(),
            'pacienteTieneAlergias' => $usuarioActual->tieneAlergias(),
            'servicios' => $services,
            'error' => $error,
            'csrfToken' => $this->auth->token(AuthService::PACIENTE),
            'selectedServicioId' => $this->stringInput('servicio_id'),
            'fechaIngresadaForm' => $this->stringInput('fecha'),
            'horaIngresadaForm' => $this->stringInput('hora'),
        ]);
    }

    public function profile(): void
    {
        $this->auth->startSession(AuthService::PACIENTE);
        if (!$this->auth->authenticated(AuthService::PACIENTE)) {
            $this->redirect(Url::to('view/paciente/login_paciente.php'));
        }
        header('Cache-Control: no-store, private');
        header('Pragma: no-cache');

        try {
            $patient = $this->pacientes->findProfile((int) $_SESSION['paciente_id']);
            if (!$patient) {
                $this->destroyPatientSession();
                $this->redirect(Url::to('view/paciente/login_paciente.php'));
            }
            $appointments = $this->pacientes->appointments((int) $patient['id']);
        } catch (PDOException $exception) {
            error_log('Error al cargar perfil del paciente: ' . $exception->getMessage());
            http_response_code(500);
            exit('No se pudo cargar tu perfil. Inténtalo nuevamente más tarde.');
        }

        $this->renderTemplate('perfil_paciente.php', [
            'paciente' => $patient,
            'citas' => $appointments,
            'totalCitas' => count($appointments),
            'pendientes' => count(array_filter(
                $appointments,
                static fn(array $appointment): bool => $appointment['estado'] === 'pendiente'
            )),
            'confirmadas' => count(array_filter(
                $appointments,
                static fn(array $appointment): bool => $appointment['estado'] === 'confirmada'
            )),
            'errorPerfil' => (string) ($_SESSION['paciente_error'] ?? ''),
            'flash' => (string) ($_SESSION['paciente_flash'] ?? ''),
            'abrirModalEditar' => $this->queryParam('editar') === '1',
            'csrfToken' => $this->auth->token(AuthService::PACIENTE),
            'catalogoAlergias' => self::ALLERGY_CATALOG,
            'estadoLabels' => [
                'pendiente' => 'Pendiente',
                'confirmada' => 'Confirmada',
                'completada' => 'Completada',
                'cancelada' => 'Cancelada',
                'no_show' => 'No asistió',
            ],
        ]);
        unset($_SESSION['paciente_error'], $_SESSION['paciente_flash']);
    }

    public function patientDirectory(): void
    {
        $this->requireReceptionist();
        if ($this->queryParam('ajax_pacientes') === '1') {
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store, private');
            try {
                echo json_encode(
                    ['ok' => true, 'pacientes' => $this->pacientes->allPatients()],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                );
            } catch (PDOException|\JsonException $exception) {
                error_log('Error al sincronizar el directorio de pacientes: ' . $exception->getMessage());
                http_response_code(500);
                echo json_encode(['ok' => false, 'pacientes' => []]);
            }
            return;
        }

        $flash = $this->flash->take();
        $message = $flash['message'] !== '' ? $flash['message'] : null;
        $messageType = $flash['type'];
        if ($message === null && $this->queryParam('registro') === 'exito') {
            $message = 'Paciente registrado correctamente.';
            $messageType = 'exito';
        }
        try {
            $patients = $this->pacientes->allPatients();
        } catch (PDOException $exception) {
            error_log('Error al cargar el directorio de pacientes: ' . $exception->getMessage());
            $patients = [];
            $message = 'No se pudo cargar el directorio de pacientes.';
            $messageType = 'error';
        }
        $this->renderTemplate('lista_pacientes.php', [
            'pacientes' => $patients,
            'mensaje' => $message,
            'tipo_mensaje' => $messageType,
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function blockedEdit(): void
    {
        $this->requireReceptionist();
        $this->flash->set(
            'Recepción no tiene permisos para editar expedientes de pacientes. Cada paciente actualiza sus propios datos desde su Portal (Ley 1581 / RF-042).',
            'error'
        );
        $this->redirect(Url::to('view/paciente/lista_pacientes.php'));
    }

    public function redirectToBooking(): void
    {
        $this->auth->startSession(AuthService::PACIENTE);
        $destination = $this->auth->authenticated(AuthService::PACIENTE)
            ? Url::to('view/paciente/portal_paciente.php')
            : Url::to('view/paciente/login_paciente.php') . '?next=portal_paciente.php';
        $this->redirect($destination);
    }

    public function logout(): void
    {
        $this->auth->startSession(AuthService::PACIENTE);
        if (!$this->isPost() || !$this->auth->validateCsrf(AuthService::PACIENTE)) {
            http_response_code(400);
            exit('Solicitud no válida.');
        }
        $this->destroyPatientSession(true);
        $this->redirect(Url::to('view/paciente/login_paciente.php'));
    }

    public function handleLegacyAction(): void
    {
        $method = $this->requestMethod();
        $action = $this->queryParam('accion', $this->input('accion', 'registrar'));
        if ($method === 'POST' && in_array($action, ['actualizar_perfil_propio', 'actualizar_alergias'], true)) {
            $this->updateOwnProfile((string) $action);
        }

        $this->requireReceptionist();
        if ($method === 'GET' && $action === 'editar') {
            $this->flash->set(
                'Recepción no tiene permisos para editar expedientes de pacientes. Cada paciente actualiza sus propios datos desde su Portal (Ley 1581 / RF-042).',
                'error'
            );
            $this->redirect(Url::to('view/paciente/lista_pacientes.php'));
        }
        $destination = Url::to('view/paciente/lista_pacientes.php');
        if ($method !== 'POST') {
            $this->redirect($destination);
        }
        if (!$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
            $this->flash->set('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.', 'error');
            $this->redirect($destination);
        }

        if ($action === 'actualizar') {
            $this->flash->set(
                'Recepción no tiene permisos para editar expedientes de pacientes. Cada paciente actualiza sus propios datos desde su Portal (Ley 1581 / RF-042).',
                'error'
            );
        } elseif ($action === 'eliminar') {
            $id = $this->validId($this->input('id'));
            if ($id === null) {
                $this->flash->set('Error: el ID del paciente no es válido.', 'error');
            } else {
                try {
                    $deleted = $this->pacientes->delete($id);
                    $this->flash->set(
                        $deleted
                            ? 'Paciente eliminado correctamente.'
                            : 'No se encontró el paciente que intentas eliminar.',
                        $deleted ? 'exito' : 'error'
                    );
                } catch (PDOException $exception) {
                    error_log('Error al eliminar paciente: ' . $exception->getMessage());
                    $message = (string) $exception->getCode() === '23503'
                        ? 'No se puede eliminar el paciente porque tiene citas o historial clínico registrado (Resolución 1995 de 1999).'
                        : 'No se pudo eliminar el paciente. Verifica las restricciones de la base de datos.';
                    $this->flash->set($message, 'error');
                }
            }
        } else {
            $this->flash->set(
                'Por seguridad y consentimiento personal (Ley 1581 de 2012), el registro de pacientes lo realiza únicamente el titular desde el portal público.',
                'error'
            );
        }
        $this->redirect($destination);
    }

    private function registerPatient(array $post, array $values): array
    {
        $name = $this->stringFrom($post, 'nombre');
        $cedula = $this->stringFrom($post, 'cedula');
        $phone = $this->stringFrom($post, 'telefono');
        $email = $this->stringFrom($post, 'correo');
        $birthDate = $this->stringFrom($post, 'fecha_nac');
        $allergySelect = $this->stringFrom($post, 'alergia_select', 'Ninguna registrada');
        $allergyManual = $this->stringFrom($post, 'alergia_manual');
        $password = $this->stringFrom($post, 'password', '');
        $passwordConfirmation = $this->stringFrom($post, 'password_confirmacion', '');
        $acceptedTerms = ($post['acepto_terminos'] ?? '') === '1';

        $values = [
            'nombre' => $name,
            'cedula' => $cedula,
            'telefono' => $phone,
            'correo' => $email,
            'fecha_nac' => $birthDate,
            'alergia_select' => array_key_exists($allergySelect, self::ALLERGY_CATALOG) ? $allergySelect : 'Otra',
            'alergia_manual' => $allergyManual,
        ];
        $allergies = $this->combineRegistrationAllergies($allergySelect, $allergyManual);
        $dateObject = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        $birthDateValid = $dateObject !== false
            && $dateObject->format('Y-m-d') === $birthDate
            && $birthDate <= date('Y-m-d')
            && $birthDate >= '1900-01-01';

        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        $name = preg_replace_callback(
            '/(?<=\s)(De|Del|La|Las|Los|Y|Da|Do|Dos)(?=\s)/u',
            static fn(array $match): string => mb_strtolower($match[1], 'UTF-8'),
            $name
        ) ?? $name;
        $values['nombre'] = $name;
        $namePattern = "(?:Mc|Mac|[A-ZÁÉÍÓÚÜÑ]['-])?[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+(?:-[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+)*";
        $nameFormatValid = preg_match(
            '/^' . $namePattern . '(?: (?:(?:de|del|la|las|los|y|da|do|dos) )*' . $namePattern . ')*$/u',
            $name
        ) === 1;
        $dateStringDigits = preg_replace('/\D+/', '', $phone) ?? '';
        $error = '';

        if (!$this->auth->validateCsrf(AuthService::PACIENTE)) {
            $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
        } elseif (!$nameFormatValid) {
            $error = 'Cada palabra principal del nombre debe empezar con mayúscula seguida de minúsculas (ej. Juan Steven, María de la Cruz).';
        } elseif (
            $name === ''
            || mb_strlen($name, 'UTF-8') > 60
            || $cedula === ''
            || mb_strlen($cedula, 'UTF-8') > 20
            || $phone === ''
            || mb_strlen($phone, 'UTF-8') > 15
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email, 'UTF-8') > 80
            || !$birthDateValid
            || $password === ''
        ) {
            $error = 'Completa todos los campos correctamente (incluyendo una fecha de nacimiento válida).';
        } elseif ($allergySelect === 'Otra' && $allergyManual === '') {
            $error = 'Por favor escribe cuál es tu alergia en el campo de texto.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $error = 'La contraseña debe tener entre 8 y 72 caracteres.';
        } elseif ($password !== $passwordConfirmation) {
            $error = 'Las contraseñas no coinciden.';
        } elseif (!$acceptedTerms) {
            $error = 'Debes desplegar las 5 cláusulas en "Ver más..." y aceptar los Términos y Condiciones para crear tu cuenta.';
        } else {
            try {
                $existing = $this->pacientes->findByCedulaForRegistration($cedula);
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                if ($existing && !empty($existing['password_hash'])) {
                    $error = 'No se pudo completar el registro con los datos suministrados. Si ya tienes cuenta activa, inicia sesión.';
                } elseif ($existing) {
                    $birthDateMatches = empty($existing['fecha_nac']) || $existing['fecha_nac'] === $birthDate;
                    $detailsMatch = hash_equals((string) $existing['telefono'], $phone)
                        && strtolower((string) $existing['email']) === strtolower($email)
                        && mb_strtolower((string) $existing['nombre'], 'UTF-8') === mb_strtolower($name, 'UTF-8')
                        && $birthDateMatches;
                    if (!$detailsMatch) {
                        $error = 'No pudimos verificar tus datos de titularidad. Revisa nombre, teléfono, correo y fecha de nacimiento registrados en recepción.';
                    } else {
                        $allergies = $this->preserveExistingAllergies(
                            (string) ($existing['alergias'] ?? ''),
                            $allergies
                        );
                        if ($this->pacientes->activatePreRegistered(
                            (int) $existing['id'],
                            $passwordHash,
                            $birthDate,
                            $allergies
                        )) {
                            $patientId = (int) $existing['id'];
                        } else {
                            $error = 'La cuenta ya fue activada. Inicia sesión con tu cédula y contraseña.';
                        }
                    }
                } else {
                    $this->pacientes->ensureNameFormatConstraint($name);
                    $patientId = $this->pacientes->createAccount(
                        $name,
                        $cedula,
                        $phone,
                        $email,
                        $birthDate,
                        $allergies,
                        $passwordHash
                    );
                }

                if ($error === '' && isset($patientId)) {
                    session_regenerate_id(true);
                    $_SESSION['paciente_id'] = (string) $patientId;
                    $_SESSION['paciente_nombre'] = $name;
                    $_SESSION['paciente_flash'] = '¡Bienvenido(a) a DENTIX! Tu cuenta e historia clínica inicial han sido creadas bajo nuestra Política de Protección de Datos de Salud.';
                    $this->redirect(Url::to('view/paciente/perfil_paciente.php'));
                }
            } catch (PDOException $exception) {
                error_log('Error al registrar cuenta de paciente: ' . $exception->getMessage());
                $error = 'No se pudo crear tu cuenta. Verifica que el nombre inicie cada palabra con mayúscula (ej. Juan Steven) y que los datos sean válidos.';
            }
        }

        return [$values, $error];
    }

    private function requestAppointment(array $patient): string
    {
        $serviceId = $this->stringInput('servicio_id');
        $date = $this->stringInput('fecha');
        $time = $this->stringInput('hora');
        if (!$this->auth->validateCsrf(AuthService::PACIENTE)) {
            return 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
        }
        if (!ctype_digit($serviceId)) {
            return 'Selecciona un servicio válido.';
        }
        $dateObject = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $dateValid = $dateObject !== false && $dateObject->format('Y-m-d') === $date && $date >= date('Y-m-d');
        $timeValid = preg_match('/^(?:0[89]|1[0-9]):(?:00|30)$/', $time) === 1;
        if (!$dateValid || !$timeValid) {
            return 'Elige una fecha válida y un horario entre 08:00 y 19:30, cada 30 minutos.';
        }
        if ($date === date('Y-m-d') && $time <= date('H:i')) {
            return 'No puedes solicitar una cita para hoy en una hora que ya pasó (' . $time . '). Elige un horario posterior a ' . date('H:i') . ' o selecciona otra fecha.';
        }

        try {
            $serviceIdInt = (int) $serviceId;
            if (!$this->pacientes->serviceExists($serviceIdInt)) {
                return 'El servicio seleccionado ya no está disponible.';
            }
            $nearby = $this->pacientes->nearestAppointment((int) $patient['id'], $date);
            if ($nearby) {
                return $nearby['fecha'] === $date
                    ? 'No puedes tener más de una cita el mismo día.'
                    : 'Deben transcurrir al menos 4 días completos entre citas. Ya tienes una cita programada o realizada el ' . $nearby['fecha'] . '.';
            }
            $this->pacientes->requestAppointment((int) $patient['id'], $serviceIdInt, $date, $time);
            $_SESSION['paciente_flash'] = 'Tu solicitud quedó pendiente. Recepción confirmará la cita y asignará al odontólogo.';
            $this->redirect(Url::to('view/paciente/perfil_paciente.php'));
        } catch (PDOException $exception) {
            error_log('Error al crear cita desde el portal del paciente: ' . $exception->getMessage());
            return 'No se pudo guardar la cita. Verifica los datos o intenta con otro horario.';
        }
        return '';
    }

    private function updateOwnProfile(string $action): never
    {
        $this->auth->startSession(AuthService::PACIENTE);
        if (!$this->auth->authenticated(AuthService::PACIENTE)) {
            $this->redirect(Url::to('view/paciente/login_paciente.php'));
        }
        $profileUrl = Url::to('view/paciente/perfil_paciente.php');
        if (!$this->auth->validateCsrf(AuthService::PACIENTE)) {
            $_SESSION['paciente_error'] = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
            $this->redirect($profileUrl);
        }

        $patientId = (int) $_SESSION['paciente_id'];
        if ($action === 'actualizar_alergias') {
            [$valid, $allergies] = $this->resolveProfileAllergies(
                $this->stringInput('alergia_select', 'Ninguna registrada'),
                $this->stringInput('alergia_manual')
            );
            if (!$valid) {
                $_SESSION['paciente_error'] = $allergies;
                $this->redirect($profileUrl);
            }
            try {
                $this->pacientes->updateAllergies($patientId, $allergies);
                $_SESSION['paciente_flash'] = 'Tus alergias y alertas médicas fueron actualizadas correctamente.';
            } catch (PDOException $exception) {
                error_log('Error al actualizar alergias del paciente: ' . $exception->getMessage());
                $_SESSION['paciente_error'] = 'No se pudieron actualizar tus alergias en este momento. Inténtalo nuevamente.';
            }
            $this->redirect($profileUrl);
        }

        $name = $this->stringInput('nombre');
        $phone = $this->stringInput('telefono');
        $email = $this->stringInput('email');
        $birthDate = $this->stringInput('fecha_nac');
        $allergySelect = $this->stringInput('alergia_select', 'Ninguna registrada');
        $allergyManual = $this->stringInput('alergia_manual');
        $newPassword = $this->stringInput('nueva_password', false);
        $passwordConfirmation = $this->stringInput('confirmar_password', false);
        $profileUrl .= '?editar=1';

        if ($name === '' || $phone === '') {
            $_SESSION['paciente_error'] = 'El nombre completo y el teléfono de contacto son obligatorios.';
            $this->redirect($profileUrl);
        }
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        $name = preg_replace_callback(
            '/(?<=\s)(De|Del|La|Las|Los|Y|Da|Do|Dos)(?=\s)/u',
            static fn(array $match): string => mb_strtolower($match[1], 'UTF-8'),
            $name
        ) ?? $name;
        $wordPattern = "(?:Mc|Mac|[A-ZÁÉÍÓÚÜÑ]['-])?[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+(?:-[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+)*";
        if (preg_match('/^' . $wordPattern . '(?: (?:(?:de|del|la|las|los|y|da|do|dos) )*' . $wordPattern . ')*$/u', $name) !== 1) {
            $_SESSION['paciente_error'] = 'Cada palabra principal del nombre debe empezar con mayúscula seguida de minúsculas (ejemplo: Andrea Morales o María de la Cruz).';
            $this->redirect($profileUrl);
        }
        if (strlen(preg_replace('/\D+/', '', $phone) ?? '') < 7) {
            $_SESSION['paciente_error'] = 'Ingresa un número de teléfono válido (mínimo 7 dígitos).';
            $this->redirect($profileUrl);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['paciente_error'] = 'El correo electrónico ingresado no tiene un formato válido.';
            $this->redirect($profileUrl);
        }
        if ($birthDate !== '' && $birthDate > date('Y-m-d')) {
            $_SESSION['paciente_error'] = 'La fecha de nacimiento no puede ser una fecha futura.';
            $this->redirect($profileUrl);
        }
        [$allergiesValid, $allergies] = $this->resolveProfileAllergies($allergySelect, $allergyManual);
        if (!$allergiesValid) {
            $_SESSION['paciente_error'] = $allergies;
            $this->redirect($profileUrl);
        }

        $updatePassword = $newPassword !== '' || $passwordConfirmation !== '';
        if ($updatePassword && (strlen($newPassword) < 8 || strlen($newPassword) > 72)) {
            $_SESSION['paciente_error'] = 'La nueva contraseña debe tener entre 8 y 72 caracteres.';
            $this->redirect($profileUrl);
        }
        if ($updatePassword && !hash_equals($newPassword, $passwordConfirmation)) {
            $_SESSION['paciente_error'] = 'La nueva contraseña y su confirmación no coinciden.';
            $this->redirect($profileUrl);
        }

        try {
            $this->pacientes->updateProfile(
                $patientId,
                [
                    'name' => $name,
                    'phone' => $phone,
                    'email' => $email === '' ? null : $email,
                    'birthDate' => $birthDate === '' ? null : $birthDate,
                    'allergies' => $allergies,
                ],
                $updatePassword ? password_hash($newPassword, PASSWORD_DEFAULT) : null
            );
            $_SESSION['paciente_nombre'] = $name;
            $_SESSION['paciente_flash'] = $updatePassword
                ? 'Tus datos personales y tu contraseña fueron actualizados y sincronizados con la clínica.'
                : 'Tus datos personales fueron actualizados correctamente y ya están sincronizados con recepción.';
        } catch (PDOException $exception) {
            error_log('Error al actualizar perfil propio del paciente: ' . $exception->getMessage());
            $_SESSION['paciente_error'] = 'No pudimos guardar tus cambios en este momento. Verifica el formato de tus datos e inténtalo de nuevo.';
            $this->redirect($profileUrl);
        }
        $this->redirect(Url::to('view/paciente/perfil_paciente.php'));
    }

    /** @return array{0:bool,1:string} */
    private function resolveProfileAllergies(string $select, string $manual): array
    {
        if (!array_key_exists($select, self::ALLERGY_CATALOG)) {
            $select = 'Otra';
        }
        if ($select === 'Otra' && $manual === '') {
            return [false, 'Por favor escribe cuál es tu alergia en el campo de texto.'];
        }
        if ($select === 'Otra') {
            $allergies = $manual;
        } elseif ($manual !== '' && $select !== 'Ninguna registrada') {
            $allergies = $select . ' - ' . $manual;
        } elseif ($manual !== '' && $select === 'Ninguna registrada') {
            $allergies = $manual;
        } else {
            $allergies = $select !== '' ? $select : 'Ninguna registrada';
        }
        return [true, mb_substr($allergies, 0, 120, 'UTF-8')];
    }

    private function combineRegistrationAllergies(string $select, string $manual): string
    {
        if ($select === 'Otra') {
            $allergies = $manual;
        } elseif ($manual !== '' && $select !== 'Ninguna registrada') {
            $allergies = $select . ' - ' . $manual;
        } elseif ($manual !== '' && $select === 'Ninguna registrada') {
            $allergies = $manual;
        } else {
            $allergies = $select !== '' ? $select : 'Ninguna registrada';
        }
        return mb_substr($allergies, 0, 120, 'UTF-8');
    }

    private function preserveExistingAllergies(string $previous, string $new): string
    {
        $previous = trim($previous);
        $emptyValues = ['ninguna', 'ninguna registrada'];
        $previousEmpty = $previous === '' || in_array(mb_strtolower($previous, 'UTF-8'), $emptyValues, true);
        $newEmpty = $new === '' || in_array(mb_strtolower($new, 'UTF-8'), $emptyValues, true);
        if ($previousEmpty) {
            return $new;
        }
        if ($newEmpty || mb_strtolower($previous, 'UTF-8') === mb_strtolower($new, 'UTF-8')) {
            return $previous;
        }
        return mb_substr($previous . ' | ' . $new, 0, 120, 'UTF-8');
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
        $this->render(dirname(__DIR__, 2) . '/view/templates/paciente/' . $name, $data);
    }

    private function nextPath(): string
    {
        $next = $this->queryParam('next', $this->input('next', ''));
        return $next === 'portal_paciente.php' ? 'portal_paciente.php' : 'perfil_paciente.php';
    }

    private function stringInput(string $key, bool $trim = true): string
    {
        $value = $this->input($key, '');
        if (!is_string($value)) {
            return '';
        }
        return $trim ? trim($value) : $value;
    }

    private function stringFrom(array $data, string $key, string $default = ''): string
    {
        $value = $data[$key] ?? $default;
        return is_string($value) ? trim($value) : '';
    }

    private function validId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }

    private function destroyPatientSession(bool $clearCookie = false): void
    {
        $_SESSION = [];
        if ($clearCookie && ini_get('session.use_cookies')) {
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
    }
}
