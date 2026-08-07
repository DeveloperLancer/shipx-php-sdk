<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Environment;

use DevLancer\ShipX\Exception\ConfigurationException;

/** Immutable ShipX API base URL (PL sandbox / production / custom). */
final class Environment
{
    private function __construct(
        public readonly string $id,
        public readonly string $apiBaseUrl,
    ) {
    }

    public static function sandbox(): self
    {
        return new self('sandbox', 'https://sandbox-api-shipx-pl.easypack24.net');
    }

    public static function production(): self
    {
        return new self('production', 'https://api-shipx-pl.easypack24.net');
    }

    public static function custom(string $id, string $apiBaseUrl): self
    {
        if (preg_match('/\A[a-z0-9][a-z0-9._-]{0,63}\z/D', $id) !== 1) {
            throw new ConfigurationException(
                'The custom environment ID must contain 1-64 lowercase ASCII letters, digits, dots, underscores or hyphens.',
            );
        }
        if ($id === 'sandbox' || $id === 'production') {
            throw new ConfigurationException('A custom environment cannot use a reserved official environment ID.');
        }

        return new self($id, self::validateUrl($apiBaseUrl));
    }

    private static function validateUrl(string $url): string
    {
        $parts = parse_url($url);

        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || !is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
        ) {
            throw new ConfigurationException('The API base URL must be an absolute URL.');
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new ConfigurationException('The API base URL cannot contain userinfo or a fragment.');
        }

        if (isset($parts['query'])) {
            throw new ConfigurationException('The API base URL cannot contain a query string.');
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);

        if ($scheme !== 'https' && !($scheme === 'http' && self::isLoopback($host))) {
            throw new ConfigurationException(
                'The API base URL must use HTTPS; HTTP is allowed only for a loopback host.',
            );
        }

        return rtrim($url, '/');
    }

    private static function isLoopback(string $host): bool
    {
        $host = trim($host, '[]');

        if ($host === 'localhost' || $host === '::1') {
            return true;
        }

        $packed = @inet_pton($host);

        return $packed !== false
            && strlen($packed) === 4
            && ord($packed[0]) === 127;
    }
}
