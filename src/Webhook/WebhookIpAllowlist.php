<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Webhook;

/**
 * IPv4 allowlist helper for ShipX webhook source addresses.
 *
 * Integrators should call this from their HTTP endpoint; the SDK does not
 * provide middleware or a webhook server.
 */
final class WebhookIpAllowlist
{
    public const CIDR = '91.216.25.0/24';

    private function __construct()
    {
    }

    public static function contains(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        [$subnet, $bitsRaw] = explode('/', self::CIDR, 2);
        $bits = (int) $bitsRaw;
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $mask = -1 << (32 - $bits);

        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}
