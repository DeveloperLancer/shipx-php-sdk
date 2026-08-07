<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Model\Label\LabelType;

/** Options for single and bulk label downloads. */
final class LabelDownloadOptions
{
    public readonly LabelFormat $format;

    public function __construct(
        ?LabelFormat $format = null,
        public readonly ?LabelType $type = null,
    ) {
        $this->format = $format ?? LabelFormat::pdf();
    }
}
