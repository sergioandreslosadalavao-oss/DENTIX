<?php

declare(strict_types=1);

/**
 * Pruebas de la entidad Cita (Módulo 1 POO, issue #4).
 * Sin base de datos: la clase solo valida reglas de negocio en memoria.
 */

require_once __DIR__ . '/support/assert_lanza.php';

function nueva_cita_pendiente(): Cita
{
    return new Cita(1, 2, '2026-12-10', '08:30');
}

test('Cita nace pendiente, sin odontólogo y con la hora normalizada a HH:MM', function (): void {
    $cita = new Cita(1, 2, '2026-12-10', '08:30:00');

    assert_same(Cita::ESTADO_PENDIENTE, $cita->getEstado());
    assert_same(null, $cita->getOdontologoId());
    assert_same(null, $cita->getMotivoCancelacion());
    assert_same('08:30', $cita->getHora());
    assert_same('2026-12-10', $cita->getFecha());
});

test('Cita acepta los extremos del horario (08:00 y 19:30)', function (): void {
    $cita = nueva_cita_pendiente();
    $cita->setHora('08:00');
    assert_same('08:00', $cita->getHora());
    $cita->setHora('19:30');
    assert_same('19:30', $cita->getHora());
});

test('Cita rechaza horas fuera de 08:00-19:30 o que no sean bloques de 30 minutos', function (): void {
    foreach (['07:30', '07:59', '19:45', '20:00', '08:15', '10:10', '08:30:15', '8:30', 'abc', ''] as $hora) {
        assert_lanza(InvalidArgumentException::class, static function () use ($hora): void {
            nueva_cita_pendiente()->setHora($hora);
        });
    }
});

test('Cita rechaza fechas inexistentes', function (): void {
    assert_lanza(InvalidArgumentException::class, static function (): void {
        new Cita(1, 2, '2026-02-31', '08:30');
    });
    assert_lanza(InvalidArgumentException::class, static function (): void {
        new Cita(1, 2, '10/12/2026', '08:30');
    });
});

test('Cita no permite cancelar sin motivo (RN-06)', function (): void {
    $cita = nueva_cita_pendiente();

    assert_lanza(InvalidArgumentException::class, static function () use ($cita): void {
        $cita->cancelar('   ');
    }, 'motivo');
    assert_same(Cita::ESTADO_PENDIENTE, $cita->getEstado());
});

test('Cita cancelada guarda el motivo recortado a 200 caracteres', function (): void {
    $cita = nueva_cita_pendiente();
    $cita->cancelar('  ' . str_repeat('a', 250) . '  ');

    assert_same(Cita::ESTADO_CANCELADA, $cita->getEstado());
    assert_same(200, strlen((string) $cita->getMotivoCancelacion()));
});

test('Cita solo asigna odontólogo cuya especialidad coincide con el servicio (RN-21)', function (): void {
    $cita = nueva_cita_pendiente();

    assert_lanza(InvalidArgumentException::class, static function () use ($cita): void {
        $cita->asignarOdontologo(5, 'Ortodoncia', 'Endodoncia');
    }, 'RN-21');
    assert_same(null, $cita->getOdontologoId());

    $cita->asignarOdontologo(5, ' endodoncia ', 'Endodoncia');
    assert_same(5, $cita->getOdontologoId());
});

test('Cita no confirma sin odontólogo y sí confirma con uno asignado', function (): void {
    $cita = nueva_cita_pendiente();

    assert_lanza(DomainException::class, static function () use ($cita): void {
        $cita->confirmar();
    }, 'odontólogo');
    assert_same(Cita::ESTADO_PENDIENTE, $cita->getEstado());

    $cita->asignarOdontologo(5, 'Endodoncia', 'Endodoncia');
    $cita->confirmar();
    assert_same(Cita::ESTADO_CONFIRMADA, $cita->getEstado());
});

test('Cita respeta el ciclo de vida: no asistió y finalizar solo desde confirmada', function (): void {
    $pendiente = nueva_cita_pendiente();
    assert_lanza(DomainException::class, static function () use ($pendiente): void {
        $pendiente->marcarNoAsistio();
    });
    assert_lanza(DomainException::class, static function () use ($pendiente): void {
        $pendiente->finalizar();
    });

    $a = nueva_cita_pendiente();
    $a->asignarOdontologo(5, 'Endodoncia', 'Endodoncia');
    $a->confirmar();
    $a->marcarNoAsistio();
    assert_same(Cita::ESTADO_NO_ASISTIO, $a->getEstado());

    $b = nueva_cita_pendiente();
    $b->asignarOdontologo(5, 'Endodoncia', 'Endodoncia');
    $b->confirmar();
    $b->finalizar();
    assert_same(Cita::ESTADO_FINALIZADA, $b->getEstado());
});

test('Cita finalizada no se puede cancelar ni reasignar', function (): void {
    $cita = nueva_cita_pendiente();
    $cita->asignarOdontologo(5, 'Endodoncia', 'Endodoncia');
    $cita->confirmar();
    $cita->finalizar();

    assert_lanza(DomainException::class, static function () use ($cita): void {
        $cita->cancelar('Ya no aplica');
    });
    assert_lanza(DomainException::class, static function () use ($cita): void {
        $cita->asignarOdontologo(6, 'Endodoncia', 'Endodoncia');
    });
});

test('Cita::desdeFila hidrata una fila de la tabla cita y recuerda el estado original', function (): void {
    $cita = Cita::desdeFila([
        'id' => '7',
        'paciente_id' => '2',
        'odontologo_id' => '5',
        'servicio_id' => '3',
        'fecha' => '2026-12-10',
        'hora' => '08:30:00',
        'estado' => 'confirmada',
        'motivo_cancelacion' => null,
    ]);

    assert_same(7, $cita->getId());
    assert_same(2, $cita->getPacienteId());
    assert_same(5, $cita->getOdontologoId());
    assert_same(3, $cita->getServicioId());
    assert_same('08:30', $cita->getHora());
    assert_same(Cita::ESTADO_CONFIRMADA, $cita->getEstado());

    $cita->cancelar('Paciente reprograma');
    assert_same(Cita::ESTADO_CANCELADA, $cita->getEstado());
    assert_same(Cita::ESTADO_CONFIRMADA, $cita->getEstadoOriginal());
});

test('Cita rechaza estados que no existen en el ENUM estado_cita', function (): void {
    assert_lanza(InvalidArgumentException::class, static function (): void {
        new Cita(1, 2, '2026-12-10', '08:30', 'finalizada');
    });
});

test('Cita expone el badge, la etiqueta y la fecha formateada para las vistas', function (): void {
    $cita = new Cita(1, 2, '2026-12-10', '08:30', Cita::ESTADO_CONFIRMADA, 9, 5);

    assert_same('bg-success-subtle text-success', $cita->getBadgeEstadoCss());
    assert_same('Confirmada', $cita->getEtiquetaEstado());
    assert_same('10/12/2026 08:30', $cita->getFechaHoraFormateada());
    assert_same('bg-warning-subtle text-warning-emphasis', nueva_cita_pendiente()->getBadgeEstadoCss());

    assert_same('bg-danger-subtle text-danger', Cita::badgeCssDeEstado(Cita::ESTADO_CANCELADA));
    assert_same('No asistió', Cita::etiquetaDeEstado(Cita::ESTADO_NO_ASISTIO));
});
