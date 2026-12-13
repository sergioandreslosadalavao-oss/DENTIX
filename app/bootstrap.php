<?php

declare(strict_types=1);

/**
 * Single bootstrap for MVC entry points. It registers the class autoloader and
 * exposes the database wrapper. Existing entry points that still require
 * config/database.php directly keep working unchanged during the migration.
 */

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Dentix\\Core\\' => __DIR__ . '/Core/',
        'Dentix\\Controllers\\' => __DIR__ . '/Controllers/',
        'Dentix\\Models\\' => __DIR__ . '/Models/',
        'Dentix\\Services\\' => __DIR__ . '/Services/',
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $path = $directory . str_replace('\\', '/', $relative) . '.php';
            if (is_file($path)) {
                require_once $path;
            }
            return;
        }
    }
});

require_once __DIR__ . '/oop/autoload.php';

$conexion = null;
$db = null;

$databaseConfig = __DIR__ . '/../config/database.php';
if (!defined('DENTIX_TESTING') && is_file($databaseConfig)) {
    require $databaseConfig;
    if ($conexion instanceof \PDO) {
        $db = new \Dentix\Core\PdoDatabase($conexion);
    }
}
