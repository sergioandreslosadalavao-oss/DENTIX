<?php

declare(strict_types=1);

test('OOP UsuarioBase hierarchy enforces abstraction, inheritance, encapsulation and polymorphism', function (): void {
    $ref = new ReflectionClass(UsuarioBase::class);
    assert_true($ref->isAbstract(), 'UsuarioBase must be abstract');

    $paciente = new Paciente(
        10,
        'maría de los ángeles',
        'maria@test.com',
        '3100000000',
        '1001112233',
        '2000-05-10',
        'Penicilina',
        true
    );
    assert_same('Paciente', $paciente->obtenerRol());
    assert_same('María de los Ángeles', $paciente->obtenerNombreMostrado());
    assert_same('view/paciente/portal_paciente.php', $paciente->obtenerRutaDashboard());
    assert_true($paciente->tieneAlergias());
    assert_true($paciente->calcularEdad() !== null && $paciente->calcularEdad() >= 20);

    $sofia = new Odontologo(1, 'sofía ríos', 'sofia@clinica.com', '3001112233', 'Ortodoncia');
    assert_same('Odontólogo', $sofia->obtenerRol());
    assert_same('Dra. Sofía Ríos', $sofia->obtenerNombreMostrado());
    assert_same('view/odontologo/panel_odontologo.php', $sofia->obtenerRutaDashboard());

    $carlos = new Odontologo(2, 'carlos vega');
    assert_same('Dr. Carlos Vega', $carlos->obtenerNombreMostrado());

    $recep = new Recepcionista(5, 'jose recepcion');
    assert_same('Recepcionista', $recep->obtenerRol());
    assert_same('Jose Recepcion', $recep->obtenerNombreMostrado());
    assert_same('view/recepcionista/lista_recepcionista.php', $recep->obtenerRutaDashboard());
});

test('OOP AuthSessionBase subclasses authenticate and validate roles', function (): void {
    $ref = new ReflectionClass(AuthSessionBase::class);
    assert_true($ref->isAbstract(), 'AuthSessionBase must be abstract');

    $_SESSION = [
        'paciente_id' => '10',
        'odontologo_id' => '1',
        'recepcionista_id' => '5',
    ];

    $sPac = new PacienteAuthSession();
    $sOdo = new OdontologoAuthSession();
    $sRec = new RecepcionistaAuthSession();

    assert_true($sPac->verificarRol('Paciente'));
    assert_true($sOdo->verificarRol('Odontólogo'));
    assert_true($sRec->verificarRol('Recepcionista'));
    assert_true(!$sPac->verificarRol('Odontólogo'));
});
