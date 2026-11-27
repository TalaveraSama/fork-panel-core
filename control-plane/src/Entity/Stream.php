<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'streams')]
#[ORM\Index(name: 'idx_streams_tenant', columns: ['tenant_id'])]
class Stream
{
    public const KINDS = ['live', 'movie', 'series'];

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(name: 'tenant_id', nullable: false, onDelete: 'CASCADE')]
    private Tenant $tenant;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', length: 16)]
    private string $kind;

    #[ORM\Column(name: 'source_url', type: 'text')]
    private string $sourceUrl;

    #[ORM\Column(type: 'boolean')]
    private bool $enabled = true;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct(Tenant $tenant, string $name, string $kind, string $sourceUrl)
    {
        if (!in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException('Unsupported stream kind');
        }
        if (!self::isHttpUrl($sourceUrl)) {
            throw new \InvalidArgumentException('Source must be an http(s) URL');
        }

        $this->id = Uuid::v7();
        $this->tenant = $tenant;
        $this->name = $name;
        $this->kind = $kind;
        $this->sourceUrl = $sourceUrl;
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public static function isHttpUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function tenant(): Tenant
    {
        return $this->tenant;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function kind(): string
    {
        return $this->kind;
    }

    public function sourceUrl(): string
    {
        return $this->sourceUrl;
    }

    public function enabled(): bool
    {
        return $this->enabled;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
        $this->touch();
    }

    public function changeSource(string $sourceUrl): void
    {
        if (!self::isHttpUrl($sourceUrl)) {
            throw new \InvalidArgumentException('Source must be an http(s) URL');
        }

        $this->sourceUrl = $sourceUrl;
        $this->touch();
    }

    public function disable(): void
    {
        $this->enabled = false;
        $this->touch();
    }

    public function enable(): void
    {
        $this->enabled = true;
        $this->touch();
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
