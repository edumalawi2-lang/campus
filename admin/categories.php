<?php
require_once dirname(__DIR__) . '/includes/news.php';
$user = require_login();

if (!user_has_role($user, 'admin')) {
    header('Location: ../pages/dashboard');
    exit;
}

$categoryId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editingCategory = $categoryId !== false && $categoryId !== null
    ? find_news_category_by_id((int) $categoryId)
    : null;
$formError = '';
$notice = '';
$categoryValues = [
    'name' => (string) ($editingCategory['name'] ?? ''),
    'description' => (string) ($editingCategory['description'] ?? ''),
];

if (is_string($_GET['edit'] ?? null) && $_GET['edit'] !== '' && $editingCategory === null) {
    http_response_code(404);
    $formError = 'That category could not be found.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $formError = 'Your session expired. Please submit the form again.';
    } elseif (($_POST['action'] ?? '') !== 'save-category') {
        $formError = 'Choose a valid category action.';
    } else {
        $rawCategoryId = $_POST['category_id'] ?? '';
        $postedId = filter_var($rawCategoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $categoryValues = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];
        if ($rawCategoryId !== '' && ($postedId === false || $postedId === null)) {
            $formError = 'The selected category could not be verified.';
        } else {
            try {
                save_news_category($postedId !== false && $postedId !== null ? (int) $postedId : null, $categoryValues['name'], $categoryValues['description']);
                header('Location: categories?notice=saved');
                exit;
            } catch (InvalidArgumentException $error) {
                $formError = $error->getMessage();
                $editingCategory = $postedId !== false && $postedId !== null
                    ? find_news_category_by_id((int) $postedId)
                    : null;
            } catch (PDOException $error) {
                error_log('Category save failed: ' . $error->getMessage());
                $formError = 'The category could not be saved. Please try again later.';
            }
        }
    }
}

if (($_GET['notice'] ?? '') === 'saved') {
    $notice = 'Category saved successfully.';
}
$categories = news_categories();

define('DASHBOARD_CONTROLLER', true);
$pageBase = '../pages/';
$dashboardPage = 'categories';
require dirname(__DIR__) . '/includes/dashboard_view.php';
