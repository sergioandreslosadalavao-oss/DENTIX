<?php

require_once __DIR__ . '/recepcionista_auth.php';
requerir_recepcionista('../view/recepcionista/lista_recepcionista.php');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/odontologo_catalogos.php';
require_once __DIR__ . '/oop/repositories/CitaRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../view/cita/lista_citas.php');
    exit();
}

if (!validar_csrf_recepcionista()) {
    $_SESSION['mensaje'] = 'La sesión del formulario venció. Recarga la página e inténtalo de nuevo.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: ../view/cita/lista_citas.php');
    exit();
}

function traducirErrorCita(PDOException $e, string $fallback): string
{
    $raw = $e->getMessage();
    $code = $e->getCode();

    if ($code === '23505') {
        return 'El odontólogo ya tiene una cita en esa misma fecha y hora.';
    }
    if (str_contains($raw, 'El paciente ya cuenta con una cita')) {
        return 'El paciente ya tiene una cita registrada para ese mismo día (máximo 1 cita por día).';
    }
    if (str_contains($raw, 'Deben pasar al menos 4 días')) {
        return 'Deben pasar al menos 4 días completos entre citas para el mismo paciente.';
    }
    if (str_contains($raw, 'El odontólogo ya tiene una cita asignada')) {
        return 'El odontólogo seleccionado ya tiene una cita asignada ese día (máximo 1 cita por odontólogo al día).';
    }
    if (str_contains($raw, 'no coincide con el servicio solicitado') || str_contains($raw, 'RN-21')) {
        return 'Solo puedes asignar un odontólogo cuya especialidad coincida con el servicio solicitado por el paciente (RN-21).';
    }
    if (str_contains($raw, 'ck_cita_horario')) {
        return 'El horario debe estar entre 08:00 y 19:30 en intervalos de 30 minutos.';
    }
    if (str_contains($raw, 'ck_cita_cancelacion')) {
        return 'Debes ingresar un motivo de cancelación para cancelar la cita.';
    }

    return $fallback;
}

$accion = $_POST['accion'] ?? (isset($_POST['actualizar_cita']) ? 'confirmar' : 'registrar');
$recepcionistaId = (int) $_SESSION['recepcionista_id'];
$citaRepository = new CitaRepository($conexion);

