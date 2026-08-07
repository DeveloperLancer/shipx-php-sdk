<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrder;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderComment;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderShipmentRef;
use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderStatus;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\ValueObject\DispatchOrderId;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** @internal Maps ShipX dispatch-order JSON payloads. */
final class DispatchOrderResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function dispatchOrder(array $data, string $path = '$'): DispatchOrder
    {
        $statusRaw = CommonResponseHydrator::nullableString($data, 'status', $path);
        if ($statusRaw === null || $statusRaw === '') {
            throw new ResponseMappingException($path . '.status', 'required non-empty string is missing or invalid');
        }

        $address = self::nullableObject($data, 'address', $path);
        $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);

        return new DispatchOrder(
            id: self::requiredDispatchOrderId($data, $path),
            status: DispatchOrderStatus::fromString($statusRaw),
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            externalId: CommonResponseHydrator::nullableString($data, 'external_id', $path),
            price: self::nullableMoney($data, 'price', $path),
            address: CommonResponseHydrator::address($address, $path . '.address'),
            shipments: self::shipmentRefs($data, $path),
            comments: self::comments($data, $path),
            statuses: self::statusLabels($data),
            name: CommonResponseHydrator::nullableString($data, 'name', $path),
            phone: CommonResponseHydrator::nullableString($data, 'phone', $path),
            email: CommonResponseHydrator::nullableString($data, 'email', $path),
            officeHours: self::officeHours($data, $path),
            createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed> $collection
     *
     * @return PageResult<DispatchOrder>
     */
    public static function dispatchOrderList(array $collection, string $path = '$'): PageResult
    {
        $meta = CommonResponseHydrator::pageMeta($collection, $path);
        if (!array_key_exists('items', $collection) || !is_array($collection['items']) || !array_is_list($collection['items'])) {
            throw new ResponseMappingException($path . '.items', 'required JSON array is missing or invalid');
        }

        $items = [];
        foreach ($collection['items'] as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s.items[%d]', $path, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $items[] = self::dispatchOrder($item, sprintf('%s.items[%d]', $path, $index));
        }

        return new PageResult(
            $items,
            $meta['count'],
            $meta['page'],
            $meta['per_page'],
            $meta['href'],
            $meta['total_pages'],
        );
    }

    /**
     * Accepts a comment object or a dispatch-order shaped body (D238).
     *
     * @param array<string, mixed> $data
     */
    public static function comment(array $data, string $path = '$'): DispatchOrderComment
    {
        $direct = CommonResponseHydrator::nullableString($data, 'comment', $path);
        if ($direct !== null) {
            $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);

            return new DispatchOrderComment(
                comment: $direct,
                id: CommonResponseHydrator::nullableInt($data, 'id', $path),
                createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            );
        }

        if (array_key_exists('comments', $data) && is_array($data['comments']) && array_is_list($data['comments']) && $data['comments'] !== []) {
            $last = $data['comments'][array_key_last($data['comments'])];
            if (is_array($last) && !array_is_list($last)) {
                /** @var array<string, mixed> $last */
                return self::comment($last, $path . '.comments[' . array_key_last($data['comments']) . ']');
            }
        }

        throw new ResponseMappingException($path . '.comment', 'required non-empty string is missing or invalid');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredDispatchOrderId(array $data, string $path): DispatchOrderId
    {
        $id = CommonResponseHydrator::requiredInt($data, 'id', $path);
        try {
            return DispatchOrderId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.id', $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<DispatchOrderShipmentRef>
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
                $result[] = new DispatchOrderShipmentRef(self::shipmentIdFromInt($item, $itemPath));
                continue;
            }
            if (is_string($item) && ctype_digit($item)) {
                $result[] = new DispatchOrderShipmentRef(self::shipmentIdFromInt((int) $item, $itemPath));
                continue;
            }
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException($itemPath, 'must be an object, integer id or numeric string');
            }
            /** @var array<string, mixed> $item */
            $id = $item['id'] ?? null;
            if (is_string($id) && ctype_digit($id)) {
                $id = (int) $id;
            }
            if (!is_int($id)) {
                throw new ResponseMappingException($itemPath . '.id', 'required integer is missing or invalid');
            }
            $result[] = new DispatchOrderShipmentRef(
                id: self::shipmentIdFromInt($id, $itemPath . '.id'),
                href: CommonResponseHydrator::nullableString($item, 'href', $itemPath),
                trackingNumber: self::nullableTrackingNumber($item, 'tracking_number', $itemPath),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<DispatchOrderComment>
     */
    private static function comments(array $data, string $path): array
    {
        if (!array_key_exists('comments', $data) || $data['comments'] === null) {
            return [];
        }
        if (!is_array($data['comments']) || !array_is_list($data['comments'])) {
            throw new ResponseMappingException($path . '.comments', 'must be a JSON array or null');
        }

        $result = [];
        foreach ($data['comments'] as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s.comments[%d]', $path, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $result[] = self::comment($item, sprintf('%s.comments[%d]', $path, $index));
        }

        return $result;
    }

    /**
     * Best-effort status history labels (D241).
     *
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    private static function statusLabels(array $data): array
    {
        if (!array_key_exists('statuses', $data) || $data['statuses'] === null) {
            return [];
        }
        if (!is_array($data['statuses']) || !array_is_list($data['statuses'])) {
            return [];
        }

        $result = [];
        foreach ($data['statuses'] as $item) {
            if (is_string($item) && $item !== '') {
                $result[] = $item;
                continue;
            }
            if (is_array($item) && !array_is_list($item)) {
                $label = $item['status'] ?? $item['name'] ?? $item['value'] ?? null;
                if (is_string($label) && $label !== '') {
                    $result[] = $label;
                }
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function officeHours(array $data, string $path): ?string
    {
        if (!array_key_exists('office_hours', $data) || $data['office_hours'] === null) {
            return null;
        }
        if (is_string($data['office_hours'])) {
            return $data['office_hours'];
        }

        return null;
    }

    private static function shipmentIdFromInt(int $id, string $path): ShipmentId
    {
        try {
            return ShipmentId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path, $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableTrackingNumber(array $data, string $field, string $path): ?TrackingNumber
    {
        $value = CommonResponseHydrator::nullableString($data, $field, $path);
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return TrackingNumber::fromString($value);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.' . $field, $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableMoney(array $data, string $field, string $path): ?Money
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (!is_array($data[$field]) || array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be an object or null');
        }
        /** @var array<string, mixed> $money */
        $money = $data[$field];

        return CommonResponseHydrator::money($money, $path . '.' . $field);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>|null
     */
    private static function nullableObject(array $data, string $field, string $path): ?array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (!is_array($data[$field]) || array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be an object or null');
        }

        /** @var array<string, mixed> $object */
        $object = $data[$field];

        return $object;
    }
}
