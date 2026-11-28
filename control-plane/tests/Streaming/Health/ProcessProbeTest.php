<?php

declare(strict_types=1);

namespace App\Tests\Streaming\Health;

use App\Streaming\Health\ProcessProbe;
use PHPUnit\Framework\TestCase;

final class ProcessProbeTest extends TestCase
{
    public function testOwnProcessMatchesItsProgram(): void
    {
        $probe = new ProcessProbe();
        $pid = (int) getmypid();

        self::assertTrue($probe->isAlive($pid, 'php'));
    }

    public function testOwnProcessDoesNotMatchAnotherProgram(): void
    {
        $probe = new ProcessProbe();
        $pid = (int) getmypid();

        self::assertFalse($probe->isAlive($pid, 'ffmpeg-not-running'));
    }

    public function testInvalidPidsAreNeverAlive(): void
    {
        $probe = new ProcessProbe();

        self::assertFalse($probe->isAlive(null));
        self::assertFalse($probe->isAlive(0));
        self::assertFalse($probe->isAlive(-5));
    }

    public function testUnreadableProcFallsBackToSignalZero(): void
    {
        // /proc root that does not exist: posix_kill(0) decides (this process
        // exists, so the check passes).
        $probe = new ProcessProbe('/nonexistent-proc-root');

        self::assertTrue($probe->isAlive((int) getmypid(), 'anything'));
    }
}
