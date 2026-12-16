<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/loading_skeleton.php';
stream_public_loading_skeleton();
$pageTitle = 'About | Campus Buzz Media';
$pageDescription = 'Learn about Campus Buzz Media, the student-led newsroom at Mzuzu University.';
$activeNav = 'about';
require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span>About</p>
    <section class="page-intro">
        <span class="news-kicker">WHO WE ARE</span>
        <h1>A campus newsroom, told from the inside.</h1>
        <p>Independent student media sharing the people, ideas and stories shaping life at Mzuzu University.</p>
    </section>
    <section class="about-page-grid">
        <article class="about-page-main">
            <h2>Our point of view</h2>
            <p>Campus Buzz Media is a student-led media platform at Mzuzu University. We make room for fresh perspectives, thoughtful reporting and the stories our community deserves to hear.</p>
            <p>Our newsroom brings reporters, writers, editors and publishers together to ask questions, develop ideas and communicate clearly with readers.</p>
            <p>We believe a strong campus conversation begins with curiosity, care and attention to the people behind each story.</p>
        </article>
        <aside class="about-page-aside">
            <span class="news-kicker">THE NEWSROOM</span>
            <h2>Curious minds.<br>Real stories.<br>One campus.</h2>
            <a class="news-text-link" href="news">Explore the newsroom <span aria-hidden="true">↗</span></a>
        </aside>
    </section>
    <section class="about-page-roles">
        <div class="news-section-heading">
            <div><span class="news-kicker">OUR DESKS</span><h2>Many roles. One newsroom.</h2></div>
            <p>Each role helps move a story from an idea to a clear, reader-ready piece.</p>
        </div>
        <div class="about-role-list">
            <span>Reporters find and investigate stories.</span>
            <span>Writers shape ideas into engaging pieces.</span>
            <span>Editors strengthen accuracy, clarity and structure.</span>
            <span>Publishers prepare approved work for readers.</span>
        </div>
    </section>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
