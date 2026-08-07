<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\ServiceCatalog\AdditionalServiceDefinition;
use DevLancer\ShipX\Model\ServiceCatalog\ServiceDefinition;

/** @internal Maps GET /v1/services JSON array. */
final class ServiceCatalogHydrator
{
    /**
     * @param list<mixed> $items
     *
     * @return list<ServiceDefinition>
     */
    public static function serviceList(array $items, string $path = '$'): array
    {
        $result = [];
        foreach ($items as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s[%d]', $path, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $itemPath = sprintf('%s[%d]', $path, $index);
            $id = CommonResponseHydrator::nullableString($item, 'id', $itemPath);
            $name = CommonResponseHydrator::nullableString($item, 'name', $itemPath);
            $description = CommonResponseHydrator::nullableString($item, 'description', $itemPath);
            if ($id === null || $id === '') {
                throw new ResponseMappingException($itemPath . '.id', 'required non-empty string is missing or invalid');
            }
            if ($name === null) {
                throw new ResponseMappingException($itemPath . '.name', 'required string is missing or invalid');
            }
            if ($description === null) {
                throw new ResponseMappingException($itemPath . '.description', 'required string is missing or invalid');
            }
            $result[] = new ServiceDefinition(
                id: Service::fromString($id),
                name: $name,
                description: $description,
                additionalServices: self::additionalList($item, 'additional_services', $itemPath),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<AdditionalServiceDefinition>
     */
    private static function additionalList(array $data, string $field, string $path): array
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
            $id = CommonResponseHydrator::nullableString($item, 'id', $itemPath);
            $name = CommonResponseHydrator::nullableString($item, 'name', $itemPath);
            $description = CommonResponseHydrator::nullableString($item, 'description', $itemPath);
            if ($id === null || $id === '') {
                throw new ResponseMappingException($itemPath . '.id', 'required non-empty string is missing or invalid');
            }
            if ($name === null || $description === null) {
                throw new ResponseMappingException($itemPath, 'name and description are required');
            }
            $result[] = new AdditionalServiceDefinition($id, $name, $description);
        }

        return $result;
    }
}
