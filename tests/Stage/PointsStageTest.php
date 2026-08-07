<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Stage;

use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Request\PointListOptions;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

#[Group('stage')]
final class PointsStageTest extends StageTestCase
{
    #[Test]
    public function listPointsSmoke(): void
    {
        $response = $this->client()->points()->list(
            new PointListOptions(page: new Page(1, 5)),
        );

        self::assertSame(200, $response->statusCode);
        self::assertGreaterThanOrEqual(0, count($response->data->items));
    }
}
