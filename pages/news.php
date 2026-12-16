<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/loading_skeleton.php';
stream_public_loading_skeleton();
require_once dirname(__DIR__) . '/includes/news.php';
$searchQuery = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 100)) : '';
$stories = published_articles(null, $searchQuery);
$pageTitle = $searchQuery !== '' ? 'Search results | Campus Buzz Media' : 'News & Stories | Campus Buzz Media';
$pageDescription = $searchQuery !== '' ? 'Search published Campus Buzz stories.' : 'Browse Campus Buzz Media stories from Mzuzu University.';
$activeNav = 'news';
require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span>News</p>
    <section class="page-intro">
        <span class="news-kicker">CAMPUS BUZZ / THE NEWSROOM</span>
        <h1><?= $searchQuery !== '' ? 'Search results' : 'News &amp; stories' ?></h1>
        <p><?= $searchQuery !== '' ? 'Published stories matching “' . e($searchQuery) . '”.' : 'Explore the topics and perspectives that make up our campus newsroom.' ?></p>
    </section>
    <div class="archive-layout">
        <section class="story-list" aria-label="Published stories">
            <div class="archive-heading">
                <h2><?= $searchQuery !== '' ? 'Matching stories' : 'Latest from the newsroom' ?></h2>
                <span><?= count($stories) ?> <?= count($stories) === 1 ? 'story' : 'stories' ?></span>
            </div>
            <?php if ($stories): ?>
                <div class="story-grid">
                    <?php foreach ($stories as $story): ?>
                        <article class="story-card">
                            <a class="story-card-art story-art-<?= e($story['category_slug']) ?><?= !empty($story['featured_image']) ? ' story-card-art-with-image' : '' ?>" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>" aria-label="Read story: <?= e($story['title']) ?>">
                                <?php if (!empty($story['featured_image'])): ?><img class="story-featured-image" src="article-image?id=<?= e(rawurlencode((string) $story['id'])) ?>" alt=""><?php endif; ?>
                                <span><?= e(strtoupper($story['category_name'])) ?></span>
                                <b aria-hidden="true">CBM</b>
                            </a>
                            <div class="story-card-copy">
                                <div class="story-meta"><span><?= e($story['category_name']) ?></span><span><?= e(date('M j, Y', strtotime((string) $story['published_at']))) ?></span></div>
                                <h3><a href="article?slug=<?= e(rawurlencode($story['slug'])) ?>"><?= e($story['title']) ?></a></h3>
                                <p><?= e($story['excerpt']) ?></p>
                                <a class="story-read-link" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>">Read story <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state-message"><?= $searchQuery !== '' ? 'No published stories matched your search. Try another word or phrase.' : 'There are no published stories yet. Check back soon.' ?></p>
            <?php endif; ?>
        </section>
        <aside class="archive-sidebar">
            <section class="archive-widget">
                <span class="news-kicker">BROWSE BY SECTION</span>
                <h2>Explore topics</h2>
                <?php foreach (news_categories() as $category): ?>
                    <a class="archive-category-link" href="category?category=<?= e(rawurlencode($category['slug'])) ?>"><?= e($category['name']) ?><span aria-hidden="true">↗</span></a>
                <?php endforeach; ?>
            </section>
            <p class="sample-notice"><strong>From the newsroom</strong><br>Only editor-reviewed and published stories appear in the public archive.</p>
        </aside>
    </div>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
