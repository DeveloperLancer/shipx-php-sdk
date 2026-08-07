<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Serialization;

use DateTimeInterface;
use DevLancer\ShipX\Exception\SerializationException;
use DevLancer\ShipX\Model\ExtensibleEnum;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\ValueObject\IntId;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\PointName;
use DevLancer\ShipX\ValueObject\TrackingNumber;
use JsonSerializable;
use Stringable;

/** Converts request DTOs (or raw arrays) into JSON-serializable arrays. */
final class RequestNormalizer
{
    /**
     * @param RequestDtoInterface|array<mixed> $payload
     *
     * @return array<mixed>
     */
    public function normalize(RequestDtoInterface|array $payload): array
    {
        $normalized = $this->normalizeValue(
            $payload instanceof RequestDtoInterface ? $payload->jsonSerialize() : $payload,
            '$',
        );

        if (!is_array($normalized)) {
            throw new SerializationException('Request payload must normalize to an array.');
        }

        return $normalized;
    }

    private function normalizeValue(mixed $value, string $path): mixed
    {
        if ($value instanceof Money) {
            return $value->jsonSerialize();
        }
        if ($value instanceof IntId || $value instanceof TrackingNumber || $value instanceof PointName || $value instanceof ExtensibleEnum) {
            return (string) $value;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }
        if ($value instanceof RequestDtoInterface || $value instanceof JsonSerializable) {
            return $this->normalizeValue($value->jsonSerialize(), $path);
        }
        if ($value instanceof Stringable) {
            return (string) $value;
        }
        if (is_array($value)) {
            if (array_is_list($value)) {
                $result = [];
                foreach ($value as $index => $item) {
                    $result[] = $this->normalizeValue($item, sprintf('%s[%d]', $path, $index));
                }

                return $result;
            }

            $result = [];
            foreach ($value as $name => $item) {
                if (!is_string($name)) {
                    throw new SerializationException(sprintf('Unsupported non-string object key at "%s".', $path));
                }
                $result[$name] = $this->normalizeValue($item, $path . '.' . $name);
            }

            return $result;
        }
        if ($value === null || is_scalar($value)) {
            return $value;
        }

        throw new SerializationException(sprintf('Unsupported request value at "%s".', $path));
    }
}
