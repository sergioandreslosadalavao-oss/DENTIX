<?php

declare(strict_types=1);

use Dentix\Models\ServicioModel;

test('ServicioModel lists catalog entries with stable ordering', function (): void {
    $db = new FakeDatabase([['id' => 3, 'nombre' => 'Limpieza']]);
    $services = (new ServicioModel($db))->allForAdmin();

    assert_same([['id' => 3, 'nombre' => 'Limpieza']], $services);
    assert_same('SELECT * FROM servicio ORDER BY id DESC', $db->queries[0]);
});

test('ServicioModel centralizes case-insensitive duplicate checks', function (): void {
    $db = new FakeDatabase([['id' => 4]]);
    $model = new ServicioModel($db);

    assert_true($model->nameExists('limpieza'));
    assert_true($model->nameExists('limpieza', 4));
    assert_same([
        'SELECT id FROM servicio WHERE lower(nombre) = lower(:nombre)',
        'SELECT id FROM servicio WHERE lower(nombre) = lower(:nombre) AND id <> :id',
    ], $db->queries);
    assert_same([':nombre' => 'limpieza', ':id' => 4], $db->statements[1]->executions[0]);
});

test('ServicioModel updates the service and synchronizes its odontologist specialty', function (): void {
    $db = new FakeDatabase([['nombre' => 'Limpieza']]);
    $data = [
        'nombre' => 'Profilaxis',
        'descripcion' => '',
        'duracion_min' => 30,
        'precio' => '120000.00',
    ];

    assert_true((new ServicioModel($db))->update(7, $data));
    assert_same([
        'SELECT nombre FROM servicio WHERE id = :id',
        'UPDATE servicio
             SET nombre = :nombre,
                 descripcion = :descripcion,
                 duracion_min = :duracion,
                 precio = :precio
             WHERE id = :id',
        'UPDATE odontologo
                 SET especialidad = :nuevo
                 WHERE lower(trim(especialidad)) = lower(trim(:anterior))',
        'SELECT id, nombre, descripcion, duracion_min, precio FROM servicio WHERE id = :id',
    ], $db->queries);
    assert_same([
        ':nombre' => 'Profilaxis',
        ':descripcion' => '',
        ':duracion' => 30,
        ':precio' => '120000.00',
        ':id' => 7,
    ], $db->statements[1]->executions[0]);
});
