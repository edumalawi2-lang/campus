<?php
require_once __DIR__ . '/news.php';

$user = current_user();
$needsAdminSetup = $user === null && administrator_count() === 0;
$pageTitle = $pageTitle ?? 'Campus Buzz Media | Mzuzu University';
$pageDescription = $pageDescription ?? 'Independent student journalism from Mzuzu University.';
$activeNav = $activeNav ?? '';
$headerStories = public_news_content();
$headerSearchQuery = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$today = date('Y-m-d');
$todayLabel = date('l, F j, Y');
?>
<?php if (!defined('STREAMED_SITE_SKELETON')): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Campus Buzz Media">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($pageDescription) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="home-page">
<?php else: ?>
<style>#site-loading-skeleton { display: none !important; }</style>
<?php endif; ?>
    <div class="news-topbar">
        <div class="news-container news-topbar-inner">
            <span class="news-topbar-brand"><strong>CAMPUS BUZZ MEDIA</strong><small>GET BUZZ, SHARE THE VIBES</small></span>
            <time datetime="<?= e($today) ?>"><?= e($todayLabel) ?></time>
        </div>
    </div>

    <header class="news-container news-masthead" id="top">
        <a class="news-wordmark" href="index" aria-label="Campus Buzz Media home">
            <img class="news-brand-image" src="../assets/images/campus-buzz%20logo.jpg" alt="">
            <span class="news-wordmark-copy">
                <span class="news-wordmark-title">Campus<span>Buzz</span></span>
                <span class="news-wordmark-subtitle">MEDIA · MZUZU UNIVERSITY</span>
            </span>
        </a>
        <div class="masthead-note">
            <img src="../assets/images/mzuni-logo.png" alt="">
            <span class="masthead-note-copy"><strong>MZUZU UNIVERSITY</strong><small>Get Buzz, Share the Vibes</small></span>
        </div>
        <div class="masthead-actions">
            <?php if ($user): ?>
                <a class="news-button news-button-outline" href="dashboard">Campus Buzz <span aria-hidden="true">↗</span></a>
            <?php else: ?>
                <a class="news-login-link" href="login">Member sign in</a>
                <img class="masthead-mobile-logo" src="../assets/images/mzuni-logo.png" alt="Mzuzu University">
                <?php if ($needsAdminSetup): ?>
                    <a class="news-button" href="setup">Set up Campus Buzz <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </header>

    <nav class="news-nav" aria-label="Main navigation">
        <div class="news-container news-nav-container">
            <input class="news-nav-toggle-input" type="checkbox" id="main-navigation-toggle" aria-controls="main-navigation-links" aria-label="Toggle main navigation">
            <label class="news-nav-toggle" for="main-navigation-toggle">
                <span class="news-nav-toggle-icon" aria-hidden="true"><i></i><i></i><i></i></span>
                <span>Menu</span>
            </label>
            <div class="news-nav-inner" id="main-navigation-links">
                <a class="<?= $activeNav === 'home' ? 'news-nav-active' : '' ?>" href="index">Home</a>
                <a class="<?= $activeNav === 'news' ? 'news-nav-active' : '' ?>" href="news">News</a>
                <?php foreach ($headerStories['categories'] as $slug => $category): ?>
                    <a class="<?= $activeNav === $slug ? 'news-nav-active' : '' ?>" href="category?category=<?= e(rawurlencode($slug)) ?>"><?= e($category['label']) ?></a>
                <?php endforeach; ?>
                <a class="<?= $activeNav === 'about' ? 'news-nav-active' : '' ?>" href="about">About</a>
                <a class="<?= $activeNav === 'team' ? 'news-nav-active' : '' ?>" href="team">Our Team</a>
                <a class="<?= $activeNav === 'contact' ? 'news-nav-active' : '' ?>" href="contact">Contact</a>
                <?php if (!$user): ?>
                    <a class="news-mobile-signin" href="login">Member sign in</a>
                <?php endif; ?>
            </div>
            <form class="news-nav-search" action="news" method="get" role="search">
                <label class="visually-hidden" for="site-story-search">Search stories</label>
                <input id="site-story-search" type="search" name="q" value="<?= e($headerSearchQuery) ?>" placeholder="Search stories" maxlength="100">
                <button type="submit">Search</button>
            </form>
        </div>
    </nav>
    <?php if ($headerStories['articles']): ?>
        <section class="news-flashbar" aria-label="Flash news headlines">
            <div class="news-container news-flashbar-inner">
                <strong class="news-flash-label">FLASH NEWS</strong>
                <div class="news-flash-viewport">
                    <div class="news-flash-track">
                        <div class="news-flash-items">
                            <?php foreach ($headerStories['articles'] as $story): ?>
                                <a href="article?slug=<?= e(rawurlencode($story['slug'])) ?>">
                                    <span><?= e($headerStories['categories'][$story['category']]['label']) ?></span>
                                    <?= e($story['title']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <div class="news-flash-items" aria-hidden="true">
                            <?php foreach ($headerStories['articles'] as $story): ?>
                                <span>
                                    <b><?= e($headerStories['categories'][$story['category']]['label']) ?></b>
                                    <?= e($story['title']) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>
