<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/loading_skeleton.php';
stream_public_loading_skeleton();
$pageTitle = 'Contact | Campus Buzz Media';
$pageDescription = 'Contact the Campus Buzz Media newsroom at Mzuzu University.';
$activeNav = 'contact';
require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span>Contact</p>
    <section class="page-intro">
        <span class="news-kicker">GET IN TOUCH</span>
        <h1>Contact the newsroom</h1>
        <p>Have a question, story idea or request for newsroom access? Here’s how to get started.</p>
    </section>
    <div class="contact-grid">
        <section class="contact-card">
            <span class="contact-number">01 / STORY IDEAS</span>
            <h2>Share a lead</h2>
            <p>Bring your story idea to a Campus Buzz newsroom administrator, who can connect you with the editorial team.</p>
            <p class="contact-note">Please don’t send confidential or sensitive information through this website.</p>
        </section>
        <section class="contact-card">
            <span class="contact-number">02 / NEWSROOM ACCESS</span>
            <h2>Request an account</h2>
            <p>New accounts are created by administrators. Contact a newsroom administrator and ask them to add your account.</p>
            <a class="news-button" href="login">Member sign in <span aria-hidden="true">↗</span></a>
        </section>
    </div>
    <p class="contact-disclaimer"><strong>Contact information:</strong> No public newsroom email or message form has been configured yet.</p>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
