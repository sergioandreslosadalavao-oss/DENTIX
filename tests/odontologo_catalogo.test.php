<?php

declare(strict_types=1);

use Dentix\Models\OdontologoCatalogoModel;

test('OdontologoCatalogoModel normalizes and compares specialties consistently', function (): void {
    assert_same('limpieza dental', OdontologoCatalogoModel::normalizarClaveCatalogo('  Limpieza   Dental  '));
    assert_true(OdontologoCatalogoModel::coincideEspecialidadConServicio('Limpieza dental', 'LIMPIEZA DENTAL'));
    assert_true(!OdontologoCatalogoModel::coincideEspecialidadConServicio('Ortodoncia', 'Limpieza dental'));
});

test('OdontologoCatalogoModel preserves automatic professional title behavior', function (): void {
    assert_same('Dra. Ana Torres', OdontologoCatalogoModel::formatearNombreOdontologoConTitulo('Ana Torres'));
    assert_same('Dr. Luis Pérez', OdontologoCatalogoModel::formatearNombreOdontologoConTitulo('Dr Luis Pérez'));
});
