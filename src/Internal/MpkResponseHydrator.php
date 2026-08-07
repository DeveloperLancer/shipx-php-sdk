<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Mpk\Mpk;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\ValueObject\MpkId;

/** @internal Maps ShipX MPK JSON payloads to typed models. */
final class MpkResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function mpk(array $data, string $path = '$'): Mpk
    {
        $name = CommonResponseHydrator::nullableString($data, 'name', $path);
        if ($name === null || $name === '') {
            throw new ResponseMappingException($path . '.name', 'required non-empty string is missing or invalid');
        }
        $description = CommonResponseHydrator::nullableString($data, 'description', $path);
        if ($description === null) {
            throw new ResponseMappingException($path . '.description', 'required string is missing or invalid');
        }

        $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);

        return new Mpk(
            id: self::requiredMpkId($data, $path),
            name: $name,
            description: $description,
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed> $collection
     *
     * @return PageResult<Mpk>
     */
    public static function mpkList(array $collection, string $path = '$'): PageResult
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
            $items[] = self::mpk($item, sprintf('%s.items[%d]', $path, $index));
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
    private static function requiredMpkId(array $data, string $path): MpkId
    {
        $id = CommonResponseHydrator::requiredInt($data, 'id', $path);
        try {
            return MpkId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.id', $exception->getMessage(), previous: $exception);
        }
    }
}
