<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

contractRun(static function (): void {
    $arguments = contractCliArguments();
    array_shift($arguments);

    if ($arguments === ['--help'] || $arguments === ['-h']) {
        fwrite(STDOUT, 'php tools/contract/hash-openapi.php [openapi/openapi.yaml]' . PHP_EOL);
        exit(0);
    }

    if (count($arguments) > 1) {
        throw new InvalidArgumentException('Usage: php tools/contract/hash-openapi.php [openapi/openapi.yaml]');
    }

    $relative = $arguments[0] ?? 'openapi/openapi.yaml';
    $path = $relative;
    if (!is_file($path)) {
        $path = contractProjectRoot() . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative);
    }

    if (!is_file($path)) {
        throw new RuntimeException(sprintf('OpenAPI file not found: %s', $relative));
    }

    fwrite(STDOUT, contractSha256File($path) . PHP_EOL);
});
