<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Label;

/** Binary label payload returned by the ShipX API. */
final class DownloadedLabel
{
    public function __construct(
        public readonly string $content,
        public readonly string $contentType,
        public readonly LabelFormat $format,
        public readonly ?LabelType $type,
        public readonly LabelPayloadKind $kind,
        public readonly ?string $filename = null,
    ) {
    }
}
