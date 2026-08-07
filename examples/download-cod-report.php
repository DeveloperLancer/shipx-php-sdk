<?php

declare(strict_types=1);

/**
 * Example: download COD settlement report (binary bytes).
 *
 * Env:
 *   SHIPX_TOKEN      (required)
 *   SHIPX_ORG_ID     (required)
 *   SHIPX_ENV        (optional: production|sandbox, default sandbox)
 *   SHIPX_COD_START  (optional, Y-m-d, default first day of month)
 *   SHIPX_COD_END    (optional, Y-m-d, default today)
 *   SHIPX_COD_OUT    (optional output path, default ./cod-report.csv)
 *
 * The SDK does not parse CSV rows — write `$report->content` yourself.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use DateTimeImmutable;
use DevLancer\ShipX\Auth\StaticTokenProvider;
use DevLancer\ShipX\Environment\Environment;
use DevLancer\ShipX\Model\Report\CodReportFormat;
use DevLancer\ShipX\Request\CodReportOptions;
use DevLancer\ShipX\ShipXClient;
use DevLancer\ShipX\ValueObject\OrganizationId;

$token = getenv('SHIPX_TOKEN') ?: '';
$orgId = (int) (getenv('SHIPX_ORG_ID') ?: '0');
$envName = getenv('SHIPX_ENV') ?: 'sandbox';
$start = getenv('SHIPX_COD_START') ?: (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
$end = getenv('SHIPX_COD_END') ?: (new DateTimeImmutable('today'))->format('Y-m-d');
$out = getenv('SHIPX_COD_OUT') ?: (__DIR__ . '/cod-report.csv');

if ($token === '' || $orgId < 1) {
    fwrite(STDERR, "Set SHIPX_TOKEN and SHIPX_ORG_ID.\n");
    exit(1);
}

$environment = $envName === 'production' ? Environment::production() : Environment::sandbox();
$client = ShipXClient::create(StaticTokenProvider::fromString($token), $environment, 60.0);

$report = $client->reports()->cod(
    OrganizationId::fromInt($orgId),
    new CodReportOptions(
        new DateTimeImmutable($start),
        new DateTimeImmutable($end),
        CodReportFormat::csv(),
    ),
)->data;

file_put_contents($out, $report->content);
echo sprintf(
    "Wrote %d bytes to %s (content-type=%s filename=%s)\n",
    strlen($report->content),
    $out,
    $report->contentType,
    $report->filename ?? 'n/a',
);
