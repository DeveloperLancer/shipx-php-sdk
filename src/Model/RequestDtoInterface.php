<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model;

use JsonSerializable;

/** Marker for request DTOs that can be normalized to JSON objects. */
interface RequestDtoInterface extends JsonSerializable
{
}
