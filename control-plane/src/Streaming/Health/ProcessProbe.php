<?php

declare(strict_types=1);

namespace App\Streaming\Health;

/**
 * PID liveness that also verifies the process identity, the way the previous
 * panel engine did with /proc (XC_VM, AGPL-3.0 — behaviour only, no code):
 * a pid alone can be reused by any process, so the command line must still
 * mention the expected program (ffmpeg).
 *
 * Original implementation.
 */
final class ProcessProbe
{
    public function __construct(
        private readonly string $procRoot = '/proc',
    ) {
    }

    public function isAlive(?int $pid, string $expectedProgram = 'ffmpeg'): bool
    {
        if ($pid === null || $pid <= 0) {
            return false;
        }

        $cmdline = $this->procRoot . '/' . $pid . '/cmdline';
        if (is_readable($cmdline)) {
            $command = (string) file_get_contents($cmdline);
            $command = str_replace("\0", ' ', $command);

            return str_contains($command, $expectedProgram);
        }

        if (function_exists('posix_kill')) {
            return @posix_kill($pid, 0);
        }

        return false;
    }
}
