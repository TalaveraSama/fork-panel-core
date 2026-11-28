<?php

declare(strict_types=1);

namespace App\Tests\Streaming\Auth;

use App\Streaming\Auth\ConnectionStore;
use PHPUnit\Framework\TestCase;

final class ConnectionStoreTest extends TestCase
{
    public function testFirstConnectionIsGranted(): void
    {
        $store = $this->store();

        $result = $store->acquire('line-1', 'sess-a', '2.2.2.2', 'vlc', 2, 1000);

        self::assertSame('granted', $result['decision']);
        self::assertSame([], $result['evicted']);
        self::assertSame(1, $result['active']);
        self::assertSame(1, $store->count('line-1', 1001));
    }

    public function testSameSessionRefreshesInsteadOfDoubling(): void
    {
        $store = $this->store();
        $store->acquire('line-1', 'sess-a', '2.2.2.2', 'vlc', 2, 1000);
        $store->acquire('line-1', 'sess-a', '2.2.2.2', 'vlc', 2, 1010);

        self::assertSame(1, $store->count('line-1', 1011));
    }

    public function testFullLineRejectsForeignClientWithoutEviction(): void
    {
        $store = $this->store();
        $store->acquire('line-1', 'sess-a', '1.1.1.1', 'vlc', 1, 1000);

        $result = $store->acquire('line-1', 'sess-b', '2.2.2.2', 'tivi', 1, 1005);

        self::assertSame('rejected', $result['decision']);
        self::assertSame(1, $store->count('line-1', 1006));
    }

    public function testReconnectingClientReclaimsItsOwnSlot(): void
    {
        $store = $this->store();
        $store->acquire('line-1', 'sess-a', '2.2.2.2', 'tivi', 1, 1000);

        $result = $store->acquire('line-1', 'sess-b', '2.2.2.2', 'tivi', 1, 1010);

        self::assertSame('reclaimed', $result['decision']);
        self::assertSame(['sess-a'], $result['evicted']);
        self::assertSame(1, $store->count('line-1', 1011));
        self::assertSame('sess-b', $store->active('line-1', 1011)[0]['id']);
    }

    public function testIdleSessionsExpireAfterTheTimeout(): void
    {
        $store = $this->store();
        $store->acquire('line-1', 'sess-a', '1.1.1.1', 'vlc', 1, 1000);

        // 90s timeout: still counted shortly after, gone after the window.
        self::assertSame(1, $store->count('line-1', 1080));
        self::assertSame(0, $store->count('line-1', 1400));

        // The slot is free again.
        $result = $store->acquire('line-1', 'sess-b', '2.2.2.2', 'tivi', 1, 1401);
        self::assertSame('granted', $result['decision']);
    }

    public function testReleaseRemovesTheSession(): void
    {
        $store = $this->store();
        $store->acquire('line-1', 'sess-a', '1.1.1.1', 'vlc', 1, 1000);
        $store->release('line-1', 'sess-a');

        self::assertSame(0, $store->count('line-1', 1001));
    }

    public function testLinesAreIndependent(): void
    {
        $store = $this->store();
        $store->acquire('line-1', 'sess-a', '1.1.1.1', 'vlc', 1, 1000);
        $store->acquire('line-2', 'sess-b', '2.2.2.2', 'tivi', 1, 1000);

        self::assertSame(1, $store->count('line-1', 1001));
        self::assertSame(1, $store->count('line-2', 1001));
    }

    private function store(): ConnectionStore
    {
        return new ConnectionStore(sys_get_temp_dir() . '/fpc-conn-test-' . bin2hex(random_bytes(5)), 90);
    }
}
