<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Serialization;

use DevLancer\ShipX\Internal\ContentDispositionParser;
use DevLancer\ShipX\Model\Label\DownloadedLabel;
use DevLancer\ShipX\Model\Label\LabelFormat;
use DevLancer\ShipX\Model\Label\LabelPayloadKind;
use DevLancer\ShipX\Model\Label\LabelType;
use DevLancer\ShipX\Model\Report\DownloadedReport;
use Psr\Http\Message\ResponseInterface;

/** Decodes successful binary bodies and maps API failures to typed exceptions. */
final class BinaryResponseDecoder
{
    public function __construct(private readonly ApiExceptionFactory $apiExceptions = new ApiExceptionFactory())
    {
    }

    public function decode(
        ResponseInterface $response,
        string $operationId,
        LabelFormat $requestedFormat,
        ?LabelType $type,
    ): DownloadedLabel {
        $decoded = $this->decodeSuccessfulBinary($response, $operationId);

        return new DownloadedLabel(
            content: $decoded['content'],
            contentType: $decoded['contentType'],
            format: $requestedFormat,
            type: $type,
            kind: self::detectKind($decoded['content'], $decoded['contentType'], $requestedFormat),
            filename: $decoded['filename'],
        );
    }

    public function decodeBinary(ResponseInterface $response, string $operationId): DownloadedReport
    {
        $decoded = $this->decodeSuccessfulBinary($response, $operationId);

        return new DownloadedReport(
            content: $decoded['content'],
            contentType: $decoded['contentType'],
            filename: $decoded['filename'],
        );
    }

    /**
     * @return array{content: string, contentType: string, filename: ?string}
     */
    private function decodeSuccessfulBinary(ResponseInterface $response, string $operationId): array
    {
        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            throw $this->apiExceptions->fromResponse($response, $operationId);
        }

        return [
            'content' => (string) $response->getBody(),
            'contentType' => self::contentType($response),
            'filename' => ContentDispositionParser::filename($response->getHeaderLine('Content-Disposition')),
        ];
    }

    private static function contentType(ResponseInterface $response): string
    {
        $raw = $response->getHeaderLine('Content-Type');
        if ($raw === '') {
            return 'application/octet-stream';
        }
        $parts = explode(';', $raw, 2);

        return strtolower(trim($parts[0]));
    }

    private static function detectKind(string $content, string $contentType, LabelFormat $requestedFormat): LabelPayloadKind
    {
        if (str_starts_with($content, '%PDF')) {
            return LabelPayloadKind::pdf();
        }
        if (str_starts_with($content, "PK\x03\x04")) {
            return LabelPayloadKind::zip();
        }
        if (str_contains($contentType, 'pdf')) {
            return LabelPayloadKind::pdf();
        }
        if (str_contains($contentType, 'zip')) {
            return LabelPayloadKind::zip();
        }
        if ($requestedFormat->value === 'zpl') {
            return LabelPayloadKind::zpl();
        }
        if ($requestedFormat->value === 'epl') {
            return LabelPayloadKind::epl();
        }

        return LabelPayloadKind::unknown();
    }
}
