<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

contractRun(static function (): void {
    [$directory] = contractArguments(
        contractCliArguments(),
        1,
        'php tools/contract/validate-contract-data.php <resources/contract>'
    );

    $errors = validateContractDirectory(rtrim($directory, '/\\'));
    if ($errors !== []) {
        foreach ($errors as $error) {
            fwrite(STDERR, '- ' . $error . PHP_EOL);
        }
        throw new RuntimeException(sprintf('Contract data validation failed with %d error(s).', count($errors)));
    }

    fwrite(STDOUT, sprintf("Contract data in %s is valid.%s", $directory, PHP_EOL));
});

/** @return list<string> */
function validateContractDirectory(string $directory): array
{
    $errors = [];
    if (!is_dir($directory)) {
        return [sprintf('Contract directory "%s" does not exist.', $directory)];
    }

    $requiredFiles = [
        'contract-lock.json',
        'formal-decisions.json',
        'implementation-coverage.json',
        'operations.json',
    ];

    foreach ($requiredFiles as $file) {
        if (!is_file($directory . DIRECTORY_SEPARATOR . $file)) {
            $errors[] = sprintf('Missing required file %s.', $file);
        }
    }
    if ($errors !== []) {
        return $errors;
    }

    $openApiPath = contractOpenApiPath();
    if (!is_file($openApiPath)) {
        return ['Missing openapi/openapi.yaml.'];
    }

    try {
        $lock = contractReadJson($directory . DIRECTORY_SEPARATOR . 'contract-lock.json');
        $formal = contractReadJson($directory . DIRECTORY_SEPARATOR . 'formal-decisions.json');
        $coverage = contractReadJson($directory . DIRECTORY_SEPARATOR . 'implementation-coverage.json');
        $manifest = contractReadJson($directory . DIRECTORY_SEPARATOR . 'operations.json');
        $openApi = loadOpenApiDocument($openApiPath);
    } catch (Throwable $throwable) {
        return [$throwable->getMessage()];
    }

    validateOpenApiDocument($openApi, $errors);
    validateLock($lock, $openApiPath, $errors);
    validateFormalDecisions($formal, $errors);
    $knownById = validateManifest($manifest, $lock, $errors);
    validateImplementationCoverage($coverage, $manifest, $lock, $errors);
    validateOpenApiAgainstInventory($openApi, $knownById, $errors);
    validateNoSecrets([$lock, $formal, $coverage, $manifest], $errors);

    return $errors;
}

/** @return array<string, mixed> */
function loadOpenApiDocument(string $path): array
{
    try {
        $parsed = Yaml::parseFile($path);
    } catch (ParseException $exception) {
        throw new RuntimeException(sprintf('Invalid YAML in "%s": %s', $path, $exception->getMessage()), 0, $exception);
    }

    return contractObject($parsed, sprintf('OpenAPI document in "%s"', $path));
}

/**
 * @param array<string, mixed> $document
 * @param list<string>         $errors
 */
function validateOpenApiDocument(array $document, array &$errors): void
{
    if (($document['openapi'] ?? null) !== '3.0.3') {
        $errors[] = 'openapi.yaml must declare openapi: "3.0.3".';
    }
    foreach (['info', 'components'] as $key) {
        if (!is_array($document[$key] ?? null) || array_is_list($document[$key])) {
            $errors[] = sprintf('openapi.yaml must contain object key "%s".', $key);
        }
    }
    $info = is_array($document['info'] ?? null) ? $document['info'] : [];
    if (($info['version'] ?? null) !== '1.1') {
        $errors[] = 'openapi.yaml info.version must be 1.1 (InPost ShipX API / Postman collection label).';
    }
    $servers = $document['servers'] ?? null;
    if (!is_array($servers) || $servers === [] || !array_is_list($servers)) {
        $errors[] = 'openapi.yaml must contain a non-empty servers array.';
    }
    if (!array_key_exists('paths', $document) || !is_array($document['paths'])) {
        $errors[] = 'openapi.yaml must contain a paths object (may be empty).';
    }

    $components = is_array($document['components'] ?? null) ? $document['components'] : [];
    $schemas = $components['schemas'] ?? null;
    if (!is_array($schemas) || array_is_list($schemas)) {
        $errors[] = 'openapi.yaml must contain a non-empty components.schemas object.';
    } else {
        foreach (['ErrorDetailMap', 'ShipXError', 'PaginatedMeta', 'Money', 'Address', 'AddressInput', 'Peer', 'PeerInput'] as $schemaName) {
            if (!isset($schemas[$schemaName]) || !is_array($schemas[$schemaName])) {
                $errors[] = sprintf('openapi.yaml is missing components.schemas.%s.', $schemaName);
            }
        }
    }

    $headers = $components['headers'] ?? null;
    if (!is_array($headers) || array_is_list($headers) || !isset($headers['XRequestId'])) {
        $errors[] = 'openapi.yaml must declare components.headers.XRequestId.';
    } elseif (isset($headers['ShipXError']) || array_key_exists('schemas', $headers)) {
        $errors[] = 'openapi.yaml schemas must live under components.schemas, not components.headers.';
    }

    if (!is_array($components['securitySchemes'] ?? null) || !isset($components['securitySchemes']['bearerAuth'])) {
        $errors[] = 'openapi.yaml must declare components.securitySchemes.bearerAuth.';
    }

    validateOpenApiLocalRefs($document, $errors);
}

