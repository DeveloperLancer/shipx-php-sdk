<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DateTimeImmutable;
use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Common\Address;
use DevLancer\ShipX\Model\Common\Peer;
use DevLancer\ShipX\Model\CountryCode;
use DevLancer\ShipX\ValueObject\Money;

/** @internal Shared response mapping helpers for common ShipX shapes. */
final class CommonResponseHydrator
{
    /**
     * @param array<string, mixed>|null $payload
     */
    public static function address(?array $payload, string $path = '$'): ?Address
    {
        if ($payload === null) {
            return null;
        }

        return new Address(
            id: self::nullableInt($payload, 'id', $path),
            street: self::nullableString($payload, 'street', $path),
            buildingNumber: self::nullableString($payload, 'building_number', $path),
            line1: self::nullableString($payload, 'line1', $path),
            line2: self::nullableString($payload, 'line2', $path),
            city: self::nullableString($payload, 'city', $path),
            postCode: self::nullableString($payload, 'post_code', $path),
            countryCode: self::nullableString($payload, 'country_code', $path),
        );
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    public static function peer(?array $payload, string $path = '$'): ?Peer
    {
        if ($payload === null) {
            return null;
        }

        $addressPayload = $payload['address'] ?? null;
        if ($addressPayload !== null && !is_array($addressPayload)) {
            throw new ResponseMappingException($path . '.address', 'must be an object or null');
        }
        /** @var array<string, mixed>|null $addressPayload */

        return new Peer(
            id: self::nullableInt($payload, 'id', $path),
            name: self::nullableString($payload, 'name', $path),
            companyName: self::nullableString($payload, 'company_name', $path),
            firstName: self::nullableString($payload, 'first_name', $path),
            lastName: self::nullableString($payload, 'last_name', $path),
            email: self::nullableString($payload, 'email', $path),
            phone: self::nullableString($payload, 'phone', $path),
            address: self::address($addressPayload, $path . '.address'),
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function money(array $payload, string $path = '$'): Money
    {
        if (!array_key_exists('amount', $payload)) {
            throw new ResponseMappingException($path . '.amount', 'required');
        }
        $currency = self::nullableString($payload, 'currency', $path) ?? 'PLN';

        try {
            return Money::fromApi($payload['amount'], $currency);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path, $exception->getMessage(), previous: $exception);
        }
    }

    public static function dateTime(string $value, string $path = '$'): DateTimeImmutable
    {
        return DateTimeParser::parse($value, $path);
    }

    public static function countryCode(string $value, string $path = '$'): CountryCode
    {
        $normalized = strtoupper(trim($value));
        if ($normalized === '') {
            throw new ResponseMappingException($path, 'country code cannot be empty');
        }

        return CountryCode::fromString($normalized);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{count: int, page: int, per_page: int, href: ?string, total_pages: ?int}
     */
    public static function pageMeta(array $payload, string $path = '$'): array
    {
        return [
            'count' => self::requiredInt($payload, 'count', $path),
            'page' => self::requiredInt($payload, 'page', $path),
            'per_page' => self::requiredInt($payload, 'per_page', $path),
            'href' => self::nullableString($payload, 'href', $path),
            'total_pages' => self::nullableInt($payload, 'total_pages', $path),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function requiredInt(array $payload, string $field, string $path): int
    {
        if (!array_key_exists($field, $payload) || !is_int($payload[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'required integer is missing or invalid');
        }

        return $payload[$field];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function nullableInt(array $payload, string $field, string $path): ?int
    {
        if (!array_key_exists($field, $payload) || $payload[$field] === null) {
            return null;
        }
        if (!is_int($payload[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be an integer or null');
        }

        return $payload[$field];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function nullableString(array $payload, string $field, string $path): ?string
    {
        if (!array_key_exists($field, $payload) || $payload[$field] === null) {
            return null;
        }
        if (!is_string($payload[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a string or null');
        }

        return $payload[$field];
    }
}
