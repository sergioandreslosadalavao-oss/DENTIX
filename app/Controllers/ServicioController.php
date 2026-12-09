<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\ServicioModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use PDOException;

final class ServicioController extends Controller
{
    private ServicioModel $servicios;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->servicios = new ServicioModel($db);
        $this->auth = new AuthService();
        $this->flash = new FlashService();
    }

    public function index(): void
    {
        $this->requireReceptionist();
        $flash = $this->flash->take();
        $this->renderTemplate('lista_servicios.php', [
            'servicios' => $this->servicios->allForAdmin(),
            'mensaje' => $flash['message'] !== '' ? $flash['message'] : null,
            'tipo_mensaje' => $flash['type'],
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function form(): void
    {
        $this->requireReceptionist();
        $values = [
            'nombre' => trim((string) $this->input('nombre', '')),
            'descripcion' => trim((string) $this->input('descripcion', '')),
            'duracion_min' => (string) $this->input('duracion_min', '30'),
            'precio' => (string) $this->input('precio', '0'),
        ];
        $error = '';

        if ($this->isPost()) {
            if (!$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
                $error = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
            } else {
                [$data, $error] = $this->validateService($_POST);
                if ($error === null && $this->servicios->nameExists($data['nombre'])) {
                    $error = 'Ya existe un servicio registrado con ese nombre.';
                }
                if ($error === null) {
                    try {
                        $this->servicios->create($data);
                        $this->flash->set('Servicio registrado correctamente.', 'exito');
                        $this->redirect(Url::to('view/servicio/lista_servicios.php'));
                    } catch (PDOException $exception) {
                        error_log('Error al registrar servicio: ' . $exception->getMessage());
                        $error = 'No se pudo registrar el servicio. Verifica los datos e inténtalo nuevamente.';
                    }
                }
            }
        }

        $this->renderTemplate('form_servicio.php', [
            'error' => $error ?? '',
            'values' => $values,
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function edit(): void
    {
        $this->requireReceptionist();
        $id = filter_var($this->queryParam('id'), FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            $this->flash->set('Error: el ID del servicio no es válido.', 'error');
            $this->redirect(Url::to('view/servicio/lista_servicios.php'));
        }

        try {
            $service = $this->servicios->findById($id);
        } catch (PDOException $exception) {
            error_log('Error al consultar servicio: ' . $exception->getMessage());
            $service = false;
        }
        if (!$service) {
            $this->flash->set('No se encontró el servicio solicitado.', 'error');
            $this->redirect(Url::to('view/servicio/lista_servicios.php'));
        }

        $flash = $this->flash->take();
        $this->renderTemplate('editar_servicio.php', [
            'servicio' => $service,
            'mensaje' => $flash['message'] !== '' ? $flash['message'] : null,
            'tipo_mensaje' => $flash['type'],
            'csrfToken' => $this->auth->token(AuthService::RECEPCIONISTA),
        ]);
    }

    public function legacyAction(): void
    {
        $this->requireReceptionist();
        $listUrl = Url::to('view/servicio/lista_servicios.php');
        if (!$this->isPost()) {
            $this->redirect($listUrl);
        }
        if (!$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
            $this->flash->set('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.', 'error');
            $this->redirect($listUrl);
        }

        $action = (string) $this->input('accion', 'registrar');
        $destination = $listUrl;
        try {
            if ($action === 'registrar') {
                [$data, $error] = $this->validateService($_POST);
                if ($error !== null) {
                    $this->flash->set($error, 'error');
                    $destination = Url::to('view/servicio/form_servicio.php');
                } elseif ($this->servicios->nameExists($data['nombre'])) {
                    $this->flash->set('Error: ya existe un servicio con ese nombre.', 'error');
                    $destination = Url::to('view/servicio/form_servicio.php');
                } else {
                    $this->servicios->create($data);
                    $this->flash->set('Servicio registrado correctamente.', 'exito');
                }
            } elseif ($action === 'actualizar') {
                $id = $this->validId($this->input('id'));
                if ($id === null) {
                    $this->flash->set('Error: el ID del servicio no es válido.', 'error');
                } else {
                    [$data, $error] = $this->validateService($_POST);
                    if ($error !== null) {
                        $this->flash->set($error, 'error');
                        $destination = Url::to('view/servicio/editar_servicio.php') . '?id=' . $id;
                    } elseif ($this->servicios->nameExists($data['nombre'], $id)) {
                        $this->flash->set('Error: ya existe otro servicio con ese nombre.', 'error');
                        $destination = Url::to('view/servicio/editar_servicio.php') . '?id=' . $id;
                    } elseif ($this->servicios->update($id, $data)) {
                        $this->flash->set('Servicio actualizado correctamente.', 'exito');
                    } else {
                        $this->flash->set('No se encontró el servicio que intentas actualizar.', 'error');
                    }
                }
            } elseif ($action === 'eliminar') {
                $id = $this->validId($this->input('id'));
                if ($id === null) {
                    $this->flash->set('Error: el ID del servicio no es válido.', 'error');
                } elseif ($this->servicios->delete($id)) {
                    $this->flash->set('Servicio eliminado correctamente.', 'exito');
                } else {
                    $this->flash->set('No se encontró el servicio que intentas eliminar.', 'error');
                }
            } else {
                $this->flash->set('Error: la acción solicitada no es válida.', 'error');
            }
        } catch (PDOException $exception) {
            error_log('Error en logica_servicio.php: ' . $exception->getMessage());
            $this->flash->set($this->databaseErrorMessage($exception), 'error');
        }

        $this->redirect($destination);
    }

    public function publicCatalog(): void
    {
        try {
            $services = $this->servicios->allForPublicCatalog();
        } catch (PDOException $exception) {
            error_log('Error al cargar el catálogo público de tratamientos: ' . $exception->getMessage());
            http_response_code(500);
            exit('No se pudo cargar el catálogo de tratamientos. Inténtalo nuevamente más tarde.');
        }
        $this->renderTemplate('catalogo_publico.php', ['servicios' => $services]);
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
        $this->render(dirname(__DIR__, 2) . '/view/templates/servicio/' . $name, $data);
    }

    /** @return array{0:array{nombre:string,descripcion:string,duracion_min:int,precio:string}|null,1:string|null} */
    private function validateService(array $post): array
    {
        $name = trim((string) ($post['nombre'] ?? ''));
        $description = trim((string) ($post['descripcion'] ?? ''));
        $duration = filter_var(trim((string) ($post['duracion_min'] ?? '')), FILTER_VALIDATE_INT);
        $priceText = str_replace(',', '.', trim((string) ($post['precio'] ?? '')));

        if ($name === '') {
            return [null, 'Error: el nombre es obligatorio.'];
        }
        if (preg_match_all('/./su', $name) > 80) {
            return [null, 'Error: el nombre no puede superar los 80 caracteres.'];
        }
        if ($duration === false || $duration === null) {
            return [null, 'Error: la duración debe ser un número entero de minutos.'];
        }
        if ($duration < 15) {
            return [null, 'Error: la duración mínima es de 15 minutos.'];
        }
        if ($duration > 1440) {
            return [null, 'Error: la duración no es válida.'];
        }
        if ($priceText === '') {
            $priceText = '0';
        }
        if (!is_numeric($priceText)) {
            return [null, 'Error: el precio debe ser un número.'];
        }
        $price = round((float) $priceText, 2);
        if ($price < 0) {
            return [null, 'Error: el precio no puede ser negativo.'];
        }
        if ($price > 99999999.99) {
            return [null, 'Error: el precio es demasiado alto.'];
        }

        return [[
            'nombre' => $name,
            'descripcion' => $description,
            'duracion_min' => $duration,
            'precio' => number_format($price, 2, '.', ''),
        ], null];
    }

    private function validId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id !== false && $id !== null && $id > 0 ? $id : null;
    }

    private function databaseErrorMessage(PDOException $exception): string
    {
        return match ((string) $exception->getCode()) {
            '23503' => 'No se puede eliminar el servicio porque está asociado a citas registradas.',
            '23505' => 'Error: ya existe un servicio con ese nombre.',
            default => 'No se pudo completar la operación. Verifica los datos y las restricciones de la base de datos.',
        };
    }
}
