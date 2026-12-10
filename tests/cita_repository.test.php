<?php

declare(strict_types=1);

/**
 * Pruebas de CitaRepository (Módulo 1 POO, issue #5) con el FakeDatabase del proyecto:
 * no necesitan PostgreSQL ni config/database.php.
 */

require_once __DIR__ . '/support/assert_lanza.php';

/** @return array<string,mixed> */
function fila_cita(int $id, string $estado = 'pendiente', ?int $odontologoId = null, int $pacienteId = 2): array
{
    return [
        'id' => $id,
        'paciente_id' => $pacienteId,
        'odontologo_id' => $odontologoId,
        'servicio_id' => 3,
        'fecha' => '2026-12-10',
        'hora' => '08:30:00',
        'estado' => $estado,
        'motivo_cancelacion' => null,
    ];
}

test('CitaRepository::buscarPorId devuelve una Cita hidratada con consulta preparada', function (): void {
    $db = new FakeDatabase([fila_cita(7)]);
    $cita = (new CitaRepository($db))->buscarPorId(7);

    assert_true($cita instanceof Cita, 'Se esperaba una instancia de Cita');
    assert_same(7, $cita->getId());
    assert_same('08:30', $cita->getHora());
    assert_same(Cita::ESTADO_PENDIENTE, $cita->getEstado());
    assert_true(str_contains($db->queries[0], 'FROM cita WHERE id = :id'));
    assert_same([':id' => 7], $db->statements[0]->executions[0]);
});

test('CitaRepository::buscarPorId devuelve null cuando la cita no existe', function (): void {
    $db = new FakeDatabase([]);

    assert_same(null, (new CitaRepository($db))->buscarPorId(99));
});

test('CitaRepository::guardarCambioEstado persiste el cambio y protege contra estados desactualizados', function (): void {
    $cita = Cita::desdeFila(fila_cita(7));
    $cita->asignarOdontologo(5, 'Endodoncia', 'Endodoncia');
    $cita->confirmar();

    $db = new FakeDatabase([['id' => 7]]);
    $guardada = (new CitaRepository($db))->guardarCambioEstado($cita, 8);

    assert_true($guardada);
    assert_true(str_contains($db->queries[0], 'RETURNING id'));
    assert_true(str_contains($db->queries[0], 'estado = CAST(:estado_original AS estado_cita)'));
    assert_same([
        ':estado' => 'confirmada',
        ':odontologo_id' => 5,
        ':motivo_cancelacion' => null,
        ':recepcionista_id' => 8,
        ':id' => 7,
        ':estado_original' => 'pendiente',
    ], $db->statements[0]->executions[0]);
});

test('CitaRepository::guardarCambioEstado guarda el motivo al cancelar', function (): void {
    $cita = Cita::desdeFila(fila_cita(7, 'confirmada', 5));
    $cita->cancelar('Paciente reprograma');

    $db = new FakeDatabase([['id' => 7]]);
    (new CitaRepository($db))->guardarCambioEstado($cita, 8);

    $parametros = $db->statements[0]->executions[0];
    assert_same('cancelada', $parametros[':estado']);
    assert_same('Paciente reprograma', $parametros[':motivo_cancelacion']);
    assert_same('confirmada', $parametros[':estado_original']);
});

test('CitaRepository::guardarCambioEstado devuelve false si la cita ya cambió de estado', function (): void {
    $cita = Cita::desdeFila(fila_cita(7));
    $cita->asignarOdontologo(5, 'Endodoncia', 'Endodoncia');
    $cita->confirmar();

    $db = new FakeDatabase([]); // el UPDATE no afectó ninguna fila
    assert_same(false, (new CitaRepository($db))->guardarCambioEstado($cita, 8));
});

test('CitaRepository::guardarCambioEstado rechaza una Cita sin id', function (): void {
    $citaNueva = new Cita(1, 2, '2026-12-10', '08:30');

    assert_lanza(InvalidArgumentException::class, static function () use ($citaNueva): void {
        (new CitaRepository(new FakeDatabase([])))->guardarCambioEstado($citaNueva, 8);
    });
});

test('CitaRepository::listarPorPaciente devuelve las citas del paciente como objetos Cita', function (): void {
    $db = new FakeDatabase([fila_cita(9, 'confirmada', 5), fila_cita(7)]);
    $citas = (new CitaRepository($db))->listarPorPaciente(2);

    assert_same(2, count($citas));
    assert_true($citas[0] instanceof Cita);
    assert_same(9, $citas[0]->getId());
    assert_same(7, $citas[1]->getId());
    assert_true(str_contains($db->queries[0], 'WHERE paciente_id = :paciente_id'));
    assert_same([':paciente_id' => 2], $db->statements[0]->executions[0]);
});

test('CitaRepository::listarPorEstados indexa por id y arma los marcadores del IN', function (): void {
    $db = new FakeDatabase([fila_cita(7), fila_cita(9, 'confirmada', 5)]);
    $citas = (new CitaRepository($db))->listarPorEstados([Cita::ESTADO_PENDIENTE, Cita::ESTADO_CONFIRMADA]);

    assert_same([7, 9], array_keys($citas));
    assert_true(str_contains($db->queries[0], 'CAST(:estado0 AS estado_cita), CAST(:estado1 AS estado_cita)'));
    assert_same([':estado0' => 'pendiente', ':estado1' => 'confirmada'], $db->statements[0]->executions[0]);
});

test('CitaRepository::listarPorEstados con lista vacía no consulta la base de datos', function (): void {
    $db = new FakeDatabase([]);

    assert_same([], (new CitaRepository($db))->listarPorEstados([]));
    assert_same([], $db->queries);
});
