<?php

/**
 * Validación del formulario de servicios extraída del controlador.
 * Conserva mensajes, límites y normalización para que la capa POO sea
 * la única definición de estas reglas.
 */
final class ServicioFormulario
{
    /**
     * @param array<string, mixed> $post
     * @return array{0: array<string, mixed>|null, 1: string|null}
     */
    public static function validar(array $post): array
    {
        $name = trim((string) ($post['nombre'] ?? ''));
        $description = trim((string) ($post['descripcion'] ?? ''));
        $duration = filter_var(trim((string) ($post['duracion_min'] ?? '')), FILTER_VALIDATE_INT);
        $priceText = str_replace(',', '.', trim((string) ($post['precio'] ?? '')));

        if ($name === '') {
            return [null, 'Error: el nombre es obligatorio.'];
        }
        if (preg_match_all('/./su', $name) > 80) {
            return [null, 'Error: el nombre no puede superar los 80 caracteres.'];
        }
        if ($duration === false || $duration === null) {
            return [null, 'Error: la duración debe ser un número entero de minutos.'];
        }
        if ($duration < 15) {
            return [null, 'Error: la duración mínima es de 15 minutos.'];
        }
        if ($duration > 1440) {
            return [null, 'Error: la duración no es válida.'];
        }
        if ($priceText === '') {
            $priceText = '0';
        }
        if (!is_numeric($priceText)) {
            return [null, 'Error: el precio debe ser un número.'];
        }
        $price = round((float) $priceText, 2);
        if ($price < 0) {
            return [null, 'Error: el precio no puede ser negativo.'];
        }
        if ($price > 99999999.99) {
            return [null, 'Error: el precio es demasiado alto.'];
        }

        return [[
            'nombre' => $name,
            'descripcion' => $description,
            'duracion_min' => $duration,
            'precio' => number_format($price, 2, '.', ''),
        ], null];
    }
}
