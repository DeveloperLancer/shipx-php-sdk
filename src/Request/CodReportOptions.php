<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DateTimeInterface;
use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Report\CodReportFormat;

/** Required query options for GET .../reports/cod. */
final class CodReportOptions
{
    public function __construct(
        public readonly DateTimeInterface $startDate,
        public readonly DateTimeInterface $endDate,
        public readonly CodReportFormat $format,
    ) {
        if ($this->startDate->format('Y-m-d') > $this->endDate->format('Y-m-d')) {
            throw new InvalidRequestException(
                'CodReportOptions.startDate',
                'must be on or before endDate',
            );
        }
    }

    /**
     * @return array{start_date: string, end_date: string, format: string}
     */
    public function toQuery(): array
    {
        return [
            'start_date' => $this->startDate->format('Y-m-d'),
            'end_date' => $this->endDate->format('Y-m-d'),
            'format' => $this->format->value,
        ];
    }
}
