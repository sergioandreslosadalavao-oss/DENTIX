<?php

/**
 * [AYUDA POO] Autoloader de clases de app/oop/
 * - Qué hace: cuando PHP ve un `new Paciente(...)` o `extends UsuarioBase`,
 *   busca automáticamente el archivo .php en models/, auth/, contracts/,
 *   repositories/ o reports/ sin tener que escribir muchos require_once.
 */

if (!defined('MB_CASE_UPPER')) {
    define('MB_CASE_UPPER', 0);
    define('MB_CASE_LOWER', 1);
    define('MB_CASE_TITLE', 2);
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $value, ?string $encoding = null): string
    {
        $minusculas = [
            'Á' => 'á', 'É' => 'é', 'Í' => 'í', 'Ó' => 'ó', 'Ú' => 'ú', 'Ü' => 'ü', 'Ñ' => 'ñ',
        ];
        return strtr(strtolower($value), $minusculas);
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $value, ?string $encoding = null): string
    {
        $mayusculas = [
            'á' => 'Á', 'é' => 'É', 'í' => 'Í', 'ó' => 'Ó', 'ú' => 'Ú', 'ü' => 'Ü', 'ñ' => 'Ñ',
        ];
        return strtr(strtoupper($value), $mayusculas);
    }
}

if (!function_exists('mb_convert_case')) {
    function mb_convert_case(string $value, int $mode, ?string $encoding = null): string
    {
        $value = mb_strtolower($value, $encoding);
        if ($mode === MB_CASE_UPPER) {
            return mb_strtoupper($value, $encoding);
        }
        if ($mode === MB_CASE_TITLE) {
            $partes = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($partes === []) {
                return '';
            }
            $partes[0] = mb_strtoupper($partes[0], $encoding);
            $nuevaMayuscula = false;
            foreach ($partes as $indice => $parte) {
                if ($indice === 0) {
                    continue;
                }
                if (preg_match('/\s/u', $parte)) {
                    $nuevaMayuscula = true;
                } elseif ($nuevaMayuscula) {
                    $partes[$indice] = mb_strtoupper($parte, $encoding);
                    $nuevaMayuscula = false;
                }
            }
            return implode('', $partes);
        }
        return $value;
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $value, int $start, ?int $length = null, ?string $encoding = null): string
    {
        $letras = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $resultado = array_slice($letras, $start, $length);
        return implode('', $resultado);
    }
}

spl_autoload_register(function (string $className): void {
    $className = ltrim($className, '\\');
    $className = str_replace('\\', '/', $className);
    $baseDir = __DIR__ . '/';

    $subdirectorios = [
        'models/',
        'auth/',
        'contracts/',
        'repositories/',
        'reports/',
    ];

    $nombreArchivo = basename($className);
    foreach ($subdirectorios as $subdirectorio) {
        $ruta = $baseDir . $subdirectorio . $nombreArchivo . '.php';
        if (is_file($ruta)) {
            require_once $ruta;
            return;
        }
    }
});
