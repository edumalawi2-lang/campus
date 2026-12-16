<?php
require_once dirname(__DIR__) . '/includes/custom_pages.php';

$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
$page = $slug !== '' ? find_published_custom_page($slug) : null;

if ($page === null) {
    http_response_code(404);
    $pageTitle = 'Page not found | Campus Buzz Media';
    $pageDescription = 'The requested Campus Buzz page could not be found.';
} else {
    $pageTitle = $page['title'] . ' | Campus Buzz Media';
    $pageDescription = mb_substr(
        (string) preg_replace('/\s+/', ' ', trim((string) $page['body'])),
        0,
        160
    );
}
$activeNav = '';
require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span><?= $page !== null ? e($page['title']) : 'Not found' ?></p>
    <?php if ($page === null): ?>
        <section class="empty-state">
            <span class="news-kicker">404 / PAGE NOT FOUND</span>
            <h1>That page isn’t here.</h1>
            <p>It may be unpublished, or the link may be incorrect.</p>
            <a class="news-button" href="index">Back to Campus Buzz <span aria-hidden="true">↗</span></a>
        </section>
    <?php else: ?>
        <article class="custom-page-content">
            <header class="page-intro">
                <span class="news-kicker">CAMPUS BUZZ MEDIA</span>
                <h1><?= e($page['title']) ?></h1>
            </header>
            <div class="article-content">
                <?php foreach (preg_split('/\R{2,}/', trim((string) $page['body'])) as $paragraph): ?>
                    <?php if (trim($paragraph) !== ''): ?><p><?= nl2br(e(trim($paragraph))) ?></p><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
