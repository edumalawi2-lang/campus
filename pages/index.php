<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/loading_skeleton.php';
stream_public_loading_skeleton();
require_once dirname(__DIR__) . '/includes/news.php';
$content = public_news_content();
$trendingStories = $content['articles'];
$featuredStory = $content['articles'][0] ?? null;
$secondaryFeaturedStories = array_slice($content['articles'], 1, 2);
$pageTitle = 'Campus Buzz Media | Mzuzu University';
$pageDescription = 'Campus Buzz Media is the student newsroom at Mzuzu University.';
$activeNav = 'home';
require dirname(__DIR__) . '/includes/public_header.php';
?>
    <main class="news-container news-main">
        <div class="edition-line">
            <span><b class="edition-dot"></b> CAMPUS BUZZ / MZUZU UNIVERSITY</span>
            <span>Curious minds. Real stories. One campus.</span>
        </div>

        <section class="lead-layout" id="lead" aria-labelledby="lead-title">
            <article class="lead-story">
                <div class="lead-copy">
                    <span class="news-kicker">THE CAMPUS EDITION</span>
                    <h1 id="lead-title">Stories that<br><span>move campus.</span></h1>
                    <p>The people, ideas and moments shaping life at Mzuzu University — told by the students who live them.</p>
                    <div class="lead-actions">
                        <a class="news-button" href="<?= $user ? 'dashboard' : ($needsAdminSetup ? 'setup' : 'login') ?>">
                            <?= $user ? 'Visit your newsroom' : ($needsAdminSetup ? 'Set up the newsroom' : 'Member sign in') ?>
                            <span aria-hidden="true">↗</span>
                        </a>
                        <a class="news-text-link" href="#about">Discover Campus Buzz <span aria-hidden="true">↓</span></a>
                    </div>
                    <div class="lead-byline"><span>INDEPENDENT STUDENT MEDIA</span><span>·</span><span>Mzuzu, Malawi</span></div>
                </div>
                <div class="lead-art" role="img" aria-label="Campus Buzz editorial artwork">
                    <span class="lead-art-orbit lead-art-orbit-one"></span>
                    <span class="lead-art-orbit lead-art-orbit-two"></span>
                    <span class="lead-art-sun"></span>
                    <span class="lead-art-panel"><b>CBM</b><small>GET BUZZ.<br>SHARE THE VIBES.</small></span>
                    <span class="lead-art-caption">THE STUDENT VOICE</span>
                </div>
            </article>

            <aside class="front-sidebar" aria-label="Newsroom highlights">
                <section class="editor-note">
                    <span class="news-kicker">A NOTE FROM THE NEWSROOM</span>
                    <h2>Campus is more than a place.</h2>
                    <p>It is a point of view. We make room for fresh perspectives and thoughtful reporting from our community.</p>
                    <a class="news-text-link" href="#about">About Campus Buzz <span aria-hidden="true">↗</span></a>
                </section>
                <section class="desk-preview" aria-labelledby="desk-preview-title">
                    <h2 id="desk-preview-title">Inside the newsroom</h2>
                    <a class="desk-preview-link" href="#desks"><span>01</span><b>Report</b><i aria-hidden="true">↗</i></a>
                    <a class="desk-preview-link" href="#desks"><span>02</span><b>Write</b><i aria-hidden="true">↗</i></a>
                    <a class="desk-preview-link" href="#desks"><span>03</span><b>Edit & publish</b><i aria-hidden="true">↗</i></a>
                </section>
            </aside>
        </section>

        <section class="trending-section" aria-labelledby="trending-title">
            <div class="news-section-heading">
                <div><span class="news-kicker">NEWSROOM HEADLINES</span><h2 id="trending-title">Trending news</h2></div>
            </div>
            <?php if ($trendingStories): ?>
                <div class="trending-grid">
                <?php foreach ($trendingStories as $index => $story): ?>
                    <?php $category = $content['categories'][$story['category']]; ?>
                    <a class="trending-card" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>">
                        <span class="trending-number">0<?= $index + 1 ?></span>
                        <span><small><?= e(strtoupper($category['label'])) ?></small><strong><?= e($story['title']) ?></strong></span>
                        <span class="trending-arrow" aria-hidden="true">↗</span>
                    </a>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state-message">No trending stories have been published yet.</p>
            <?php endif; ?>
        </section>

        <section class="featured-section" aria-labelledby="featured-title">
            <div class="news-section-heading">
                <div><span class="news-kicker">EDITOR’S SELECTION</span><h2 id="featured-title">Featured stories</h2></div>
                <a class="news-text-link" href="news">Browse all stories <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($featuredStory !== null): ?>
                <div class="featured-layout">
                    <?php $category = $content['categories'][$featuredStory['category']]; ?>
                    <article class="featured-card featured-card-primary">
                        <a class="story-card-art story-art-<?= e($featuredStory['category']) ?><?= !empty($featuredStory['featured_image']) ? ' story-card-art-with-image' : '' ?>" href="article?slug=<?= e(rawurlencode($featuredStory['slug'])) ?>" aria-label="Read story: <?= e($featuredStory['title']) ?>">
                            <?php if (!empty($featuredStory['featured_image'])): ?><img class="story-featured-image" src="article-image?id=<?= e(rawurlencode((string) $featuredStory['id'])) ?>" alt=""><?php endif; ?>
                            <span><?= e(strtoupper($category['label'])) ?></span><b aria-hidden="true">CBM</b>
                        </a>
                        <div class="featured-card-copy">
                            <div class="story-meta"><span><?= e($category['label']) ?></span><span>FEATURED</span></div>
                            <h3><a href="article?slug=<?= e(rawurlencode($featuredStory['slug'])) ?>"><?= e($featuredStory['title']) ?></a></h3>
                            <p><?= e($featuredStory['excerpt']) ?></p>
                            <a class="story-read-link" href="article?slug=<?= e(rawurlencode($featuredStory['slug'])) ?>">Read story <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                    <div class="featured-side">
                        <?php foreach ($secondaryFeaturedStories as $story): ?>
                            <?php $category = $content['categories'][$story['category']]; ?>
                            <article class="featured-card featured-card-compact">
                                <a class="story-card-art story-art-<?= e($story['category']) ?><?= !empty($story['featured_image']) ? ' story-card-art-with-image' : '' ?>" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>" aria-label="Read story: <?= e($story['title']) ?>">
                                    <?php if (!empty($story['featured_image'])): ?><img class="story-featured-image" src="article-image?id=<?= e(rawurlencode((string) $story['id'])) ?>" alt=""><?php endif; ?>
                                    <span><?= e(strtoupper($category['label'])) ?></span><b aria-hidden="true">CBM</b>
                                </a>
                                <div class="featured-card-copy">
                                    <div class="story-meta"><span><?= e($category['label']) ?></span><span>FEATURED</span></div>
                                    <h3><a href="article?slug=<?= e(rawurlencode($story['slug'])) ?>"><?= e($story['title']) ?></a></h3>
                                    <a class="story-read-link" href="article?slug=<?= e(rawurlencode($story['slug'])) ?>">Read story <span aria-hidden="true">↗</span></a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="empty-state-message">No featured stories have been published yet.</p>
            <?php endif; ?>
        </section>

        <section class="category-section" aria-labelledby="categories-title">
            <div class="news-section-heading">
                <div><span class="news-kicker">FIND YOUR NEXT READ</span><h2 id="categories-title">Categories</h2></div>
                <a class="news-text-link" href="news">All stories <span aria-hidden="true">↗</span></a>
            </div>
            <div class="category-grid">
                <?php foreach ($content['categories'] as $slug => $category): ?>
                    <a class="category-card" href="category?category=<?= e(rawurlencode($slug)) ?>">
                        <span class="category-card-label">CAMPUS BUZZ / SECTION</span>
                        <h3><?= e($category['label']) ?></h3>
                        <p><?= e($category['description']) ?></p>
                        <span class="category-card-link">Explore section <b aria-hidden="true">↗</b></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="desks-section" id="desks" aria-labelledby="desks-title">
            <div class="news-section-heading">
                <div>
                    <span class="news-kicker">HOW WE TELL THE STORY</span>
                    <h2 id="desks-title">Meet the newsroom desks</h2>
                </div>
                <p>Every strong story is a team effort. Find out how each role brings campus voices to the page.</p>
            </div>
            <div class="desk-grid">
                <article class="desk-card">
                    <span class="desk-card-number">01 <i>/ REPORT</i></span>
                    <h3>Reporter</h3>
                    <p>Ask better questions, listen closely and bring campus stories into focus.</p>
                    <span class="desk-card-mark" aria-hidden="true">◉</span>
                </article>
                <article class="desk-card">
                    <span class="desk-card-number">02 <i>/ WRITE</i></span>
                    <h3>Writer</h3>
                    <p>Turn ideas, interviews and observations into stories worth sharing.</p>
                    <span class="desk-card-mark" aria-hidden="true">✳</span>
                </article>
                <article class="desk-card">
                    <span class="desk-card-number">03 <i>/ EDIT</i></span>
                    <h3>Editor</h3>
                    <p>Give every piece a clear focus, a strong structure and a consistent voice.</p>
                    <span class="desk-card-mark" aria-hidden="true">⌁</span>
                </article>
                <article class="desk-card">
                    <span class="desk-card-number">04 <i>/ PUBLISH</i></span>
                    <h3>Publisher</h3>
                    <p>Prepare finished stories for publication and share them with the campus community.</p>
                    <span class="desk-card-mark" aria-hidden="true">↗</span>
                </article>
            </div>
        </section>

        <section class="about-panel" id="about" aria-labelledby="about-title">
            <div class="about-panel-heading">
                <span class="news-kicker">WHO WE ARE</span>
                <h2 id="about-title">A campus newsroom, told from the inside.</h2>
            </div>
            <div class="about-panel-copy">
                <p>Campus Buzz Media is a student-led media platform at Mzuzu University. We make room for fresh perspectives, thoughtful reporting and the stories our community deserves to hear.</p>
                <p>Want to join the newsroom? Contact an administrator to request an account.</p>
            </div>
        </section>

        <section class="news-cta" id="join">
            <div>
                <span class="news-kicker">YOUR CAMPUS. YOUR POINT OF VIEW.</span>
                <h2>There is a story in every corner.</h2>
                <p>Come curious. Help us tell it well.</p>
            </div>
            <a class="news-button news-button-light" href="<?= $user ? 'dashboard' : ($needsAdminSetup ? 'setup' : 'login') ?>">
                <?= $user ? 'Visit your newsroom' : ($needsAdminSetup ? 'Set up newsroom' : 'Member sign in') ?>
                <span aria-hidden="true">↗</span>
            </a>
        </section>
    </main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
