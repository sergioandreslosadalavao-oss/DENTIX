<?php

declare(strict_types=1);

use Dentix\Models\PacienteModel;

test('PacienteModel preserves the appointment spacing rule in one query', function (): void {
    $db = new FakeDatabase([['fecha' => '2026-12-10']]);
    $appointment = (new PacienteModel($db))->nearestAppointment(7, '2026-12-11');

    assert_same(['fecha' => '2026-12-10'], $appointment);
    assert_true(str_contains($db->queries[0], 'ABS(fecha - ?::date) < 5'));
    assert_true(str_contains($db->queries[0], "estado IN ('pendiente', 'confirmada', 'completada')"));
    assert_same([7, '2026-12-11'], $db->statements[0]->executions[0]);
});

test('PacienteModel keeps the patient-name database constraint side effect', function (): void {
    $db = new FakeDatabase();
    (new PacienteModel($db))->ensureNameFormatConstraint('María de la Cruz');

    assert_same(1, count($db->queries));
    assert_true(str_contains($db->queries[0], 'ALTER TABLE paciente DROP CONSTRAINT'));
    assert_true(str_contains($db->queries[0], 'ADD CONSTRAINT ck_paciente_nombre_formato'));
});

test('PacienteModel stores appointment requests as pending without assigning an odontologist', function (): void {
    $db = new FakeDatabase();
    (new PacienteModel($db))->requestAppointment(4, 2, '2026-12-20', '09:30');

    assert_true(str_contains($db->queries[0], 'INSERT INTO cita'));
    assert_true(str_contains($db->queries[0], "VALUES (?, NULL, ?, ?, ?, 'pendiente')"));
    assert_same([4, 2, '2026-12-20', '09:30'], $db->statements[0]->executions[0]);
});
