<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Batch\Batch;
use DevLancer\ShipX\Model\Batch\BatchShipmentRef;
use DevLancer\ShipX\ValueObject\BatchId;
use DevLancer\ShipX\ValueObject\ShipmentId;

/** @internal Maps ShipX batch JSON payloads. */
final class BatchResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function batch(array $data, string $path = '$'): Batch
    {
        $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);

        return new Batch(
            id: self::requiredBatchId($data, $path),
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            status: CommonResponseHydrator::nullableString($data, 'status', $path),
            shipments: self::shipmentRefs($data, $path),
            createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredBatchId(array $data, string $path): BatchId
    {
        $id = CommonResponseHydrator::requiredInt($data, 'id', $path);
        try {
            return BatchId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.id', $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<BatchShipmentRef>
     */
    private static function shipmentRefs(array $data, string $path): array
    {
        if (!array_key_exists('shipments', $data) || $data['shipments'] === null) {
            return [];
        }
        if (!is_array($data['shipments']) || !array_is_list($data['shipments'])) {
            throw new ResponseMappingException($path . '.shipments', 'must be a JSON array or null');
        }

        $result = [];
        foreach ($data['shipments'] as $index => $item) {
            $itemPath = sprintf('%s.shipments[%d]', $path, $index);
            if (is_int($item)) {
                $result[] = new BatchShipmentRef(self::shipmentIdFromInt($item, $itemPath));
                continue;
            }
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException($itemPath, 'must be an object or integer id');
            }
            /** @var array<string, mixed> $item */
            $id = $item['id'] ?? null;
            if (!is_int($id)) {
                throw new ResponseMappingException($itemPath . '.id', 'required integer is missing or invalid');
            }
            $result[] = new BatchShipmentRef(
                id: self::shipmentIdFromInt($id, $itemPath . '.id'),
                href: CommonResponseHydrator::nullableString($item, 'href', $itemPath),
                status: CommonResponseHydrator::nullableString($item, 'status', $itemPath),
            );
        }

        return $result;
    }

    private static function shipmentIdFromInt(int $id, string $path): ShipmentId
    {
        try {
            return ShipmentId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path, $exception->getMessage(), previous: $exception);
        }
    }
}
