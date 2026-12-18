<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';

try {
    $credentials = auth_credentials();
    $name = is_string($_POST['FullName'] ?? null) ? trim($_POST['FullName']) : '';

    if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 100) {
        throw new AppValidationException('Enter a full name of up to 100 characters.');
    }
    if (mb_strlen($credentials['password']) < 8) {
        throw new AppValidationException('Use at least 8 characters for your password.');
    }
    if ($credentials['password'] !== ($_POST['ConfirmPassword'] ?? null)) {
        throw new AppValidationException('Passwords do not match.');
    }

    $credentials['data'] = ['full_name' => $name];
    $result = auth_request('signup', $credentials);

    if (empty($result['access_token'])) {
        if (empty($result['id'])) {
            throw new RuntimeException('Unexpected Supabase signup response.');
        }
        app_json_response(
            200,
            'success',
            'Check your email for a confirmation link. Once confirmed, log in to your workspace.',
            null,
            ['confirmEmail' => true]
        );
    }

    auth_login($result);
    session_write_close();
    app_json_response(201, 'success', 'Account created.');
} catch (Throwable $exception) {
    app_handle_exception($exception);
}
