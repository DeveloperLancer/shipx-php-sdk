<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Service;

/** Query options for GET /v1/statuses. */
final class StatusListOptions
{
    private const LANGS = ['pl_PL', 'en_GB'];

    public function __construct(
        public readonly ?string $lang = null,
        public readonly ?Service $shipmentType = null,
    ) {
        if ($this->lang !== null && !in_array($this->lang, self::LANGS, true)) {
            throw new InvalidRequestException('StatusListOptions.lang', 'must be one of: pl_PL, en_GB');
        }
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toQuery(): array
    {
        return [
            'lang' => $this->lang,
            'shipment_type' => $this->shipmentType?->value,
        ];
    }
}
