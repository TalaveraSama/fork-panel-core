<?php

declare(strict_types=1);

namespace App\Streaming;

use App\Entity\Line;
use App\Entity\Stream;
use Symfony\Component\Uid\Uuid;

/**
 * Issues the exact grant format expected by the Go data plane.
 *
 * The control plane never exposes origin URLs to players directly: it signs a
 * short-lived playlist grant and the data plane rewrites child URLs.
 */
final class StreamGrantService
{
    public function __construct(
        private readonly string $secret,
        private readonly string $gatewayUrl,
        private readonly int $ttl = 300,
    ) {
        if (strlen($this->secret) < 16) {
            throw new \InvalidArgumentException('Stream grant secret must be at least 16 bytes');
        }
        if ($this->ttl < 30 || $this->ttl > 3600) {
            throw new \InvalidArgumentException('Stream grant TTL must be between 30 and 3600 seconds');
        }
    }

    /**
     * @return array{url: string, expires_at: string, session_id: string}
     */
    public function issue(Stream $stream, Line $line): array
    {
        $sessionId = Uuid::v7()->toRfc4122();
        $expiresAt = time() + $this->ttl;
        $claims = [
            'stream_id' => $stream->id()->toRfc4122(),
            'line_id' => $line->id()->toRfc4122(),
            'session_id' => $sessionId,
            'url' => $stream->sourceUrl(),
            'scope' => 'playlist',
            'exp' => $expiresAt,
        ];

        $body = self::base64Url(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $signature = self::base64Url(hash_hmac('sha256', $body, $this->secret, true));
        $token = $body . '.' . $signature;

        return [
            'url' => rtrim($this->gatewayUrl, '/') . '/v1/playlists/' . $token,
            'expires_at' => gmdate('c', $expiresAt),
            'session_id' => $sessionId,
        ];
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
