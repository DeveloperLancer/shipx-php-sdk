<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Exception;

/** An optional Composer package required for a factory is not installed. */
final class MissingOptionalDependencyException extends ConfigurationException
{
    public static function forPackage(string $package, string $feature, string $installHint): self
    {
        return new self(sprintf(
            'Optional package "%s" is required for %s. Install it with: %s',
            $package,
            $feature,
            $installHint,
        ));
    }
}
