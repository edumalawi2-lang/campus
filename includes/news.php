<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function news_categories(): array
{
    return database_connection()->query(
        'SELECT id, slug, name, description FROM news_categories ORDER BY name ASC'
    )->fetchAll();
}

function find_news_category_by_id(int $categoryId): ?array
{
    $statement = database_connection()->prepare(
        'SELECT id, slug, name, description FROM news_categories WHERE id = :id LIMIT 1'
    );
    $statement->execute([':id' => $categoryId]);
    $category = $statement->fetch();
    return $category !== false ? $category : null;
}

function category_slug(string $name): string
{
    $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
    return substr($slug !== '' ? $slug : 'section', 0, 70);
}

function save_news_category(?int $categoryId, string $name, string $description): int
{
    $name = trim($name);
    $description = trim($description);
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        throw new InvalidArgumentException('Enter a category name between 2 and 100 characters.');
    }
    if (mb_strlen($description) > 500) {
        throw new InvalidArgumentException('Keep the category description to 500 characters or fewer.');
    }

    $pdo = database_connection();
    $slug = category_slug($name);
    $duplicate = $pdo->prepare(
        'SELECT id FROM news_categories WHERE slug = :slug
         AND (:category_id IS NULL OR id <> :category_id_for_exclusion) LIMIT 1'
    );
    $duplicate->execute([
        ':slug' => $slug,
        ':category_id' => $categoryId,
        ':category_id_for_exclusion' => $categoryId,
    ]);
    if ($duplicate->fetch() !== false) {
        throw new InvalidArgumentException('A category with this name already exists.');
    }

    if ($categoryId === null) {
        $statement = $pdo->prepare(
            'INSERT INTO news_categories (slug, name, description) VALUES (:slug, :name, :description)'
        );
        $statement->execute([':slug' => $slug, ':name' => $name, ':description' => $description]);
        return (int) $pdo->lastInsertId();
    }

    if (find_news_category_by_id($categoryId) === null) {
        throw new InvalidArgumentException('That category could not be found.');
    }
    $statement = $pdo->prepare(
        'UPDATE news_categories SET slug = :slug, name = :name, description = :description WHERE id = :id'
    );
    $statement->execute([
        ':slug' => $slug,
        ':name' => $name,
        ':description' => $description,
        ':id' => $categoryId,
    ]);

    return $categoryId;
}

function public_team_members(): array
{
    $pdo = database_connection();
    $members = $pdo->query(
        "SELECT id, name, role, profile_image, profile_bio
         FROM users
         WHERE EXISTS (SELECT 1 FROM user_roles WHERE user_roles.user_id = users.id)
         ORDER BY FIELD(role, 'admin', 'publisher', 'editor', 'reporter', 'writer'), name ASC"
    )->fetchAll();
    $roles = $pdo->query(
        "SELECT user_id, role FROM user_roles
         ORDER BY FIELD(role, 'admin', 'publisher', 'editor', 'reporter', 'writer')"
    )->fetchAll();
    $rolesByUser = [];
    foreach ($roles as $row) {
        $rolesByUser[(string) $row['user_id']][] = (string) $row['role'];
    }

    foreach ($members as &$member) {
        $member['roles'] = $rolesByUser[(string) $member['id']] ?? [];
    }
    unset($member);

    return $members;
}

function public_news_content(): array
{
    $categories = [];
    foreach (news_categories() as $category) {
        $categories[$category['slug']] = [
            'label' => $category['name'],
            'description' => $category['description'],
        ];
    }

    $statement = database_connection()->query(
        'SELECT a.id, a.slug, a.title, a.excerpt, a.featured_image, a.published_at,
                c.slug AS category_slug, c.name AS category_name
         FROM articles a
         JOIN news_categories c ON c.id = a.category_id
         WHERE a.status = "published"
         ORDER BY a.published_at DESC, a.updated_at DESC'
    );

    $articles = [];
    foreach ($statement->fetchAll() as $article) {
        $article['category'] = $article['category_slug'];
        $articles[] = $article;
    }

    return ['categories' => $categories, 'articles' => $articles];
}

function find_news_category(string $slug): ?array
{
    $statement = database_connection()->prepare(
        'SELECT id, slug, name, description FROM news_categories WHERE slug = :slug LIMIT 1'
    );
    $statement->execute([':slug' => $slug]);
    $category = $statement->fetch();
    return $category !== false ? $category : null;
}

function published_articles(?int $categoryId = null, string $search = ''): array
{
    $sql = 'SELECT a.id, a.slug, a.title, a.excerpt, a.featured_image, a.created_at, a.published_at,
                   c.slug AS category_slug, c.name AS category_name,
                   u.name AS author_name
            FROM articles a
            JOIN news_categories c ON c.id = a.category_id
            JOIN users u ON u.id = a.author_id
            WHERE a.status = :status';
    $parameters = [':status' => 'published'];

    if ($categoryId !== null) {
        $sql .= ' AND a.category_id = :category_id';
        $parameters[':category_id'] = $categoryId;
    }

    if ($search !== '') {
        $sql .= ' AND (a.title LIKE :search_title OR a.excerpt LIKE :search_excerpt OR a.body LIKE :search_body)';
        $likeSearch = '%' . $search . '%';
        $parameters[':search_title'] = $likeSearch;
        $parameters[':search_excerpt'] = $likeSearch;
        $parameters[':search_body'] = $likeSearch;
    }

    $sql .= ' ORDER BY a.published_at DESC, a.updated_at DESC';
    $statement = database_connection()->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll();
}