if ($accion === 'confirmar') {
    $citaId = filter_var($_POST['cita_id'] ?? null, FILTER_VALIDATE_INT);
    $odontologoId = filter_var($_POST['odontologo_id'] ?? null, FILTER_VALIDATE_INT);

    if ($citaId === false || $citaId <= 0 || $odontologoId === false || $odontologoId <= 0) {
        $_SESSION['mensaje'] = 'Selecciona un odontólogo válido para confirmar la cita.';
        $_SESSION['tipo_mensaje'] = 'error';
    } else {
        try {
            $stmt = $conexion->prepare('SELECT id, nombre, especialidad FROM odontologo WHERE id = ? AND activo IS TRUE');
            $stmt->execute([$odontologoId]);
            $odontologoRow = $stmt->fetch(PDO::FETCH_ASSOC);
            $cita = $citaRepository->buscarPorId($citaId);

            if (!$odontologoRow) {
                $_SESSION['mensaje'] = 'El odontólogo seleccionado no está disponible.';
                $_SESSION['tipo_mensaje'] = 'error';
            } elseif ($cita === null) {
                $_SESSION['mensaje'] = 'No se encontró la cita solicitada.';
                $_SESSION['tipo_mensaje'] = 'error';
            } else {
                $stmtServicio = $conexion->prepare('SELECT nombre FROM servicio WHERE id = ? LIMIT 1');
                $stmtServicio->execute([$cita->getServicioId()]);
                $servicioCita = trim((string) $stmtServicio->fetchColumn());

                try {
                    // La clase Cita valida RN-21 (especialidad 1:1) y que la cita siga pendiente.
                    $cita->asignarOdontologo($odontologoId, (string) ($odontologoRow['especialidad'] ?? ''), $servicioCita);
                    $cita->confirmar();

                    if ($citaRepository->odontologoTieneCitaEnFecha($odontologoId, $cita->getFecha(), $citaId)) {
                        $_SESSION['mensaje'] = "El odontólogo seleccionado ya tiene una cita asignada para el día {$cita->getFecha()}. Cada odontólogo solo puede atender máximo 1 cita por día.";
                        $_SESSION['tipo_mensaje'] = 'error';
                    } elseif ($citaRepository->guardarCambioEstado($cita, $recepcionistaId)) {
                        $_SESSION['mensaje'] = 'La cita fue confirmada y el odontólogo especializado quedó asignado.';
                        $_SESSION['tipo_mensaje'] = 'exito';
                    } else {
                        $_SESSION['mensaje'] = 'La cita ya no está pendiente. Actualiza la página para ver su estado.';
                        $_SESSION['tipo_mensaje'] = 'error';
                    }
                } catch (InvalidArgumentException | DomainException $e) {
                    // Regla de negocio incumplida en la entidad Cita: se muestra el mensaje controlado.
                    $_SESSION['mensaje'] = $e->getMessage();
                    $_SESSION['tipo_mensaje'] = 'error';
                }
            }
        } catch (PDOException $e) {
            error_log('Error al confirmar y asignar una cita: ' . $e->getMessage());
            $_SESSION['mensaje'] = traducirErrorCita($e, 'No se pudo confirmar la cita. Verifica que el odontólogo no tenga otra cita en ese horario.');
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }

    header('Location: ../view/cita/lista_citas.php');
    exit();
}

if ($accion === 'cancelar') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $motivoCancelacion = trim($_POST['motivo_cancelacion'] ?? '');

    if ($id === false || $id === null || $id <= 0) {
        $_SESSION['mensaje'] = 'Error: el ID de la cita no es válido.';
        $_SESSION['tipo_mensaje'] = 'error';
    } else {
        try {
            $cita = $citaRepository->buscarPorId($id);

            if ($cita === null) {
                $_SESSION['mensaje'] = 'No se encontró la cita solicitada.';
                $_SESSION['tipo_mensaje'] = 'error';
            } else {
                try {
                    // La clase Cita exige motivo (RN-06) y solo permite cancelar pendientes o confirmadas.
                    $cita->cancelar($motivoCancelacion);

                    if ($citaRepository->guardarCambioEstado($cita, $recepcionistaId)) {
                        $_SESSION['mensaje'] = 'La cita fue cancelada correctamente.';
                        $_SESSION['tipo_mensaje'] = 'exito';
                    } else {
                        $_SESSION['mensaje'] = 'Solo se pueden cancelar citas en estado pendiente o confirmada.';
                        $_SESSION['tipo_mensaje'] = 'error';
                    }
                } catch (InvalidArgumentException | DomainException $e) {
                    $_SESSION['mensaje'] = $e->getMessage();
                    $_SESSION['tipo_mensaje'] = 'error';
                }
            }
        } catch (PDOException $e) {
            error_log('Error al cancelar cita: ' . $e->getMessage());
            $_SESSION['mensaje'] = traducirErrorCita($e, 'No se pudo cancelar la cita.');
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }

    header('Location: ../view/cita/lista_citas.php');
    exit();
}

if ($accion === 'marcar_no_show') {
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($id === false || $id === null || $id <= 0) {
        $_SESSION['mensaje'] = 'Error: el ID de la cita no es válido.';
        $_SESSION['tipo_mensaje'] = 'error';
    } else {
        try {
            $cita = $citaRepository->buscarPorId($id);

            if ($cita === null) {
                $_SESSION['mensaje'] = 'No se encontró la cita solicitada.';
                $_SESSION['tipo_mensaje'] = 'error';
            } else {
                try {
                    $cita->marcarNoAsistio();

                    if ($citaRepository->guardarCambioEstado($cita, $recepcionistaId)) {
                        $_SESSION['mensaje'] = 'La cita fue marcada como inasistencia (No asistió).';
                        $_SESSION['tipo_mensaje'] = 'exito';
                    } else {
                        $_SESSION['mensaje'] = 'Solo se puede registrar inasistencia sobre citas confirmadas.';
                        $_SESSION['tipo_mensaje'] = 'error';
                    }
                } catch (InvalidArgumentException | DomainException $e) {
                    $_SESSION['mensaje'] = $e->getMessage();
                    $_SESSION['tipo_mensaje'] = 'error';
                }
            }
        } catch (PDOException $e) {
            error_log('Error al marcar inasistencia (no_show): ' . $e->getMessage());
            $_SESSION['mensaje'] = traducirErrorCita($e, 'No se pudo marcar la cita como inasistencia.');
            $_SESSION['tipo_mensaje'] = 'error';
        }
    }

    header('Location: ../view/cita/lista_citas.php');
    exit();
}

// Política de control de agenda (RF-009 / RF-038): Recepción NO crea ni edita citas manualmente;
// el agendamiento es exclusivo del paciente titular y recepción solo direcciona/asigna odontólogo, confirma, marca no_show o cancela con motivo.
$_SESSION['mensaje'] = 'Por política de agendamiento, solo el paciente puede solicitar sus citas. Recepción gestiona exclusivamente el direccionamiento a odontólogos, confirmación, registro de inasistencia o cancelación con motivo.';
$_SESSION['tipo_mensaje'] = 'error';
header('Location: ../view/cita/lista_citas.php');
exit();
