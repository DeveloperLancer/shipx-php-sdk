<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Stage;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('stage')]
final class OrganizationsStageTest extends StageTestCase
{
    #[Test]
    public function getOrganizationSmoke(): void
    {
        $orgId = $this->organizationId();
        $response = $this->client()->organizations()->get($orgId);

        self::assertSame(200, $response->statusCode);
        self::assertSame($orgId->value, $response->data->id->value);
    }
}
