<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Stage;

use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;

/**
 * Sandbox tracking is often empty / unusable — this smoke only checks the client path.
 */
#[Group('stage')]
final class TrackingSandboxLimitationStageTest extends StageTestCase
{
    #[Test]
    public function trackingCallDoesNotHang(): void
    {
        $client = $this->client();
        // Force authed client construction (token required) even though tracking is public-capable.
        $this->organizationId();

        $statusCode = null;
        $notFound = false;
        try {
            $response = $client->tracking()->get(
                TrackingNumber::fromString('000000000000000000000000'),
            );
            $statusCode = $response->statusCode;
        } catch (NotFoundException) {
            $notFound = true;
        }

        self::assertTrue($notFound || $statusCode === 200);
    }
}
