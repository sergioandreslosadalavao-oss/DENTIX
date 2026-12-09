<?php

declare(strict_types=1);

use Dentix\Models\CitaModel;

test('CitaModel loads pending appointments from the optimized agenda view', function (): void {
    $db = new FakeDatabase([['id' => 12, 'servicio_nombre' => 'Limpieza dental']]);
    $appointments = (new CitaModel($db))->pendingAppointments();

    assert_same([['id' => 12, 'servicio_nombre' => 'Limpieza dental']], $appointments);
    assert_true(str_contains($db->queries[0], 'FROM v_agenda_dia'));
    assert_true(str_contains($db->queries[0], "WHERE estado = 'pendiente'"));
});

test('CitaModel restricts cancellation to eligible states and records the receptionist', function (): void {
    $db = new FakeDatabase([['id' => 5]]);
    $cancelled = (new CitaModel($db))->cancel(5, 'Paciente reprograma', 8);

    assert_true($cancelled);
    assert_true(str_contains($db->queries[0], "estado IN ('pendiente', 'confirmada')"));
    assert_true(str_contains($db->queries[0], 'RETURNING id'));
    assert_same([
        ':motivo_cancelacion' => 'Paciente reprograma',
        ':recepcionista_id' => 8,
        ':id' => 5,
    ], $db->statements[0]->executions[0]);
});

test('CitaModel marks no-show only for confirmed appointments', function (): void {
    $db = new FakeDatabase([['id' => 3]]);
    assert_true((new CitaModel($db))->markNoShow(3, 9));

    assert_true(str_contains($db->queries[0], "estado = 'confirmada'"));
    assert_same([':recepcionista_id' => 9, ':id' => 3], $db->statements[0]->executions[0]);
});
