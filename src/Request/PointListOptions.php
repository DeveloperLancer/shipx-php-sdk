<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DateTimeInterface;
use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Point\GeoPoint;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\Validation\RequestValidator;

/** Query options for GET /v1/points. */
final class PointListOptions
{
    private const SORT_BY = ['name', 'distance_to_relative_point', 'status'];
    private const SORT_ORDER = ['asc', 'desc'];

    /**
     * @param string|list<string>|null $name
     * @param string|list<string>|null $type
     * @param string|list<string>|null $functions
     * @param array<int, string>       $fields
     * @param string|list<string>|null $supportedLockerTemperatures
     */
    public function __construct(
        public readonly ?Page $page = null,
        public readonly string|array|null $name = null,
        public readonly string|array|null $type = null,
        public readonly string|array|null $functions = null,
        public readonly ?int $partnerId = null,
        public readonly ?bool $isNext = null,
        public readonly ?bool $paymentAvailable = null,
        public readonly ?bool $location247 = null,
        public readonly ?bool $virtual = null,
        public readonly ?string $postCode = null,
        public readonly ?string $city = null,
        public readonly ?string $province = null,
        public readonly ?DateTimeInterface $updatedFrom = null,
        public readonly ?DateTimeInterface $updatedTo = null,
        public readonly ?GeoPoint $relativePoint = null,
        public readonly ?string $relativePostCode = null,
        public readonly ?int $maxDistance = null,
        public readonly ?int $limit = null,
        public readonly ?string $sortBy = null,
        public readonly ?string $sortOrder = null,
        public readonly array $fields = [],
        public readonly string|array|null $supportedLockerTemperatures = null,
    ) {
        if ($this->page !== null && $this->page->perPage > 500) {
            throw new InvalidRequestException('PointListOptions.page.perPage', 'must be between 1 and 500');
        }
        if ($this->maxDistance !== null) {
            RequestValidator::integerRange($this->maxDistance, 1, 50000, 'PointListOptions.maxDistance');
        }
        if ($this->sortBy !== null && !in_array($this->sortBy, self::SORT_BY, true)) {
            throw new InvalidRequestException(
                'PointListOptions.sortBy',
                'must be one of: name, distance_to_relative_point, status',
            );
        }
        if ($this->sortOrder !== null && !in_array($this->sortOrder, self::SORT_ORDER, true)) {
            throw new InvalidRequestException('PointListOptions.sortOrder', 'must be one of: asc, desc');
        }
        if (!array_is_list($this->fields)) {
            throw new InvalidRequestException('PointListOptions.fields', 'must be a list');
        }
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        $query = $this->page?->toQuery() ?? [];
        $query['name'] = self::csv($this->name);
        $query['type'] = self::csv($this->type);
        $query['functions'] = self::csv($this->functions);
        $query['partner_id'] = $this->partnerId;
        $query['is_next'] = self::boolWire($this->isNext);
        $query['payment_available'] = self::boolWire($this->paymentAvailable);
        $query['location_247'] = self::boolWire($this->location247);
        $query['virtual'] = self::boolWire($this->virtual);
        $query['post_code'] = $this->postCode;
        $query['city'] = $this->city;
        $query['province'] = $this->province;
        $query['updated_from'] = $this->updatedFrom?->format(DATE_ATOM);
        $query['updated_to'] = $this->updatedTo?->format(DATE_ATOM);
        $query['relative_point'] = $this->relativePoint === null
            ? null
            : $this->relativePoint->latitude . ',' . $this->relativePoint->longitude;
        $query['relative_post_code'] = $this->relativePostCode;
        $query['max_distance'] = $this->maxDistance;
        $query['limit'] = $this->limit;
        $query['sort_by'] = $this->sortBy;
        $query['sort_order'] = $this->sortOrder;
        $query['fields'] = $this->fields === [] ? null : self::csv($this->fields);
        $query['supported_locker_temperatures'] = self::csv($this->supportedLockerTemperatures);

        return $query;
    }

    private static function boolWire(?bool $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value ? 'true' : 'false';
    }

    /**
     * @param string|list<string>|null $value
     */
    private static function csv(string|array|null $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_string($value)) {
            return $value === '' ? null : $value;
        }
        if ($value === []) {
            return null;
        }

        return implode(',', $value);
    }
}
