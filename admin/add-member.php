<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();

if (!user_has_role($user, 'admin')) {
    header('Location: ../pages/dashboard');
    exit;
}

$formError = '';
$formName = '';
$formEmail = '';
$formRole = 'writer';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formName = trim((string) ($_POST['name'] ?? ''));
    $formEmail = trim((string) ($_POST['email'] ?? ''));
    $formRole = (string) ($_POST['role'] ?? 'writer');
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!csrf_is_valid()) {
        $formError = 'Your session expired. Please submit the form again.';
    } elseif (mb_strlen($formName) < 2 || mb_strlen($formName) > 80) {
        $formError = 'Enter a name between 2 and 80 characters.';
    } elseif (!filter_var($formEmail, FILTER_VALIDATE_EMAIL)) {
        $formError = 'Enter a valid email address.';
    } elseif (!in_array($formRole, ['reporter', 'writer', 'editor', 'publisher'], true)) {
        $formError = 'Choose a valid newsroom role.';
    } elseif (strlen($password) < 10) {
        $formError = 'Choose a temporary password with at least 10 characters.';
    } elseif ($password !== $confirmation) {
        $formError = 'The passwords do not match.';
    } else {
        $createdRole = create_user($formName, $formEmail, $password, $formRole);
        if ($createdRole === 'duplicate') {
            $formError = 'An account with that email already exists.';
        } else {
            header('Location: members');
            exit;
        }
    }
}

define('DASHBOARD_CONTROLLER', true);
$pageBase = '../pages/';
$dashboardPage = 'add-member';
require dirname(__DIR__) . '/includes/dashboard_view.php';
