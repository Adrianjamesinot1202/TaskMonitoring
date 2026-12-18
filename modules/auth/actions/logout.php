<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';

auth_start_session();
auth_check_post();
$accessToken = $_SESSION['access_token'] ?? null;
$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], true);
session_destroy();

if ($accessToken) {
    try {
        auth_request('logout?scope=local', [], $accessToken);
    } catch (Throwable $exception) {
        error_log('Signed out locally but could not revoke the Supabase session.');
    }
}

app_json_response(200, 'success', 'Logged out.');
