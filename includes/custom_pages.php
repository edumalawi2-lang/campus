<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function custom_pages(): array
{
    return database_connection()->query(
        'SELECT id, title, slug, status, updated_at, published_at
         FROM custom_pages
         ORDER BY updated_at DESC, title ASC'
    )->fetchAll();
}

function find_custom_page_by_id(string $pageId): ?array
{
    if (!preg_match('/\A[a-f0-9]{32}\z/i', $pageId)) {
        return null;
    }

    $statement = database_connection()->prepare(
        'SELECT id, title, slug, body, status, created_at, updated_at, published_at
         FROM custom_pages WHERE id = :id LIMIT 1'
    );
    $statement->execute([':id' => strtolower($pageId)]);
    $page = $statement->fetch();
    return $page !== false ? $page : null;
}

function find_published_custom_page(string $slug): ?array
{
    $statement = database_connection()->prepare(
        'SELECT id, title, slug, body, published_at
         FROM custom_pages WHERE slug = :slug AND status = :status LIMIT 1'
    );
    $statement->execute([':slug' => $slug, ':status' => 'published']);
    $page = $statement->fetch();
    return $page !== false ? $page : null;
}

function custom_page_slug(string $slug, string $title): string
{
    $source = trim($slug) !== '' ? trim($slug) : $title;
    $normalized = trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($source)), '-');
    return rtrim(substr($normalized, 0, 100), '-');
}

function save_custom_page(
    ?string $pageId,
    string $title,
    string $slug,
    string $body,
    string $status,
    string $userId
): string {
    $title = trim($title);
    $body = trim($body);
    $slug = custom_page_slug($slug, $title);

    if (mb_strlen($title) < 2 || mb_strlen($title) > 160) {
        throw new InvalidArgumentException('Enter a page title between 2 and 160 characters.');
    }
    if ($slug === '') {
        throw new InvalidArgumentException('Enter a URL slug using English letters or numbers.');
    }
    if (mb_strlen($body) < 1 || mb_strlen($body) > 50000) {
        throw new InvalidArgumentException('Page content is required and must be 50,000 characters or fewer.');
    }
    if (!in_array($status, ['draft', 'published'], true)) {
        throw new InvalidArgumentException('Choose draft or published as the page status.');
    }
    if (!preg_match('/\A[a-f0-9]{16}\z/i', $userId)) {
        throw new InvalidArgumentException('The administrator account could not be verified.');
    }
    if ($pageId !== null && !preg_match('/\A[a-f0-9]{32}\z/i', $pageId)) {
        throw new InvalidArgumentException('The selected page could not be verified.');
    }

    $pdo = database_connection();
    $duplicate = $pdo->prepare(
        'SELECT id FROM custom_pages WHERE slug = :slug
         AND (:page_id IS NULL OR id <> :page_id_for_exclusion) LIMIT 1'
    );
    $duplicate->execute([
        ':slug' => $slug,
        ':page_id' => $pageId,
        ':page_id_for_exclusion' => $pageId,
    ]);
    if ($duplicate->fetch() !== false) {
        throw new InvalidArgumentException('A page with this URL slug already exists.');
    }

    $now = date('Y-m-d H:i:s');
    if ($pageId === null) {
        $pageId = bin2hex(random_bytes(16));
        $publishedAt = $status === 'published' ? $now : null;
        $statement = $pdo->prepare(
            'INSERT INTO custom_pages
                (id, title, slug, body, status, created_by, updated_by, created_at, updated_at, published_at)
             VALUES
                (:id, :title, :slug, :body, :status, :created_by, :updated_by, :created_at, :updated_at, :published_at)'
        );
        $statement->execute([
            ':id' => $pageId,
            ':title' => $title,
            ':slug' => $slug,
            ':body' => $body,
            ':status' => $status,
            ':created_by' => $userId,
            ':updated_by' => $userId,
            ':created_at' => $now,
            ':updated_at' => $now,
            ':published_at' => $publishedAt,
        ]);
        return $pageId;
    }

    $existingPage = find_custom_page_by_id($pageId);
    if ($existingPage === null) {
        throw new InvalidArgumentException('That page could not be found.');
    }

    $publishedAt = $status === 'published'
        ? ($existingPage['status'] === 'published' && $existingPage['published_at'] !== null
            ? $existingPage['published_at']
            : $now)
        : null;
    $statement = $pdo->prepare(
        'UPDATE custom_pages
         SET title = :title, slug = :slug, body = :body, status = :status,
             updated_by = :updated_by, updated_at = :updated_at, published_at = :published_at
         WHERE id = :id'
    );
    $statement->execute([
        ':title' => $title,
        ':slug' => $slug,
        ':body' => $body,
        ':status' => $status,
        ':updated_by' => $userId,
        ':updated_at' => $now,
        ':published_at' => $publishedAt,
        ':id' => $pageId,
    ]);

    return $pageId;
}

function delete_custom_page(string $pageId): bool
{
    if (!preg_match('/\A[a-f0-9]{32}\z/i', $pageId)) {
        return false;
    }

    $statement = database_connection()->prepare('DELETE FROM custom_pages WHERE id = :id');
    $statement->execute([':id' => strtolower($pageId)]);
    return $statement->rowCount() === 1;
}
