<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Point\GeoPoint;
use DevLancer\ShipX\Model\Point\Point;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\ValueObject\PointName;

/** @internal Maps ShipX points JSON payloads. */
final class PointResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function point(array $data, string $path = '$'): Point
    {
        $location = self::nullableObject($data, 'location', $path);
        $address = self::nullableObject($data, 'address', $path);
        $addressDetails = self::addressDetails($data, $path);

        return new Point(
            name: self::requiredPointName($data, $path),
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            displayName: CommonResponseHydrator::nullableString($data, 'display_name', $path),
            type: self::stringListFlexible($data, 'type', $path),
            status: CommonResponseHydrator::nullableString($data, 'status', $path),
            location: self::geoPoint($location, $path . '.location'),
            locationType: CommonResponseHydrator::nullableString($data, 'location_type', $path),
            locationDescription: CommonResponseHydrator::nullableString($data, 'location_description', $path),
            distance: self::nullableFloat($data, 'distance', $path),
            openingHours: CommonResponseHydrator::nullableString($data, 'opening_hours', $path),
            address: CommonResponseHydrator::address($address, $path . '.address'),
            addressDetails: $addressDetails,
            functions: self::stringListFlexible($data, 'functions', $path),
            paymentAvailable: self::nullableBool($data, 'payment_available', $path),
            location247: self::nullableBool($data, 'location_247', $path),
            isNext: self::nullableBool($data, 'is_next', $path),
            partnerId: CommonResponseHydrator::nullableInt($data, 'partner_id', $path),
            imageUrl: CommonResponseHydrator::nullableString($data, 'image_url', $path),
            phoneNumber: CommonResponseHydrator::nullableString($data, 'phone_number', $path),
            virtual: self::nullableBool($data, 'virtual', $path),
            easyAccessZone: self::nullableBool($data, 'easy_access_zone', $path),
            supportedLockerTemperatures: self::temperatureList($data, 'supported_locker_temperatures', $path),
        );
    }

    /**
     * @param array<string, mixed> $collection
     *
     * @return PageResult<Point>
     */
    public static function pointList(array $collection, string $path = '$'): PageResult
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
            $items[] = self::point($item, sprintf('%s.items[%d]', $path, $index));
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
     * @param array<string, mixed>|null $data
     */
    private static function geoPoint(?array $data, string $path): ?GeoPoint
    {
        if ($data === null) {
            return null;
        }
        $lat = $data['latitude'] ?? $data['lat'] ?? null;
        $lng = $data['longitude'] ?? $data['lng'] ?? null;
        if ($lat === null || $lng === null) {
            throw new ResponseMappingException($path, 'must contain lat/lng (or latitude/longitude)');
        }
        if (!is_int($lat) && !is_float($lat)) {
            throw new ResponseMappingException($path . '.lat', 'must be a number');
        }
        if (!is_int($lng) && !is_float($lng)) {
            throw new ResponseMappingException($path . '.lng', 'must be a number');
        }

        return new GeoPoint((float) $lat, (float) $lng);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredPointName(array $data, string $path): PointName
    {
        $name = CommonResponseHydrator::nullableString($data, 'name', $path);
        if ($name === null || $name === '') {
            throw new ResponseMappingException($path . '.name', 'required non-empty string is missing or invalid');
        }
        try {
            return PointName::fromString($name);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.name', $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function addressDetails(array $data, string $path): ?string
    {
        if (!array_key_exists('address_details', $data) || $data['address_details'] === null) {
            return null;
        }
        if (is_string($data['address_details'])) {
            return $data['address_details'];
        }
        if (is_array($data['address_details'])) {
            try {
                return json_encode($data['address_details'], JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new ResponseMappingException($path . '.address_details', 'must be a string or object', previous: $exception);
            }
        }

        throw new ResponseMappingException($path . '.address_details', 'must be a string, object or null');
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    private static function stringListFlexible(array $data, string $field, string $path): array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return [];
        }
        if (is_string($data[$field])) {
            return [$data[$field]];
        }
        if (!is_array($data[$field]) || !array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a string, JSON array or null');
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
     * @return list<string>
     */
    private static function temperatureList(array $data, string $field, string $path): array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return [];
        }
        if (!is_array($data[$field]) || !array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a JSON array or null');
        }

        $result = [];
        foreach ($data[$field] as $index => $value) {
            if (is_string($value)) {
                $result[] = $value;
                continue;
            }
            if (is_int($value) || is_float($value)) {
                $result[] = (string) $value;
                continue;
            }
            throw new ResponseMappingException(sprintf('%s.%s[%d]', $path, $field, $index), 'must be a string or number');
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

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableBool(array $data, string $field, string $path): ?bool
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (!is_bool($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a boolean or null');
        }

        return $data[$field];
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableFloat(array $data, string $field, string $path): ?float
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (is_int($data[$field]) || is_float($data[$field])) {
            return (float) $data[$field];
        }

        throw new ResponseMappingException($path . '.' . $field, 'must be a number or null');
    }
}