/**
 * @param array<string, mixed> $document
 * @param list<string>         $errors
 */
function validateOpenApiLocalRefs(array $document, array &$errors): void
{
    $refs = [];
    collectOpenApiRefs($document, $refs);
    foreach ($refs as $ref) {
        if (!str_starts_with($ref, '#/')) {
            continue;
        }
        $cursor = $document;
        $segments = explode('/', substr($ref, 2));
        foreach ($segments as $segment) {
            $decoded = str_replace('~1', '/', str_replace('~0', '~', $segment));
            if (!is_array($cursor) || !array_key_exists($decoded, $cursor)) {
                $errors[] = sprintf('Broken OpenAPI $ref: %s', $ref);
                continue 2;
            }
            $cursor = $cursor[$decoded];
        }
    }
}

/**
 * @param list<string> $refs
 */
function collectOpenApiRefs(mixed $node, array &$refs): void
{
    if (!is_array($node)) {
        return;
    }

    if (isset($node['$ref']) && is_string($node['$ref']) && $node['$ref'] !== '') {
        $refs[] = $node['$ref'];
    }

    foreach ($node as $child) {
        collectOpenApiRefs($child, $refs);
    }
}

/**
 * @param array<string, mixed> $lock
 * @param list<string>         $errors
 */
function validateLock(array $lock, string $openApiPath, array &$errors): void
{
    if (($lock['schemaVersion'] ?? null) !== 1) {
        $errors[] = 'contract-lock.schemaVersion must be 1.';
    }
    if (($lock['openApiVersion'] ?? null) !== '3.0.3') {
        $errors[] = 'contract-lock.openApiVersion must be 3.0.3.';
    }
    if (($lock['openapiPath'] ?? null) !== 'openapi/openapi.yaml') {
        $errors[] = 'contract-lock.openapiPath must be openapi/openapi.yaml.';
    }
    if (($lock['operationsCount'] ?? null) !== CONTRACT_LOCKED_OPERATIONS_COUNT) {
        $errors[] = sprintf('contract-lock.operationsCount must be %d.', CONTRACT_LOCKED_OPERATIONS_COUNT);
    }
    if (!is_int($lock['implementedCount'] ?? null)) {
        $errors[] = 'contract-lock.implementedCount must be an integer.';
    }
    foreach (['checkedAt'] as $field) {
        if (!is_string($lock[$field] ?? null) || $lock[$field] === '') {
            $errors[] = sprintf('contract-lock.%s must be a non-empty string.', $field);
        }
    }

    $hash = $lock['openapiSha256'] ?? null;
    if (!is_string($hash) || preg_match('/^[a-f0-9]{64}$/', $hash) !== 1) {
        $errors[] = 'contract-lock.openapiSha256 must be a lowercase SHA-256.';
    } elseif ($hash !== contractSha256File($openApiPath)) {
        $errors[] = 'contract-lock.openapiSha256 does not match openapi/openapi.yaml (run php tools/contract/hash-openapi.php).';
    }

    $redistribution = contractOptionalObject($lock, 'redistribution');
    if (($redistribution['fullOpenApiCommitted'] ?? null) !== true) {
        $errors[] = 'contract-lock.redistribution.fullOpenApiCommitted must be true for the unofficial committed OAS.';
    }
    if (!is_string($redistribution['note'] ?? null) || $redistribution['note'] === '') {
        $errors[] = 'contract-lock.redistribution.note must be a non-empty string.';
    }

    $sources = $lock['sources'] ?? null;
    if (!is_array($sources) || $sources === []) {
        $errors[] = 'contract-lock.sources must be a non-empty array.';
    }
}

/**
 * @param array<string, mixed> $document
 * @param list<string>         $errors
 */
