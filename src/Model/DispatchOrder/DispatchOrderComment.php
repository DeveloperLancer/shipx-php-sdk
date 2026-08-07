<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\DispatchOrder;

use DateTimeImmutable;

/** Comment attached to a dispatch order. */
final class DispatchOrderComment
{
    public function __construct(
        public readonly string $comment,
        public readonly ?int $id = null,
        public readonly ?DateTimeImmutable $createdAt = null,
    ) {
    }
}
