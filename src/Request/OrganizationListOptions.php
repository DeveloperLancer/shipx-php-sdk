<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Pagination\Page;

/** Optional query/header parameters for listing organizations. */
final class OrganizationListOptions
{
    private const ACCEPT_LANGUAGES = ['pl_PL', 'en_GB', 'keys'];

    public function __construct(
        public readonly ?Page $page = null,
        public readonly ?string $acceptLanguage = null,
    ) {
        if ($this->acceptLanguage !== null && !in_array($this->acceptLanguage, self::ACCEPT_LANGUAGES, true)) {
            throw new InvalidRequestException(
                'OrganizationListOptions.acceptLanguage',
                'must be one of: pl_PL, en_GB, keys',
            );
        }
    }
}
