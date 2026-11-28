<?php

declare(strict_types=1);

namespace App\Tests\Streaming\Auth;

use App\Entity\Line;
use App\Entity\Tenant;
use App\Streaming\Auth\StreamAccessGuard;
use PHPUnit\Framework\TestCase;

final class StreamAccessGuardTest extends TestCase
{
    private StreamAccessGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new StreamAccessGuard();
    }

    public function testActiveLineIsAllowed(): void
    {
        $decision = $this->guard->check($this->line(), new \DateTimeImmutable('2026-01-01 00:00:00'));

        self::assertTrue($decision['allowed']);
        self::assertSame('offline', $decision['marker']);
    }

    public function testFutureExpiryIsStillAllowed(): void
    {
        $line = $this->line(new \DateTimeImmutable('2027-01-01 00:00:00'));

        $decision = $this->guard->check($line, new \DateTimeImmutable('2026-01-01 00:00:00'));

        self::assertTrue($decision['allowed']);
    }

    public function testExpiredLineGetsTheExpiredMarker(): void
    {
        $line = $this->line(new \DateTimeImmutable('2025-12-31 23:59:59'));

        $decision = $this->guard->check($line, new \DateTimeImmutable('2026-01-01 00:00:00'));

        self::assertFalse($decision['allowed']);
        self::assertSame('expired', $decision['marker']);
    }

    public function testExpiryAtThisSecondIsExpired(): void
    {
        $now = new \DateTimeImmutable('2026-01-01 12:00:00');
        $line = $this->line($now);

        self::assertFalse($this->guard->check($line, $now)['allowed']);
    }

    public function testDisabledLineGetsTheBannedMarker(): void
    {
        $line = $this->line();
        $line->setEnabled(false);

        $decision = $this->guard->check($line, new \DateTimeImmutable('2026-01-01 00:00:00'));

        self::assertFalse($decision['allowed']);
        self::assertSame('banned', $decision['marker']);
    }

    private function line(?\DateTimeImmutable $expiresAt = null): Line
    {
        $line = new Line(new Tenant('Demo', 'demo'), 'user', password_hash('pw', PASSWORD_ARGON2ID), 2);
        $line->setExpiresAt($expiresAt);

        return $line;
    }
}
