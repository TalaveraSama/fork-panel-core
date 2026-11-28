<?php

declare(strict_types=1);

namespace App\Streaming\Auth;

/**
 * Connection eviction policy ported from the engine behaviour of the previous
 * panel (XC_VM, AGPL-3.0 — behaviour only, no code): when a line is over its
 * connection limit, the *oldest* sessions are evicted first, but the client
 * reconnecting gets priority to reclaim its own slots:
 *
 *   1. sessions with the same IP and same user-agent (the player retrying)
 *   2. sessions from the same IP
 *   3. any oldest session
 *
 * Original implementation.
 */
final class ConnectionEvictor
{
    /**
     * @param list<array{id:string, ip:string, userAgent:string, startedAt:int}> $sessions
     *
     * @return list<string> ids of the sessions that must be closed
     */
    public function evict(array $sessions, int $maxConnections, string $ip, string $userAgent): array
    {
        $over = count($sessions) - max(0, $maxConnections);
        if ($over <= 0) {
            return [];
        }

        $ordered = $sessions;
        usort($ordered, static fn (array $a, array $b): int => $a['startedAt'] <=> $b['startedAt']);

        $selected = [];
        $killClasses = [
            static fn (array $s): bool => $s['ip'] === $ip && $userAgent !== '' && $s['userAgent'] === $userAgent,
            static fn (array $s): bool => $s['ip'] === $ip,
            static fn (array $s): bool => true,
        ];

        foreach ($killClasses as $matches) {
            foreach ($ordered as $session) {
                if ($over === 0) {
                    break 2;
                }
                if (in_array($session['id'], $selected, true)) {
                    continue;
                }
                if ($matches($session)) {
                    $selected[] = $session['id'];
                    $over--;
                }
            }
        }

        return $selected;
    }
}
