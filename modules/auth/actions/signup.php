<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';

try {
    $credentials = auth_credentials();
    $profile = auth_profile_fields($_POST);
    auth_new_password($credentials['password'], $_POST['ConfirmPassword'] ?? null);

    if ($profile['username'] !== null) {
        $stmt = task_monitoring_database_connection()->prepare('SELECT 1 FROM public.dbprofile WHERE LOWER(username) = LOWER(?)');
        $stmt->execute([$profile['username']]);
        if ($stmt->fetchColumn()) {
            throw new AppValidationException('This username is already taken.');
        }
    }
    $credentials['data'] = $profile;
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