function find_published_article(string $slug): ?array
{
    $statement = database_connection()->prepare(
        'SELECT a.id, a.slug, a.title, a.excerpt, a.body, a.featured_image, a.created_at, a.published_at,
                c.slug AS category_slug, c.name AS category_name,
                u.name AS author_name
         FROM articles a
         JOIN news_categories c ON c.id = a.category_id
         JOIN users u ON u.id = a.author_id
         WHERE a.slug = :slug AND a.status = :status
         LIMIT 1'
    );
    $statement->execute([':slug' => $slug, ':status' => 'published']);
    $article = $statement->fetch();
    return $article !== false ? $article : null;
}

function newsroom_articles(array $user): array
{
    $sql = 'SELECT a.id, a.author_id, a.slug, a.title, a.excerpt, a.body, a.featured_image,
                   a.status, a.updated_at, a.review_note,
                   c.name AS category_name, u.name AS author_name
            FROM articles a
            JOIN news_categories c ON c.id = a.category_id
            JOIN users u ON u.id = a.author_id';
    $parameters = [];

    if (!user_has_role($user, ['admin', 'publisher'])) {
        $sql .= ' WHERE a.author_id = :author_id';
        $parameters[':author_id'] = $user['id'];
    }

    $sql .= " ORDER BY FIELD(a.status, 'review', 'approved', 'draft', 'published'), a.updated_at DESC";
    $statement = database_connection()->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll();
}

function find_newsroom_article(string $id): ?array
{
    $statement = database_connection()->prepare(
        'SELECT a.*, c.slug AS category_slug, c.name AS category_name, u.name AS author_name
         FROM articles a
         JOIN news_categories c ON c.id = a.category_id
         JOIN users u ON u.id = a.author_id
         WHERE a.id = :id
         LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $article = $statement->fetch();
    return $article !== false ? $article : null;
}

function article_slug(string $title): string
{
    $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
    return $slug !== '' ? substr($slug, 0, 170) : 'campus-story';
}

function save_newsroom_article(array $user, ?string $articleId, array $values): string
{
    $pdo = database_connection();
    $categoryStatement = $pdo->prepare('SELECT id FROM news_categories WHERE id = :id LIMIT 1');
    $categoryStatement->execute([':id' => $values['category_id']]);
    if ($categoryStatement->fetch() === false) {
        throw new InvalidArgumentException('Choose a valid story section.');
    }

    if ($articleId !== null) {
        $article = find_newsroom_article($articleId);
        if ($article === null) {
            throw new InvalidArgumentException('That story could not be found.');
        }
        if ($article['status'] === 'published') {
            throw new InvalidArgumentException('Published stories cannot be changed here.');
        }
        if (!user_has_role($user, 'admin') && $article['author_id'] !== $user['id']) {
            throw new RuntimeException('You do not have permission to change this story.');
        }
        if (!user_has_role($user, 'admin') && $article['status'] !== 'draft') {
            throw new InvalidArgumentException('Only draft stories can be edited. Check for publisher feedback.');
        }

        $id = $articleId;
        $createdAt = $article['created_at'];
    } else {
        $id = bin2hex(random_bytes(16));
        $createdAt = date('Y-m-d H:i:s');
    }

    $slug = article_slug($values['title']);
    if ($articleId !== null) {
        $slug .= '-' . substr($id, 0, 8);
    }

    if ($articleId === null) {
        $statement = $pdo->prepare(
            'INSERT INTO articles
                (id, author_id, category_id, slug, title, excerpt, body, status, review_note, created_at, updated_at)
             VALUES
                (:id, :author_id, :category_id, :slug, :title, :excerpt, :body, :status, :review_note, :created_at, :updated_at)'
        );
        $statement->execute([
            ':id' => $id,
            ':author_id' => $user['id'],
            ':category_id' => $values['category_id'],
            ':slug' => $slug . '-' . substr($id, 0, 8),
            ':title' => $values['title'],
            ':excerpt' => $values['excerpt'],
            ':body' => $values['body'],
            ':status' => 'draft',
            ':review_note' => '',
            ':created_at' => $createdAt,
            ':updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $id;
    }

    $statement = $pdo->prepare(
        'UPDATE articles
         SET category_id = :category_id, slug = :slug, title = :title, excerpt = :excerpt,
             body = :body, review_note = :review_note, updated_at = :updated_at
         WHERE id = :id'
    );
    $statement->execute([
        ':category_id' => $values['category_id'],
        ':slug' => $slug,
        ':title' => $values['title'],
        ':excerpt' => $values['excerpt'],
        ':body' => $values['body'],
        ':review_note' => '',
        ':updated_at' => date('Y-m-d H:i:s'),
        ':id' => $id,
    ]);

    return $id;
}

function update_article_featured_image(string $articleId, string $fileName): void
{
    $statement = database_connection()->prepare(
        'UPDATE articles SET featured_image = :featured_image, updated_at = :updated_at
         WHERE id = :id AND status <> :published_status'
    );
    $statement->execute([
        ':featured_image' => $fileName,
        ':updated_at' => date('Y-m-d H:i:s'),
        ':id' => $articleId,
        ':published_status' => 'published',
    ]);

    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('The featured image could not be linked to the story.');
    }
}

function update_article_status(string $articleId, string $status, string $reviewNote = ''): void
{
    if (!in_array($status, ['draft', 'review', 'approved', 'published'], true)) {
        throw new InvalidArgumentException('Choose a valid story status.');
    }

    $statement = database_connection()->prepare(
        'UPDATE articles SET status = :status, review_note = :review_note,
            published_at = :published_at, updated_at = :updated_at
         WHERE id = :id'
    );
    $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
    $statement->execute([
        ':status' => $status,
        ':review_note' => $reviewNote,
        ':published_at' => $publishedAt,
        ':updated_at' => date('Y-m-d H:i:s'),
        ':id' => $articleId,
    ]);

    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('The story status could not be updated.');
    }
}
