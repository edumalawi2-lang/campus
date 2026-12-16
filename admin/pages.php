<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/custom_pages.php';
$user = require_login();

if (!user_has_role($user, 'admin')) {
    header('Location: ../pages/dashboard');
    exit;
}

$pageId = is_string($_GET['edit'] ?? null) ? strtolower(trim($_GET['edit'])) : '';
$editingPage = $pageId !== '' ? find_custom_page_by_id($pageId) : null;
$formError = '';
$notice = '';
$pageValues = [
    'title' => (string) ($editingPage['title'] ?? ''),
    'slug' => (string) ($editingPage['slug'] ?? ''),
    'body' => (string) ($editingPage['body'] ?? ''),
    'status' => (string) ($editingPage['status'] ?? 'draft'),
];

if ($pageId !== '' && $editingPage === null) {
    http_response_code(404);
    $formError = 'That page could not be found.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $formError = 'Your session expired. Please submit the form again.';
    } elseif (($_POST['action'] ?? '') === 'delete-page') {
        $postedPageId = is_string($_POST['page_id'] ?? null) ? strtolower(trim($_POST['page_id'])) : '';
        if (!preg_match('/\A[a-f0-9]{32}\z/', $postedPageId)) {
            http_response_code(404);
            $formError = 'That page could not be found.';
        } elseif (($_POST['delete_confirmation'] ?? '') !== 'yes') {
            $formError = 'Confirm that you want to permanently delete this page.';
        } else {
            try {
                if (!delete_custom_page($postedPageId)) {
                    http_response_code(404);
                    $formError = 'That page could not be found.';
                } else {
                    header('Location: pages?notice=deleted');
                    exit;
                }
            } catch (PDOException $error) {
                error_log('Custom page deletion failed: ' . $error->getMessage());
                $formError = 'The page could not be deleted. Please try again later.';
            }
        }
    } elseif (($_POST['action'] ?? '') !== 'save-page') {
        $formError = 'Choose a valid page action.';
    } else {
        $rawPageId = is_string($_POST['page_id'] ?? null) ? strtolower(trim($_POST['page_id'])) : '';
        $postedPageId = $rawPageId !== '' && preg_match('/\A[a-f0-9]{32}\z/', $rawPageId)
            ? $rawPageId
            : null;
        $pageValues = [
            'title' => is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '',
            'slug' => is_string($_POST['slug'] ?? null) ? trim($_POST['slug']) : '',
            'body' => is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '',
            'status' => is_string($_POST['status'] ?? null) ? $_POST['status'] : '',
        ];

        if ($rawPageId !== '' && $postedPageId === null) {
            $formError = 'The selected page could not be verified.';
        } else {
            try {
                save_custom_page(
                    $postedPageId,
                    $pageValues['title'],
                    $pageValues['slug'],
                    $pageValues['body'],
                    $pageValues['status'],
                    (string) $user['id']
                );
                header('Location: pages?notice=saved');
                exit;
            } catch (InvalidArgumentException $error) {
                $formError = $error->getMessage();
                $editingPage = $postedPageId !== null ? find_custom_page_by_id($postedPageId) : null;
            } catch (PDOException $error) {
                error_log('Custom page save failed: ' . $error->getMessage());
                $formError = 'The page could not be saved. Please try again later.';
                $editingPage = $postedPageId !== null ? find_custom_page_by_id($postedPageId) : null;
            }
        }
    }
}

if (($_GET['notice'] ?? '') === 'saved') {
    $notice = 'Page saved successfully.';
} elseif (($_GET['notice'] ?? '') === 'deleted') {
    $notice = 'Page deleted successfully.';
}

$customPages = custom_pages();
define('DASHBOARD_CONTROLLER', true);
$pageBase = '../pages/';
$dashboardPage = 'pages';
require dirname(__DIR__) . '/includes/dashboard_view.php';
