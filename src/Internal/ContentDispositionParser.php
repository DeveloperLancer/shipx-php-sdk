<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Internal;

/** Best-effort Content-Disposition filename extraction. */
final class ContentDispositionParser
{
    public static function filename(?string $header): ?string
    {
        if ($header === null || trim($header) === '') {
            return null;
        }

        if (preg_match("/filename\\*=(?:UTF-8''|utf-8'')([^;]+)/i", $header, $matches) === 1) {
            $decoded = rawurldecode(trim($matches[1], " \t\"'"));
            if ($decoded !== '') {
                return $decoded;
            }
        }

        if (preg_match('/filename="((?:\\\\.|[^"\\\\])*)"/i', $header, $matches) === 1) {
            $name = stripcslashes($matches[1]);
            if ($name !== '') {
                return $name;
            }
        }

        if (preg_match('/filename=([^;\\s]+)/i', $header, $matches) === 1) {
            $name = trim($matches[1], " \t\"'");
            if ($name !== '') {
                return $name;
            }
        }

        return null;
    }
}
