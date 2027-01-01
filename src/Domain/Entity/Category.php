<?php

declare(strict_types=1);

namespace Ttpryg\ContentEngine\Domain\Entity;

use DateTimeImmutable;
use DateTimeInterface;
use Ttpryg\ContentEngine\Domain\ValueObject\Ulid;

class Category
{
    /** Prefix ULID bawaan untuk id category (maksimal 4 karakter). */
    public const DEFAULT_ID_PREFIX = 'ctg_';

    private int|string $id;

    private readonly DateTimeInterface $createdAt;

    public function __construct(
        private string $name,
        private string $slug,
        private string $type = 'category',
        int|string|null $id = null,
        ?DateTimeInterface $createdAt = null
    ) {
        $this->id = $id ?? Ulid::generate(self::DEFAULT_ID_PREFIX);
        $this->createdAt = $createdAt ?? new DateTimeImmutable;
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;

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

    public function getCreatedAt(): ?DateTimeInterface
    {
        return $this->createdAt;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'type' => $this->type,
            'created_at' => $this->createdAt->format(DateTimeInterface::ATOM),
        ];
    }
}
