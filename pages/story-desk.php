<?php
require_once dirname(__DIR__) . '/includes/news.php';
require_once dirname(__DIR__) . '/includes/article_images.php';
$user = require_login();
$allowedRoles = ['admin', 'reporter', 'writer', 'editor', 'publisher'];
if (!user_has_role($user, $allowedRoles)) {
    http_response_code(403);
    exit('You do not have permission to access the newsroom story desk.');
}

$categories = news_categories();
$articleId = is_string($_GET['edit'] ?? null) ? trim($_GET['edit']) : '';
$editingArticle = $articleId !== '' ? find_newsroom_article($articleId) : null;
$editNotFound = $articleId !== '' && $editingArticle === null;
if ($articleId !== '' && $editingArticle === null) {
    http_response_code(404);
}
$formError = $editNotFound ? 'That story could not be found.' : '';
$notice = '';
$formValues = [
    'title' => '',
    'excerpt' => '',
    'body' => '',
    'category_id' => isset($categories[0]) ? (string) $categories[0]['id'] : '',
];
$hasExistingFeaturedImage = $editingArticle !== null && article_has_featured_image($editingArticle);

if ($editingArticle !== null) {
    if ($editingArticle['author_id'] !== $user['id'] && !user_has_role($user, 'admin')) {
        http_response_code(403);
        exit('You can only edit your own draft stories.');
    }
    if ($editingArticle['status'] !== 'draft' && !user_has_role($user, 'admin')) {
        http_response_code(403);
        exit('Only draft stories can be edited. Check for publisher feedback.');
    }
    $formValues = [
        'title' => (string) $editingArticle['title'],
        'excerpt' => (string) $editingArticle['excerpt'],
        'body' => (string) $editingArticle['body'],
        'category_id' => (string) $editingArticle['category_id'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $postedArticleId = is_string($_POST['article_id'] ?? null) ? trim($_POST['article_id']) : '';

    if (!csrf_is_valid()) {
        $formError = 'Your session expired. Please submit the form again.';
    } elseif ($action === 'save') {
        $formValues = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
            'body' => trim((string) ($_POST['body'] ?? '')),
            'category_id' => (string) ($_POST['category_id'] ?? ''),
        ];

        if (!user_has_role($user, ['admin', 'reporter', 'writer', 'editor'])) {
            http_response_code(403);
            exit('Only reporters, writers, editors and admins can create or edit drafts.');
        }

        if (mb_strlen($formValues['title']) < 5 || mb_strlen($formValues['title']) > 180) {
            $formError = 'Enter a title between 5 and 180 characters.';
        } elseif (mb_strlen($formValues['excerpt']) < 10 || mb_strlen($formValues['excerpt']) > 500) {
            $formError = 'Enter a summary between 10 and 500 characters.';
        } elseif (mb_strlen($formValues['body']) < 30 || mb_strlen($formValues['body']) > 50000) {
            $formError = 'Enter story text between 30 and 50,000 characters.';
        } elseif (!ctype_digit($formValues['category_id'])) {
            $formError = 'Choose a story section.';
        } else {
            $newImageName = null;
            $imageLinked = false;
            try {
                $existingArticle = null;
                if ($postedArticleId !== '') {
                    $existingArticle = find_newsroom_article($postedArticleId);
                    if ($existingArticle === null) {
                        throw new InvalidArgumentException('That story could not be found.');
                    }
                    if ($existingArticle['author_id'] !== $user['id'] && !user_has_role($user, 'admin')) {
                        http_response_code(403);
                        exit('You can only edit your own draft stories.');
                    }
                    if ($existingArticle['status'] !== 'draft' && !user_has_role($user, 'admin')) {
                        throw new InvalidArgumentException('Only draft stories can be edited. Check for publisher feedback.');
                    }
                }
                $hasExistingFeaturedImage = $existingArticle !== null && article_has_featured_image($existingArticle);
                $uploadedImage = null;
                if (media_storage_uses_r2()) {
                    $uploadToken = is_string($_POST['featured_upload_token'] ?? null)
                        ? $_POST['featured_upload_token']
                        : '';
                    $fileUpload = $_FILES['featured_image'] ?? null;
                    if ($uploadToken !== '') {
                        $imageOwnerId = $existingArticle !== null
                            ? (string) $existingArticle['author_id']
                            : (string) $user['id'];
                        $newImageName = promote_pending_media_upload(
                            $uploadToken,
                            $user,
                            'featured',
                            $imageOwnerId
                        );
                    } elseif (is_array($fileUpload)
                        && ($fileUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        throw new InvalidArgumentException('Upload the featured image before saving.');
                    } elseif (!$hasExistingFeaturedImage) {
                        throw new InvalidArgumentException('Choose a featured image to upload.');
                    }
                } else {
                    $uploadedImage = validate_media_image_upload(
                        $_FILES['featured_image'] ?? ['error' => UPLOAD_ERR_NO_FILE],
                        $hasExistingFeaturedImage,
                        'featured image'
                    );
                }
                $savedArticleId = save_newsroom_article(
                    $user,
                    $postedArticleId !== '' ? $postedArticleId : null,
                    $formValues
                );
                $articleId = $savedArticleId;
                if ($uploadedImage !== null) {
                    $newImageName = store_validated_media_image(
                        $uploadedImage,
                        article_image_storage_directory(),
                        $savedArticleId
                    );
                }
                if ($newImageName !== null) {
                    update_article_featured_image($savedArticleId, $newImageName);
                    $imageLinked = true;
                    if ($existingArticle !== null
                        && is_string($existingArticle['featured_image'] ?? null)
                        && $existingArticle['featured_image'] !== '') {
                        remove_article_featured_image(
                            $savedArticleId,
                            (string) $existingArticle['featured_image'],
                            (string) $existingArticle['author_id']
                        );
                    }
                }
                header('Location: story-desk?notice=saved');
                exit;
            } catch (InvalidArgumentException $error) {
                $formError = $error->getMessage();
            } catch (MediaUploadException $error) {
                error_log('Featured image upload failed: ' . $error->getMessage());
                $formError = 'The featured image could not be uploaded. Please try again.';
            } catch (PDOException $error) {
                error_log('Story save failed: ' . $error->getMessage());
                $formError = 'The story could not be saved. Please try again later.';
            } catch (RuntimeException $error) {
                error_log('Story image update failed: ' . $error->getMessage());
                $formError = 'The story could not be saved. Please try again later.';
            } finally {
                if ($newImageName !== null && !$imageLinked) {
                    remove_article_featured_image(
                        $articleId,
                        $newImageName,
                        $existingArticle !== null ? (string) $existingArticle['author_id'] : (string) $user['id']
                    );
                }
            }
        }
        if ($articleId === '') {
            $articleId = $postedArticleId;
        }
        $editingArticle = $articleId !== '' ? find_newsroom_article($articleId) : null;
        $hasExistingFeaturedImage = $editingArticle !== null && article_has_featured_image($editingArticle);
    } elseif ($action !== '') {
        $article = find_newsroom_article($postedArticleId);
        if ($article === null) {
            $formError = 'That story could not be found.';
        } elseif ($action === 'submit' && user_has_role($user, ['admin', 'reporter', 'writer', 'editor'])) {
            if (($article['author_id'] !== $user['id'] && !user_has_role($user, 'admin')) || $article['status'] !== 'draft') {
                $formError = 'Only your own draft stories can be sent to the publisher.';
            } elseif (!article_has_featured_image($article)) {
                $formError = 'Add a valid featured image before sending the story to the publisher.';
            } else {
                update_article_status($postedArticleId, 'review');
                header('Location: story-desk?notice=submitted');
                exit;
            }
        } elseif ($action === 'request-changes'
            && user_has_role($user, ['admin', 'publisher'])) {
            if ($article['status'] !== 'review') {
                $formError = 'Only stories awaiting publisher review can be returned for changes.';
            } else {
                $reviewNote = trim((string) ($_POST['review_note'] ?? ''));
                if ($reviewNote === '' || mb_strlen($reviewNote) > 1000) {
                    $formError = 'Add publisher feedback of up to 1,000 characters before returning the story.';
                } else {
                    update_article_status($postedArticleId, 'draft', $reviewNote);
                    header('Location: story-desk?notice=returned');
                    exit;
                }
            }
        } elseif ($action === 'publish' && user_has_role($user, ['admin', 'publisher'])) {
            if (!in_array($article['status'], ['review', 'approved'], true)) {
                $formError = 'Only stories awaiting publisher review can be published.';
            } elseif (!article_has_featured_image($article)) {
                $formError = 'This story needs a valid featured image before it can be published.';
            } else {
                update_article_status($postedArticleId, 'published');
                header('Location: story-desk?notice=published');
                exit;
            }
        } else {
            http_response_code(403);
            exit('Your role is not allowed to perform that story action.');
        }
    } else {
        $formError = 'Choose a valid story action.';
    }
}

$noticeMessages = [
    'saved' => 'Draft saved.',
    'submitted' => 'Story sent to the publisher for review.',
    'returned' => 'Story returned to the author with publisher feedback.',
    'published' => 'Story published successfully.',
];
$noticeKey = is_string($_GET['notice'] ?? null) ? $_GET['notice'] : '';
$notice = $noticeMessages[$noticeKey] ?? '';
$articles = newsroom_articles($user);

define('DASHBOARD_CONTROLLER', true);
$pageBase = user_has_role($user, 'admin') ? '../pages/' : '';
$dashboardPage = 'story-desk';
require dirname(__DIR__) . '/includes/dashboard_view.php';
