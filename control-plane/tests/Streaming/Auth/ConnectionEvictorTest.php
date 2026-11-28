<?php

declare(strict_types=1);

namespace App\Tests\Streaming\Auth;

use App\Streaming\Auth\ConnectionEvictor;
use PHPUnit\Framework\TestCase;

final class ConnectionEvictorTest extends TestCase
{
    private const SESSIONS = [
        ['id' => 'old-other-ip', 'ip' => '1.1.1.1', 'userAgent' => 'vlc', 'startedAt' => 100],
        ['id' => 'old-same-ip', 'ip' => '2.2.2.2', 'userAgent' => 'vlc', 'startedAt' => 200],
        ['id' => 'new-same-ip-ua', 'ip' => '2.2.2.2', 'userAgent' => 'tivi', 'startedAt' => 500],
        ['id' => 'mid-same-ip', 'ip' => '2.2.2.2', 'userAgent' => 'other', 'startedAt' => 300],
    ];

    public function testNothingIsEvictedBelowTheLimit(): void
    {
        $evictor = new ConnectionEvictor();

        self::assertSame([], $evictor->evict(self::SESSIONS, 4, '2.2.2.2', 'tivi'));
        self::assertSame([], $evictor->evict(self::SESSIONS, 10, '2.2.2.2', 'tivi'));
    }

    public function testOneEvictionPrefersSameIpAndUserAgent(): void
    {
        $evictor = new ConnectionEvictor();

        // The reconnecting client (2.2.2.2 + tivi) reclaims its own oldest slot.
        self::assertSame(['old-same-ip'], $evictor->evict(self::SESSIONS, 3, '2.2.2.2', 'tivi'));
    }

    public function testSameIpSessionsGoBeforeForeignOnes(): void
    {
        $evictor = new ConnectionEvictor();

        self::assertSame(
            ['old-same-ip', 'mid-same-ip'],
            $evictor->evict(self::SESSIONS, 2, '2.2.2.2', 'unknown-agent'),
        );
    }

    public function testOverflowEvictsOldestFirstAcrossAllSessions(): void
    {
        $evictor = new ConnectionEvictor();

        self::assertSame(
            ['old-other-ip', 'old-same-ip', 'mid-same-ip'],
            $evictor->evict(self::SESSIONS, 1, '2.2.2.2', 'tivi'),
        );
    }

    public function testZeroMaxEvictsEverything(): void
    {
        $evictor = new ConnectionEvictor();

        self::assertSame(
            ['old-other-ip', 'old-same-ip', 'mid-same-ip', 'new-same-ip-ua'],
            $evictor->evict(self::SESSIONS, 0, '2.2.2.2', 'tivi'),
        );
    }
}
