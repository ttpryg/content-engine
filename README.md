# ContentEngine Library

`ttpryg/content-engine` is a framework-agnostic standalone PHP library for CMS content management (posts, pages, testimonials, FAQs), taxonomy (categories/tags), polymorphic multi-tenant scoping (`tenant_type`, `tenant_id`), automatic slug generation, metadata wrapping, and status lifecycle management.

## 🌟 Key Features

- **Framework Agnostic**: Compatible with any PHP 8.2+ project (Vanilla PHP, Slim, Laravel, Symfony, CodeIgniter).
- **Polymorphic Multi-Tenant Scoping**:
  - `tenant_type` & `tenant_id`: Generic scoping for stores (`store`), companies (`company`), blogs (`blog`), or organizations (`findByTenant`).
  - `author_id`: Track author/user ownership from `auth-user` (`findByAuthorId`).
  - `null` scoping: Global platform content managed by system admins (e.g. Terms of Service, Main Platform Blog).
- **Multi-Content Support**: Standardized handling for `post`, `page`, `testimonial`, `faq`, or custom content types.
- **Improved Database Schema**:
  - `contents` table with `tenant_type`, `tenant_id`, `author_id`, `summary` (excerpt), `sort_order`, `view_count`, `deleted_at` (soft deletes), and `meta` (JSON).
  - `categories` & `content_category` tables for Taxonomy (Categories & Tags).
- **Strongly Typed Meta Wrappers**:
  - `TestimonialMeta`: Company, Position, Rating, Avatar URL.
  - `SeoMeta`: Meta Title, Meta Description, OG Image, Keywords.
