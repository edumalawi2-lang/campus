<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/loading_skeleton.php';
stream_public_loading_skeleton();
require_once dirname(__DIR__) . '/includes/news.php';

$pageTitle = 'Our Team | Campus Buzz Media';
$pageDescription = 'Meet the reporters, writers, editors and publishers behind Campus Buzz Media.';
$activeNav = 'team';
$teamMembers = public_team_members();
$positionLabels = [
    'admin' => 'Administrator',
    'publisher' => 'Publisher',
    'editor' => 'Editor',
    'reporter' => 'Reporter',
    'writer' => 'Writer',
];
$positionDescriptions = [
    'admin' => 'Supports the newsroom team and helps keep Campus Buzz running.',
    'publisher' => 'Reviews final stories and prepares them for readers.',
    'editor' => 'Strengthens stories through careful editing for accuracy, clarity and structure.',
    'reporter' => 'Finds campus stories, asks questions and brings events into focus.',
    'writer' => 'Turns ideas and reporting into clear, engaging stories for the campus community.',
];

require dirname(__DIR__) . '/includes/public_header.php';
?>
<main class="news-container news-main content-page">
    <p class="page-breadcrumb"><a href="index">Home</a><span>/</span>Our Team</p>
    <section class="team-banner" aria-labelledby="team-banner-title">
        <div class="team-banner-copy">
            <span class="news-kicker">CAMPUS BUZZ MEDIA · MZUZU UNIVERSITY</span>
            <h1 id="team-banner-title">Meet the voices<br>behind the stories.</h1>
            <p>Our newsroom brings campus life into focus through curious reporting, thoughtful editing and stories worth sharing.</p>
            <span class="team-banner-tagline">GET BUZZ. SHARE THE VIBES.</span>
        </div>
        <div class="team-banner-logos" aria-label="Campus Buzz Media and Mzuzu University">
            <div class="team-banner-campus-logo">
                <img src="../assets/images/campus-buzz%20logo.jpg" alt="Campus Buzz Media">
            </div>
            <span class="team-banner-divider" aria-hidden="true">×</span>
            <div class="team-banner-university-logo">
                <img src="../assets/images/mzuni-logo.png" alt="Mzuzu University">
            </div>
        </div>
    </section>
    <?php if ($teamMembers): ?>
        <section class="team-grid" aria-label="Campus Buzz newsroom members">
            <?php foreach ($teamMembers as $member): ?>
                <article class="team-card">
                    <div class="team-card-cover" aria-hidden="true"><span>CBM NEWSROOM</span><b>✳</b></div>
                    <div class="team-card-body">
                        <?php if (!empty($member['profile_image'])): ?>
                            <img class="team-member-avatar team-member-photo" src="<?= e('profile-image?id=' . rawurlencode((string) $member['id']) . '&v=' . rawurlencode((string) $member['profile_image'])) ?>" alt="<?= e('Profile image of ' . (string) $member['name']) ?>">
                        <?php else: ?>
                            <span class="team-member-avatar" aria-hidden="true"><?= e(strtoupper(substr((string) $member['name'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <?php $memberRoles = $member['roles'] ?: [(string) $member['role']]; ?>
                        <p class="team-position"><?= e(implode(' · ', array_map(
                            fn (string $role): string => $positionLabels[$role] ?? role_label($role),
                            $memberRoles
                        ))) ?></p>
                        <h2><?= e((string) $member['name']) ?></h2>
                        <?php
                        $bio = trim((string) ($member['profile_bio'] ?? ''));
                        if ($bio === '') {
                            $bio = $positionDescriptions[$member['role']] ?? 'Part of the Campus Buzz newsroom team.';
                        }
                        ?>
                        <p class="team-card-bio"><?= e($bio) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php else: ?>
        <p class="empty-state-message">Our newsroom team is coming together. Please check back soon.</p>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/includes/public_footer.php'; ?>
