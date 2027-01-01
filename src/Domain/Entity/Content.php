<?php

declare(strict_types=1);

namespace Ttpryg\ContentEngine\Domain\Entity;

use DateTimeImmutable;
use DateTimeInterface;
use Ttpryg\ContentEngine\Contracts\ContentInterface;
use Ttpryg\ContentEngine\Domain\Enum\ContentStatus;
use Ttpryg\ContentEngine\Domain\Exception\InvalidContentStatusException;
use Ttpryg\ContentEngine\Domain\ValueObject\Ulid;

class Content implements ContentInterface
{
    /** Prefix ULID bawaan untuk id content (maksimal 4 karakter). */
    public const DEFAULT_ID_PREFIX = 'cnt_';

    private int|string $id;

    private ContentStatus $status;

    private readonly DateTimeInterface $createdAt;

    private DateTimeInterface $updatedAt;

    /** @param array<string, mixed> $meta */
    public function __construct(
        private string $title,
        private string $type = 'post',
        private ?string $slug = null,
        private ?string $summary = null,
        private ?string $body = null,
        private array $meta = [],
        ContentStatus|string $status = ContentStatus::DRAFT,
        private int $sortOrder = 0,
        private int $viewCount = 0,
        private int|string|null $authorId = null,
        private ?string $tenantType = null,
        private int|string|null $tenantId = null,
        private ?DateTimeInterface $publishedAt = null,
        int|string|null $id = null,
        ?DateTimeInterface $createdAt = null,
        ?DateTimeInterface $updatedAt = null,
        private ?DateTimeInterface $deletedAt = null
    ) {
        $this->id = $id ?? Ulid::generate(self::DEFAULT_ID_PREFIX);
        $this->status = $this->normalizeStatus($status);
        $this->createdAt = $createdAt ?? new DateTimeImmutable;
        $this->updatedAt = $updatedAt ?? new DateTimeImmutable;
    }

    public function getId(): int|string|null
    {
        return $this->id;
    }

    public function setId(int|string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getTenantType(): ?string
    {
        return $this->tenantType;
    }

    public function setTenantType(?string $tenantType): self
    {
        $this->tenantType = $tenantType;

        return $this;
    }

    public function getTenantId(): int|string|null
    {
        return $this->tenantId;
    }

    public function setTenantId(int|string|null $tenantId): self
    {
        $this->tenantId = $tenantId;

        return $this;
    }

    public function getAuthorId(): int|string|null
    {
        return $this->authorId;
    }

    public function setAuthorId(int|string|null $authorId): self
    {
        $this->authorId = $authorId;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(?string $slug): self
    {
        $this->slug = $slug;

        return $this;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(?string $summary): self
    {
        $this->summary = $summary;

        return $this;
    }

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function setBody(?string $body): self
    {
        $this->body = $body;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getMeta(): array
    {
        return $this->meta;
    }

    /** @param array<string, mixed> $meta */
    public function setMeta(array $meta): self
    {
        $this->meta = $meta;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status->value;
    }

    public function setStatus(ContentStatus|string $status): self
    {
        $this->status = $this->normalizeStatus($status);

        return $this;
    }

    public function publish(): self
    {
        return $this->setStatus(ContentStatus::PUBLISHED);
    }

    public function archive(): self
    {
        return $this->setStatus(ContentStatus::ARCHIVED);
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function setSortOrder(int $sortOrder): self
    {
        $this->sortOrder = $sortOrder;

        return $this;
    }

    public function getViewCount(): int
    {
        return $this->viewCount;
    }

    public function setViewCount(int $viewCount): self
    {
        $this->viewCount = $viewCount;

        return $this;
    }

    public function getPublishedAt(): ?DateTimeInterface
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?DateTimeInterface $publishedAt): self
    {
        $this->publishedAt = $publishedAt;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTimeInterface $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getDeletedAt(): ?DateTimeInterface
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?DateTimeInterface $deletedAt): self
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_type' => $this->tenantType,
            'tenant_id' => $this->tenantId,
            'author_id' => $this->authorId,
            'type' => $this->type,
            'title' => $this->title,
            'slug' => $this->slug,
            'summary' => $this->summary,
            'body' => $this->body,
            'meta' => $this->meta,
            'status' => $this->status->value,
            'sort_order' => $this->sortOrder,
            'view_count' => $this->viewCount,
            'published_at' => $this->publishedAt?->format(DateTimeInterface::ATOM),
            'created_at' => $this->createdAt->format(DateTimeInterface::ATOM),
            'updated_at' => $this->updatedAt->format(DateTimeInterface::ATOM),
            'deleted_at' => $this->deletedAt?->format(DateTimeInterface::ATOM),
        ];
    }

    private function normalizeStatus(ContentStatus|string $status): ContentStatus
    {
        if ($status instanceof ContentStatus) {
            return $status;
        }

        return ContentStatus::tryFrom($status) ?? throw new InvalidContentStatusException($status);
    }
}
