<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';

try {
    auth_start_session();
    auth_check_post();
    if (auth_signed_in()) {
        throw new AppValidationException('You are already signed in.');
    }
    $email = auth_email($_POST['Email'] ?? null);

    // The verifier stays in the PHP session. Only its SHA-256 challenge goes to Supabase.
    $verifier = bin2hex(random_bytes(32));
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    $operation = 'recover';
    $redirect = auth_recovery_redirect_url();
    if ($redirect !== null) {
        $operation .= '?redirect_to=' . rawurlencode($redirect);
    }

    auth_request($operation, [
        'email' => $email,
        'code_challenge' => $challenge,
        'code_challenge_method' => 's256',
    ]);
    unset($_SESSION['password_recovery']);
    $_SESSION['recovery_request'] = [
        'verifier' => $verifier,
        'expires_at' => time() + 3600,
    ];
    session_write_close();

    app_json_response(200, 'success', 'If an account exists for that address, a reset link will arrive by email. Open it in this same browser.', null, ['recoveryEmail' => true]);
} catch (Throwable $exception) {
    app_handle_exception($exception);
}
