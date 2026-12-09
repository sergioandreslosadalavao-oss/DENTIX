<?php

declare(strict_types=1);

use Dentix\Core\Controller;
use Dentix\Core\DatabaseInterface;
use Dentix\Core\StatementInterface;
use Dentix\Core\View;
use Dentix\Services\FlashService;

test('bootstrap autoloads core classes and stays connection-free without config/database.php', function (): void {
    global $db, $conexion;
    $state = ['db' => $db ?? null, 'conexion' => $conexion ?? null];
    assert_true(class_exists(View::class), 'View class was not autoloaded');
    assert_true(interface_exists(DatabaseInterface::class), 'DatabaseInterface was not autoloaded');
    assert_true($state['db'] === null, 'Bootstrap must not create a connection when config is absent');
    assert_true($state['conexion'] === null, 'Bootstrap must leave $conexion null when config is absent');
});

test('View::e escapes HTML and quotes', function (): void {
    assert_same('&lt;b&gt;&quot;x&quot;&lt;/b&gt;', View::e('<b>"x"</b>'));
});

test('View::render injects data into an isolated template scope', function (): void {
    $html = View::render(__DIR__ . '/fixtures/greeting.php', ['name' => '<Ana>']);
    assert_same('<span>&lt;Ana&gt;</span>' . "\n", $html);
});

test('database contracts are usable by a fake double', function (): void {
    $db = new FakeDatabase([['id' => 7, 'nombre' => 'Limpieza']]);
    $statement = $db->prepare('SELECT id, nombre FROM servicio WHERE id = ?');
    assert_true($statement instanceof StatementInterface, 'prepare() must return StatementInterface');
    assert_true($statement->execute([7]));
    assert_same(['id' => 7, 'nombre' => 'Limpieza'], $statement->fetch());
    assert_same(['SELECT id, nombre FROM servicio WHERE id = ?'], $db->queries);
});

test('Controller reads request data through a single interface', function (): void {
    $controller = new class(new FakeDatabase()) extends Controller {
        public function method(): string
        {
            return $this->requestMethod();
        }

        public function value(string $key): mixed
        {
            return $this->input($key);
        }
    };

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST['accion'] = 'confirmar';
    try {
        assert_same('POST', $controller->method());
        assert_same('confirmar', $controller->value('accion'));
        assert_same(null, $controller->value('missing'));
    } finally {
        unset($_POST['accion'], $_SERVER['REQUEST_METHOD']);
    }
});

test('FlashService preserves the two existing flash channels', function (): void {
    $_SESSION = [];
    $flash = new FlashService();
    $flash->set('Guardado', 'exito');
    assert_same(['message' => 'Guardado', 'type' => 'exito'], $flash->take());
    assert_same(['message' => '', 'type' => 'exito'], $flash->take());

    $flash->set('Error paciente', 'error', FlashService::PATIENT);
    assert_same(['message' => 'Error paciente', 'type' => 'error'], $flash->take(FlashService::PATIENT));
});
