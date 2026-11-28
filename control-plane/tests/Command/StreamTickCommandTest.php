<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\StreamTickCommand;
use App\Streaming\ProcessRunner;
use App\Streaming\SourceProbe;
use App\Streaming\StreamReconciler;
use App\Streaming\StreamSupervisor;
use App\Streaming\StreamWorker;
use Symfony\Component\Console\Tester\CommandTester;
use PHPUnit\Framework\TestCase;

final class StreamTickCommandTest extends TestCase
{
    public function testReportsOfflineWhenOriginIsDown(): void
    {
        $runner = $this->runner();
        $tester = new CommandTester($this->command($runner, $this->probe(false), static fn (): int => 0));

        $tester->execute(['streamId' => '5', 'source' => 'https://origin.example.com/live.m3u8']);

        self::assertSame('offline', trim($tester->getDisplay()));
        self::assertCount(0, $runner->started);
    }

    public function testWaitsThenRestartsAfterTheWindow(): void
    {
        $runner = $this->runner();
        $now = 0;
        $tester = new CommandTester($this->command($runner, $this->probe(true), static function () use (&$now): int {
            return $now;
        }));

        $tester->execute(['streamId' => '5', 'source' => 'https://origin.example.com/live.m3u8']);
        self::assertSame('wait', trim($tester->getDisplay()));

        $now = 60;
        $tester->execute(['streamId' => '5', 'source' => 'https://origin.example.com/live.m3u8']);
        self::assertSame('restart', trim($tester->getDisplay()));
        self::assertCount(1, $runner->started);
    }

    private function command(ProcessRunner $runner, SourceProbe $probe, \Closure $now): StreamTickCommand
    {
        return new StreamTickCommand(new StreamReconciler(
            new StreamWorker(new StreamSupervisor($runner), $now),
            $probe,
        ));
    }

    private function probe(bool $available): SourceProbe
    {
        return new class($available) implements SourceProbe {
            public function __construct(private readonly bool $available)
            {
            }

            public function isAvailable(string $url): bool
            {
                return $this->available;
            }
        };
    }

    private function runner(): ProcessRunner
    {
        return new class implements ProcessRunner {
            /** @var list<list<string>> */
            public array $started = [];

            public function start(array $argv): int
            {
                $this->started[] = $argv;

                return 4242;
            }

            public function stop(int $pid): void
            {
            }

            public function isAlive(int $pid): bool
            {
                return false;
            }
        };
    }
}

