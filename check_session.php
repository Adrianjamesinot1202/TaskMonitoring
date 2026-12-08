<?php
declare(strict_types=1);

require_once __DIR__ . '/app-helpers.php';

// Temporary local testing context. This does not authenticate a production user.
// Task ownership comes only from private server configuration until login is connected.
$taskMonitoringHost = $_SERVER['HTTP_HOST'] ?? '';
if (PHP_SAPI !== 'cli-server'
    || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    || !preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/i', $taskMonitoringHost)) {
    http_response_code(403);
    app_json_response(403, 'warning', 'Task CRUD testing is available on localhost only until login is connected.');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    app_json_response(405, 'warning', 'Use POST for task requests.');
}

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$taskMonitoringCsrf = $_POST['csrf_token'] ?? '';
if (!is_string($taskMonitoringCsrf) || !isset($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $taskMonitoringCsrf)) {
    session_write_close();
    http_response_code(403);
    app_json_response(403, 'warning', 'Please refresh the page before trying again.');
}
session_write_close();

$taskMonitoringLocalSettings = is_file(__DIR__ . '/config/connection.local.php')
    ? require __DIR__ . '/config/connection.local.php' : [];
$taskMonitoringUserID = getenv('SUPABASE_TASK_USER_ID') ?: ($taskMonitoringLocalSettings['task_user_id'] ?? '');
if (!is_string($taskMonitoringUserID)
    || !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i', $taskMonitoringUserID)) {
    http_response_code(403);
    app_json_response(403, 'warning', 'Configure an existing Supabase Auth task_user_id in config/connection.local.php.');
}
