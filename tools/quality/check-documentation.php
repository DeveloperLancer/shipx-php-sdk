<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$readme = $root . DIRECTORY_SEPARATOR . 'README.md';
$license = $root . DIRECTORY_SEPARATOR . 'LICENSE';
$changelog = $root . DIRECTORY_SEPARATOR . 'CHANGELOG.md';
$parseWebhook = $root . DIRECTORY_SEPARATOR . 'examples' . DIRECTORY_SEPARATOR . 'parse-webhook.php';

$missing = [];

if (!is_file($readme)) {
    $missing[] = 'README.md';
}

if (!is_file($license)) {
    $missing[] = 'LICENSE';
}

if (!is_file($changelog)) {
    $missing[] = 'CHANGELOG.md';
}

if (!is_file($parseWebhook)) {
    $missing[] = 'examples/parse-webhook.php';
}

if ($missing !== []) {
    fwrite(STDERR, 'docs-check failed: missing ' . implode(', ', $missing) . PHP_EOL);
    exit(1);
}

$readmeContents = file_get_contents($readme);
if ($readmeContents === false) {
    fwrite(STDERR, 'docs-check failed: unable to read README.md' . PHP_EOL);
    exit(1);
}

if (stripos($readmeContents, 'Webhook') === false) {
    fwrite(STDERR, 'docs-check failed: README.md must mention Webhooks' . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'docs-check OK' . PHP_EOL);
exit(0);
