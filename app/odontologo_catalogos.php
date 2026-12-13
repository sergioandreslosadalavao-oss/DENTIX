<?php

declare(strict_types=1);

use Dentix\Core\PdoDatabase;
use Dentix\Models\OdontologoCatalogoModel;

require_once __DIR__ . '/bootstrap.php';

function obtenerListaBaseConsultorios(): array
{
    return OdontologoCatalogoModel::obtenerListaBaseConsultorios();
}

function normalizarClaveCatalogo(string $texto): string
{
    return OdontologoCatalogoModel::normalizarClaveCatalogo($texto);
}

function asegurarTablaConsultorio(\PDO $conexion): bool
{
    return OdontologoCatalogoModel::asegurarTablaConsultorio(new PdoDatabase($conexion));
}

function obtenerConsultoriosCatalogo(\PDO $conexion): array
{
    return OdontologoCatalogoModel::obtenerConsultoriosCatalogo(new PdoDatabase($conexion));
}

function obtenerEspecialidadesOdontologia(\PDO $conexion): array
{
    return OdontologoCatalogoModel::obtenerEspecialidadesOdontologia(new PdoDatabase($conexion));
}

function coincideEspecialidadConServicio(string $especialidadOdontologo, string $nombreServicio): bool
{
    return OdontologoCatalogoModel::coincideEspecialidadConServicio($especialidadOdontologo, $nombreServicio);
}

function formatearNombreOdontologoConTitulo(string $nombre): string
{
    return OdontologoCatalogoModel::formatearNombreOdontologoConTitulo($nombre);
}

function obtenerEstadoConsultorios(\PDO $conexion, ?int $excluirOdontologoId = null): array
{
    return OdontologoCatalogoModel::obtenerEstadoConsultorios(
        new PdoDatabase($conexion),
        $excluirOdontologoId
    );
}
