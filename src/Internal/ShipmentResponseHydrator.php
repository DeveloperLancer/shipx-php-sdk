<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Exception\ResponseMappingException;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\CustomAttributes;
use DevLancer\ShipX\Model\Shipment\Dimensions;
use DevLancer\ShipX\Model\Shipment\Offer;
use DevLancer\ShipX\Model\Shipment\OfferStatus;
use DevLancer\ShipX\Model\Shipment\Parcel;
use DevLancer\ShipX\Model\Shipment\ParcelTemplate;
use DevLancer\ShipX\Model\Shipment\SendingMethod;
use DevLancer\ShipX\Model\Shipment\Shipment;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\Model\Shipment\Transaction;
use DevLancer\ShipX\Model\Shipment\TransactionStatus;
use DevLancer\ShipX\Model\Shipment\Weight;
use DevLancer\ShipX\Pagination\PageResult;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\OfferId;
use DevLancer\ShipX\ValueObject\PointName;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** @internal Maps ShipX shipment JSON payloads to typed models. */
final class ShipmentResponseHydrator
{
    /**
     * @param array<string, mixed> $data
     */
    public static function shipment(array $data, string $path = '$'): Shipment
    {
        $statusRaw = CommonResponseHydrator::nullableString($data, 'status', $path);
        if ($statusRaw === null || $statusRaw === '') {
            throw new ResponseMappingException($path . '.status', 'required non-empty string is missing or invalid');
        }

        $cod = self::nullableMoney($data, 'cod', $path);
        $insurance = self::nullableMoney($data, 'insurance', $path);
        $sender = self::nullableObject($data, 'sender', $path);
        $receiver = self::nullableObject($data, 'receiver', $path);
        $selectedOffer = self::nullableObject($data, 'selected_offer', $path);
        $customAttributes = self::nullableObject($data, 'custom_attributes', $path);
        $createdAt = CommonResponseHydrator::nullableString($data, 'created_at', $path);
        $updatedAt = CommonResponseHydrator::nullableString($data, 'updated_at', $path);
        $serviceRaw = CommonResponseHydrator::nullableString($data, 'service', $path);
        $sendingMethodRaw = CommonResponseHydrator::nullableString($data, 'sending_method', $path);

        return new Shipment(
            id: self::requiredShipmentId($data, $path),
            status: ShipmentStatus::fromString($statusRaw),
            href: CommonResponseHydrator::nullableString($data, 'href', $path),
            trackingNumber: self::nullableTrackingNumber($data, 'tracking_number', $path),
            returnTrackingNumber: self::nullableTrackingNumber($data, 'return_tracking_number', $path),
            service: $serviceRaw === null ? null : Service::fromString($serviceRaw),
            reference: CommonResponseHydrator::nullableString($data, 'reference', $path),
            isReturn: self::nullableBool($data, 'is_return', $path) ?? false,
            applicationId: CommonResponseHydrator::nullableInt($data, 'application_id', $path),
            createdById: CommonResponseHydrator::nullableInt($data, 'created_by_id', $path),
            externalCustomerId: CommonResponseHydrator::nullableString($data, 'external_customer_id', $path),
            sendingMethod: $sendingMethodRaw === null ? null : SendingMethod::fromString($sendingMethodRaw),
            endOfWeekCollection: self::nullableBool($data, 'end_of_week_collection', $path),
            comments: CommonResponseHydrator::nullableString($data, 'comments', $path),
            mpk: CommonResponseHydrator::nullableString($data, 'mpk', $path),
            additionalServices: self::stringList($data, 'additional_services', $path),
            customAttributes: self::customAttributes($customAttributes, $path . '.custom_attributes'),
            cod: $cod,
            insurance: $insurance,
            sender: CommonResponseHydrator::peer($sender, $path . '.sender'),
            receiver: CommonResponseHydrator::peer($receiver, $path . '.receiver'),
            selectedOffer: self::offer($selectedOffer, $path . '.selected_offer'),
            offers: self::offerList($data, 'offers', $path),
            transactions: self::transactionList($data, 'transactions', $path),
            parcels: self::parcelList($data, 'parcels', $path),
            createdAt: $createdAt === null ? null : CommonResponseHydrator::dateTime($createdAt, $path . '.created_at'),
            updatedAt: $updatedAt === null ? null : CommonResponseHydrator::dateTime($updatedAt, $path . '.updated_at'),
        );
    }

