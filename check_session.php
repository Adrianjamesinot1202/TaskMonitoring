<?php
declare(strict_types=1);

require_once __DIR__ . '/modules/auth/auth-helpers.php';

auth_start_session();
if (!auth_signed_in()) {
    if (defined('APP_WORKSPACE_PAGE')) {
        header('Location: modules/auth/login-main.php');
        exit;
    }

    http_response_code(401);
    app_json_response(401, 'warning', 'Please log in again.');
}

if (!defined('APP_WORKSPACE_PAGE')) {
    auth_check_post();
}

$taskMonitoringUserID = $_SESSION['user_id'];
$appCsrfToken = $_SESSION['csrf_token'];
$appDisplayName = htmlspecialchars($_SESSION['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$appInitials = htmlspecialchars($_SESSION['initials'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
session_write_close();
