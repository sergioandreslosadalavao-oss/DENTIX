<?php

declare(strict_types=1);

/**
 * Pruebas de los contratos y la jerarquía polimórfica de servicios y consultorios (issue #5).
 * Sin base de datos: las entidades solo validan reglas de negocio en memoria.
 */

require_once __DIR__ . '/support/assert_lanza.php';

/**
 * La vista declara iconoTratamiento(), así que solo puede cargarse una vez por proceso.
 */
function html_catalogo_de_prueba(): string
{
    static $html = null;
    if ($html === null) {
        $servicios = [
            ['id' => 1, 'nombre' => 'Limpieza dental', 'descripcion' => 'Limpieza', 'duracion_min' => 30, 'precio' => 90000.0],
            ['id' => 2, 'nombre' => 'Ortodoncia', 'descripcion' => 'Ajuste', 'duracion_min' => 60, 'precio' => 300000.0],
        ];
        ob_start();
        require __DIR__ . '/../view/templates/servicio/catalogo_publico.php';
        $html = (string) ob_get_clean();
    }

    return $html;
}

test('ServicioBase es abstracta e implementa TarifaCalculableInterface', function (): void {
    $reflection = new ReflectionClass(ServicioBase::class);
    assert_true($reflection->isAbstract(), 'ServicioBase debe ser abstracta');
    assert_true(
        $reflection->implementsInterface(TarifaCalculableInterface::class),
        'ServicioBase debe implementar TarifaCalculableInterface'
    );
    assert_lanza(Error::class, static function (): void {
        new ServicioBase(1, 'Servicio base', 100000.0);
    });
});

test('Los contratos exponen exactamente los métodos y tipos del milestone', function (): void {
    $tarifa = new ReflectionClass(TarifaCalculableInterface::class);
    assert_true($tarifa->isInterface(), 'TarifaCalculableInterface debe ser una interface');
    foreach (['calcularPrecioCop', 'calcularPrecioUsd', 'obtenerEtiquetaCategoria'] as $metodo) {
        assert_true($tarifa->hasMethod($metodo), "Falta TarifaCalculableInterface::{$metodo}");
    }
    assert_same('float', (string) $tarifa->getMethod('calcularPrecioCop')->getReturnType());
    assert_same('float', (string) $tarifa->getMethod('calcularPrecioUsd')->getReturnType());
    assert_same('string', (string) $tarifa->getMethod('obtenerEtiquetaCategoria')->getReturnType());

    $exportable = new ReflectionClass(ExportableInterface::class);
    assert_true($exportable->isInterface(), 'ExportableInterface debe ser una interface');
    foreach (['generar', 'obtenerNombreArchivo', 'obtenerTipoContenido'] as $metodo) {
        assert_true($exportable->hasMethod($metodo), "Falta ExportableInterface::{$metodo}");
    }
    assert_same('mixed', (string) $exportable->getMethod('generar')->getReturnType());
    assert_same('string', (string) $exportable->getMethod('obtenerNombreArchivo')->getReturnType());
    assert_same('string', (string) $exportable->getMethod('obtenerTipoContenido')->getReturnType());
});

test('ServicioBase rechaza precio base menor o igual a cero y duración inválida', function (): void {
    foreach ([0.0, -1.0] as $precio) {
        assert_lanza(InvalidArgumentException::class, static function () use ($precio): void {
            new ServicioGeneral(1, 'Limpieza', $precio);
        });
    }
    assert_lanza(InvalidArgumentException::class, static function (): void {
        new ServicioGeneral(1, 'Limpieza', 100000.0, 0);
    });

    $servicio = new ServicioGeneral(1, 'Limpieza', 150000.0, 45);
    assert_same(150000.0, $servicio->obtenerPrecioBase());
    assert_same(45, $servicio->obtenerDuracionMinutos());
    $servicio->establecerPrecioBase(180000.0);
    assert_same(180000.0, $servicio->obtenerPrecioBase());
});

test('ServicioGeneral calcula COP/USD y usa la etiqueta de odontología general', function (): void {
    $servicio = new ServicioGeneral(1, 'Limpieza', 150000.0, 30, 'Limpieza dental');
    assert_same(150000.0, $servicio->calcularPrecioCop());
    assert_same(30.0, $servicio->calcularPrecioUsd(5000.0));
    assert_same('Odontología General', $servicio->obtenerEtiquetaCategoria());
    assert_same(1, $servicio->obtenerId());
    assert_same('Limpieza', $servicio->obtenerNombre());
    assert_same('Limpieza dental', $servicio->obtenerDescripcion());
    assert_lanza(InvalidArgumentException::class, static function () use ($servicio): void {
        $servicio->calcularPrecioUsd(0.0);
    });
});

