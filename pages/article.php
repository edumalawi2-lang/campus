<?php
require_once dirname(__DIR__) . '/includes/news.php';
$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
$story = $slug !== '' ? find_published_article($slug) : null;

if ($story === null) {
    http_response_code(404);
    $pageTitle = 'Story not found | Campus Buzz Media';
    $pageDescription = 'The requested Campus Buzz story could not be found.';
    $activeNav = 'news';
} else {
    $pageTitle = $story['title'] . ' | Campus Buzz Media';
    $pageDescription = $story['excerpt'];
    $activeNav = $story['category_slug'];
}

require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span><a href="news">News</a><span>/</span><?= $story !== null ? e($story['category_name']) : 'Not found' ?></p>
    <?php if ($story === null): ?>
        <section class="empty-state">
            <span class="news-kicker">404 / STORY NOT FOUND</span>
            <h1>That story isn’t here.</h1>
            <p>It may have moved, or the link may be incorrect. Browse the newsroom archive to find another story.</p>
            <a class="news-button" href="news">Browse news <span aria-hidden="true">↗</span></a>
        </section>
    <?php else: ?>
        <article class="article-page">
            <header class="article-heading">
                <a class="article-category" href="category?category=<?= e(rawurlencode($story['category_slug'])) ?>"><?= e($story['category_name']) ?></a>
                <h1><?= e($story['title']) ?></h1>
                <p class="article-deck"><?= e($story['excerpt']) ?></p>
                <div class="article-byline"><span>By <?= e($story['author_name']) ?></span><span><?= e(date('F j, Y', strtotime((string) $story['published_at']))) ?></span></div>
            </header>
            <div class="article-art story-art-<?= e($story['category_slug']) ?><?= !empty($story['featured_image']) ? ' article-art-with-image' : '' ?>" role="img" aria-label="<?= !empty($story['featured_image']) ? 'Featured image for ' . e($story['title']) : 'Campus Buzz story illustration' ?>">
                <?php if (!empty($story['featured_image'])): ?><img class="article-featured-image" src="article-image?id=<?= e(rawurlencode((string) $story['id'])) ?>" alt=""><?php endif; ?>
                <span><?= e(strtoupper($story['category_name'])) ?></span><b aria-hidden="true">CBM</b>
            </div>
            <div class="article-content">
                <?php foreach (preg_split('/\R{2,}/', trim((string) $story['body'])) as $paragraph): ?>
                    <?php if (trim($paragraph) !== ''): ?><p><?= nl2br(e(trim($paragraph))) ?></p><?php endif; ?>
                <?php endforeach; ?>
                <a class="story-read-link" href="news">← Back to all stories</a>
            </div>
        </article>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
