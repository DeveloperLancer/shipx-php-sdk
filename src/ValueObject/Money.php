<?php

declare(strict_types=1);

namespace DevLancer\ShipX\ValueObject;

use DevLancer\ShipX\Exception\InvalidRequestException;
use JsonSerializable;

/**
 * Monetary amount stored as a normalized decimal string (no float storage).
 *
 * JSON request serialization emits amount as a number (ShipX examples use JSON numbers).
 */
final class Money implements JsonSerializable
{
    private function __construct(
        public readonly string $amount,
        public readonly string $currency,
    ) {
    }

    public static function fromDecimalString(string $amount, string $currency = 'PLN'): self
    {
        $currencyCode = self::normalizeCurrency($currency);

        if (preg_match('/^(?<whole>0|[1-9][0-9]*)(?:\.(?<fraction>[0-9]{1,2}))?$/D', $amount, $matches) !== 1) {
            throw new InvalidRequestException('Money.amount', 'must be a decimal string with at most two fractional digits');
        }

        $normalized = $matches['whole'] . '.' . str_pad($matches['fraction'] ?? '', 2, '0');

        return new self($normalized, $currencyCode);
    }

    public static function fromApi(mixed $amount, ?string $currency = null): self
    {
        $currencyCode = self::normalizeCurrency($currency ?? 'PLN');

        if (is_int($amount)) {
            return self::fromDecimalString(sprintf('%d.00', $amount), $currencyCode);
        }
        if (is_float($amount)) {
            if (!is_finite($amount)) {
                throw new InvalidRequestException('Money.amount', 'must be a finite number');
            }

            return self::fromDecimalString(number_format($amount, 2, '.', ''), $currencyCode);
        }
        if (is_string($amount)) {
            return self::fromDecimalString(trim($amount), $currencyCode);
        }

        throw new InvalidRequestException('Money.amount', 'must be a number or decimal string');
    }

    public function minorUnits(): int
    {
        $parts = explode('.', $this->amount, 2);

        return ((int) $parts[0] * 100) + (int) ($parts[1] ?? '00');
    }

    /**
     * Amount as JSON number for ShipX request bodies (derived from validated minor units).
     */
    public function amountAsNumber(): float
    {
        return $this->minorUnits() / 100;
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    /**
     * @return array{amount: float, currency: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'amount' => $this->amountAsNumber(),
            'currency' => $this->currency,
        ];
    }

    private static function normalizeCurrency(string $currency): string
    {
        $normalized = strtoupper(trim($currency));
        if (preg_match('/^[A-Z]{3}$/D', $normalized) !== 1) {
            throw new InvalidRequestException('Money.currency', 'must be a three-letter currency code');
        }

        return $normalized;
    }
}
