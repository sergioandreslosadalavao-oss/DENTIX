<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\RecepcionistaModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use PDOException;

final class RecepcionistaController extends Controller
{
    private RecepcionistaModel $recepcionistas;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->recepcionistas = new RecepcionistaModel($db);
        $this->auth = new AuthService();
        $this->flash = new FlashService();
    }

    public function login(): void
    {
        $this->auth->startSession(AuthService::RECEPCIONISTA);
        if ($this->auth->authenticated(AuthService::RECEPCIONISTA)) {
            $this->redirect(Url::to('view/cita/lista_citas.php'));
        }
        $error = (string) ($_SESSION['error'] ?? '');
        unset($_SESSION['error']);
        if ($this->isPost() && $this->input('accion_login') !== null) {
            $email = trim((string) $this->input('email', ''));
            $password = trim((string) $this->input('password', ''));
            if ($email === '' || $password === '') {
                $error = 'Por favor diligencie todos los campos de inicio de sesión.';
            } else {
                try {
                    $receptionist = $this->recepcionistas->findActiveByEmail($email);
                    if ($receptionist && password_verify($password, $receptionist['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['recepcionista_id'] = $receptionist['id'];
                        $_SESSION['recepcionista_nombre'] = $receptionist['nombre'];
                        $this->redirect(Url::to('view/cita/lista_citas.php'));
                    }
                    $error = 'Credenciales incorrectas. Verifique correo y contraseña.';
                } catch (PDOException $exception) {
                    error_log('Error en el inicio de sesión de recepción: ' . $exception->getMessage());
                    $error = 'Error al conectar con la base de datos.';
                }
            }
        }
        $this->renderTemplate('lista_recepcionista.php', ['error' => $error]);
    }

    public function redirectToLogin(): void
    {
        $this->redirect(Url::to('view/recepcionista/lista_recepcionista.php'));
    }

    public function registerForm(): void
    {
        $this->requireReceptionist();
        $error = (string) ($_SESSION['error'] ?? '');
        unset($_SESSION['error']);
        $this->renderTemplate('form_recepcionista.php', ['error' => $error]);
    }

    public function register(): void
    {
        $this->requireReceptionist();
        $destination = Url::to('view/recepcionista/form_recepcionista.php');
        $name = trim((string) $this->input('nombre', ''));
        $phone = trim((string) $this->input('telefono', ''));
        $email = trim((string) $this->input('email', $this->input('correo', '')));
        $password = trim((string) $this->input('password', ''));
        if (
            $name === ''
            || $phone === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $password === ''
        ) {
            $_SESSION['error'] = 'Completa todos los campos con datos válidos.';
            $this->redirect($destination);
        }
        try {
            if ($this->recepcionistas->emailExists($email)) {
                $_SESSION['error'] = 'El correo ya se encuentra registrado.';
                $this->redirect($destination);
            }
            $this->recepcionistas->create($name, $phone, $email, password_hash($password, PASSWORD_DEFAULT));
            $this->flash->set('La cuenta de recepción fue creada.', 'exito');
            $this->redirect(Url::to('view/cita/lista_citas.php'));
        } catch (PDOException $exception) {
            error_log('No se pudo crear la cuenta de recepción: ' . $exception->getMessage());
            $_SESSION['error'] = 'No se pudo crear la cuenta. Verifica los datos e inténtalo de nuevo.';
            $this->redirect($destination);
        }
    }

    public function handleLegacyAction(): void
    {
        if (!$this->isPost()) {
            $this->redirect(Url::to('view/recepcionista/lista_recepcionista.php'));
        }
        if ($this->input('accion') === 'registro') {
            $this->register();
        }
        if ($this->input('accion') === 'login') {
            $_POST['accion_login'] = '1';
            $this->login();
            return;
        }
        $this->redirect(Url::to('view/recepcionista/lista_recepcionista.php'));
    }

    public function logout(): void
    {
        $this->auth->startSession(AuthService::RECEPCIONISTA);
        if (!$this->isPost() || !$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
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
        $this->redirect(Url::to('view/recepcionista/lista_recepcionista.php'));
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
        $this->render(dirname(__DIR__, 2) . '/view/templates/recepcionista/' . $name, $data);
    }
}
