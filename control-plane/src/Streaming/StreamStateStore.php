<?php

declare(strict_types=1);

namespace App\Streaming;

/**
 * Persists the worker state between command runs so a cron/timer can keep
 * tracking a pid and the recovery timer.
 */
final class StreamStateStore
{
    public function __construct(private readonly string $directory)
    {
    }

    /**
     * @return array{pid:?int,recoveredAt:?int}
     */
    public function load(int $streamId): array
    {
        $path = $this->path($streamId);
        if (!is_file($path)) {
            return ['pid' => null, 'recoveredAt' => null];
        }

        $contents = file_get_contents($path);
        $data = is_string($contents) ? json_decode($contents, true) : null;
        if (!is_array($data)) {
            return ['pid' => null, 'recoveredAt' => null];
        }

        return [
            'pid' => isset($data['pid']) && is_numeric($data['pid']) ? (int) $data['pid'] : null,
            'recoveredAt' => isset($data['recoveredAt']) && is_numeric($data['recoveredAt']) ? (int) $data['recoveredAt'] : null,
        ];
    }

    /**
     * @param array{pid:?int,recoveredAt:?int} $state
     */
    public function save(int $streamId, array $state): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Unable to create the stream state directory.');
        }

        $path = $this->path($streamId);
        $temporary = $path . '.tmp';
        file_put_contents($temporary, json_encode($state, JSON_THROW_ON_ERROR));
        rename($temporary, $path);
    }

    private function path(int $streamId): string
    {
        return rtrim($this->directory, '/') . '/' . $streamId . '.json';
    }
}