function validateFormalDecisions(array $document, array &$errors): void
{
    if (($document['schemaVersion'] ?? null) !== 1) {
        $errors[] = 'formal-decisions.schemaVersion must be 1.';
    }

    $decisions = $document['decisions'] ?? null;
    if (!is_array($decisions) || !array_is_list($decisions) || $decisions === []) {
        $errors[] = 'formal-decisions.decisions must be a non-empty array.';
        return;
    }

    $ids = [];
    foreach ($decisions as $index => $decision) {
        if (!is_array($decision) || array_is_list($decision)) {
            $errors[] = sprintf('formal-decisions.decisions[%d] must be an object.', $index);
            continue;
        }
        foreach (['id', 'decision', 'owner', 'status'] as $field) {
            if (!is_string($decision[$field] ?? null) || $decision[$field] === '') {
                $errors[] = sprintf('formal-decisions.decisions[%d].%s must be non-empty.', $index, $field);
            }
        }
        $id = $decision['id'] ?? null;
        if (is_string($id) && $id !== '') {
            if (isset($ids[$id])) {
                $errors[] = sprintf('Duplicate formal decision id %s.', $id);
            }
            $ids[$id] = true;
        }
    }

    foreach (CONTRACT_REQUIRED_FORMAL_IDS as $requiredId) {
        if (!isset($ids[$requiredId])) {
            $errors[] = sprintf('formal-decisions is missing %s.', $requiredId);
        }
    }
}

/**
 * @param array<string, mixed> $manifest
 * @param array<string, mixed> $lock
 * @param list<string>         $errors
 * @return array<string, array{method: string, path: string}>
 */
function validateManifest(array $manifest, array $lock, array &$errors): array
{
    $knownById = [];
    $operations = $manifest['operations'] ?? null;
    if (!is_array($operations) || !array_is_list($operations)) {
        $errors[] = 'operations.operations must be an array.';
        return $knownById;
    }

    if (($manifest['operationsCount'] ?? null) !== CONTRACT_LOCKED_OPERATIONS_COUNT
        || count($operations) !== CONTRACT_LOCKED_OPERATIONS_COUNT
        || ($lock['operationsCount'] ?? null) !== CONTRACT_LOCKED_OPERATIONS_COUNT
    ) {
        $errors[] = sprintf('operations.json must contain exactly %d operations.', CONTRACT_LOCKED_OPERATIONS_COUNT);
    }

    if (($manifest['openApiVersion'] ?? null) !== '3.0.3') {
        $errors[] = 'operations.openApiVersion must be 3.0.3.';
    }
    if (($manifest['schemaVersion'] ?? null) !== 1) {
        $errors[] = 'operations.schemaVersion must be 1.';
    }

    $ids = [];
    $methodPaths = [];
    $allowedPriorities = ['MVP', 'next', 'later'];
    $allowedAuth = ['bearer', 'public'];
    $allowedStatuses = ['planned', 'in-openapi', 'implemented'];

    foreach ($operations as $index => $operation) {
        if (!is_array($operation) || array_is_list($operation)) {
            $errors[] = sprintf('operations[%d] must be an object.', $index);
            continue;
        }

        $id = $operation['operationId'] ?? null;
        $method = $operation['method'] ?? null;
        $path = $operation['path'] ?? null;
        $phase = $operation['phase'] ?? null;
        $priority = $operation['priority'] ?? null;
        $auth = $operation['auth'] ?? null;
        $sdkStatus = $operation['sdkStatus'] ?? null;

        if (!is_string($id) || $id === '' || isset($ids[$id])) {
            $errors[] = sprintf('operations[%d] has a missing or duplicate operationId.', $index);
        } else {
            $ids[$id] = true;
        }

        if (!is_string($method) || !in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)
            || !is_string($path) || $path === '' || !str_starts_with($path, '/')) {
            $errors[] = sprintf('operations[%d] has an invalid method/path.', $index);
        } else {
            $methodPath = $method . ' ' . $path;
            if (isset($methodPaths[$methodPath])) {
                $errors[] = sprintf('Duplicate method/path %s.', $methodPath);
            }
            $methodPaths[$methodPath] = true;
            if (is_string($id) && $id !== '') {
                $knownById[$id] = ['method' => $method, 'path' => $path];
            }
        }

        if (!is_int($phase) || $phase < 5 || $phase > 13) {
            $errors[] = sprintf('operations[%d].phase must be an integer between 5 and 13.', $index);
        }
        if (!is_string($priority) || !in_array($priority, $allowedPriorities, true)) {
            $errors[] = sprintf('operations[%d].priority must be MVP|next|later.', $index);
        }
        if (!is_string($auth) || !in_array($auth, $allowedAuth, true)) {
            $errors[] = sprintf('operations[%d].auth must be bearer|public.', $index);
        }
        if (!is_string($sdkStatus) || !in_array($sdkStatus, $allowedStatuses, true)) {
            $errors[] = sprintf('operations[%d].sdkStatus must be planned|in-openapi|implemented.', $index);
        }
        foreach (['domain', 'tag', 'verification'] as $field) {
            if (!is_string($operation[$field] ?? null) || $operation[$field] === '') {
                $errors[] = sprintf('operations[%d].%s must be a non-empty string.', $index, $field);
            }
        }
        if (!array_key_exists('deprecated', $operation) || !is_bool($operation['deprecated'])) {
            $errors[] = sprintf('operations[%d].deprecated must be a boolean.', $index);
        }
    }

    return $knownById;
}

