<?php

declare(strict_types=1);

namespace App\Tests\Streaming\Delivery;

use App\Streaming\Delivery\OffAirSelector;
use PHPUnit\Framework\TestCase;

final class OffAirSelectorTest extends TestCase
{
    public function testReturnsTheDefaultOfflineFile(): void
    {
        $directory = $this->directory();
        file_put_contents($directory . '/offline.ts', 'offline-payload');
        $selector = new OffAirSelector($directory);

        self::assertSame($directory . '/offline.ts', $selector->fileFor('offline'));
    }

    public function testMissingMarkerReturnsNull(): void
    {
        $selector = new OffAirSelector($this->directory());

        self::assertNull($selector->fileFor('banned'));
        self::assertNull($selector->fileFor('unknown'));
    }

    public function testCustomPathWinsOverTheDefault(): void
    {
        $directory = $this->directory();
        file_put_contents($directory . '/offline.ts', 'default');
        $custom = $directory . '/custom.ts';
        file_put_contents($custom, 'custom');

        $selector = new OffAirSelector($directory, ['offline' => $custom]);

        self::assertSame($custom, $selector->fileFor('offline'));
    }

    public function testCustomPathThatDoesNotExistFallsBackToTheDefault(): void
    {
        $directory = $this->directory();
        file_put_contents($directory . '/expired.ts', 'default');

        $selector = new OffAirSelector($directory, ['expired' => '/nonexistent/expired.ts']);

        self::assertSame($directory . '/expired.ts', $selector->fileFor('expired'));
    }

    public function testEmptyFileDoesNotCount(): void
    {
        $directory = $this->directory();
        touch($directory . '/offline.ts');

        $selector = new OffAirSelector($directory);

        self::assertNull($selector->fileFor('offline'));
    }

    private function directory(): string
    {
        return sys_get_temp_dir() . '/fpc-offair-test-' . bin2hex(random_bytes(5));
    }
}
