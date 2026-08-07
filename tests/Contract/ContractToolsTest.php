<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Contract;

use DevLancer\ShipX\Tests\Support\CliProcess;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversNothing]
final class ContractToolsTest extends TestCase
{
    private string $projectRoot;
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        $this->projectRoot = dirname(__DIR__, 2);
        $this->temporaryDirectory = $this->projectRoot . '/build/tests/' . bin2hex(random_bytes(8));
        if (!mkdir($this->temporaryDirectory, 0777, true) && !is_dir($this->temporaryDirectory)) {
            throw new RuntimeException('Unable to create test directory.');
        }
    }

    protected function tearDown(): void
    {
        $files = glob($this->temporaryDirectory . '/*');
        if ($files !== false) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        if (is_dir($this->temporaryDirectory)) {
            rmdir($this->temporaryDirectory);
        }
    }

    #[Test]
    public function hashOpenApiPrintsLockedSha256(): void
    {
        $lockPath = $this->projectRoot . '/resources/contract/contract-lock.json';
        $lock = $this->readJsonObject($lockPath);
        $expected = $lock['openapiSha256'] ?? null;
        self::assertIsString($expected);

        $result = CliProcess::run([
            PHP_BINARY,
            $this->projectRoot . '/tools/contract/hash-openapi.php',
        ], $this->projectRoot);

        self::assertSame(0, $result->exitCode, $result->stderr);
        self::assertSame($expected, trim($result->stdout));
    }

    #[Test]
    public function validatorRejectsWrongOperationsCountFixture(): void
    {
        $this->copyCommittedContractInto($this->temporaryDirectory);
        $operationsPath = $this->temporaryDirectory . '/operations.json';
        $fixture = $this->projectRoot . '/tests/Fixture/Contract/invalid-operations-count.json';
        $contents = file_get_contents($fixture);
        if ($contents === false) {
            throw new RuntimeException('Unable to read invalid fixture.');
        }
        file_put_contents($operationsPath, $contents);

        $result = CliProcess::run([
            PHP_BINARY,
            $this->projectRoot . '/tools/contract/validate-contract-data.php',
            $this->temporaryDirectory,
        ], $this->projectRoot);

        self::assertNotSame(0, $result->exitCode);
        self::assertStringContainsString('ERROR:', $result->stderr);
        self::assertStringContainsString('37', $result->stderr);
    }

    #[Test]
    public function validatorRejectsWrongOpenApiHash(): void
    {
        $this->copyCommittedContractInto($this->temporaryDirectory);
        $lockPath = $this->temporaryDirectory . '/contract-lock.json';
        $lock = $this->readJsonObject($lockPath);
        $lock['openapiSha256'] = str_repeat('ab', 32);
        file_put_contents(
            $lockPath,
            json_encode($lock, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL,
        );

        $result = CliProcess::run([
            PHP_BINARY,
            $this->projectRoot . '/tools/contract/validate-contract-data.php',
            $this->temporaryDirectory,
        ], $this->projectRoot);

        self::assertNotSame(0, $result->exitCode);
        self::assertStringContainsString('openapiSha256', $result->stderr);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function invalidInputProvider(): iterable
    {
        yield 'validator rejects a missing directory' => ['validate-contract-data.php', ['missing-contract-directory']];
        yield 'hash rejects a missing openapi file' => ['hash-openapi.php', ['missing-openapi.yaml']];
    }

    /**
     * @param list<string> $arguments
     */
    #[DataProvider('invalidInputProvider')]
    #[Test]
    public function toolsRejectInvalidInput(string $script, array $arguments): void
    {
        $result = CliProcess::run([
            PHP_BINARY,
            $this->projectRoot . '/tools/contract/' . $script,
            ...$arguments,
        ], $this->projectRoot);

        self::assertNotSame(0, $result->exitCode);
        self::assertStringContainsString('ERROR:', $result->stderr);
    }

    private function copyCommittedContractInto(string $directory): void
    {
        $source = $this->projectRoot . '/resources/contract';
        foreach (['contract-lock.json', 'formal-decisions.json', 'implementation-coverage.json', 'operations.json'] as $file) {
            $from = $source . '/' . $file;
            $to = $directory . '/' . $file;
            if (!copy($from, $to)) {
                throw new RuntimeException('Unable to copy ' . $file);
            }
        }
    }

    /** @return array<string, mixed> */
    private function readJsonObject(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Unable to read ' . $path);
        }

        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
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
}