    /**
     * @param array<string, mixed> $collection
     *
     * @return PageResult<Shipment>
     */
    public static function shipmentList(array $collection, string $path = '$'): PageResult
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
            $items[] = self::shipment($item, sprintf('%s.items[%d]', $path, $index));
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
    public static function customAttributes(?array $data, string $path): ?CustomAttributes
    {
        if ($data === null) {
            return null;
        }

        $target = CommonResponseHydrator::nullableString($data, 'target_point', $path);
        $dropoff = CommonResponseHydrator::nullableString($data, 'dropoff_point', $path);
        $sending = CommonResponseHydrator::nullableString($data, 'sending_method', $path);

        return new CustomAttributes(
            targetPoint: self::nullablePointName($target, $path . '.target_point'),
            dropoffPoint: self::nullablePointName($dropoff, $path . '.dropoff_point'),
            sendingMethod: $sending === null ? null : SendingMethod::fromString($sending),
        );
    }

    /**
     * @param array<string, mixed>|null $data
     */
    public static function offer(?array $data, string $path): ?Offer
    {
        if ($data === null) {
            return null;
        }

        $statusRaw = CommonResponseHydrator::nullableString($data, 'status', $path);
        $serviceRaw = self::nullableServiceId($data, 'service', $path);
        $carrierRaw = self::nullableCarrierId($data, 'carrier', $path);

        return new Offer(
            id: self::requiredOfferId($data, $path),
            status: $statusRaw === null ? null : OfferStatus::fromString($statusRaw),
            rate: self::nullableScalarString($data, 'rate', $path),
            currency: CommonResponseHydrator::nullableString($data, 'currency', $path),
            service: $serviceRaw === null ? null : Service::fromString($serviceRaw),
            carrier: $carrierRaw,
            unavailabilityReasons: self::stringList($data, 'unavailability_reasons', $path),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableServiceId(array $data, string $field, string $path): ?string
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (is_string($data[$field])) {
            return $data[$field];
        }
        if (is_array($data[$field]) && !array_is_list($data[$field])) {
            /** @var array<string, mixed> $object */
            $object = $data[$field];
            $id = CommonResponseHydrator::nullableString($object, 'id', $path . '.' . $field);

            return $id;
        }

        throw new ResponseMappingException($path . '.' . $field, 'must be a string, object or null');
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function nullableCarrierId(array $data, string $field, string $path): ?string
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (is_string($data[$field])) {
            return $data[$field];
        }
        if (is_array($data[$field]) && !array_is_list($data[$field])) {
            /** @var array<string, mixed> $object */
            $object = $data[$field];

            return CommonResponseHydrator::nullableString($object, 'id', $path . '.' . $field)
                ?? CommonResponseHydrator::nullableString($object, 'name', $path . '.' . $field);
        }

        throw new ResponseMappingException($path . '.' . $field, 'must be a string, object or null');
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function parcel(array $data, string $path): Parcel
    {
        $templateRaw = CommonResponseHydrator::nullableString($data, 'template', $path);
        $dimensions = self::nullableObject($data, 'dimensions', $path);
        $weight = self::nullableObject($data, 'weight', $path);
        $id = $data['id'] ?? null;
        $idString = null;
        if (is_string($id) || is_int($id)) {
            $idString = (string) $id;
        } elseif ($id !== null) {
            throw new ResponseMappingException($path . '.id', 'must be a string, integer or null');
        }

        return new Parcel(
            id: $idString,
            template: $templateRaw === null ? null : ParcelTemplate::fromString($templateRaw),
            dimensions: $dimensions === null ? null : self::dimensions($dimensions, $path . '.dimensions'),
            weight: $weight === null ? null : self::weight($weight, $path . '.weight'),
            isNonStandard: self::nullableBool($data, 'is_non_standard', $path),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function dimensions(array $data, string $path): Dimensions
    {
        return new Dimensions(
            length: self::nullableScalarString($data, 'length', $path),
            width: self::nullableScalarString($data, 'width', $path),
            height: self::nullableScalarString($data, 'height', $path),
            unit: CommonResponseHydrator::nullableString($data, 'unit', $path),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function weight(array $data, string $path): Weight
    {
        return new Weight(
            amount: self::nullableScalarString($data, 'amount', $path),
            unit: CommonResponseHydrator::nullableString($data, 'unit', $path),
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredShipmentId(array $data, string $path): ShipmentId
    {
        $id = CommonResponseHydrator::requiredInt($data, 'id', $path);
        try {
            return ShipmentId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.id', $exception->getMessage(), previous: $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function requiredOfferId(array $data, string $path): OfferId
    {
        $id = CommonResponseHydrator::requiredInt($data, 'id', $path);
        try {
            return OfferId::fromInt($id);
        } catch (InvalidRequestException $exception) {
            throw new ResponseMappingException($path . '.id', $exception->getMessage(), previous: $exception);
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

    private static function nullablePointName(?string $value, string $path): ?PointName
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
     * @return list<Offer>
     */
    private static function offerList(array $data, string $field, string $path): array
    {
        $list = self::normalizeListField($data, $field, $path);
        $result = [];
        foreach ($list as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s.%s[%d]', $path, $field, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $offer = self::offer($item, sprintf('%s.%s[%d]', $path, $field, $index));
            if ($offer !== null) {
                $result[] = $offer;
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<Transaction>
     */
    private static function transactionList(array $data, string $field, string $path): array
    {
        $list = self::normalizeListField($data, $field, $path);
        $result = [];
        foreach ($list as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s.%s[%d]', $path, $field, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $statusRaw = CommonResponseHydrator::nullableString($item, 'status', sprintf('%s.%s[%d]', $path, $field, $index));
            $result[] = new Transaction(
                id: CommonResponseHydrator::nullableInt($item, 'id', sprintf('%s.%s[%d]', $path, $field, $index)),
                status: $statusRaw === null ? null : TransactionStatus::fromString($statusRaw),
            );
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<Parcel>
     */
    private static function parcelList(array $data, string $field, string $path): array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return [];
        }
        $raw = $data[$field];
        if (is_array($raw) && !array_is_list($raw)) {
            /** @var array<string, mixed> $raw */
            return [self::parcel($raw, $path . '.' . $field)];
        }
        if (!is_array($raw) || !array_is_list($raw)) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a JSON array, object or null');
        }

        $result = [];
        foreach ($raw as $index => $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new ResponseMappingException(sprintf('%s.%s[%d]', $path, $field, $index), 'must be an object');
            }
            /** @var array<string, mixed> $item */
            $result[] = self::parcel($item, sprintf('%s.%s[%d]', $path, $field, $index));
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<mixed>
     */
    private static function normalizeListField(array $data, string $field, string $path): array
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return [];
        }
        if (!is_array($data[$field]) || !array_is_list($data[$field])) {
            throw new ResponseMappingException($path . '.' . $field, 'must be a JSON array or null');
        }

        return $data[$field];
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
    private static function nullableScalarString(array $data, string $field, string $path): ?string
    {
        if (!array_key_exists($field, $data) || $data[$field] === null) {
            return null;
        }
        if (is_string($data[$field])) {
            return $data[$field];
        }
        if (is_int($data[$field]) || is_float($data[$field])) {
            return (string) $data[$field];
        }

        throw new ResponseMappingException($path . '.' . $field, 'must be a string, number or null');
    }
}
