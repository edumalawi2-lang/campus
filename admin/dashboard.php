<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();

if (!user_has_role($user, 'admin')) {
    header('Location: ../pages/dashboard');
    exit;
}

define('DASHBOARD_CONTROLLER', true);
$pageBase = '../pages/';
$dashboardPage = 'overview';
require dirname(__DIR__) . '/includes/dashboard_view.php';
