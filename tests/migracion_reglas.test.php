<?php

declare(strict_types=1);

/**
 * Pruebas de la migración pragmática: las reglas viven en la capa POO
 * y los controladores/modelos delegan en ella sin cambiar mensajes ni firmas.
 */

require_once __DIR__ . '/support/assert_lanza.php';

test('Cita normaliza y valida el horario desde un único lugar', function (): void {
    assert_same('08:00', Cita::normalizarHorario('08:00:00'));
    assert_same('19:30', Cita::normalizarHorario('19:30'));
    assert_true(Cita::esHorarioValido('08:30'));
    assert_true(!Cita::esHorarioValido('07:30'));
    assert_true(!Cita::esHorarioValido('19:45'));
    assert_true(!Cita::esHorarioValido('08:15'));

    foreach (['07:30', '19:45', '08:15', '20:00'] as $hora) {
        assert_lanza(InvalidArgumentException::class, static function () use ($hora): void {
            Cita::normalizarHorario($hora);
        });
    }
});

test('Cita valida el motivo de cancelación con el mismo mensaje de siempre', function (): void {
    assert_same('Paciente reprograma', Cita::validarMotivoCancelacion('  Paciente reprograma  '));
    assert_lanza(InvalidArgumentException::class, static function (): void {
        Cita::validarMotivoCancelacion('   ');
    }, 'Debes indicar el motivo de cancelación.');
});

test('ServicioFormulario conserva mensajes, límites y normalización del controlador', function (): void {
    assert_same([null, 'Error: el nombre es obligatorio.'], ServicioFormulario::validar(['nombre' => '   ']));
    assert_same([null, 'Error: la duración mínima es de 15 minutos.'], ServicioFormulario::validar([
        'nombre' => 'Limpieza', 'duracion_min' => '10', 'precio' => '100',
    ]));
    assert_same([null, 'Error: la duración no es válida.'], ServicioFormulario::validar([
        'nombre' => 'Limpieza', 'duracion_min' => '1441', 'precio' => '100',
    ]));
    assert_same([null, 'Error: el precio no puede ser negativo.'], ServicioFormulario::validar([
        'nombre' => 'Limpieza', 'duracion_min' => '30', 'precio' => '-1',
    ]));

    [$data, $error] = ServicioFormulario::validar([
        'nombre' => '  Limpieza  ',
        'descripcion' => '  Dental  ',
        'duracion_min' => '30',
        'precio' => '150000,50',
    ]);
    assert_same(null, $error);
    assert_same([
        'nombre' => 'Limpieza',
        'descripcion' => 'Dental',
        'duracion_min' => 30,
        'precio' => '150000.50',
    ], $data);

    [, $errorCero] = ServicioFormulario::validar([
        'nombre' => 'Limpieza', 'duracion_min' => '30', 'precio' => '0',
    ]);
    assert_same(null, $errorCero, 'El formulario histórico acepta precio 0');
});

test('Consultorio valida y normaliza el nombre con los mensajes del controlador', function (): void {
    assert_same(['Consultorio Norte', null], Consultorio::validarNombre('  Consultorio   Norte  '));
    assert_same([null, 'El nombre del consultorio debe tener entre 2 y 30 caracteres.'], Consultorio::validarNombre('a'));
    assert_same([null, 'El nombre del consultorio contiene caracteres no permitidos.'], Consultorio::validarNombre('Consultorio_1'));
});
