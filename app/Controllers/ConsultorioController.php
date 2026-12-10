<?php

declare(strict_types=1);

namespace Dentix\Controllers;

use Dentix\Core\Controller;
use Dentix\Core\Url;
use Dentix\Models\OdontologoCatalogoModel;
use Dentix\Models\ConsultorioModel;
use Dentix\Services\AuthService;
use Dentix\Services\FlashService;
use PDOException;

final class ConsultorioController extends Controller
{
    private ConsultorioModel $consultorios;
    private AuthService $auth;
    private FlashService $flash;

    public function __construct(\Dentix\Core\DatabaseInterface $db)
    {
        parent::__construct($db);
        $this->consultorios = new ConsultorioModel($db);
        $this->auth = new AuthService();
        $this->flash = new FlashService();
    }

    public function handle(): void
    {
        $this->auth->requireRole(
            AuthService::RECEPCIONISTA,
            Url::to('view/recepcionista/lista_recepcionista.php')
        );
        $destination = Url::to('view/odontologo/lista_odontologos.php') . '#panel-consultorios';
        if (!$this->isPost()) {
            $this->redirect($destination);
        }
        if (!$this->auth->validateCsrf(AuthService::RECEPCIONISTA)) {
            $this->flash->set('La sesión del formulario venció. Recarga la página e inténtalo de nuevo.', 'error');
            $this->redirect($destination);
        }

        OdontologoCatalogoModel::asegurarTablaConsultorio($this->db);

        try {
            $action = (string) $this->input('accion', '');
            if ($action === 'crear') {
                $name = trim(preg_replace('/\s+/u', ' ', (string) $this->input('nombre', '')) ?? '');
                $length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
                if ($name === '' || $length < 2 || $length > 30) {
                    $this->flash->set('El nombre del consultorio debe tener entre 2 y 30 caracteres.', 'error');
                } elseif (!preg_match('/^[\p{L}\p{N}\s\-\.#°\/]+$/u', $name)) {
                    $this->flash->set('El nombre del consultorio contiene caracteres no permitidos.', 'error');
                } elseif ($this->consultorios->existsByName($name)) {
                    $this->flash->set("Ya existe un consultorio registrado con el nombre \"{$name}\".", 'error');
                } else {
                    $this->consultorios->create($name);
                    $this->flash->set("Consultorio \"{$name}\" creado correctamente y listo para asignar.", 'exito');
                }
            } elseif ($action === 'eliminar') {
                $id = filter_var($this->input('id'), FILTER_VALIDATE_INT);
                if ($id === false || $id === null || $id <= 0) {
                    $this->flash->set('Error: el ID del consultorio no es válido.', 'error');
                } else {
                    $room = $this->consultorios->findById($id);
                    if (!$room) {
                        $this->flash->set('No se encontró el consultorio solicitado.', 'error');
                    } else {
                        $occupant = $this->consultorios->activeOccupant((string) $room['nombre']);
                        $consultorio = new Consultorio(
                            $id,
                            (string) $room['nombre'],
                            '',
                            $occupant !== false,
                            $occupant !== false ? (string) $occupant : null
                        );
                        if (!$consultorio->puedeEliminarse()) {
                            $this->flash->set(
                                "No se puede eliminar \"{$room['nombre']}\" porque está ocupado actualmente por {$consultorio->obtenerOdontologoAsignado()} (RN-20). Reasigna o desactiva primero al odontólogo.",
                                'error'
                            );
                        } elseif ($this->consultorios->delete($id)) {
                            $this->flash->set("Consultorio \"{$room['nombre']}\" eliminado correctamente.", 'exito');
                        } else {
                            $this->flash->set('No se encontró el consultorio solicitado.', 'error');
                        }
                    }
                }
            } else {
                $this->flash->set('Acción no reconocida para la gestión de consultorios.', 'error');
            }
        } catch (PDOException $exception) {
            error_log('Error en gestión de consultorios: ' . $exception->getMessage());
            $this->flash->set(
                (string) $exception->getCode() === '23505'
                    ? 'Ya existe un consultorio con ese nombre en la sede.'
                    : 'Ocurrió un error al procesar el consultorio. Inténtalo de nuevo.',
                'error'
            );
        }
        $this->redirect($destination);
    }
}
