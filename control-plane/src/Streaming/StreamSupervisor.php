<?php

declare(strict_types=1);

namespace App\Streaming;

/**
 * Stream supervisor for the behaviour observed on XUI.one 1.5.13:
 * a dead process is not restarted while the origin is unavailable, and a
 * restart is attempted around 60 seconds after connectivity returns.
 */
final class StreamSupervisor
{
    public const RESTART_DELAY_SECONDS = 60;

    public function __construct(private readonly ProcessRunner $runner)
    {
    }

    /**
     * @param array{
     *     binary: string,
     *     source: string,
     *     streamId: int,
     *     outputDir: string,
     *     mode?: 'copy'|'transcode',
     *     progressBase?: string,
     *     userAgent?: string,
     *     videoCodec?: string,
     *     audioCodec?: string,
     *     videoBitrate?: string,
     *     audioBitrate?: string,
     *     preset?: string
     * } $options
     */
    public function start(array $options): int
    {
        return $this->runner->start(FfmpegSegmentCommand::build($options));
    }

    public function stop(int $pid): void
    {
        $this->runner->stop($pid);
    }

    public function isAlive(int $pid): bool
    {
        return $this->runner->isAlive($pid);
    }

    /**
     * @return 'keep'|'offline'|'wait'|'restart'
     */
    public function decide(bool $sourceAvailable, bool $processAlive, int $secondsSinceRecovery): string
    {
        if ($processAlive) {
            return 'keep';
        }

        if (!$sourceAvailable) {
            return 'offline';
        }

        return $secondsSinceRecovery >= self::RESTART_DELAY_SECONDS ? 'restart' : 'wait';
    }
}
