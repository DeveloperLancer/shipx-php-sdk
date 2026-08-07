<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Organization\ContactPerson;
use DevLancer\ShipX\Model\Organization\Organization;
use DevLancer\ShipX\Model\Organization\OrganizationStatistics;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\ValueObject\OrganizationId;

/** @internal Maps ShipX organization JSON payloads to typed models. */
final class OrganizationResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function organization(array $data, string $path = '$'): Organization
    {
        $id = self::requiredOrganizationId($data, $path);
        $name = CommonResponseHydrator::nullableString($data, 'name', $path);
        if ($name === null || $name === '') {
            throw new ResponseMappingException($path . '.name', 'required non-empty string is missing or invalid');
        }

        $addressPayload = self::nullableObject($data, 'address', $path);
        $invoicePayload = self::nullableObject($data, 'invoice_address', $path);
        $contactPayload = self::nullableObject($data, 'contact_person', $path);

        $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);

        return new Organization(
            id: $id,
            name: $name,
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            ownerId: CommonResponseHydrator::nullableInt($data, 'owner_id', $path),
            taxId: CommonResponseHydrator::nullableString($data, 'tax_id', $path),
            bankAccountNumber: CommonResponseHydrator::nullableString($data, 'bank_account_number', $path),
            carriers: self::stringList($data, 'carriers', $path),
            services: self::stringList($data, 'services', $path),
            address: CommonResponseHydrator::address($addressPayload, $path . '.address'),
            invoiceAddress: CommonResponseHydrator::address($invoicePayload, $path . '.invoice_address'),
            contactPerson: self::contactPerson($contactPayload, $path . '.contact_person'),
            createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed> $collection
     *
     * @return PageResult<Organization>
     */
    public static function organizationList(array $collection, string $path = '$'): PageResult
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
            $items[] = self::organization($item, sprintf('%s.items[%d]', $path, $index));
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
     * @param array<string, mixed> $data
     */
    public static function statistics(array $data, string $path = '$'): OrganizationStatistics
    {
        return new OrganizationStatistics(
            toSend: CommonResponseHydrator::requiredInt($data, 'to_send', $path),
            inLogistics: CommonResponseHydrator::requiredInt($data, 'in_logistics', $path),
            delivered: CommonResponseHydrator::requiredInt($data, 'delivered', $path),
        );
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public static function contactPerson(?array $data, string $path): ?ContactPerson
    {
        if ($data === null) {
            return null;
        }

        return new ContactPerson(
            id: CommonResponseHydrator::nullableInt($data, 'id', $path),
            firstName: CommonResponseHydrator::nullableString($data, 'first_name', $path),
            lastName: CommonResponseHydrator::nullableString($data, 'last_name', $path),
            email: CommonResponseHydrator::nullableString($data, 'email', $path),
            phone: CommonResponseHydrator::nullableString($data, 'phone', $path),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredOrganizationId(array $data, string $path): OrganizationId
    {
        $id = CommonResponseHydrator::requiredInt($data, 'id', $path);
        try {
            return OrganizationId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.id', $exception->getMessage(), previous: $exception);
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
                throw new ResponseMappingException(
                    sprintf('%s.%s[%d]', $path, $field, $index),
                    'must be a string',
                );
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
