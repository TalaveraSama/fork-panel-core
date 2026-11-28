<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Stream;
use App\Settings\FfmpegSettings;
use App\Streaming\StreamReconciler;
use App\Streaming\StreamStateStore;
use App\Streaming\StreamWorker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Single reconciliation pass over every enabled live stream — the behaviour
 * the previous panel engine ran from its monitor cron (XC_VM, AGPL-3.0 —
 * behaviour only, no code). Restores each stream's persisted state (pid,
 * recovery time, back-off counter), ticks it and saves the result.
 *
 * Original implementation. Schedule with cron/systemd, e.g. every 15 s:
 *   php bin/console app:engine:monitor
 */
#[AsCommand(name: 'app:engine:monitor', description: 'Reconcile every enabled live stream (one monitor pass)')]
final class EngineMonitorCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StreamReconciler $reconciler,
        private readonly StreamWorker $worker,
        private readonly StreamStateStore $stateStore,
        private readonly FfmpegSettings $ffmpegSettings,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('kind', null, InputOption::VALUE_REQUIRED, 'Which streams to tick: live or all', 'live')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Segment output directory', '/var/cache/fork-panel-core/streams')
            ->addOption('progress-base', null, InputOption::VALUE_REQUIRED, 'Base URL for ffmpeg -progress reports', 'http://127.0.0.1');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $kind = (string) $input->getOption('kind');
        $criteria = ['enabled' => true];
        if ($kind === 'live') {
            $criteria['kind'] = 'live';
        }

        $streams = $this->em->getRepository(Stream::class)->findBy($criteria);
        $results = [];

        foreach ($streams as $stream) {
            $numericId = $stream->xtreamId() !== 0 ? $stream->xtreamId() : crc32($stream->id()->toBinary());
            $state = $this->stateStore->load($numericId);
            $this->worker->restore($state['pid'], $state['recoveredAt'], $state['restartFailures'], $state['offlineSince']);

            $decision = $this->reconciler->tick([
                'binary' => (string) ($this->ffmpegSettings->get($stream->tenant())['binary'] ?? 'ffmpeg'),
                'source' => $stream->sourceUrl(),
                'streamId' => $numericId,
                'outputDir' => (string) $input->getOption('output'),
                'mode' => $stream->transcodeProfile() !== null ? 'transcode' : 'copy',
                'progressBase' => (string) $input->getOption('progress-base'),
            ]);

            $this->stateStore->save($numericId, $this->worker->state());

            $results[] = [
                'stream_id' => $stream->id()->toBase32(),
                'xtream_id' => $stream->xtreamId(),
                'name' => $stream->name(),
                'decision' => $decision,
                'pid' => $this->worker->pid(),
                'restart_failures' => $this->worker->restartFailures(),
                'offline_since' => $this->worker->offlineSince(),
            ];
        }

        $output->writeln(json_encode(['results' => $results, 'count' => count($results)], JSON_THROW_ON_ERROR));

        return Command::SUCCESS;
    }
}
