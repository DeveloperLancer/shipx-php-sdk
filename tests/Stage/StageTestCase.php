<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Stage;

use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\OrganizationId;
use PHPUnit\Framework\TestCase;

abstract class StageTestCase extends TestCase
{
    protected function client(float $timeout = 60.0): ShipXClient
    {
        $token = self::env('SHIPX_TOKEN');
        if ($token === '') {
            self::markTestSkipped('Set SHIPX_TOKEN to run stage tests.');
        }

        return ShipXClient::create(
            StaticTokenProvider::fromString($token),
            $this->environment(),
            $timeout,
        );
    }

    protected function organizationId(): OrganizationId
    {
        $orgId = (int) self::env('SHIPX_ORG_ID', '0');
        if ($orgId < 1) {
            self::markTestSkipped('Set SHIPX_ORG_ID to run stage tests.');
        }

        return OrganizationId::fromInt($orgId);
    }

    protected function environment(): Environment
    {
        $env = self::env('SHIPX_ENV', 'sandbox');

        return match ($env) {
            'production' => Environment::production(),
            'sandbox' => Environment::sandbox(),
            default => Environment::custom(
                $env,
                self::env('SHIPX_BASE_URI', Environment::sandbox()->apiBaseUrl),
            ),
        };
    }

    protected function writesEnabled(): bool
    {
        return self::env('SHIPX_STAGE_WRITES') === '1';
    }

    protected static function env(string $name, string $default = ''): string
    {
        $value = getenv($name);

        return $value === false ? $default : $value;
    }
}
