<?php

declare(strict_types=1);

if (!function_exists('assert_lanza')) {
    /** Verifica que $accion lance una excepción de la clase indicada (y, opcionalmente, con cierto texto). */
    function assert_lanza(string $clase, callable $accion, string $contiene = ''): void
    {
        try {
            $accion();
        } catch (Throwable $e) {
            if (!($e instanceof $clase)) {
                throw new RuntimeException('Se esperaba ' . $clase . ' y se lanzó ' . get_class($e) . ': ' . $e->getMessage());
            }
            if ($contiene !== '' && !str_contains($e->getMessage(), $contiene)) {
                throw new RuntimeException('El mensaje "' . $e->getMessage() . '" no contiene "' . $contiene . '"');
            }
            return;
        }
        throw new RuntimeException('Se esperaba ' . $clase . ' pero no se lanzó ninguna excepción');
    }
}
