<?php

declare(strict_types=1);

/**
 * Segunda tanda de la migración: mensajes, validaciones y objetos de presentación
 * que antes vivían en controladores o se leían directamente de la sesión.
 */

require_once __DIR__ . '/support/assert_lanza.php';

test('Cita centraliza los mensajes de errores de la base de datos', function (): void {
    assert_same(
        'El horario debe estar entre 08:00 y 19:30 en intervalos de 30 minutos.',
        Cita::mensajeErrorBaseDatos(new PDOException('violates check constraint ck_cita_horario'), 'fallback')
    );
    assert_same(
        'Solo puedes asignar un odontólogo cuya especialidad coincida con el servicio solicitado por el paciente (RN-21).',
        Cita::mensajeErrorBaseDatos(new PDOException('RN-21'), 'fallback')
    );
    assert_same(
        'El odontólogo ya tiene una cita en esa misma fecha y hora.',
        Cita::mensajeErrorBaseDatos(new PDOException('duplicado', 23505), 'fallback')
    );
    assert_same('fallback', Cita::mensajeErrorBaseDatos(new PDOException('otro error'), 'fallback'));
});

test('Cita valida identificadores antes de cualquier operación', function (): void {
    Cita::validarIdentificadores(1, 8);
    assert_lanza(InvalidArgumentException::class, static function (): void {
        Cita::validarIdentificadores(0, 8);
    });
    assert_lanza(InvalidArgumentException::class, static function (): void {
        Cita::validarIdentificadores(1, -2);
    });
});

test('OdontologoFormulario conserva los mensajes y el orden de validación', function (): void {
    $base = [
        'accion' => 'registrar',
        'id' => null,
        'nombre' => 'Dra. Ana Pérez',
        'especialidad' => 'Ortodoncia',
        'email' => 'ana@example.com',
        'consultorio' => 'Consultorio 1',
        'password' => 'secreto123',
        'activo' => true,
    ];

    assert_same([null, 'Error: el ID del odontólogo no es válido.'], OdontologoFormulario::validar(array_merge($base, [
        'accion' => 'actualizar', 'id' => 0,
    ])));
    assert_same([null, 'Error: el nombre es obligatorio.'], OdontologoFormulario::validar(array_merge($base, ['nombre' => ''])));
    assert_same([null, 'Error: selecciona una especialidad válida correspondiente a uno de los servicios activos de la clínica (RN-21).'], OdontologoFormulario::validar(array_merge($base, ['especialidad' => ''])));
    assert_same([null, 'Error: el correo electrónico es obligatorio y debe ser válido.'], OdontologoFormulario::validar(array_merge($base, ['email' => 'no-email'])));
    assert_same([null, 'Error: la contraseña debe tener entre 6 y 72 caracteres.'], OdontologoFormulario::validar(array_merge($base, ['password' => '12345'])));
    assert_same([null, 'Error: la acción solicitada no es válida.'], OdontologoFormulario::validar(array_merge($base, ['accion' => 'borrar'])));

    [$data, $error] = OdontologoFormulario::validar($base);
    assert_same(null, $error);
    assert_same('Dra. Ana Pérez', $data['nombre']);
    assert_same('Ortodoncia', $data['especialidad']);
    assert_same('Consultorio 1', $data['consultorio']);
});

test('Recepcionista puede construirse desde la sesión solo para presentación', function (): void {
    $usuario = new Recepcionista(7, '  Ana Recepción  ');
    assert_same('Ana Recepción', $usuario->obtenerNombreMostrado());
    assert_same('Recepcionista', $usuario->obtenerRol());
    assert_same(7, $usuario->getId());
});

test('La vista de reportes consume ExportableInterface sin exportar dos veces', function (): void {
    $viewData = [
        'fechaDesde' => '', 'fechaHasta' => '', 'resumen' => [], 'totalPacientes' => 0,
        'totalOdontologosActivos' => 0, 'topPacientes' => [], 'topServicios' => [],
        'topOdontologos' => [], 'horariosPico' => [], 'error' => '', 'liderPaciente' => null,
        'liderServicio' => null, 'liderOdontologo' => null, 'maxCitasPaciente' => 1,
        'totalCitasServicios' => 0, 'maxCitasOdontologo' => 1, 'maxHorario' => 1,
        'formatoExport' => '', 'seccionExport' => 'todos',
        'exportador' => ExportadorReportes::desdeFormato('xlsx'),
        'recepcionista' => new Recepcionista(0, 'Recepción'),
        'recepcionistaNombre' => 'Recepción DENTIX', 'csrfToken' => 'token',
        'queryExportBase' => 'export=xlsx',
    ];
    extract($viewData);
    ob_start();
    require __DIR__ . '/../view/templates/recepcionista/reportes.php';
    $html = (string) ob_get_clean();

    assert_true(str_contains($html, 'data-usuario-rol="Recepcionista"'));
    assert_true(str_contains($html, 'data-export-tipo="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"'));
    assert_true(str_contains($html, '.xlsx'));
});

test('El writer genera un xlsx real sin terminar el proceso', function (): void {
    require_once __DIR__ . '/../app/xlsx_writer.php';
    $writer = new DentixXlsxWriter();
    $sheet = $writer->addSheet('Prueba');
    $writer->addRow($sheet, ['Servicio', 'Solicitudes']);
    $binario = $writer->build();

    assert_true(str_starts_with($binario, 'PK'), 'El xlsx debe ser un ZIP válido');
    assert_true(strlen($binario) > 100);
});
