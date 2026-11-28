<?php

declare(strict_types=1);

namespace App\Streaming;

/**
 * Reconciles one stream over time using the behaviour captured from XUI.one:
 * an alive process is kept, a dead process is not restarted while the origin
 * is unavailable, and a restart is attempted 60 seconds after recovery.
 */
final class StreamWorker
{
    private ?int $pid = null;

    private ?int $recoveredAt = null;

    /** @var \Closure(): int */
    private \Closure $now;

    /**
     * @param \Closure(): int|null $now
     */
    public function __construct(
        private readonly StreamSupervisor $supervisor,
        ?\Closure $now = null,
    ) {
        $this->now = $now ?? static fn (): int => time();
    }

    public function pid(): ?int
    {
        return $this->pid;
    }

    /**
     * @return array{pid:?int,recoveredAt:?int}
     */
    public function state(): array
    {
        return ['pid' => $this->pid, 'recoveredAt' => $this->recoveredAt];
    }

    public function restore(?int $pid, ?int $recoveredAt): void
    {
        $this->pid = $pid;
        $this->recoveredAt = $recoveredAt;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return 'keep'|'offline'|'wait'|'restart'
     */
    public function tick(array $options, bool $sourceAvailable): string
    {
        $alive = $this->pid !== null && $this->supervisor->isAlive($this->pid);

        if ($alive) {
            $this->recoveredAt = null;

            return 'keep';
        }

        if (!$sourceAvailable) {
            $this->pid = null;
            $this->recoveredAt = null;

            return 'offline';
        }

        $now = ($this->now)();
        $this->recoveredAt ??= $now;

        $decision = $this->supervisor->decide(true, false, $now - $this->recoveredAt);
        if ($decision === 'restart') {
            $this->pid = $this->supervisor->start($options);
            $this->recoveredAt = null;
        }

        return $decision;
    }

    public function stop(): void
    {
        if ($this->pid !== null) {
            $this->supervisor->stop($this->pid);
        }
        $this->pid = null;
        $this->recoveredAt = null;
    }
}
