<?php

declare(strict_types=1);

namespace App\Streaming\Delivery;

/**
 * Picks the placeholder video for a stream that cannot be served, following
 * the behaviour of the previous panel engine (XC_VM, AGPL-3.0 — behaviour
 * only, no code): different placeholder files per state (offline, expired,
 * banned), configurable, with sensible file names when no setting exists.
 *
 * Original implementation.
 */
final class OffAirSelector
{
    private const DEFAULTS = [
        'offline' => 'offline.ts',
        'expired' => 'expired.ts',
        'banned' => 'banned.ts',
    ];

    /**
     * @param array<string, string> $customPaths marker -> absolute file path
     */
    public function __construct(
        private readonly string $directory,
        private readonly array $customPaths = [],
    ) {
    }

    /**
     * Returns the placeholder file for the marker, or null when none exists
     * (the caller then answers with a plain error status).
     */
    public function fileFor(string $marker): ?string
    {
        $candidates = [];
        if (isset($this->customPaths[$marker]) && $this->customPaths[$marker] !== '') {
            $candidates[] = $this->customPaths[$marker];
        }
        if (isset(self::DEFAULTS[$marker])) {
            $candidates[] = rtrim($this->directory, '/') . '/' . self::DEFAULTS[$marker];
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && filesize($candidate) > 0) {
                return $candidate;
            }
        }

        return null;
    }
}
