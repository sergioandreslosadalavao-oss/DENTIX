<?php

declare(strict_types=1);

/**
 * Minimal plain-PHP test runner. No Composer, no PHPUnit in this project.
 */

$GLOBALS['dentix_tests'] = [
    'passed' => 0,
    'failed' => 0,
    'failures' => [],
];

function test(string $name, callable $body): void
{
    try {
        $body();
        $GLOBALS['dentix_tests']['passed']++;
        fwrite(STDOUT, "PASS  {$name}\n");
    } catch (Throwable $e) {
        $GLOBALS['dentix_tests']['failed']++;
        $GLOBALS['dentix_tests']['failures'][] = $name . ': ' . $e->getMessage();
        fwrite(STDOUT, "FAIL  {$name}\n      " . $e->getMessage() . "\n");
    }
}

function assert_true(bool $condition, string $message = 'Expected true'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assert_same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message !== ''
            ? $message
            : 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

define('DENTIX_TESTING', true);
require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/support/FakeDatabase.php';

foreach (glob(__DIR__ . '/*.test.php') ?: [] as $testFile) {
    require $testFile;
}

$summary = $GLOBALS['dentix_tests'];
fwrite(STDOUT, sprintf("\n%d passed, %d failed\n", $summary['passed'], $summary['failed']));
exit($summary['failed'] === 0 ? 0 : 1);
