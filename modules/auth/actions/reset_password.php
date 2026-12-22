<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';

try {
    auth_start_session();
    auth_check_post();
    $token = auth_recovery_token();
    if ($token === null) {
        throw new AppValidationException('Your reset session has expired. Request another reset link.');
    }
    $password = auth_new_password($_POST['Password'] ?? null, $_POST['ConfirmPassword'] ?? null);

    auth_request('user', ['password' => $password], $token, 'PUT');
    unset($_SESSION['password_recovery'], $_SESSION['recovery_request']);
    session_regenerate_id(true);
    $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
    session_write_close();

    try {
        auth_request('logout?scope=global', [], $token);
    } catch (Throwable $exception) {
        error_log('Password was updated, but revocation of existing sessions failed.');
    }

    app_json_response(200, 'success', 'Your password has been updated. Log in using your new password.', null, ['resetComplete' => true]);
} catch (Throwable $exception) {
    app_handle_exception($exception);
}
