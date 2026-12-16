<?php
if (!defined('DASHBOARD_CONTROLLER')) {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/news.php';
require_once dirname(__DIR__) . '/includes/media_uploads.php';
$user = require_login();
$users = user_has_role($user, 'admin') ? all_users() : [];
$roleRequests = user_has_role($user, 'admin') ? pending_user_role_requests() : [];
$roleSummary = implode(', ', array_map('role_label', $user['roles']));
$articles = $articles ?? newsroom_articles($user);
$storyStatusCounts = ['draft' => 0, 'review' => 0, 'approved' => 0, 'published' => 0];
foreach ($articles as $article) {
    $status = (string) ($article['status'] ?? '');
    if (isset($storyStatusCounts[$status])) {
        $storyStatusCounts[$status]++;
    }
}
$activityStats = [
    [
        'label' => user_has_role($user, ['admin', 'publisher']) ? 'Newsroom stories' : 'Your stories',
        'value' => count($articles),
        'detail' => 'Total stories',
    ],
    ['label' => 'Drafts', 'value' => $storyStatusCounts['draft'], 'detail' => 'Still in progress'],
    ['label' => 'In review', 'value' => $storyStatusCounts['review'], 'detail' => 'Awaiting publisher review'],
    ['label' => 'Ready to publish', 'value' => $storyStatusCounts['approved'], 'detail' => 'Approved stories'],
    ['label' => 'Published', 'value' => $storyStatusCounts['published'], 'detail' => 'Live on the website'],
];
if (user_has_role($user, 'admin')) {
    $activityStats[] = ['label' => 'Newsroom members', 'value' => count($users), 'detail' => 'Registered accounts'];
    $activityStats[] = ['label' => 'Access requests', 'value' => count($roleRequests), 'detail' => 'Awaiting review'];
}
$dashboardPage = $dashboardPage ?? 'overview';
$pageBase = $pageBase ?? '';
$formError = $formError ?? '';
$formName = $formName ?? '';
$formEmail = $formEmail ?? '';
$formRole = $formRole ?? 'writer';
$isMemberPage = user_has_role($user, 'admin') && $dashboardPage === 'members';
$isCategoriesPage = user_has_role($user, 'admin') && $dashboardPage === 'categories';
$isCustomPagesPage = user_has_role($user, 'admin') && $dashboardPage === 'pages';
$isAddMemberPage = user_has_role($user, 'admin') && $dashboardPage === 'add-member';
$isStoryDeskPage = $dashboardPage === 'story-desk';
$isProfilePage = $dashboardPage === 'profile';
$profileImage = $profileImage ?? find_user_profile_image((string) $user['id']);
$profileBio = $profileBio ?? find_user_profile_bio((string) $user['id']);
$profileImageError = $profileImageError ?? '';
$profileImageNotice = $profileImageNotice ?? '';
$directMediaUploads = media_storage_uses_r2();
$scriptDirectory = basename(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))));
$scriptPath = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
$mediaUploadEndpoint = rtrim($scriptPath, '/') . '/media-upload';
$profilePageHref = user_has_role($user, 'admin') && $scriptDirectory === 'admin' ? '../pages/profile' : 'profile';
$profileImageBase = user_has_role($user, 'admin') && $scriptDirectory === 'admin' ? '../pages/profile-image' : 'profile-image';
$notice = $notice ?? '';
$roleDescriptions = [
    'admin' => 'Oversee the newsroom and its members.',
    'reporter' => 'Research, interview and report campus stories.',
    'writer' => 'Develop clear, compelling stories for campus.',
    'editor' => 'Shape stories and support the editorial desk.',
    'publisher' => 'Prepare and publish finished stories for the campus community.',
];
$roleDescriptionParts = [];
foreach ($user['roles'] as $role) {
    if (isset($roleDescriptions[$role])) {
        $roleDescriptionParts[] = $roleDescriptions[$role];
    }
}
$roleDescription = implode(' ', array_unique($roleDescriptionParts));
$sidebarMenus = [
    'admin' => [
        ['label' => 'Overview', 'icon' => '⌂', 'href' => '../admin/dashboard', 'page' => 'overview'],
        ['label' => 'Newsroom members', 'icon' => '◎', 'href' => '../admin/members', 'page' => 'members'],
        ['label' => 'Add a member', 'icon' => '+', 'href' => '../admin/add-member', 'page' => 'add-member'],
        ['label' => 'Categories', 'icon' => '▤', 'href' => '../admin/categories', 'page' => 'categories'],
        ['label' => 'Custom pages', 'icon' => '▧', 'href' => '../admin/pages', 'page' => 'pages'],
        ['label' => 'Story desk', 'icon' => '✳', 'href' => '../pages/story-desk', 'page' => 'story-desk'],
        ['label' => 'Profile', 'icon' => '◉', 'href' => $profilePageHref, 'page' => 'profile'],
        ['label' => 'View website', 'icon' => '↗', 'href' => '../pages/index'],
    ],
    'reporter' => [
        ['label' => 'Overview', 'icon' => '⌂', 'href' => '#overview'],
        ['label' => 'My workspace', 'icon' => '◉', 'href' => '#workspace'],
        ['label' => 'Reporter desk', 'icon' => '⌕', 'href' => '#tools'],
        ['label' => 'Story desk', 'icon' => '✳', 'href' => 'story-desk', 'page' => 'story-desk'],
        ['label' => 'Profile', 'icon' => '◉', 'href' => $profilePageHref, 'page' => 'profile'],
        ['label' => 'View website', 'icon' => '↗', 'href' => $pageBase . 'index'],
    ],
    'writer' => [
        ['label' => 'Overview', 'icon' => '⌂', 'href' => '#overview'],
        ['label' => 'My workspace', 'icon' => '✳', 'href' => '#workspace'],
        ['label' => 'Writer desk', 'icon' => '⌕', 'href' => '#tools'],
        ['label' => 'Story desk', 'icon' => '✳', 'href' => 'story-desk', 'page' => 'story-desk'],
        ['label' => 'Profile', 'icon' => '◉', 'href' => $profilePageHref, 'page' => 'profile'],
        ['label' => 'View website', 'icon' => '↗', 'href' => $pageBase . 'index'],
    ],
    'editor' => [
        ['label' => 'Overview', 'icon' => '⌂', 'href' => '#overview'],
        ['label' => 'My workspace', 'icon' => '⌁', 'href' => '#workspace'],
        ['label' => 'Editor desk', 'icon' => '✳', 'href' => '#tools'],
        ['label' => 'Story desk', 'icon' => '⌕', 'href' => 'story-desk', 'page' => 'story-desk'],
        ['label' => 'Profile', 'icon' => '◉', 'href' => $profilePageHref, 'page' => 'profile'],
        ['label' => 'View website', 'icon' => '↗', 'href' => $pageBase . 'index'],
    ],
    'publisher' => [
        ['label' => 'Overview', 'icon' => '⌂', 'href' => '#overview'],
        ['label' => 'My workspace', 'icon' => '◉', 'href' => '#workspace'],
        ['label' => 'Publisher desk', 'icon' => '↗', 'href' => '#tools'],
        ['label' => 'Story desk', 'icon' => '⌕', 'href' => 'story-desk', 'page' => 'story-desk'],
        ['label' => 'Profile', 'icon' => '◉', 'href' => $profilePageHref, 'page' => 'profile'],
        ['label' => 'View website', 'icon' => '↗', 'href' => $pageBase . 'index'],
    ],
];
if (user_has_role($user, 'admin')) {
    $menuItems = $sidebarMenus['admin'];
} else {
    $menuItemsByHref = [];
    foreach ($user['roles'] as $role) {
        foreach ($sidebarMenus[$role] ?? [] as $item) {
            $menuItemsByHref[$item['href']] = $menuItemsByHref[$item['href']] ?? $item;
        }
    }
    $menuItems = array_values($menuItemsByHref);
}
$dashboardUrl = user_has_role($user, 'admin') ? 'dashboard' : '#overview';
$workspaceUrl = user_has_role($user, 'admin') ? 'dashboard#workspace' : '#workspace';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isMemberPage ? 'Newsroom members' : ($isCategoriesPage ? 'Categories' : ($isCustomPagesPage ? 'Custom pages' : ($isAddMemberPage ? 'Add a member' : ($isStoryDeskPage ? 'Story desk' : ($isProfilePage ? 'Profile' : 'Campus Buzz dashboard'))))) ?> | Campus Buzz Media</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dashboard-page">
    <header class="site-header dashboard-header" id="top">
        <a class="brand dashboard-brand" href="<?= e($pageBase . 'index') ?>">
            <span class="dashboard-brand-logo"><img src="../assets/images/campus-buzz%20logo.jpg" alt=""></span>
            <span class="brand-copy"><strong>Campus Buzz Media</strong><small>CAMPUS BUZZ · MZUZU UNIVERSITY</small></span>
        </a>
        <input class="dashboard-nav-toggle-input" type="checkbox" id="dashboard-navigation-toggle" aria-controls="dashboard-navigation-links" aria-label="Toggle dashboard navigation">
        <label class="dashboard-nav-toggle" for="dashboard-navigation-toggle">
            <span class="dashboard-nav-toggle-icon" aria-hidden="true"><i></i><i></i><i></i></span>
            <span>Menu</span>
        </label>
        <nav class="dashboard-nav" id="dashboard-navigation-links" aria-label="Newsroom navigation">
            <a class="dashboard-nav-link<?= $dashboardPage === 'overview' ? ' dashboard-nav-active' : '' ?>" href="<?= e($dashboardUrl) ?>"<?= $dashboardPage === 'overview' ? ' aria-current="page"' : '' ?>>Overview</a>
            <a class="dashboard-nav-link" href="<?= e($workspaceUrl) ?>">Workspace</a>
            <?php if (user_has_role($user, 'admin')): ?>
                <a class="dashboard-nav-link<?= $dashboardPage === 'members' ? ' dashboard-nav-active' : '' ?>" href="../admin/members"<?= $dashboardPage === 'members' ? ' aria-current="page"' : '' ?>>Members</a>
                <a class="dashboard-nav-link<?= $dashboardPage === 'categories' ? ' dashboard-nav-active' : '' ?>" href="../admin/categories"<?= $dashboardPage === 'categories' ? ' aria-current="page"' : '' ?>>Categories</a>
                <a class="dashboard-nav-link<?= $dashboardPage === 'pages' ? ' dashboard-nav-active' : '' ?>" href="../admin/pages"<?= $dashboardPage === 'pages' ? ' aria-current="page"' : '' ?>>Custom pages</a>
            <?php endif; ?>
            <a class="dashboard-nav-link<?= $dashboardPage === 'story-desk' ? ' dashboard-nav-active' : '' ?>" href="<?= e($pageBase . 'story-desk') ?>"<?= $dashboardPage === 'story-desk' ? ' aria-current="page"' : '' ?>>Story desk</a>
            <a class="dashboard-nav-link" href="<?= e($pageBase . 'index') ?>">Website</a>
            <div class="dashboard-mobile-menu">
                <?php foreach ($menuItems as $item): ?>
                    <?php $isActive = isset($item['page']) && $item['page'] === $dashboardPage; ?>
                    <a class="dashboard-mobile-link<?= $isActive ? ' dashboard-mobile-link-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                        <span class="dashboard-mobile-link-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
                <div class="dashboard-mobile-account">
                    <span><?= e($roleSummary) ?> account</span>
                    <form method="post" action="<?= e($pageBase . 'logout') ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button class="dashboard-mobile-signout" type="submit"><span aria-hidden="true">↗</span> Sign out</button>
                    </form>
                </div>
            </div>
        </nav>
        <div class="user-menu">
            <?php if ($profileImage !== null): ?>
                <img class="user-avatar user-avatar-image" src="<?= e($profileImageBase . '?id=' . rawurlencode((string) $user['id']) . '&v=' . rawurlencode($profileImage)) ?>" alt="">
            <?php else: ?>
                <span class="user-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
            <?php endif; ?>
            <span class="user-name"><?= e($user['name']) ?><small><?= e($roleSummary) ?></small></span>
        </div>
        <div class="dashboard-affiliation">
            <img src="../assets/images/mzuni-logo.png" alt="">
            <span>Mzuzu University</span>
        </div>
    </header>
    <div class="dashboard-shell">
        <aside class="dashboard-sidebar">
            <div class="sidebar-heading"><span class="sidebar-heading-icon">✳</span><span><strong>Campus Buzz</strong><small><?= e($roleSummary) ?> workspace</small></span></div>
            <p class="sidebar-label">YOUR MENU</p>
            <nav class="sidebar-nav" aria-label="Dashboard menu">
                <?php foreach ($menuItems as $index => $item): ?>
                    <?php $isActive = isset($item['page']) && $item['page'] === $dashboardPage; ?>
                    <a class="sidebar-link<?= $isActive ? ' sidebar-link-active' : '' ?>" href="<?= e($item['href']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                        <span class="sidebar-link-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="sidebar-bottom">
                <span class="sidebar-role"><?= e($roleSummary) ?> account</span>
                <form method="post" action="<?= e($pageBase . 'logout') ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="sidebar-signout" type="submit"><span aria-hidden="true">↗</span> Sign out</button>
                </form>
            </div>
        </aside>
        <main class="dashboard-main" id="overview">
            <?php if ($isStoryDeskPage): ?>
                <div class="dashboard-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span> NEWSROOM CMS</p><h1>Story desk</h1><p>Create stories and move them through review to publication.</p></div>
                    <span class="date-chip"><?= count($articles) ?> <?= count($articles) === 1 ? 'story' : 'stories' ?></span>
                </div>
                <?php if ($formError !== ''): ?><p class="form-alert" role="alert"><?= e($formError) ?></p><?php endif; ?>
                <?php if ($notice !== ''): ?><p class="story-notice" role="status"><?= e($notice) ?></p><?php endif; ?>
                <?php if (user_has_role($user, ['admin', 'reporter', 'writer', 'editor'])): ?>
                    <section class="auth-card story-editor-card">
                        <p class="eyebrow"><?= $editingArticle !== null ? 'EDIT DRAFT' : 'NEW STORY' ?></p>
                        <h2><?= $editingArticle !== null ? 'Edit your draft' : 'Write a story' ?></h2>
                        <p class="form-intro">Save a draft first, then send it to the publisher for review.</p>
                        <form method="post" action="story-desk" enctype="multipart/form-data"<?= $directMediaUploads ? ' data-r2-upload data-upload-purpose="featured" data-upload-endpoint="' . e($mediaUploadEndpoint) . '"' : '' ?>>
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="save">
                            <?php if ($directMediaUploads): ?><input type="hidden" name="featured_upload_token" value="" data-upload-token><?php endif; ?>
                            <?php if ($editingArticle !== null): ?><input type="hidden" name="article_id" value="<?= e((string) $editingArticle['id']) ?>"><?php endif; ?>
                            <label for="story-title">Headline</label>
                            <input id="story-title" name="title" type="text" minlength="5" maxlength="180" value="<?= e($formValues['title']) ?>" required>
                            <label for="story-category">Section</label>
                            <select id="story-category" name="category_id" required>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= e((string) $category['id']) ?>" <?= $formValues['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="story-excerpt">Summary</label>
                            <textarea id="story-excerpt" name="excerpt" rows="3" minlength="10" maxlength="500" required><?= e($formValues['excerpt']) ?></textarea>
                            <label for="story-featured-image">Featured image <span class="label-hint">JPEG, PNG or WebP · maximum 10 MB</span></label>
                            <input id="story-featured-image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp"<?= $hasExistingFeaturedImage ? '' : ' required' ?>>
                            <?php if ($directMediaUploads): ?><p class="profile-image-help" role="status" data-upload-status></p><?php endif; ?>
                            <?php if ($hasExistingFeaturedImage && $editingArticle !== null): ?>
                                <img class="story-featured-preview" src="../pages/article-image?id=<?= e(rawurlencode((string) $editingArticle['id'])) ?>" alt="Current featured image for this story">
                            <?php endif; ?>
                            <label for="story-body">Story text</label>
                            <textarea id="story-body" name="body" rows="12" minlength="30" maxlength="50000" required><?= e($formValues['body']) ?></textarea>
                            <div class="admin-form-actions">
                                <?php if ($editingArticle !== null): ?><a class="text-link" href="story-desk">Cancel edit</a><?php endif; ?>
                                <button class="button" type="submit">Save draft <span aria-hidden="true">↗</span></button>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>
                <section class="story-worklist">
                    <div class="dashboard-section-title"><div><p class="eyebrow">EDITORIAL PIPELINE</p><h2>Newsroom stories</h2></div></div>
                    <?php if ($articles): ?>
                        <div class="story-worklist-items">
                            <?php foreach ($articles as $article): ?>
                                <article class="story-work-item">
                                    <div class="story-work-heading">
                                        <div><span class="story-work-category"><?= e($article['category_name']) ?> · <?= e($article['author_name']) ?></span><h3><?= e($article['title']) ?></h3></div>
                                        <span class="story-status story-status-<?= e($article['status']) ?>"><?= e($article['status'] === 'review' ? 'Publisher review' : ucfirst($article['status'])) ?></span>
                                    </div>
                                    <?php if (!empty($article['featured_image'])): ?><img class="story-work-featured-image" src="../pages/article-image?id=<?= e(rawurlencode((string) $article['id'])) ?>" alt="Featured image for <?= e((string) $article['title']) ?>"><?php endif; ?>
                                    <?php if ($article['review_note'] !== ''): ?><p class="story-review-note"><strong>Publisher feedback:</strong> <?= e($article['review_note']) ?></p><?php endif; ?>
                                    <div class="story-work-actions">
                                        <?php if ($article['status'] === 'draft' && (user_has_role($user, 'admin') || (user_has_role($user, ['reporter', 'writer', 'editor']) && $article['author_id'] === $user['id']))): ?>
                                            <a class="story-read-link" href="story-desk?edit=<?= e(rawurlencode($article['id'])) ?>">Edit draft</a>
                                            <form method="post" action="story-desk"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="submit"><input type="hidden" name="article_id" value="<?= e((string) $article['id']) ?>"><button class="story-action-button" type="submit">Send to publisher</button></form>
                                        <?php endif; ?>
                                        <?php if (in_array($article['status'], ['review', 'approved'], true) && user_has_role($user, ['admin', 'publisher'])): ?>
                                            <form method="post" action="story-desk"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="publish"><input type="hidden" name="article_id" value="<?= e((string) $article['id']) ?>"><button class="story-action-button" type="submit">Publish story</button></form>
                                        <?php endif; ?>
                                        <?php if ($article['status'] === 'review' && user_has_role($user, ['admin', 'publisher'])): ?>
                                            <form method="post" action="story-desk" class="request-changes-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="request-changes"><input type="hidden" name="article_id" value="<?= e((string) $article['id']) ?>"><label class="sr-only" for="review-note-<?= e((string) $article['id']) ?>">Publisher feedback for author</label><input id="review-note-<?= e((string) $article['id']) ?>" name="review_note" type="text" maxlength="1000" placeholder="Feedback for author" required><button class="story-action-button" type="submit">Return for changes</button></form>
                                        <?php endif; ?>
                                        <?php if ($article['status'] === 'published'): ?><a class="story-read-link" href="../pages/article?slug=<?= e(rawurlencode($article['slug'])) ?>">View published story ↗</a><?php endif; ?>
                                    </div>
                                    <?php if (in_array($article['status'], ['review', 'approved'], true) && user_has_role($user, ['admin', 'publisher'])): ?>
                                        <details class="story-submission-preview">
                                            <summary>Review full submission</summary>
                                            <?php if (!empty($article['featured_image'])): ?><img class="story-review-featured-image" src="../pages/article-image?id=<?= e(rawurlencode((string) $article['id'])) ?>" alt="Featured image for <?= e((string) $article['title']) ?>"><?php endif; ?>
                                            <p class="story-preview-excerpt"><strong>Summary:</strong> <?= e((string) $article['excerpt']) ?></p>
                                            <div class="story-preview-body"><?= nl2br(e((string) $article['body'])) ?></div>
                                        </details>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="empty-state-message">No newsroom stories yet. Save a draft to start the editorial pipeline.</p>
                    <?php endif; ?>
                </section>
            <?php elseif ($isMemberPage): ?>
                <div class="dashboard-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span> ADMINISTRATION</p><h1>Newsroom members</h1><p>Manage member contact details, newsroom roles and account passwords.</p></div>
                    <span class="date-chip"><?= count($users) ?> <?= count($users) === 1 ? 'member' : 'members' ?></span>
                </div>
                <?php if ($formError !== ''): ?><p class="form-alert" role="alert"><?= e($formError) ?></p><?php endif; ?>
                <?php if ($notice !== ''): ?><p class="story-notice" role="status"><?= e($notice) ?></p><?php endif; ?>
                <?php if ($roleRequests): ?>
                    <section class="member-panel">
                        <div class="dashboard-section-title"><div><p class="eyebrow">AWAITING REVIEW</p><h2>Registration requests</h2></div><span class="date-chip"><?= count($roleRequests) ?> pending</span></div>
                        <div class="member-list">
                            <?php foreach ($roleRequests as $request): ?>
                                <div class="role-request-row">
                                    <span class="member-identity"><strong><?= e($request['name']) ?></strong><small><?= e($request['email']) ?></small></span>
                                    <span class="role-pill"><?= e(implode(', ', array_map('role_label', $request['roles']))) ?></span>
                                    <form method="post" action="members">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="review-role-requests">
                                        <input type="hidden" name="user_id" value="<?= e($request['user_id']) ?>">
                                        <input type="hidden" name="decision" value="approve">
                                        <button class="story-action-button" type="submit">Approve</button>
                                    </form>
                                    <form method="post" action="members">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="review-role-requests">
                                        <input type="hidden" name="user_id" value="<?= e($request['user_id']) ?>">
                                        <input type="hidden" name="decision" value="reject">
                                        <button class="story-action-button" type="submit">Reject</button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
                <?php if ($editingMember !== null): ?>
                    <section class="auth-card admin-form-card">
                        <p class="eyebrow">EDIT TEAM MEMBER</p>
                        <h2><?= e((string) $editingMember['name']) ?></h2>
                        <p class="form-intro">Update this account. Leave the password fields blank to keep the current password.</p>
                        <form method="post" action="members">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="update-member">
                            <input type="hidden" name="member_id" value="<?= e((string) $editingMember['id']) ?>">
                            <label for="member-name">Full name</label>
                            <input id="member-name" name="name" type="text" autocomplete="name" value="<?= e($memberValues['name']) ?>" minlength="2" maxlength="80" required>
                            <label for="member-email">Email address</label>
                            <input id="member-email" name="email" type="email" autocomplete="email" value="<?= e($memberValues['email']) ?>" maxlength="255" required>
                            <label for="member-role">Newsroom role <span class="label-hint">Saving replaces this member’s current roles</span></label>
                            <select id="member-role" name="role" required>
                                <?php foreach (['admin', 'reporter', 'writer', 'editor', 'publisher'] as $role): ?>
                                    <option value="<?= e($role) ?>" <?= $memberValues['role'] === $role ? 'selected' : '' ?>><?= e(role_label($role)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="member-password">New password <span class="label-hint">Optional · at least 10 characters</span></label>
                            <input id="member-password" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="255">
                            <label for="member-password-confirmation">Confirm new password</label>
                            <input id="member-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" maxlength="255">
                            <div class="admin-form-actions"><a class="text-link" href="members">Cancel</a><button class="button" type="submit">Save changes <span aria-hidden="true">↗</span></button></div>
                        </form>
                        <div class="admin-delete-section">
                            <h3>Delete member</h3>
                            <?php if ((string) $user['id'] === (string) $editingMember['id']): ?>
                                <p class="form-intro">You cannot delete the account you are currently using.</p>
                            <?php else: ?>
                                <p class="form-intro">Deletion is permanent. Members with authored stories and the last administrator cannot be deleted.</p>
                                <form class="admin-delete-form" method="post" action="members">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete-member">
                                    <input type="hidden" name="member_id" value="<?= e((string) $editingMember['id']) ?>">
                                    <label class="admin-delete-confirm"><input type="checkbox" name="delete_confirmation" value="yes" required><span>I understand this will permanently remove this account.</span></label>
                                    <button class="button button-danger" type="submit">Delete member</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
                <section class="member-panel">
                    <div class="dashboard-section-title"><div><p class="eyebrow">YOUR TEAM</p><h2>Member directory</h2></div><a class="button button-small" href="add-member">Add a member <span aria-hidden="true">↗</span></a></div>
                    <div class="member-list">
                        <?php foreach ($users as $member): ?>
                            <div class="member-row">
                                <?php if (!empty($member['profile_image'])): ?>
                                    <img class="user-avatar user-avatar-image" src="<?= e($profileImageBase . '?id=' . rawurlencode((string) $member['id']) . '&v=' . rawurlencode((string) $member['profile_image'])) ?>" alt="">
                                <?php else: ?>
                                    <span class="user-avatar"><?= e(strtoupper(substr((string) $member['name'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <?php
                                $memberRoleLabels = array_map('role_label', $member['roles']);
                                $memberRoleSummary = $memberRoleLabels !== []
                                    ? implode(', ', $memberRoleLabels)
                                    : (($member['role_request_status'] ?? null) === 'pending'
                                        ? 'Awaiting approval'
                                        : ((($member['role_request_status'] ?? null) === 'rejected') ? 'Request rejected' : 'No active roles'));
                                ?>
                                <span class="member-identity"><strong><?= e((string) $member['name']) ?></strong><small><?= e((string) $member['email']) ?></small></span><span class="role-pill"><?= e($memberRoleSummary) ?></span><a class="story-read-link" href="members?edit=<?= e(rawurlencode((string) $member['id'])) ?>">Manage</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif ($isCustomPagesPage): ?>
                <div class="dashboard-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span> PUBLIC WEBSITE</p><h1>Custom pages</h1><p>Create public pages, save drafts, and publish or unpublish pages when ready.</p></div>
                    <span class="date-chip"><?= count($customPages) ?> <?= count($customPages) === 1 ? 'page' : 'pages' ?></span>
                </div>
                <?php if ($formError !== ''): ?><p class="form-alert" role="alert"><?= e($formError) ?></p><?php endif; ?>
                <?php if ($notice !== ''): ?><p class="story-notice" role="status"><?= e($notice) ?></p><?php endif; ?>
                <section class="auth-card admin-form-card">
                    <p class="eyebrow"><?= $editingPage !== null ? 'EDIT CUSTOM PAGE' : 'NEW CUSTOM PAGE' ?></p>
                    <h2><?= $editingPage !== null ? 'Update page' : 'Create a page' ?></h2>
                    <p class="form-intro">Write plain text. Separate paragraphs with a blank line. New pages are drafts by default; publishing makes the page public.</p>
                    <form method="post" action="pages">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="save-page">
                        <?php if ($editingPage !== null): ?><input type="hidden" name="page_id" value="<?= e((string) $editingPage['id']) ?>"><?php endif; ?>
                        <label for="custom-page-title">Page title</label>
                        <input id="custom-page-title" name="title" type="text" value="<?= e($pageValues['title']) ?>" minlength="2" maxlength="160" required>
                        <label for="custom-page-slug">URL slug <span class="label-hint">Optional · generated from the title if blank</span></label>
                        <input id="custom-page-slug" name="slug" type="text" value="<?= e($pageValues['slug']) ?>" maxlength="100" placeholder="about-campus">
                        <label for="custom-page-body">Page content <span class="label-hint">Plain text · maximum 50,000 characters</span></label>
                        <textarea id="custom-page-body" name="body" rows="12" maxlength="50000" required><?= e($pageValues['body']) ?></textarea>
                        <label for="custom-page-status">Page status</label>
                        <select id="custom-page-status" name="status" required>
                            <option value="draft" <?= $pageValues['status'] === 'draft' ? 'selected' : '' ?>>Draft · not public</option>
                            <option value="published" <?= $pageValues['status'] === 'published' ? 'selected' : '' ?>>Published · visible to everyone</option>
                        </select>
                        <div class="admin-form-actions">
                            <?php if ($editingPage !== null): ?><a class="text-link" href="pages">Cancel edit</a><?php endif; ?>
                            <button class="button" type="submit"><?= $editingPage === null ? 'Create page' : 'Save page' ?> <span aria-hidden="true">↗</span></button>
                        </div>
                    </form>
                    <?php if ($editingPage !== null): ?>
                        <div class="admin-delete-section">
                            <h3>Delete page</h3>
                            <p class="form-intro">Deleting a page is permanent. A published page will become unavailable immediately.</p>
                            <form class="admin-delete-form" method="post" action="pages">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete-page">
                                <input type="hidden" name="page_id" value="<?= e((string) $editingPage['id']) ?>">
                                <label class="admin-delete-confirm"><input type="checkbox" name="delete_confirmation" value="yes" required><span>I understand this will permanently delete the page.</span></label>
                                <button class="button button-danger" type="submit">Delete page</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </section>
                <section class="member-panel">
                    <div class="dashboard-section-title"><div><p class="eyebrow">YOUR CONTENT</p><h2>Page directory</h2></div></div>
                    <div class="member-list">
                        <?php foreach ($customPages as $customPage): ?>
                            <div class="member-row custom-page-row">
                                <span class="member-identity"><strong><?= e((string) $customPage['title']) ?></strong><small>Slug: <?= e((string) $customPage['slug']) ?></small></span>
                                <span class="role-pill"><?= e(ucfirst((string) $customPage['status'])) ?></span>
                                <?php if ($customPage['status'] === 'published'): ?><a class="story-read-link" href="../pages/custom-page?slug=<?= e(rawurlencode((string) $customPage['slug'])) ?>">View</a><?php endif; ?>
                                <a class="story-read-link" href="pages?edit=<?= e(rawurlencode((string) $customPage['id'])) ?>">Edit</a>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$customPages): ?><p class="empty-state-message">No custom pages yet. Create a draft to get started.</p><?php endif; ?>
                    </div>
                </section>
            <?php elseif ($isCategoriesPage): ?>
                <div class="dashboard-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span> NEWSROOM SETUP</p><h1>Story categories</h1><p>Create and update the sections used to organize published stories.</p></div>
                    <span class="date-chip"><?= count($categories) ?> <?= count($categories) === 1 ? 'category' : 'categories' ?></span>
                </div>
                <?php if ($formError !== ''): ?><p class="form-alert" role="alert"><?= e($formError) ?></p><?php endif; ?>
                <?php if ($notice !== ''): ?><p class="story-notice" role="status"><?= e($notice) ?></p><?php endif; ?>
                <section class="auth-card admin-form-card">
                    <p class="eyebrow"><?= $editingCategory !== null ? 'EDIT CATEGORY' : 'NEW CATEGORY' ?></p>
                    <h2><?= $editingCategory !== null ? 'Update category' : 'Create a category' ?></h2>
                    <p class="form-intro">Categories appear on the website and can be assigned to newsroom stories.</p>
                    <form method="post" action="categories">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="save-category">
                        <?php if ($editingCategory !== null): ?><input type="hidden" name="category_id" value="<?= e((string) $editingCategory['id']) ?>"><?php endif; ?>
                        <label for="category-name">Category name</label>
                        <input id="category-name" name="name" type="text" value="<?= e($categoryValues['name']) ?>" minlength="2" maxlength="100" required>
                        <label for="category-description">Description <span class="label-hint">Optional · up to 500 characters</span></label>
                        <textarea id="category-description" name="description" rows="3" maxlength="500"><?= e($categoryValues['description']) ?></textarea>
                        <div class="admin-form-actions">
                            <?php if ($editingCategory !== null): ?><a class="text-link" href="categories">Cancel edit</a><?php endif; ?>
                            <button class="button" type="submit"><?= $editingCategory !== null ? 'Save category' : 'Create category' ?> <span aria-hidden="true">↗</span></button>
                        </div>
                    </form>
                </section>
                <section class="member-panel">
                    <div class="dashboard-section-title"><div><p class="eyebrow">PUBLIC WEBSITE</p><h2>Available categories</h2></div></div>
                    <div class="member-list">
                        <?php foreach ($categories as $category): ?>
                            <div class="member-row">
                                <span class="member-identity"><strong><?= e((string) $category['name']) ?></strong><small><?= e((string) $category['description']) ?></small></span>
                                <a class="story-read-link" href="categories?edit=<?= e((string) $category['id']) ?>">Edit</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php elseif ($isAddMemberPage): ?>
                <div class="dashboard-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span> ADMINISTRATION</p><h1>Add a member</h1><p>Create a newsroom account and assign a role.</p></div>
                </div>
                <section class="auth-card admin-form-card">
                    <p class="eyebrow">NEW TEAM MEMBER</p>
                    <h2>Account details</h2>
                    <p class="form-intro">Create a secure account for a reporter, writer, editor or publisher.</p>
                    <?php if ($formError !== ''): ?><p class="form-alert" role="alert"><?= e($formError) ?></p><?php endif; ?>
                    <form method="post" action="add-member">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <label for="name">Full name</label>
                        <input id="name" name="name" type="text" autocomplete="name" value="<?= e($formName) ?>" placeholder="Member name" minlength="2" maxlength="80" required>
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" autocomplete="email" value="<?= e($formEmail) ?>" placeholder="member@university.edu" required>
                        <label for="role">Newsroom role</label>
                        <select id="role" name="role" required>
                            <option value="reporter" <?= $formRole === 'reporter' ? 'selected' : '' ?>>Reporter</option>
                            <option value="writer" <?= $formRole === 'writer' ? 'selected' : '' ?>>Writer</option>
                            <option value="editor" <?= $formRole === 'editor' ? 'selected' : '' ?>>Editor</option>
                            <option value="publisher" <?= $formRole === 'publisher' ? 'selected' : '' ?>>Publisher</option>
                        </select>
                        <label for="password">Account password <span class="label-hint">At least 10 characters</span></label>
                        <input id="password" name="password" type="password" autocomplete="new-password" minlength="10" placeholder="Create a password" required>
                        <label for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" placeholder="Enter it again" required>
                        <div class="admin-form-actions"><a class="text-link" href="members">Cancel</a><button class="button" type="submit">Create account <span aria-hidden="true">↗</span></button></div>
                    </form>
                </section>
            <?php elseif ($isProfilePage): ?>
                <div class="dashboard-heading">
                    <div><p class="eyebrow"><span class="eyebrow-dot"></span> ACCOUNT SETTINGS</p><h1>Profile image</h1><p>Choose the photo members and readers will see beside your name.</p></div>
                </div>
                <section class="auth-card profile-image-card">
                    <p class="eyebrow">YOUR PROFILE</p>
                    <h2>Update your image</h2>
                    <?php if ($profileImageError !== ''): ?><p class="form-alert" role="alert"><?= e($profileImageError) ?></p><?php endif; ?>
                    <?php if ($profileImageNotice !== ''): ?><p class="story-notice" role="status"><?= e($profileImageNotice) ?></p><?php endif; ?>
                    <div class="profile-image-current">
                        <?php if ($profileImage !== null): ?>
                            <img class="profile-image-preview" src="<?= e($profileImageBase . '?id=' . rawurlencode((string) $user['id']) . '&v=' . rawurlencode($profileImage)) ?>" alt="Your current profile image">
                        <?php else: ?>
                            <span class="profile-image-placeholder" aria-hidden="true"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <span><?= e($user['name']) ?></span>
                    </div>
                    <form method="post" action="profile" enctype="multipart/form-data"<?= $directMediaUploads ? ' data-r2-upload data-upload-purpose="profile" data-upload-endpoint="' . e($mediaUploadEndpoint) . '"' : '' ?>>
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="upload-image">
                        <?php if ($directMediaUploads): ?><input type="hidden" name="profile_upload_token" value="" data-upload-token><?php endif; ?>
                        <label for="profile-image">Profile image</label>
                        <input id="profile-image" name="profile_image" type="file" accept="image/jpeg,image/png,image/webp" required>
                        <p class="profile-image-help">JPEG, PNG or WebP. Maximum file size: 10 MB.</p>
                        <?php if ($directMediaUploads): ?><p class="profile-image-help" role="status" data-upload-status></p><?php endif; ?>
                        <button class="button" type="submit">Upload profile image <span aria-hidden="true">↗</span></button>
                    </form>
                    <form class="profile-bio-form" method="post" action="profile">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update-bio">
                        <label for="profile-bio">About you</label>
                        <textarea id="profile-bio" name="profile_bio" rows="4" maxlength="300" placeholder="Tell readers a little about yourself and your work."><?= e($profileBio) ?></textarea>
                        <p class="profile-image-help">Up to 300 characters. If left blank, your position description appears on Our Team.</p>
                        <button class="button" type="submit">Save description <span aria-hidden="true">↗</span></button>
                    </form>
                </section>
            <?php else: ?>
            <div class="dashboard-heading">
                <div><p class="eyebrow"><span class="eyebrow-dot"></span> CAMPUS BUZZ NEWSROOM</p><h1>Good day, <?= e(explode(' ', trim($user['name']))[0]) ?>.</h1><p><?= e($roleDescription) ?></p></div>
                <span class="date-chip"><?= e(date('l, F j, Y')) ?></span>
            </div>

            <section class="workspace-card" id="workspace">
                <div class="workspace-copy">
                    <p class="eyebrow">YOUR WORKSPACE</p>
                    <h2><?= e($roleSummary) ?> desk</h2>
                    <p>Welcome to your Campus Buzz workspace. Your approved role<?= count($user['roles']) === 1 ? ' is ' : 's are ' ?><strong><?= e(strtolower($roleSummary)) ?></strong>.</p>
                </div>
                <div class="workspace-badge"><span>CBM</span><b>✳</b></div>
            </section>

            <section class="activity-overview" aria-labelledby="activity-overview-title">
                <div class="dashboard-section-title">
                    <div><p class="eyebrow">NEWSROOM SNAPSHOT</p><h2 id="activity-overview-title">Activity at a glance</h2></div>
                </div>
                <div class="activity-grid<?= user_has_role($user, 'admin') ? ' activity-grid-admin' : '' ?>">
                    <?php foreach ($activityStats as $stat): ?>
                        <article class="activity-card">
                            <span class="activity-label"><?= e($stat['label']) ?></span>
                            <strong class="activity-value"><?= e(number_format($stat['value'])) ?></strong>
                            <span class="activity-detail"><?= e($stat['detail']) ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="dashboard-section-title" id="tools"><div><p class="eyebrow">NEWSROOM TOOLS</p><h2>Your next move</h2></div></div>
            <section class="dashboard-tools">
            <?php if (user_has_role($user, 'admin')): ?>
                <article class="tool-card tool-highlight"><span class="tool-icon">✳</span><p class="eyebrow">EDITORIAL PIPELINE</p><h3>Story desk</h3><p>Review submitted stories and publish them to the website.</p><a class="tool-link" href="../pages/story-desk">Open story desk <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">◎</span><p class="eyebrow">ADMINISTRATION</p><h3>Member directory</h3><p>Review the people who make up your newsroom team.</p><span class="tool-meta"><?= count($users) ?> <?= count($users) === 1 ? 'member' : 'members' ?> registered</span><a class="tool-link" href="members">Open directory <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">✳</span><p class="eyebrow">NEWSROOM SETUP</p><h3>Build your desk</h3><p>Add reporters, writers, editors and publishers to your team.</p><a class="tool-link" href="add-member">Add a member <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">▤</span><p class="eyebrow">NEWSROOM SETUP</p><h3>Story categories</h3><p>Create and update the sections available to the newsroom.</p><a class="tool-link" href="categories">Manage categories <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">▧</span><p class="eyebrow">PUBLIC WEBSITE</p><h3>Custom pages</h3><p>Create, edit and publish additional pages for Campus Buzz.</p><a class="tool-link" href="pages">Open page builder <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">⌂</span><p class="eyebrow">PUBLIC WEBSITE</p><h3>Campus front page</h3><p>See the public-facing Campus Buzz Media homepage.</p><a class="tool-link" href="../pages/index">Visit the website <span aria-hidden="true">↗</span></a></article>
            <?php else: ?>
            <?php if (user_has_role($user, 'reporter')): ?>
                <article class="tool-card tool-highlight"><span class="tool-icon">◉</span><p class="eyebrow">REPORTER DESK</p><h3>Write a story</h3><p>Draft a story, save your work and send it to the publisher for review.</p><a class="tool-link" href="story-desk">Open story desk <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">⌕</span><p class="eyebrow">FIELD NOTES</p><h3>Do your research</h3><p>Gather context and perspectives before a story takes shape.</p><span class="tool-meta">Make every detail count</span></article>
                <article class="tool-card"><span class="tool-icon">↗</span><p class="eyebrow">STAY CURIOUS</p><h3>Explore campus</h3><p>Look beyond the obvious and listen to your community.</p>                <a class="tool-link" href="<?= e($pageBase . 'index#about') ?>">About the platform <span aria-hidden="true">↗</span></a></article>
            <?php endif; ?>
            <?php if (user_has_role($user, 'editor')): ?>
                <article class="tool-card tool-highlight"><span class="tool-icon">⌁</span><p class="eyebrow">EDITOR’S DESK</p><h3>Write a story</h3><p>Create a story, save your draft and send it to the publisher for review.</p><a class="tool-link" href="story-desk">Open story desk <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">✳</span><p class="eyebrow">EDITORIAL EYE</p><h3>Check the details</h3><p>Keep accuracy, clarity and the reader at the heart of every piece.</p><span class="tool-meta">Thoughtful edits matter</span></article>
                <article class="tool-card"><span class="tool-icon">↗</span><p class="eyebrow">STAY CONNECTED</p><h3>Explore campus</h3><p>Get to know the community behind the stories.</p>                <a class="tool-link" href="<?= e($pageBase . 'index#about') ?>">About the platform <span aria-hidden="true">↗</span></a></article>
            <?php endif; ?>
            <?php if (user_has_role($user, 'publisher')): ?>
                <article class="tool-card tool-highlight"><span class="tool-icon">↗</span><p class="eyebrow">PUBLISHER DESK</p><h3>Review and publish</h3><p>Read submitted stories, publish them to the website or return them to the author with feedback.</p><a class="tool-link" href="story-desk">Open story desk <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">✳</span><p class="eyebrow">FINAL CHECK</p><h3>Review the presentation</h3><p>Check headlines, details and presentation before a story goes live.</p><span class="tool-meta">Ready for your audience</span></article>
                <article class="tool-card"><span class="tool-icon">⌂</span><p class="eyebrow">PUBLIC WEBSITE</p><h3>Campus front page</h3><p>Visit the public-facing Campus Buzz Media homepage.</p><a class="tool-link" href="<?= e($pageBase . 'index') ?>">Visit the website <span aria-hidden="true">↗</span></a></article>
            <?php endif; ?>
            <?php if (user_has_role($user, 'writer')): ?>
                <article class="tool-card tool-highlight"><span class="tool-icon">✳</span><p class="eyebrow">WRITER’S DESK</p><h3>Write a story</h3><p>Develop your idea into a draft and send it to the publisher for review.</p><a class="tool-link" href="story-desk">Open story desk <span aria-hidden="true">↗</span></a></article>
                <article class="tool-card"><span class="tool-icon">⌕</span><p class="eyebrow">MAKE IT CLEAR</p><h3>Develop your angle</h3><p>Focus the idea, find the human detail and make every sentence count.</p><span class="tool-meta">Write for your community</span></article>
                <article class="tool-card"><span class="tool-icon">↗</span><p class="eyebrow">STAY CURIOUS</p><h3>Explore campus</h3><p>Look for the stories, questions and voices around you.</p>                <a class="tool-link" href="<?= e($pageBase . 'index#about') ?>">About the platform <span aria-hidden="true">↗</span></a></article>
            <?php endif; ?>
            <?php endif; ?>
            </section>

            <?php endif; ?>
        </main>
    </div>
    <footer class="site-footer dashboard-footer">
        <div class="footer-main">
            <div class="footer-about">
                <a class="brand footer-brand" href="<?= e($pageBase . 'index') ?>"><span class="brand-mark">CBM</span><span class="brand-copy"><strong>Campus Buzz</strong><small>MEDIA · MZUZU UNIVERSITY</small></span></a>
                <p>Independent student media sharing the people, ideas and stories shaping life at Mzuzu University.</p>
            </div>
            <nav class="footer-links" aria-label="Explore Campus Buzz">
                <h2>Explore</h2>
                <a href="<?= e($pageBase . 'index') ?>">Home</a>
                <a href="<?= e($pageBase . 'index#about') ?>">About Campus Buzz</a>
                <span>Contact an administrator to request an account.</span>
            </nav>
            <nav class="footer-links" aria-label="Newsroom links">
                <h2>Newsroom</h2>
                <a href="<?= e($pageBase . 'login') ?>">Member sign in</a>
                <?php if (user_has_role($user, 'admin')): ?><a href="add-member">Add a member</a><?php endif; ?>
            </nav>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> CAMPUS BUZZ MEDIA</span>
            <span>STUDENT-LED MEDIA · MZUZU UNIVERSITY</span>
            <a href="#top">BACK TO TOP <span aria-hidden="true">↑</span></a>
        </div>
    </footer>
    <?php if ($directMediaUploads): ?><script src="../assets/js/r2-uploads.js"></script><?php endif; ?>
</body>
</html>
