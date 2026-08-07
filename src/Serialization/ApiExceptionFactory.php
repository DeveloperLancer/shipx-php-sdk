<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Serialization;

use DevLancer\ShipX\Exception\ApiException;
use DevLancer\ShipX\Exception\AuthenticationException;
use DevLancer\ShipX\Exception\AuthorizationException;
use DevLancer\ShipX\Exception\BadRequestException;
use DevLancer\ShipX\Exception\ErrorDetail;
use DevLancer\ShipX\Exception\InvalidActionException;
use DevLancer\ShipX\Exception\NotFoundException;
use DevLancer\ShipX\Exception\ServerException;
use DevLancer\ShipX\Exception\ValidationException;
use JsonException;
use Psr\Http\Message\ResponseInterface;

/** Maps ShipX JSON error bodies to typed ApiException subclasses. */
final class ApiExceptionFactory
{
    public function fromResponse(ResponseInterface $response, string $operationId): ApiException
    {
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $payload = $this->decodeProblem($body);
        $validProblem = $payload !== null;
        $error = $payload === null ? null : $this->stringOrNull($payload['error'] ?? null);
        $message = $payload === null
            ? sprintf('The API returned HTTP %d with an invalid error payload.', $status)
            : ($this->stringOrNull($payload['description'] ?? null)
                ?? sprintf('The API returned HTTP %d.', $status));
        $details = $payload === null ? [] : $this->details($payload['details'] ?? null);
        $headers = $this->safeHeaders($response);
        $requestId = $response->getHeaderLine('X-Request-ID');
        if ($requestId === '') {
            $requestId = null;
        }

        $arguments = [
            $status,
            $error,
            $message,
            $details,
            $headers,
            $requestId,
            $operationId,
            $validProblem ? null : $this->redactedExcerpt($body),
        ];

        return match (true) {
            $error === 'validation_failed' => new ValidationException(...$arguments),
            $error === 'resource_not_found' => new NotFoundException(...$arguments),
            $error === 'access_forbidden', $error === 'token_invalid' => new AuthorizationException(...$arguments),
            $error === 'invalid_action' => new InvalidActionException(...$arguments),
            $error === 'invalid_parameter', $error === 'uknown_tracking_number', $error === 'offer_expired' => new BadRequestException(...$arguments),
            $status === 401 => new AuthenticationException(...$arguments),
            $status === 403 => new AuthorizationException(...$arguments),
            $status === 404 => new NotFoundException(...$arguments),
            $status === 400 => new BadRequestException(...$arguments),
            $status >= 500 && $status <= 599 => new ServerException(...$arguments),
            default => new ApiException(...$arguments),
        };
    }

    /** @return array<string, mixed>|null */
    private function decodeProblem(string $body): ?array
    {
        if ($body === '') {
            return null;
        }
        try {
            $decoded = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (!is_array($decoded) || array_is_list($decoded)) {
            return null;
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /** @return list<ErrorDetail> */
    private function details(mixed $raw): array
    {
        if (!is_array($raw) || array_is_list($raw)) {
            return [];
        }

        $details = [];
        foreach ($raw as $field => $codes) {
            if (!is_string($field) || $field === '') {
                continue;
            }
            if (!is_array($codes)) {
                continue;
            }
            $normalized = [];
            foreach ($codes as $code) {
                if (is_string($code) && $code !== '') {
                    $normalized[] = $code;
                }
            }
            if ($normalized === []) {
                continue;
            }
            $details[] = new ErrorDetail($field, $normalized);
        }

        return $details;
    }

    /** @return array<string, list<string>> */
    private function safeHeaders(ResponseInterface $response): array
    {
        $safe = [];
        foreach (['Content-Type', 'X-Request-ID'] as $name) {
            $values = $response->getHeader($name);
            if ($values !== []) {
                $safe[$name] = array_values($values);
            }
        }

        return $safe;
    }

    private function redactedExcerpt(string $body): ?string
    {
        if ($body === '') {
            return null;
        }
        $excerpt = substr($body, 0, 256);
        $excerpt = preg_replace('/Bearer\s+[^\s"\']+/i', 'Bearer [redacted]', $excerpt) ?? '[redacted]';
        $excerpt = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[redacted-email]', $excerpt) ?? '[redacted]';

        return $excerpt;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
