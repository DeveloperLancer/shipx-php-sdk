<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\DispatchOrder\DispatchOrderStatus;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Query options for listing organization dispatch orders. */
final class DispatchOrderListOptions
{
    /**
     * @param DispatchOrderStatus|string|array<int, DispatchOrderStatus|string>|null $status
     */
    public function __construct(
        public readonly ?Page $page = null,
        public readonly DispatchOrderStatus|string|array|null $status = null,
        public readonly ?TrackingNumber $trackingNumber = null,
    ) {
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        $query = $this->page?->toQuery() ?? [];
        $query['status'] = self::statusWire($this->status);
        $query['tracking_number'] = $this->trackingNumber?->value;

        return $query;
    }

    /**
     * @param DispatchOrderStatus|string|array<int, DispatchOrderStatus|string>|null $status
     */
    private static function statusWire(DispatchOrderStatus|string|array|null $status): ?string
    {
        if ($status === null) {
            return null;
        }
        if ($status instanceof DispatchOrderStatus) {
            return $status->value;
        }
        if (is_string($status)) {
            return $status === '' ? null : $status;
        }
        if ($status === []) {
            return null;
        }

        $parts = [];
        foreach ($status as $item) {
            $parts[] = $item instanceof DispatchOrderStatus ? $item->value : $item;
        }
        $parts = array_values(array_filter(
            $parts,
            static fn (string $value): bool => $value !== '',
        ));

        return $parts === [] ? null : implode(',', $parts);
    }
}
