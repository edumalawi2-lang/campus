<?php
require_once dirname(__DIR__) . '/includes/news.php';
$requestedCategory = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
$searchQuery = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 100)) : '';
$category = find_news_category($requestedCategory);
$stories = [];

if ($category !== null) {
    $stories = published_articles((int) $category['id'], $searchQuery);
} else {
    http_response_code(404);
}

$pageTitle = $category !== null ? $category['name'] . ' | Campus Buzz Media' : 'Section not found | Campus Buzz Media';
$pageDescription = $category !== null ? $category['description'] : 'The requested Campus Buzz section could not be found.';
$activeNav = $category !== null ? $category['slug'] : '';
require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span><a href="news">News</a><span>/</span><?= $category !== null ? e($category['name']) : 'Not found' ?></p>
    <?php if ($category === null): ?>
        <section class="empty-state">
            <span class="news-kicker">404 / SECTION NOT FOUND</span>
            <h1>We can’t find that section.</h1>
            <p>Choose one of the newsroom sections or return to all stories.</p>
            <a class="news-button" href="news">Browse news <span aria-hidden="true">↗</span></a>
        </section>
    <?php else: ?>
        <section class="page-intro">
            <span class="news-kicker">NEWSROOM SECTION</span>
            <h1><?= e($category['name']) ?></h1>
            <p><?= e($category['description']) ?></p>
        </section>
        <div class="archive-layout">
            <section class="story-list" aria-label="<?= e($category['name']) ?> published stories">
                <div class="archive-heading">
                    <h2>Stories in <?= e($category['name']) ?></h2>
                    <span><?= count($stories) ?> <?= count($stories) === 1 ? 'story' : 'stories' ?></span>
                </div>
                <?php if ($stories): ?>
                    <div class="story-grid">
                        <?php foreach ($stories as $story): ?>
                            <article class="story-card">
                                <a class="story-card-art story-art-<?= e($story['category_slug']) ?><?= !empty($story['featured_image']) ? ' story-card-art-with-image' : '' ?>" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>" aria-label="Read story: <?= e($story['title']) ?>">
                                    <?php if (!empty($story['featured_image'])): ?><img class="story-featured-image" src="article-image?id=<?= e(rawurlencode((string) $story['id'])) ?>" alt=""><?php endif; ?>
                                    <span><?= e(strtoupper($category['name'])) ?></span>
                                    <b aria-hidden="true">CBM</b>
                                </a>
                                <div class="story-card-copy">
                                    <div class="story-meta"><span><?= e($category['name']) ?></span><span><?= e(date('M j, Y', strtotime((string) $story['published_at']))) ?></span></div>
                                    <h3><a href="article?slug=<?= e(rawurlencode($story['slug'])) ?>"><?= e($story['title']) ?></a></h3>
                                    <p><?= e($story['excerpt']) ?></p>
                                    <a class="story-read-link" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>">Read story <span aria-hidden="true">↗</span></a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-state-message">There are no published stories in this section yet.</p>
                <?php endif; ?>
            </section>
            <aside class="archive-sidebar">
                <section class="archive-widget">
                    <span class="news-kicker">BROWSE BY SECTION</span>
                    <h2>Explore topics</h2>
                    <?php foreach (news_categories() as $item): ?>
                        <a class="archive-category-link" href="category?category=<?= e(rawurlencode($item['slug'])) ?>"><?= e($item['name']) ?><span aria-hidden="true">↗</span></a>
                    <?php endforeach; ?>
                </section>
                <p class="sample-notice"><strong>Editorial workflow</strong><br>Only published stories are shown in this public section.</p>
            </aside>
        </div>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
