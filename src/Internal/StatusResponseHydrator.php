<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\Model\Status\StatusDefinition;

/** @internal Maps GET /v1/statuses JSON array. */
final class StatusResponseHydrator
{
    /**
     * @param list<mixed> $items
     *
     * @return list<StatusDefinition>
     */
    public static function statusList(array $items, string $path = '$'): array
    {
        $result = [];
        foreach ($items as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s[%d]', $path, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $itemPath = sprintf('%s[%d]', $path, $index);
            $name = CommonResponseHydrator::nullableString($item, 'name', $itemPath);
            $title = CommonResponseHydrator::nullableString($item, 'title', $itemPath);
            $description = CommonResponseHydrator::nullableString($item, 'description', $itemPath);
            if ($name === null || $name === '') {
                throw new ResponseMappingException($itemPath . '.name', 'required non-empty string is missing or invalid');
            }
            if ($title === null) {
                throw new ResponseMappingException($itemPath . '.title', 'required string is missing or invalid');
            }
            if ($description === null) {
                throw new ResponseMappingException($itemPath . '.description', 'required string is missing or invalid');
            }
            $result[] = new StatusDefinition(
                name: ShipmentStatus::fromString($name),
                title: $title,
                description: $description,
            );
        }

        return $result;
    }
}
