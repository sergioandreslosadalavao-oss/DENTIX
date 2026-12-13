<?php

declare(strict_types=1);

use Dentix\Models\ReporteModel;

test('ReporteModel applies the selected date range to each report query', function (): void {
    $db = new FakeDatabase([['value' => 3]]);
    $model = new ReporteModel($db);

    $report = $model->dashboard('2026-03-01', '2026-03-31');

    assert_same(7, count($db->queries));
    foreach (array_slice($db->queries, 0, 5) as $query) {
        assert_true(str_contains($query, ':desde'));
        assert_true(str_contains($query, ':hasta'));
    }
    foreach (array_slice($db->statements, 0, 5) as $statement) {
        assert_same(
            [':desde' => '2026-03-01', ':hasta' => '2026-03-31'],
            $statement->executions[0]
        );
    }
    assert_same(['summary', 'patient_count', 'active_odontologist_count', 'patients', 'services', 'odontologists', 'hours'], array_keys($report));
});
