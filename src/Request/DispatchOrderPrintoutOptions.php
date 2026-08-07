<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\Label\LabelFormat;

/** Query options for dispatch-order printouts (PDF only upstream). */
final class DispatchOrderPrintoutOptions
{
    public readonly LabelFormat $format;

    public function __construct(?LabelFormat $format = null)
    {
        $this->format = $format ?? LabelFormat::pdf();
    }

    /**
     * @return array{format: string}
     */
    public function toQuery(): array
    {
        // Upstream docs use format=Pdf (capital P).
        return ['format' => ucfirst($this->format->toWire())];
    }
}
