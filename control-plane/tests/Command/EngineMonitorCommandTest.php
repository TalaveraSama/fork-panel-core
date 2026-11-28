<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Command\EngineMonitorCommand;
use App\Entity\Stream;
use App\Entity\Tenant;
use App\Settings\FfmpegSettings;
use App\Streaming\ProcessRunner;
use App\Streaming\SourceProbe;
use App\Streaming\StreamReconciler;
use App\Streaming\StreamStateStore;
use App\Streaming\StreamSupervisor;
use App\Streaming\StreamWorker;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class EngineMonitorCommandTest extends TestCase
{
    public function testTicksEveryEnabledLiveStreamAndPersistsState(): void
    {
        [$tester, $store, $runner] = $this->command();

        $tester->execute(['--output' => $this->tmp()]);

        $payload = json_decode($tester->getDisplay(), true);
        self::assertIsArray($payload);
        self::assertSame(2, $payload['count']);
        self::assertSame('wait', $payload['results'][0]['decision']);
        self::assertSame('wait', $payload['results'][1]['decision']);
        self::assertSame(0, $runner->started);

        // State persisted per stream (recovery timer armed).
        self::assertNotNull($store->load(4)['recoveredAt']);
        self::assertNotNull($store->load(5)['recoveredAt']);
    }

    public function testSecondPassAfterRecoveryRestartsTheStream(): void
    {
        [$tester, $store, $runner] = $this->command();
        $store->save(4, ['pid' => null, 'recoveredAt' => time() - 61, 'offlineSince' => null, 'restartFailures' => 0]);

        $tester->execute(['--output' => $this->tmp()]);

        $payload = json_decode($tester->getDisplay(), true);
        self::assertSame('restart', $payload['results'][0]['decision']);
        self::assertSame('wait', $payload['results'][1]['decision']);
        self::assertSame(1, $runner->started);
    }

    /**
     * @return array{CommandTester, StreamStateStore, object}
     */
    private function command(): array
    {
        $tenant = new Tenant('Demo', 'demo');
        $streamA = new Stream($tenant, 'Alpha', 'live', 'https://origin.example/a.m3u8');
        $streamA->setXtreamId(4);
        $streamB = new Stream($tenant, 'Beta', 'live', 'https://origin.example/b.m3u8');
        $streamB->setXtreamId(5);

        $streamRepo = $this->createMock(EntityRepository::class);
        $streamRepo->method('findBy')->willReturn([$streamA, $streamB]);
        $settingRepo = $this->createMock(EntityRepository::class);
        $settingRepo->method('findOneBy')->willReturn(null);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturnCallback(
            static fn (string $class): EntityRepository => match ($class) {
                Stream::class => $streamRepo,
                default => $settingRepo,
            },
        );

        $runner = new class implements ProcessRunner {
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
        $probe = new class implements SourceProbe {
            public function isAvailable(string $url): bool
            {
                return true;
            }
        };

        $store = new StreamStateStore($this->tmp());
        $worker = new StreamWorker(new StreamSupervisor($runner));
        $ffmpeg = new FfmpegSettings($this->settingsEm($settingRepo));

        $command = new EngineMonitorCommand($em, new StreamReconciler($worker, $probe), $worker, $store, $ffmpeg);

        return [new CommandTester($command), $store, $runner];
    }

    private function settingsEm(EntityRepository $settingRepo): EntityManagerInterface
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($settingRepo);

        return $em;
    }

    private function tmp(): string
    {
        return sys_get_temp_dir() . '/fpc-monitor-test-' . bin2hex(random_bytes(5));
    }
}