/**
 * @param array<string, mixed> $coverage
 * @param array<string, mixed> $manifest
 * @param array<string, mixed> $lock
 * @param list<string>         $errors
 */
function validateImplementationCoverage(array $coverage, array $manifest, array $lock, array &$errors): void
{
    $implemented = $coverage['implementedOperations'] ?? null;
    $operations = $manifest['operations'] ?? null;
    if (!is_array($implemented) || !array_is_list($implemented) || !is_array($operations)) {
        $errors[] = 'implementation-coverage.implementedOperations must be an array.';
        return;
    }

    if (($coverage['schemaVersion'] ?? null) !== 1) {
        $errors[] = 'implementation-coverage.schemaVersion must be 1.';
    }
    if (($coverage['operationsCount'] ?? null) !== CONTRACT_LOCKED_OPERATIONS_COUNT) {
        $errors[] = sprintf('implementation-coverage.operationsCount must be %d.', CONTRACT_LOCKED_OPERATIONS_COUNT);
    }
    if (($coverage['implementedCount'] ?? null) !== count($implemented)) {
        $errors[] = 'implementation-coverage.implementedCount must equal count(implementedOperations).';
    }
    if (($lock['implementedCount'] ?? null) !== count($implemented)) {
        $errors[] = 'contract-lock.implementedCount must equal coverage implementedCount.';
    }

    $known = [];
    foreach ($operations as $operation) {
        if (is_array($operation) && is_string($operation['operationId'] ?? null)) {
            $known[$operation['operationId']] = true;
        }
    }

    $seen = [];
    foreach ($implemented as $index => $operation) {
        if (!is_array($operation)
            || !is_string($operation['operationId'] ?? null)
            || !is_string($operation['publicMethod'] ?? null)
            || $operation['operationId'] === ''
            || $operation['publicMethod'] === ''
        ) {
            $errors[] = sprintf('implementation-coverage.implementedOperations[%d] is invalid.', $index);
            continue;
        }
        $id = $operation['operationId'];
        if (!isset($known[$id]) || isset($seen[$id])) {
            $errors[] = sprintf('implementation coverage contains unknown or duplicate operation %s.', $id);
        }
        $seen[$id] = true;
    }
}

/**
 * @param array<string, mixed>                          $openApi
 * @param array<string, array{method: string, path: string}> $knownById
 * @param list<string>                                  $errors
 */
function validateOpenApiAgainstInventory(array $openApi, array $knownById, array &$errors): void
{
    foreach (contractOpenApiOperations($openApi) as $entry) {
        $operationId = $entry['operationId'];
        if ($operationId === null || $operationId === '') {
            $errors[] = sprintf('OpenAPI %s %s is missing operationId.', $entry['method'], $entry['path']);
            continue;
        }
        if (!isset($knownById[$operationId])) {
            $errors[] = sprintf('OpenAPI operationId %s is not present in operations.json.', $operationId);
            continue;
        }
        $expected = $knownById[$operationId];
        if ($expected['method'] !== $entry['method'] || $expected['path'] !== $entry['path']) {
            $errors[] = sprintf(
                'OpenAPI %s %s (operationId %s) does not match inventory %s %s.',
                $entry['method'],
                $entry['path'],
                $operationId,
                $expected['method'],
                $expected['path']
            );
        }
    }
}

/**
 * @param list<array<string, mixed>> $documents
 * @param list<string>               $errors
 */
function validateNoSecrets(array $documents, array &$errors): void
{
    $serialized = json_encode($documents, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $patterns = [
        '/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/',
        '/\\bBearer\\s+[A-Za-z0-9._~+\/-]{16,}/i',
        '/\\beyJ[A-Za-z0-9_-]{20,}\\.[A-Za-z0-9_-]{20,}/',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $serialized) === 1) {
            $errors[] = 'A value resembling a credential was found in contract resources.';
            return;
        }
    }
}
