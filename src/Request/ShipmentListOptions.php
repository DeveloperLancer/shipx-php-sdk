<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Model\Shipment\ShipmentStatus;
use DevLancer\ShipX\Pagination\Page;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Query options for listing organization shipments. */
final class ShipmentListOptions
{
    private const ACCEPT_LANGUAGES = ['pl_PL', 'en_GB', 'keys'];

    public function __construct(
        public readonly ?Page $page = null,
        public readonly ?ShipmentStatus $status = null,
        public readonly ?TrackingNumber $trackingNumber = null,
        public readonly ?Service $service = null,
        public readonly ?string $reference = null,
        public readonly ?ShipmentId $id = null,
        public readonly ?string $acceptLanguage = null,
    ) {
        if ($this->acceptLanguage !== null && !in_array($this->acceptLanguage, self::ACCEPT_LANGUAGES, true)) {
            throw new InvalidRequestException(
                'ShipmentListOptions.acceptLanguage',
                'must be one of: pl_PL, en_GB, keys',
            );
        }
    }

    /**
     * @return array<string, scalar>
     */
    public function toQuery(): array
    {
        $query = $this->page?->toQuery() ?? [];
        if ($this->status !== null) {
            $query['status'] = $this->status->value;
        }
        if ($this->trackingNumber !== null) {
            $query['tracking_number'] = $this->trackingNumber->value;
        }
        if ($this->service !== null) {
            $query['service'] = $this->service->value;
        }
        if ($this->reference !== null) {
            $query['reference'] = $this->reference;
        }
        if ($this->id !== null) {
            $query['id'] = $this->id->value;
        }

        return $query;
    }
}
