<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Tests\Support;

use RuntimeException;

/**
 * Cross-platform helper for spawning CLI tools from PHPUnit.
 *
 * Stderr is written to a temporary file so stdout can be drained without the
 * classic Windows deadlock that occurs when one unread pipe buffer fills.
 */
final class CliProcess
{
    /**
     * @param non-empty-list<string> $command
     */
    public static function run(array $command, string $workingDirectory): CliResult
    {
        $stderrFile = tempnam(sys_get_temp_dir(), 'shipx-cli-');
        if ($stderrFile === false) {
            throw new RuntimeException('Unable to create temporary stderr file.');
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', $stderrFile, 'w'],
        ];

        try {
            $process = proc_open($command, $descriptors, $pipes, $workingDirectory);
            if (!is_resource($process)) {
                throw new RuntimeException('Unable to start CLI process.');
            }

            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $exitCode = proc_close($process);

            if ($stdout === false) {
                throw new RuntimeException('Unable to read CLI process stdout.');
            }

            $stderr = file_get_contents($stderrFile);
            if ($stderr === false) {
                throw new RuntimeException('Unable to read CLI process stderr.');
            }

            return new CliResult($exitCode, $stdout, $stderr);
        } finally {
            if (is_file($stderrFile)) {
                unlink($stderrFile);
            }
        }
    }
}
