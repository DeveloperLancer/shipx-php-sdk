<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Contract;

use DevLancer\ShipX\Tests\Support\CliProcess;
use JsonException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversNothing]
final class ContractArtifactsTest extends TestCase
{
    private const LOCKED_OPERATIONS = 37;

    #[Test]
    public function committedContractResourcesPassCliValidator(): void
    {
        $root = dirname(__DIR__, 2);
        $result = CliProcess::run([
            PHP_BINARY,
            $root . '/tools/contract/validate-contract-data.php',
            $root . '/resources/contract',
        ], $root);

        self::assertSame(0, $result->exitCode, $result->stderr);
        self::assertStringContainsString('is valid', $result->stdout);
    }

    #[Test]
    public function operationsInventoryMatchesLockedCount(): void
    {
        $manifest = self::readObject('operations.json');
        $operations = self::listValue($manifest, 'operations');

        self::assertSame(self::LOCKED_OPERATIONS, $manifest['operationsCount'] ?? null);
        self::assertCount(self::LOCKED_OPERATIONS, $operations);

        $ids = [];
        $methodPaths = [];
        foreach ($operations as $operationValue) {
            $operation = self::objectValue($operationValue, 'operation');
            $id = self::requiredString($operation, 'operationId');
            $method = self::requiredString($operation, 'method');
            $path = self::requiredString($operation, 'path');
            $ids[] = $id;
            $methodPaths[] = $method . ' ' . $path;
            self::assertContains($operation['auth'] ?? null, ['bearer', 'public']);
            self::assertContains($operation['priority'] ?? null, ['MVP', 'next', 'later']);
            self::assertContains($operation['sdkStatus'] ?? null, ['planned', 'in-openapi', 'implemented']);
        }

        self::assertCount(self::LOCKED_OPERATIONS, array_unique($ids));
        self::assertCount(self::LOCKED_OPERATIONS, array_unique($methodPaths));
    }

    #[Test]
    public function lockMatchesOpenApiHashAndCoverage(): void
    {
        $lock = self::readObject('contract-lock.json');
        $coverage = self::readObject('implementation-coverage.json');
        $openApiPath = dirname(__DIR__, 2) . '/openapi/openapi.yaml';
        $liveHash = hash_file('sha256', $openApiPath);
        self::assertNotFalse($liveHash);

        self::assertSame('3.0.3', $lock['openApiVersion'] ?? null);
        $lockedHash = $lock['openapiSha256'] ?? null;
        self::assertIsString($lockedHash);
        self::assertSame($liveHash, $lockedHash);
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $lockedHash);
        self::assertSame(37, $lock['implementedCount'] ?? null);
        self::assertSame(37, $coverage['implementedCount'] ?? null);
        self::assertCount(37, self::listValue($coverage, 'implementedOperations'));
        self::assertTrue(self::nestedValue($lock, ['redistribution', 'fullOpenApiCommitted']));
    }

    #[Test]
    public function formalDecisionsCoverRequiredIds(): void
    {
        $document = self::readObject('formal-decisions.json');
        $decisions = self::listValue($document, 'decisions');
        $ids = array_column($decisions, 'id');

        foreach (range(1, 36) as $number) {
            self::assertContains(sprintf('FORMAL-%03d', $number), $ids);
        }
    }

    /** @return array<string, mixed> */
    private static function readObject(string $file): array
    {
        $path = dirname(__DIR__, 2) . '/resources/contract/' . $file;
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $path);
        }

        try {
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Invalid JSON in ' . $path, 0, $exception);
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            throw new RuntimeException('Expected JSON object in ' . $path);
        }

        $result = [];
        foreach ($decoded as $key => $value) {
            if (!is_string($key)) {
                throw new RuntimeException('Expected string JSON keys in ' . $path);
            }
            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $object
     * @return list<mixed>
     */
    private static function listValue(array $object, string $key): array
    {
        $value = $object[$key] ?? null;
        if (!is_array($value) || !array_is_list($value)) {
            throw new RuntimeException($key . ' must be a JSON array.');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $object
     */
    private static function requiredString(array $object, string $key): string
    {
        $value = $object[$key] ?? null;
        if (!is_string($value)) {
            throw new RuntimeException($key . ' must be a string.');
        }

        return $value;
    }

    /** @return array<string, mixed> */
    private static function objectValue(mixed $value, string $label): array
    {
        if (!is_array($value) || array_is_list($value)) {
            throw new RuntimeException($label . ' must be a JSON object.');
        }

        $result = [];
        foreach ($value as $key => $item) {
            if (!is_string($key)) {
                throw new RuntimeException($label . ' must use string keys.');
            }
            $result[$key] = $item;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $object
     * @param non-empty-list<string> $path
     */
    private static function nestedValue(array $object, array $path): mixed
    {
        $value = $object;
        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                throw new RuntimeException(implode('.', $path) . ' does not exist.');
            }
            $value = $value[$key];
        }

        return $value;
    }
}
