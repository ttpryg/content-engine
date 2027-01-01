<?php

declare(strict_types=1);

namespace Ttpryg\ContentEngine\Tests\Unit\Domain\ValueObject;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Ttpryg\ContentEngine\Domain\Entity\Category;
use Ttpryg\ContentEngine\Domain\Entity\Content;
use Ttpryg\ContentEngine\Domain\ValueObject\Ulid;

/**
 * Membuktikan id content & category memakai ULID (prefix maksimal 4 karakter
 * + 26 karakter Crockford Base32) dan hanya di-generate saat caller tidak
 * menyediakan id sendiri.
 */
class UlidTest extends TestCase
{
    public function test_generate_returns_prefix_plus_26_character_ulid(): void
    {
        $id = Ulid::generate('cnt_');

        $this->assertSame(30, strlen($id));
        $this->assertStringStartsWith('cnt_', $id);
        $this->assertMatchesRegularExpression('/^cnt_[0-9A-HJKMNP-TV-Z]{26}$/', $id);
    }

    public function test_generate_supports_custom_and_empty_prefix(): void
    {
        $this->assertMatchesRegularExpression('/^ctg_[0-9A-HJKMNP-TV-Z]{26}$/', Ulid::generate('ctg_'));
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', Ulid::generate(''));
    }

    public function test_generate_rejects_prefix_longer_than_four_characters(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ULID prefix must be at most 4 characters.');

        Ulid::generate('toolong');
    }

    public function test_generated_ids_are_unique(): void
    {
        $ids = [];
        for ($i = 0; $i < 100; $i++) {
            $ids[] = Ulid::generate('cnt_');
        }

        $this->assertCount(100, array_unique($ids));
    }

    public function test_content_generates_ulid_when_id_omitted(): void
    {
        $content = new Content('Hello World', type: 'post', slug: 'hello-world');

        $this->assertStringStartsWith(Content::DEFAULT_ID_PREFIX, (string) $content->getId());
        $this->assertSame(30, strlen((string) $content->getId()));
    }

    public function test_content_keeps_explicit_id(): void
    {
        $content = new Content('Hello World', id: 10);

        $this->assertSame(10, $content->getId());
    }

    public function test_category_generates_ulid_when_id_omitted(): void
    {
        $category = new Category('Technology', 'technology');

        $this->assertStringStartsWith(Category::DEFAULT_ID_PREFIX, (string) $category->getId());
        $this->assertSame(30, strlen((string) $category->getId()));
    }

    public function test_category_keeps_explicit_id(): void
    {
        $category = new Category('Technology', 'technology', id: 7);

        $this->assertSame(7, $category->getId());
    }

    public function test_default_id_prefixes_are_at_most_four_characters(): void
    {
        $this->assertLessThanOrEqual(Ulid::MAX_PREFIX_LENGTH, strlen(Content::DEFAULT_ID_PREFIX));
        $this->assertLessThanOrEqual(Ulid::MAX_PREFIX_LENGTH, strlen(Category::DEFAULT_ID_PREFIX));
    }
}