test('ServicioEspecializado aplica recargo clínico y sobrescribe la categoría', function (): void {
    $servicio = new ServicioEspecializado(2, 'Ortodoncia', 100000.0, 45, 'Ajuste', 15000.0);
    assert_same(115000.0, $servicio->calcularPrecioCop());
    assert_same(23.0, $servicio->calcularPrecioUsd(5000.0));
    assert_same('Especialidad Clínica', $servicio->obtenerEtiquetaCategoria());
    assert_same(15000.0, $servicio->obtenerRecargoClinico());
    assert_lanza(InvalidArgumentException::class, static function (): void {
        new ServicioEspecializado(3, 'Cirugía', 100000.0, 60, '', -1.0);
    });
});

test('Polimorfismo: una misma interfaz produce categorías y tarifas distintas', function (): void {
    $servicios = [
        new ServicioGeneral(1, 'Valoración', 80000.0),
        new ServicioEspecializado(2, 'Endodoncia', 200000.0, 60, '', 20000.0),
    ];
    assert_same(
        ['Odontología General', 'Especialidad Clínica'],
        array_map(static fn(TarifaCalculableInterface $s): string => $s->obtenerEtiquetaCategoria(), $servicios)
    );
    assert_same(
        [80000.0, 220000.0],
        array_map(static fn(TarifaCalculableInterface $s): float => $s->calcularPrecioCop(), $servicios)
    );
});

test('desdeRegistro construye la subclase adecuada desde una fila de servicio', function (): void {
    assert_true(
        ServicioBase::desdeRegistro(['id' => 1, 'nombre' => 'Limpieza', 'precio' => 90000, 'duracion_min' => 30, 'descripcion' => ''])
            instanceof ServicioGeneral
    );
    assert_true(
        ServicioBase::desdeRegistro(['id' => 2, 'nombre' => 'Ortodoncia', 'precio' => 300000, 'duracion_min' => 60, 'descripcion' => ''])
            instanceof ServicioEspecializado
    );
});

test('Consultorio encapsula sus datos y solo se elimina si está libre y sin odontólogo', function (): void {
    $reflection = new ReflectionClass(Consultorio::class);
    foreach (['id', 'codigo', 'sede', 'ocupado', 'odontologoAsignado'] as $propiedad) {
        assert_true($reflection->getProperty($propiedad)->isPrivate(), "{$propiedad} debe ser private");
    }

    $libre = new Consultorio(1, 'CONS-01', 'Sede Norte', false);
    assert_true($libre->puedeEliminarse());
    assert_same(1, $libre->obtenerId());
    assert_same('CONS-01', $libre->obtenerCodigo());
    assert_same('Sede Norte', $libre->obtenerSede());
    assert_same(false, $libre->estaOcupado());

    assert_true(!(new Consultorio(2, 'CONS-02', 'Sede Norte', true))->puedeEliminarse());
    assert_true(!(new Consultorio(3, 'CONS-03', 'Sede Sur', false, 'Dra. Pérez'))->puedeEliminarse());
    assert_true(!(new Consultorio(4, 'CONS-04', 'Sede Sur', true, 'Dr. Ruiz'))->puedeEliminarse());
});

test('El catálogo público consume los objetos POO y conserva el precio COP', function (): void {
    $html = html_catalogo_de_prueba();

    assert_true(str_contains($html, 'Odontología General'), 'El catálogo debe mostrar la categoría del servicio general');
    assert_true(str_contains($html, 'Especialidad Clínica'), 'El catálogo debe mostrar la categoría del servicio especializado');
    assert_true(str_contains($html, 'data-cop-price="90000"'), 'El precio COP debe conservarse para el toggle de moneda');
    assert_true(str_contains($html, 'Limpieza dental') && str_contains($html, 'Ortodoncia'));
});

test('El catálogo publica el USD calculado por la entidad POO', function (): void {
    $html = html_catalogo_de_prueba();

    assert_true(str_contains($html, 'data-usd-price="22.5"'), '90000 COP / 4000 = 22.5 USD');
    assert_true(str_contains($html, 'data-usd-price="75"'), '300000 COP / 4000 = 75 USD');
});
