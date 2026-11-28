<?php

declare(strict_types=1);

namespace App\Streaming\Auth;

use Symfony\Component\Filesystem\Exception\IOException;
use RuntimeException;

/**
 * File-backed session tracker for the legacy stream routes. One JSON file per
 * line keeps the active sessions (ip, user-agent, start and last-seen times)
 * so the connection limit survives across requests without Redis.
 *
 * A session expires when it has not been seen for $timeout seconds (players
 * re-request playlists/segments regularly). Closing a session removes it from
 * the file; the actual delivery keeps working — the slot is what is released.
 *
 * Original implementation (behaviour observed on the previous panel engine).
 */
final class ConnectionStore
{
    public function __construct(
        private readonly string $directory,
        private readonly int $timeoutSeconds = 90,
    ) {
    }

    /**
     * Registers or refreshes a session and returns the decision:
     * 'granted', 'reclaimed' (an old slot of this client was evicted) or
     * 'rejected' (the line is full and nothing could be reclaimed).
     *
     * @return array{decision:string, evicted:list<string>, active:int}
     */
    public function acquire(string $lineId, string $sessionId, string $ip, string $userAgent, int $maxConnections, int $now): array
    {
        $sessions = $this->liveSessions($lineId, $now);

        $existing = null;
        foreach ($sessions as $index => $session) {
            if ($session['id'] === $sessionId) {
                $existing = $index;
                break;
            }
        }

        if ($existing !== null) {
            $sessions[$existing]['lastSeen'] = $now;
            $sessions[$existing]['ip'] = $ip;
            $sessions[$existing]['userAgent'] = $userAgent;
            $this->persist($lineId, $sessions);

            return ['decision' => 'granted', 'evicted' => [], 'active' => count($sessions)];
        }

        $evictor = new ConnectionEvictor();
        $evicted = [];
        if (count($sessions) >= $maxConnections) {
            $evicted = $evictor->evict($sessions, $maxConnections - 1, $ip, $userAgent);
            if (count($evicted) === 0) {
                $this->persist($lineId, $sessions);

                return ['decision' => 'rejected', 'evicted' => [], 'active' => count($sessions)];
            }
            $sessions = array_values(array_filter(
                $sessions,
                static fn (array $session): bool => !in_array($session['id'], $evicted, true),
            ));
        }

        $sessions[] = [
            'id' => $sessionId,
            'ip' => $ip,
            'userAgent' => $userAgent,
            'startedAt' => $now,
            'lastSeen' => $now,
        ];
        $this->persist($lineId, $sessions);

        return [
            'decision' => count($evicted) > 0 ? 'reclaimed' : 'granted',
            'evicted' => $evicted,
            'active' => count($sessions),
        ];
    }

    /**
     * @return list<array{id:string, ip:string, userAgent:string, startedAt:int, lastSeen:int}>
     */
    public function active(string $lineId, ?int $now = null): array
    {
        return $this->liveSessions($lineId, $now ?? time());
    }

    public function count(string $lineId, ?int $now = null): int
    {
        return count($this->active($lineId, $now));
    }

    public function release(string $lineId, string $sessionId): void
    {
        $now = time();
        $sessions = array_values(array_filter(
            $this->liveSessions($lineId, $now),
            static fn (array $session): bool => $session['id'] !== $sessionId,
        ));
        $this->persist($lineId, $sessions);
    }

    /**
     * @return list<array{id:string, ip:string, userAgent:string, startedAt:int, lastSeen:int}>
     */
    private function liveSessions(string $lineId, int $now): array
    {
        $sessions = $this->all($lineId);

        return array_values(array_filter(
            $sessions,
            static fn (array $session): bool => ($now - (int) ($session['lastSeen'] ?? 0)) <= $this->timeoutSeconds,
        ));
    }

    /**
     * @return list<array<string, int|string>>
     */
    private function all(string $lineId): array
    {
        $path = $this->path($lineId);
        if (!is_file($path)) {
            return [];
        }

        $contents = file_get_contents($path);
        $data = is_string($contents) ? json_decode($contents, true) : null;
        if (!is_array($data)) {
            return [];
        }

        $sessions = [];
        foreach ($data as $session) {
            if (is_array($session) && isset($session['id']) && is_string($session['id']) && $session['id'] !== '') {
                $sessions[] = [
                    'id' => $session['id'],
                    'ip' => is_string($session['ip'] ?? null) ? $session['ip'] : '',
                    'userAgent' => is_string($session['userAgent'] ?? null) ? $session['userAgent'] : '',
                    'startedAt' => is_numeric($session['startedAt'] ?? null) ? (int) $session['startedAt'] : 0,
                    'lastSeen' => is_numeric($session['lastSeen'] ?? null) ? (int) $session['lastSeen'] : 0,
                ];
            }
        }

        return $sessions;
    }

    /**
     * @param list<array<string, int|string>> $sessions
     */
    private function persist(string $lineId, array $sessions): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the connections directory.');
        }

        $path = $this->path($lineId);
        if ($sessions === []) {
            if (is_file($path)) {
                @unlink($path);
            }

            return;
        }

        $temporary = $path . '.tmp';
        file_put_contents($temporary, json_encode(array_values($sessions), JSON_THROW_ON_ERROR));
        rename($temporary, $path);
    }

    private function path(string $lineId): string
    {
        return rtrim($this->directory, '/') . '/' . md5($lineId) . '.json';
    }
}