- **Automatic Slug Generator**: Converts titles to clean URLs with collision resolution (e.g. `my-post-1`, `my-post-2`), including soft-deleted entries so `restore()` never hits a unique-key collision. Explicit duplicate slugs are rejected with a domain exception, and global slugs are protected by a dedicated unique index.
- **Domain Events**: `ContentCreatedEvent`, `ContentPublishedEvent`, `ContentArchivedEvent`, `ContentDeletedEvent`, `ContentViewedEvent`, dispatched through the PSR-14 `Psr\EventDispatcher\EventDispatcherInterface` so any compliant dispatcher can be used.
- **Explicit Use Cases & DTOs**: content create/publish/archive/delete/view actions live in `Application\UseCase`, with `CreateContentRequest` replacing long primitive argument lists; `ContentService` remains the convenience facade.
- **Tenant-Exact Reads**: `findBySlug()` always scopes to the exact tenant, or to global content when the tenant is `null`, so a global lookup cannot leak another tenant's content.
- **Published-by-Default Reads**: `getContentBySlug()` only returns `published` content. Pass `status: null` (or an explicit status) for admin previews.
- **Security Hardening**: `ORDER BY` column whitelist (unknown columns throw `InvalidOrderByException`), pagination clamped to 1–100 rows (DoS prevention), escaped `LIKE` searches, validated table names, and parameterized PDO queries throughout.
- **Versioned Schema Migrations**: PHP-based migrations backed by [`ttpryg/database-migrator`](https://github.com/ttpryg/database-migrator) and a `content_engine_migrations` tracker table — migrations run once, are recorded only after success, support rollback, and resume safely after failures.
- **ULID Identifiers**: Content and category IDs are generated as ULIDs with configurable prefixes (`cnt_`, `ctg_`) — lexicographically sortable, collision‑resistant, and always 30 characters (4‑char prefix + 26‑char ULID) to fit the `VARCHAR(30)` columns. Pass your own `id` to the constructor to keep a custom value.
- **Scalability Options**: `deferViewCounts: true` skips the per-read `UPDATE view_count` (avoids row-lock contention under heavy traffic); `ContentViewedEvent` provides the hook for async buffering (Redis / queue).

---

## 🗄️ Database Schema

Run the migrations with `DatabaseMigrator` (see [Database Migrations](#-database-migrations)). The resulting schema includes the `contents` table (shown below) plus the `categories` and `content_category` (pivot) tables:

```sql
CREATE TABLE IF NOT EXISTS contents (
    id VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY COMMENT 'ULID content (cnt_ + 26 char)',
    tenant_type VARCHAR(50) NULL COMMENT 'Tipe tenant (store, company, blog)',
    tenant_id VARCHAR(100) NULL COMMENT 'ID tenant',
    author_id VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NULL COMMENT 'ID User (AuthUser, ULID usr_)',
    type VARCHAR(30) NOT NULL COMMENT 'page, post, testimonial, faq',
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NULL,
    summary VARCHAR(500) NULL,
    body LONGTEXT NULL,
    meta JSON NULL,
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    sort_order INT NOT NULL DEFAULT 0,
    view_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    published_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uk_tenant_slug (tenant_type, tenant_id, type, slug),
    INDEX idx_tenant_content (tenant_type, tenant_id, type, status),
    INDEX idx_author_content (author_id, status),
    INDEX idx_type_status_published (type, status, published_at),
    INDEX idx_slug_type (slug, type),
    INDEX idx_sort (type, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

> The `UNIQUE KEY uk_tenant_slug` prevents slug collisions across tenants per content type, and doubles as the composite index for `(tenant_type, tenant_id, type, slug)` lookups.

The `categories` and `content_category` tables use the same ULID key columns: `id` (`ctg_` + 26 char) and the pivot's `content_id`/`category_id` are all `VARCHAR(30)`.

---

## 🚀 Quick Usage Example

```php
use PDO;
use Ttpryg\ContentEngine\Application\DTO\CreateContentRequest;
use Ttpryg\ContentEngine\Application\Service\ContentService;
use Ttpryg\ContentEngine\Infrastructure\Persistence\Pdo\PdoContentRepository;
use Ttpryg\ContentEngine\Utilities\NativeSlugGenerator;

// 1. Initialize PDO & Services
$pdo = new PDO("mysql:host=localhost;dbname=my_db", "root", "secret");
$contentRepo = new PdoContentRepository($pdo);
$contentService = new ContentService($contentRepo, new NativeSlugGenerator);

// 2. Create Global Platform Announcement (Admin)
$globalPost = $contentService->createContent(new CreateContentRequest(
    title: 'Platform Maintenance Schedule',
    type: 'post',
    body: 'System will be updated on Sunday...',
    status: 'published'
));

// 3. Create Store-Specific News (Owner of Store 101)
$storePost = $contentService->createContent(new CreateContentRequest(
    title: 'Grand Opening Sale at Toko Sepatu Jaya!',
    type: 'post',
    body: 'Visit our store for 50% off...',
    status: 'published',
    authorId: 77,         // User ID from auth-user
    tenantType: 'store',  // Tenant Scope
    tenantId: '101'       // Store ID
));

// 4. Query Posts for Store 101
$storePosts = $contentRepo->findByTenant(tenantType: 'store', tenantId: '101', type: 'post');
```

---

## 🧱 Persistence Adapters

The module core (`src/`) depends only on repository ports. Concrete storage lives under `infrastructure/`:

- `Infrastructure\Persistence\Pdo\PdoContentRepository` and `PdoCategoryRepository` for production PDO storage (MySQL, MariaDB, SQLite).
- `Infrastructure\Persistence\InMemory\InMemoryContentRepository` and `InMemoryCategoryRepository` as fast fakes for tests and prototypes.

```php
use Ttpryg\ContentEngine\Infrastructure\Persistence\InMemory\InMemoryContentRepository;
use Ttpryg\ContentEngine\Infrastructure\Persistence\InMemory\InMemoryCategoryRepository;

$contentRepository = new InMemoryContentRepository;
$categoryRepository = new InMemoryCategoryRepository;
```

---

## 🔄 Database Migrations

Schema changes are managed by `DatabaseMigrator`, backed by [`ttpryg/database-migrator`](https://github.com/ttpryg/database-migrator). Migrations live in `database/migrations/` as dated PHP classes and are tracked in the `content_engine_migrations` table. Each migration runs once in filename order, is recorded **only after success**, and is retried on the next run if it fails.

```php
use Ttpryg\ContentEngine\Infrastructure\Database\DatabaseMigrator;

$migrator = new DatabaseMigrator($pdo);
$migrator->migrate();              // create/upgrade the schema
$migrator->rollback();             // revert the latest migration
$migrator->appliedMigrations();    // full applied history
```

The baseline migration is driver-aware (SQLite and MySQL/MariaDB), creates the `contents`, `categories`, and `content_category` tables plus lookup indexes, and can be rolled back. A dedicated migration adds a generated `global_slug_key` and unique index so slugs for global content (nullable tenant columns) are also protected on both MySQL and SQLite.

> Databases previously tracked by the SQL-based runner remain compatible: the legacy `001_add_unique_tenant_slug` record is recognised through the new migration's alias.

---

## ⚡ High-Traffic View Counting

By default, every read via `getContentBySlug()` runs `UPDATE contents SET view_count = view_count + 1`, taking a row lock per read. Under heavy traffic, enable deferred counting:

```php
use Ttpryg\ContentEngine\Application\Service\ContentService;
use Ttpryg\ContentEngine\Utilities\NativeSlugGenerator;

$contentService = new ContentService(
    contentRepository: $contentRepo,
    slugGenerator: new NativeSlugGenerator,
    eventDispatcher: $dispatcher,
    deferViewCounts: true   // no UPDATE on read
);
```

`ContentViewedEvent` is still dispatched on every read — subscribe a listener that buffers counts (e.g. in Redis or `_modules/queue`) and flushes them in batches. The default (`deferViewCounts: false`) preserves the original behaviour.

Public reads are restricted to `published` content by default. Pass `status: null` to include any status (for example in an authenticated admin preview), or pass `status: 'draft'` explicitly.

---

## 🛠️ Development

```bash
composer test      # PHPUnit (unit + integration, in-memory SQLite; MySQL when CONTENT_ENGINE_MYSQL_DSN is set)
composer analyse   # PHPStan level 8 (src, infrastructure, migrations, tests)
composer fix       # Rector + Pint (auto-fix)
composer fix:check # Rector dry-run + Pint test + PHPStan (CI gate)
```

---

## 📄 License
MIT License.
