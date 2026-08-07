<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\Model\Tracking\MachineDetail;
use DevLancer\ShipX\Model\Tracking\Tracking;
use DevLancer\ShipX\Model\Tracking\TrackingCustomAttributes;
use DevLancer\ShipX\Model\Tracking\TrackingDetail;
use DevLancer\ShipX\Model\Tracking\TrackingServiceHistory;
use DevLancer\ShipX\ValueObject\PointName;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** @internal Maps public tracking JSON payloads. */
final class TrackingResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function tracking(array $data, string $path = '$'): Tracking
    {
        $statusRaw = CommonResponseHydrator::nullableString($data, 'status', $path);
        $serviceRaw = CommonResponseHydrator::nullableString($data, 'service', $path);
        $typeRaw = CommonResponseHydrator::nullableString($data, 'type', $path);
        $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);
        $custom = self::nullableObject($data, 'custom_attributes', $path);

        return new Tracking(
            trackingNumber: self::requiredTrackingNumber($data, $path),
            service: $serviceRaw === null ? null : Service::fromString($serviceRaw),
            type: $typeRaw === null ? null : Service::fromString($typeRaw),
            status: $statusRaw === null ? null : ShipmentStatus::fromString($statusRaw),
            customAttributes: self::customAttributes($custom, $path . '.custom_attributes'),
            trackingDetails: self::detailList($data, 'tracking_details', $path),
            expectedFlow: self::stringList($data, 'expected_flow', $path),
            createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function serviceHistory(array $data, string $path = '$'): TrackingServiceHistory
    {
        $serviceRaw = CommonResponseHydrator::nullableString($data, 'service', $path);
        $lastServiceRaw = CommonResponseHydrator::nullableString($data, 'last_service', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);

        return new TrackingServiceHistory(
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            service: $serviceRaw === null ? null : Service::fromString($serviceRaw),
            lastService: $lastServiceRaw === null ? null : Service::fromString($lastServiceRaw),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed>|null $data
     */
    private static function customAttributes(?array $data, string $path): ?TrackingCustomAttributes
    {
        if ($data === null) {
            return null;
        }

        $target = CommonResponseHydrator::nullableString($data, 'target_machine_id', $path);
        $dropoff = CommonResponseHydrator::nullableString($data, 'dropoff_machine_id', $path);
        $targetDetail = self::nullableObject($data, 'target_machine_detail', $path);
        $dropoffDetail = self::nullableObject($data, 'dropoff_machine_detail', $path);

        return new TrackingCustomAttributes(
            size: CommonResponseHydrator::nullableString($data, 'size', $path),
            targetMachineId: self::nullablePoint($target, $path . '.target_machine_id'),
            dropoffMachineId: self::nullablePoint($dropoff, $path . '.dropoff_machine_id'),
            targetMachineDetail: self::machineDetail($targetDetail, $path . '.target_machine_detail'),
            dropoffMachineDetail: self::machineDetail($dropoffDetail, $path . '.dropoff_machine_detail'),
        );
    }

    /**
     * @param array<string, mixed>|null $data
     */
    private static function machineDetail(?array $data, string $path): ?MachineDetail
    {
        if ($data === null) {
            return null;
        }

        return new MachineDetail(
            name: CommonResponseHydrator::nullableString($data, 'name', $path),
            type: CommonResponseHydrator::nullableString($data, 'type', $path),
            locationDescription: CommonResponseHydrator::nullableString($data, 'location_description', $path),
            openingHours: CommonResponseHydrator::nullableString($data, 'opening_hours', $path),
        );
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<TrackingDetail>
     */
    private static function detailList(array $data, string $field, string $path): array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return [];
        }
        if (!is_array($data[$field]) || !array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a JSON array or null');
        }

        $result = [];
        foreach ($data[$field] as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s.%s[%d]', $path, $field, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $itemPath = sprintf('%s.%s[%d]', $path, $field, $index);
            $statusRaw = CommonResponseHydrator::nullableString($item, 'status', $itemPath);
            if ($statusRaw === null || $statusRaw === '') {
                throw new ResponseMappingException($itemPath . '.status', 'required non-empty string is missing or invalid');
            }
            $datetime = CommonResponseHydrator::nullableString($item, 'datetime', $itemPath);
            $result[] = new TrackingDetail(
                status: ShipmentStatus::fromString($statusRaw),
                originStatus: CommonResponseHydrator::nullableString($item, 'origin_status', $itemPath),
                agency: CommonResponseHydrator::nullableString($item, 'agency', $itemPath),
                location: CommonResponseHydrator::nullableString($item, 'location', $itemPath),
                datetime: $datetime === null ? null : CommonResponseHydrator::dateTime($datetime, $itemPath . '.datetime'),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredTrackingNumber(array $data, string $path): TrackingNumber
    {
        $value = CommonResponseHydrator::nullableString($data, 'tracking_number', $path);
        if ($value === null || $value === '') {
            throw new ResponseMappingException($path . '.tracking_number', 'required non-empty string is missing or invalid');
        }
        try {
            return TrackingNumber::fromString($value);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.tracking_number', $exception->getMessage(), previous: $exception);
        }
    }

    private static function nullablePoint(?string $value, string $path): ?PointName
    {
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return PointName::fromString($value);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path, $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    private static function stringList(array $data, string $field, string $path): array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return [];
        }
        if (!is_array($data[$field]) || !array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a JSON array or null');
        }

        $result = [];
        foreach ($data[$field] as $index => $value) {
            if (!is_string($value)) {
                throw new ResponseMappingException(sprintf('%s.%s[%d]', $path, $field, $index), 'must be a string');
            }
            $result[] = $value;
        }

        return $result;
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
