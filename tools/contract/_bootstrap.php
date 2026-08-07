<?php

declare(strict_types=1);

const CONTRACT_HTTP_METHODS = ['get', 'post', 'put', 'patch', 'delete', 'head', 'options', 'trace'];
const CONTRACT_LOCKED_OPERATIONS_COUNT = 37;
const CONTRACT_REQUIRED_FORMAL_IDS = [
    'FORMAL-001',
    'FORMAL-002',
    'FORMAL-003',
    'FORMAL-004',
    'FORMAL-005',
    'FORMAL-006',
    'FORMAL-007',
    'FORMAL-008',
    'FORMAL-009',
    'FORMAL-010',
];

$projectRoot = dirname(__DIR__, 2);
$autoload = $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, 'ERROR: Composer autoload not found. Run composer install.' . PHP_EOL);
    exit(1);
}
require $autoload;

/**
 * @param list<string> $arguments
 * @return list<string>
 */
function contractArguments(array $arguments, int $expectedCount, string $usage): array
{
    array_shift($arguments);

    if ($arguments === ['--help'] || $arguments === ['-h']) {
        fwrite(STDOUT, $usage . PHP_EOL);
        exit(0);
    }

    if (count($arguments) !== $expectedCount) {
        throw new InvalidArgumentException('Usage: ' . $usage);
    }

    return $arguments;
}

/** @return list<string> */
function contractCliArguments(): array
{
    $arguments = $_SERVER['argv'] ?? [];
    if (!is_array($arguments)) {
        throw new RuntimeException('CLI arguments are unavailable.');
    }

    $result = [];
    foreach ($arguments as $argument) {
        if (!is_string($argument)) {
            throw new RuntimeException('Every CLI argument must be a string.');
        }
        $result[] = $argument;
    }

    return $result;
}

function contractProjectRoot(): string
{
    return dirname(__DIR__, 2);
}

function contractOpenApiPath(): string
{
    return contractProjectRoot() . DIRECTORY_SEPARATOR . 'openapi' . DIRECTORY_SEPARATOR . 'openapi.yaml';
}

/** @return array<string, mixed> */
function contractReadJson(string $source): array
{
    $content = contractRead($source);

    try {
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException(sprintf('Invalid JSON in "%s": %s', $source, $exception->getMessage()), 0, $exception);
    }

    return contractObject($decoded, sprintf('JSON document in "%s"', $source));
}

/** @return array<string, mixed> */
function contractObject(mixed $value, string $label): array
{
    if (!is_array($value) || array_is_list($value)) {
        throw new RuntimeException(sprintf('%s must be an object.', $label));
    }

    $result = [];
    foreach ($value as $key => $item) {
        if (!is_string($key)) {
            throw new RuntimeException(sprintf('%s must use string keys.', $label));
        }
        $result[$key] = $item;
    }

    return $result;
}

/**
 * @param array<string, mixed> $object
 * @return array<string, mixed>
 */
function contractOptionalObject(array $object, string $key): array
{
    if (!array_key_exists($key, $object)) {
        return [];
    }

    return contractObject($object[$key], $key);
}

function contractRequiredString(mixed $value, string $label): string
{
    if (!is_string($value) || $value === '') {
        throw new RuntimeException(sprintf('%s must be a non-empty string.', $label));
    }

    return $value;
}

function contractSha256File(string $path): string
{
    $hash = hash_file('sha256', $path);
    if ($hash === false) {
        throw new RuntimeException(sprintf('Unable to hash "%s".', $path));
    }

    return $hash;
}

function contractRead(string $source): string
{
    $content = @file_get_contents($source);
    if ($content === false) {
        $error = error_get_last();
        throw new RuntimeException(sprintf(
            'Unable to read "%s"%s.',
            $source,
            isset($error['message']) ? ': ' . $error['message'] : ''
        ));
    }

    return $content;
}

/**
 * @param array<string, mixed> $document
 * @return list<array{method: string, path: string, operationId: string|null, operation: array<string, mixed>}>
 */
function contractOpenApiOperations(array $document): array
{
    $result = [];
    $paths = $document['paths'] ?? [];
    if (!is_array($paths)) {
        return [];
    }

    foreach ($paths as $path => $pathItem) {
        if (!is_string($path) || !is_array($pathItem)) {
            continue;
        }
        foreach ($pathItem as $method => $operation) {
            if (!is_string($method) || !in_array(strtolower($method), CONTRACT_HTTP_METHODS, true) || !is_array($operation)) {
                continue;
            }
            $operationId = $operation['operationId'] ?? null;
            $result[] = [
                'method' => strtoupper($method),
                'path' => $path,
                'operationId' => is_string($operationId) ? $operationId : null,
                'operation' => $operation,
            ];
        }
    }

    return $result;
}

/** @param callable(): void $callback */
function contractRun(callable $callback): never
{
    try {
        $callback();
        exit(0);
    } catch (Throwable $throwable) {
        fwrite(STDERR, 'ERROR: ' . $throwable->getMessage() . PHP_EOL);
        exit(1);
    }
}
