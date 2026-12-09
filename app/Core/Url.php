<?php

declare(strict_types=1);

namespace Dentix\Core;

/**
 * Resolves a project-relative path against the *entry script* directory, so a
 * controller included by a view redirects to the same URL as a direct POST.
 * The old relative string '../view/cita/lista_citas.php' broke when included.
 */
final class Url
{
    public static function to(string $projectRelativePath): string
    {
        $projectRoot = self::normalize(dirname(__DIR__, 2));
        $scriptFile = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: $projectRoot;
        $entryDir = self::normalize(dirname($scriptFile));
        $target = self::normalize($projectRoot . '/' . ltrim($projectRelativePath, '/'));

        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        return self::normalizeUrl($scriptDir . '/' . self::relative($entryDir, $target));
    }

    private static function relative(string $from, string $to): string
    {
        $fromParts = explode('/', trim($from, '/'));
        $toParts = explode('/', trim($to, '/'));
        while ($fromParts !== [] && $toParts !== [] && $fromParts[0] === $toParts[0]) {
            array_shift($fromParts);
            array_shift($toParts);
        }
        return str_repeat('../', count($fromParts)) . implode('/', $toParts);
    }

    private static function normalize(string $path): string
    {
        return self::normalizeUrl(str_replace('\\', '/', $path));
    }

    private static function normalizeUrl(string $path): string
    {
        $leading = str_starts_with($path, '/') ? '/' : '';
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }
        return $leading . implode('/', $segments);
    }
}
