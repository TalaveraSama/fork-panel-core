<?php

declare(strict_types=1);

namespace App\Streaming\Auth;

use App\Entity\Line;

/**
 * Access decision for the legacy stream routes.
 *
 * Behaviour ported from the engine of the previous panel (XC_VM, AGPL-3.0 —
 * behaviour only, no code): an expired line is not rejected with an opaque
 * 404; the delivery layer gets a *marker* so it can serve the matching
 * placeholder video (offline / expired / banned), keeping IPTV clients happy.
 *
 * This is an original implementation.
 */
final class StreamAccessGuard
{
    /**
     * @return array{allowed:bool, marker:string, reason:string}
     */
    public function check(Line $line, \DateTimeImmutable $now): array
    {
        $expiresAt = $line->expiresAt();
        if ($expiresAt !== null && $expiresAt->getTimestamp() <= $now->getTimestamp()) {
            return ['allowed' => false, 'marker' => 'expired', 'reason' => 'line expired'];
        }

        if (!$line->enabled()) {
            return ['allowed' => false, 'marker' => 'banned', 'reason' => 'line disabled'];
        }

        return ['allowed' => true, 'marker' => 'offline', 'reason' => 'ok'];
    }
}
