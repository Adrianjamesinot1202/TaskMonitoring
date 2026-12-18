<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';

try {
    $credentials = auth_credentials();
    $result = auth_request('token?grant_type=password', $credentials);
    auth_login($result);
    session_write_close();

    app_json_response(200, 'success', 'Logged in successfully.');
} catch (Throwable $exception) {
    app_handle_exception($exception);
}
