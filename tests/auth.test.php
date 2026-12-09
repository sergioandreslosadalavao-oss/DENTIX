<?php

declare(strict_types=1);

use Dentix\Core\Url;
use Dentix\Services\AuthService;

final class RedirectAttempt extends RuntimeException
{
    public function __construct(public readonly string $path)
    {
        parent::__construct('Redirect: ' . $path);
    }
}

test('AuthService reuses one CSRF token per role and validates with hash_equals', function (): void {
    $_SESSION = [];
    $auth = new AuthService();

    $first = $auth->token('paciente');
    assert_same(64, strlen($first));
    assert_same($first, $auth->token('paciente'));
    assert_true($first !== $auth->token('odontologo'), 'Roles must not share a CSRF token');

    $_POST['csrf_token'] = $first;
    assert_true($auth->validateCsrf('paciente'));
    $_POST['csrf_token'] = 'not-the-token';
    assert_true(!$auth->validateCsrf('paciente'));
    unset($_POST['csrf_token']);
    assert_true(!$auth->validateCsrf('paciente'));
});

test('AuthService keeps the legacy role session keys and digit checks', function (): void {
    $_SESSION = ['paciente_id' => '42', 'odontologo_id' => '7', 'recepcionista_id' => 9];
    $auth = new AuthService();
    assert_true($auth->authenticated('paciente'));
    assert_true($auth->authenticated('odontologo'));
    assert_true($auth->authenticated('recepcionista'));

    $_SESSION['paciente_id'] = 'abc';
    $_SESSION['odontologo_id'] = null;
    unset($_SESSION['recepcionista_id']);
    assert_true(!$auth->authenticated('paciente'));
    assert_true(!$auth->authenticated('odontologo'));
    assert_true(!$auth->authenticated('recepcionista'));
});

test('requireRole redirects when the session is missing and primes the CSRF token otherwise', function (): void {
    $auth = new class extends AuthService {
        public function abort(string $path): never
        {
            throw new RedirectAttempt($path);
        }
    };

    $_SESSION = [];
    try {
        $auth->requireRole('odontologo', 'view/odontologo/login_odontologo.php');
        throw new RuntimeException('Expected a redirect');
    } catch (RedirectAttempt $e) {
        assert_same('view/odontologo/login_odontologo.php', $e->path);
    }

    $_SESSION['odontologo_id'] = '3';
    $auth->requireRole('odontologo', 'view/odontologo/login_odontologo.php');
    assert_true(isset($_SESSION['csrf_odontologo']));
});

test('legacy auth wrappers delegate to AuthService with identical keys', function (): void {
    require_once __DIR__ . '/../app/paciente_auth.php';
    require_once __DIR__ . '/../app/odontologo_auth.php';
    require_once __DIR__ . '/../app/recepcionista_auth.php';

    $_SESSION = [];
    $legacy = token_csrf_paciente();
    assert_same($legacy, (new AuthService())->token('paciente'));
    $_POST['csrf_token'] = $legacy;
    assert_true(validar_csrf_paciente());

    $_SESSION['paciente_id'] = '9';
    assert_true(paciente_autenticado());

    $recepcionistaToken = token_csrf_recepcionista();
    $_POST['csrf_token'] = $recepcionistaToken;
    assert_true(validar_csrf_recepcionista());

    $odontologoToken = token_csrf_odontologo();
    $_POST['csrf_token'] = $odontologoToken;
    assert_true(validar_csrf_odontologo());
});

test('legacy requireRole aborts via exit without priming the token', function (): void {
    $code = 'require ' . var_export(dirname(__DIR__) . '/app/recepcionista_auth.php', true) . ';'
        . '$_SESSION = []; requerir_recepcionista("/login.php"); echo "REACHED";';
    $out = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1') ?? '';
    assert_true(!str_contains($out, 'REACHED'), 'abort must exit the request');
    assert_same('', trim($out), 'abort must not print warnings');
});

test('legacy session starters preserve role cookie flags', function (): void {
    $flags = [];
    foreach (['paciente', 'odontologo'] as $role) {
        $code = '$_SERVER["HTTPS"]="on"; require '
            . var_export(dirname(__DIR__) . '/app/' . $role . '_auth.php', true) . ';'
            . '$fn = "iniciar_sesion_' . $role . '"; $fn(); $c = session_get_cookie_params();'
            . 'echo json_encode([$c["httponly"], $c["secure"], $c["samesite"]]);';
        $flags[$role] = trim((string) (shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1') ?? ''));
    }
    assert_same('[true,true,"Lax"]', $flags['paciente']);
    assert_same('[true,true,"Lax"]', $flags['odontologo']);
});

test('Url::to produces the same clean URL for direct posts and included views', function (): void {
    $projectRoot = dirname(__DIR__);

    $_SERVER['SCRIPT_FILENAME'] = $projectRoot . '/app/logica_cita.php';
    $_SERVER['SCRIPT_NAME'] = '/DENTIX/app/logica_cita.php';
    $direct = Url::to('view/cita/lista_citas.php');

    $_SERVER['SCRIPT_FILENAME'] = $projectRoot . '/view/cita/lista_citas.php';
    $_SERVER['SCRIPT_NAME'] = '/DENTIX/view/cita/lista_citas.php';
    $included = Url::to('view/cita/lista_citas.php');

    assert_same('/DENTIX/view/cita/lista_citas.php', $direct);
    assert_same($direct, $included, 'Included controllers must not produce /view/view/... URLs');
});
