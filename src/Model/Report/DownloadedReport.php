<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Report;

/** Binary report payload (e.g. COD CSV) returned by the ShipX API. */
final class DownloadedReport
{
    public function __construct(
        public readonly string $content,
        public readonly string $contentType,
        public readonly ?string $filename = null,
    ) {
    }
}
