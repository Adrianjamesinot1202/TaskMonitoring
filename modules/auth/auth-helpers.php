<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app-helpers.php';
require_once dirname(__DIR__, 2) . '/config/connection.php';

/** Keep Supabase tokens in PHP and send only the session cookie to the browser. */
function auth_start_session(): void
{
    session_name('TaskMonitorSession');
    session_start([
        'use_only_cookies' => true,
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (bool)getenv('RAILWAY_PUBLIC_DOMAIN'),
    ]);

    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    header('Cache-Control: no-store');
}

/** Require the token issued with this form or workspace page. */
function auth_check_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        app_json_response(405, 'warning', 'Use POST for this request.');
    }

    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        app_json_response(403, 'warning', 'Please refresh the page before trying again.');
    }
}

/** Resolve the Auth endpoint from the same pooler project used by the task database. */
function auth_settings(): array
{
    try {
        [$url, $key] = task_monitoring_supabase_api_settings();
    } catch (RuntimeException $exception) {
        throw new AppValidationException('Sign-in is unavailable. Check the Supabase project and publishable key settings.');
    }

    return [$url . '/auth/v1/', $key];
}

/** Call a fixed Supabase Auth operation over HTTPS without exposing upstream errors or tokens. */
function auth_request(string $operation, array $payload, ?string $accessToken = null, string $method = 'POST'): array
{
    [$url, $key] = auth_settings();
    $headers = ['Content-Type: application/json', 'apikey: ' . $key];
    if ($accessToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    $request = curl_init($url . $operation);
    curl_setopt_array($request, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_POSTFIELDS => json_encode((object)$payload, JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);

    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    curl_close($request);

    if ($body === false || $status >= 500) {
        throw new RuntimeException('Supabase Auth is unavailable (HTTP ' . $status . ').');
    }

    $result = $body === '' ? [] : json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if ($status < 200 || $status >= 300) {
        if ($status === 429) {
            throw new AppValidationException('Too many attempts. Please wait a moment and try again.');
        }

        $message = match ($result['error_code'] ?? '') {
            'email_not_confirmed' => 'Confirm your email before logging in.',
            'weak_password' => 'Please choose a stronger password.',
            'signup_disabled', 'email_provider_disabled' => 'Email signup is currently disabled.',
            'email_address_invalid' => 'Enter a valid email address.',
            'same_password' => 'Choose a password different from your current password.',
            'user_already_exists', 'email_exists' => 'Check your email or try logging in.',
            default => $operation === 'token?grant_type=password'
                ? 'Incorrect email or password.'
                : 'Unable to complete this request. Please try again.',
        };
        throw new AppValidationException($message);
    }

    return $result;
}

/** Accept identity only from a successful server-to-server token response. */
function auth_store_session(array $result): void
{
    $id = $result['user']['id'] ?? '';
    if (!is_string($id) || !preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $id)
        || empty($result['access_token']) || empty($result['refresh_token'])
        || empty($result['expires_in']) || (isset($_SESSION['user_id']) && $_SESSION['user_id'] !== $id)) {
        throw new RuntimeException('Invalid Supabase Auth session.');
    }

    $_SESSION['user_id'] = $id;
    $_SESSION['access_token'] = $result['access_token'];
    $_SESSION['refresh_token'] = $result['refresh_token'];
    $_SESSION['expires_at'] = time() + (int)$result['expires_in'];
}

/** Start a fresh login and read the display name created by the dbprofile trigger. */
function auth_login(array $result): void
{
    $stmt = task_monitoring_database_connection()->prepare(
        'SELECT full_name, avatar_url FROM public.dbprofile WHERE user_id = ?'
    );
    $stmt->execute([$result['user']['id']]);
    $profile = $stmt->fetch() ?: [];
    $name = trim((string)($profile['full_name'] ?? ''));
    if ($name === '') {
        $name = explode('@', $result['user']['email'] ?? '')[0] ?: 'User';
    }

    session_regenerate_id(true);
    $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
    auth_store_session($result);
    auth_set_profile_name($name);
    $_SESSION['avatar_path'] = auth_profile_avatar_path($profile['avatar_url'] ?? null, $result['user']['id']);
}

/** Accept only a profile picture stored inside this user's Storage folder. */
function auth_profile_avatar_path(?string $path, string $userID): ?string
{
    if ($path !== null && preg_match(
        '/^' . preg_quote($userID, '/') . '\/[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/D',
        $path
    )) {
        return $path;
    }

    return null;
}

/** Build the local authenticated picture URL with a cache-busting image version. */
function auth_profile_avatar_url(?string $path): string
{
    if ($path === null) {
        return '';
    }

    return 'modules/auth/actions/profile_picture.php?v=' . hash('sha256', $path);
}

/** Keep the session's display name and initials in sync after login or profile editing. */
function auth_set_profile_name(string $name): void
{
    $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) {
        $name = 'User';
        $parts = [$name];
    }

    $initials = mb_substr($parts[0], 0, 1);
    if (count($parts) > 1) {
        $initials .= mb_substr(end($parts), 0, 1);
    }
    $_SESSION['name'] = $name;
    $_SESSION['initials'] = mb_strtoupper($initials);
}

/** Refresh under the PHP session lock so parallel module requests share one token exchange. */
function auth_signed_in(): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    if ($_SESSION['expires_at'] > time() + 30) {
        return true;
    }

    try {
        $result = auth_request('token?grant_type=refresh_token', [
            'refresh_token' => $_SESSION['refresh_token'],
        ]);
        auth_store_session($result);
        return true;
    } catch (Throwable $exception) {
        $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
        return false;
    }
}

/** Send an already signed-in visitor back to the workspace. */
function auth_guest_page(): string
{
    auth_start_session();
    if (auth_signed_in()) {
        header('Location: ../../index.php');
        exit;
    }
    $token = $_SESSION['csrf_token'];
    session_write_close();
    return $token;
}

/** Validate an email address for login, signup, or recovery. */
function auth_email(mixed $value): string
{
    $email = is_string($value) ? trim($value) : '';
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new AppValidationException('Enter a valid email address.');
    }
    return $email;
}

/** Validate the shared email and password fields without modifying the password. */
function auth_credentials(): array
{
    auth_start_session();
    auth_check_post();
    if (auth_signed_in()) {
        throw new AppValidationException('You are already signed in. Refresh this page.');
    }

    $email = auth_email($_POST['Email'] ?? null);
    $password = $_POST['Password'] ?? '';
    if (!is_string($password) || $password === '' || !mb_check_encoding($password, 'UTF-8')) {
        throw new AppValidationException('Enter your password.');
    }

    return ['email' => $email, 'password' => $password];
}

/** Validate the profile fields shared by registration and profile management. */
function auth_profile_fields(array $input): array
{
    $fields = ['FirstName' => 'first_name', 'MiddleName' => 'middle_name', 'LastName' => 'last_name'];
    $profile = [];
    $nameParts = [];

    foreach ($fields as $field => $column) {
        $name = $input[$field] ?? '';
        $label = str_replace('_', ' ', $column);
        if (!is_string($name) || !mb_check_encoding($name, 'UTF-8')) {
            throw new AppValidationException('Enter a valid ' . $label . '.');
        }
        $name = trim($name);
        if (mb_strlen($name) > 100 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
            throw new AppValidationException(ucfirst($label) . ' must be up to 100 characters.');
        }
        if ($name !== '' && !preg_match('/\S/u', $name)) {
            $name = '';
        }
        $profile[$column] = $name === '' ? null : $name;
        if ($name !== '') {
            $nameParts[] = $name;
        }
    }
    if ($profile['first_name'] === null) {
        throw new AppValidationException('Enter your first name.');
    }

    $profile['full_name'] = implode(' ', $nameParts);
    $username = $input['Username'] ?? '';
    if (!is_string($username) || !mb_check_encoding($username, 'UTF-8')) {
        throw new AppValidationException('Enter a valid username.');
    }
    $username = trim($username);
    if (mb_strlen($username) > 30 || preg_match('/[\x00-\x1F\x7F]/', $username)) {
        throw new AppValidationException('Enter a valid username of up to 30 characters.');
    }
    $profile['username'] = $username === '' ? null : $username;

    $birthDate = $input['BirthDate'] ?? '';
    if (!is_string($birthDate)) {
        throw new AppValidationException('Enter a valid birthdate.');
    }
    if ($birthDate !== '') {
        $timezone = new DateTimeZone('Asia/Manila');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birthDate)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, $timezone)
            : false;
        if (!$date || $date->format('Y-m-d') !== $birthDate || $date->format('Y') === '0000'
            || $date > new DateTimeImmutable('today', $timezone)) {
            throw new AppValidationException('Enter a valid birthdate that is not in the future.');
        }
    }
    $profile['birth_date'] = $birthDate === '' ? null : $birthDate;
    return $profile;
}

/** Validate a new password and its confirmation for signup and password resets. */
function auth_new_password(mixed $password, mixed $confirmation): string
{
    if (!is_string($password) || !mb_check_encoding($password, 'UTF-8') || mb_strlen($password) < 8) {
        throw new AppValidationException('Use at least 8 characters for your password.');
    }
    if ($password !== $confirmation) {
        throw new AppValidationException('Passwords do not match.');
    }
    return $password;
}

/** Use the trusted deployed hostname or a local development hostname for the email callback. */
function auth_recovery_redirect_url(): ?string
{
    $railwayDomain = getenv('RAILWAY_PUBLIC_DOMAIN');
    if (is_string($railwayDomain) && preg_match('/^[a-zA-Z0-9.-]+$/D', $railwayDomain)) {
        return 'https://' . $railwayDomain . '/modules/auth/login-main.php';
    }

    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/iD', $host)) {
        return 'http://' . $host . '/modules/auth/login-main.php';
    }
    return null;
}

/** Exchange the one-time PKCE recovery code using the verifier from the requesting PHP session. */
function auth_handle_recovery_code(): void
{
    if (!array_key_exists('code', $_GET)) {
        return;
    }

    auth_start_session();
    $code = $_GET['code'];
    $pending = $_SESSION['recovery_request'] ?? [];
    unset($_SESSION['recovery_request'], $_SESSION['password_recovery']);

    try {
        if (!is_string($code) || $code === '' || strlen($code) > 1024
            || empty($pending['verifier']) || ($pending['expires_at'] ?? 0) <= time()) {
            throw new AppValidationException('The password recovery request is invalid or has expired.');
        }

        $result = auth_request('token?grant_type=pkce', [
            'auth_code' => $code,
            'code_verifier' => $pending['verifier'],
        ]);
        if (empty($result['access_token']) || empty($result['user']['id']) || (int)($result['expires_in'] ?? 0) <= 0) {
            throw new RuntimeException('Invalid password recovery session.');
        }

        session_regenerate_id(true);
        $_SESSION = [
            'csrf_token' => bin2hex(random_bytes(32)),
            'password_recovery' => [
                'token' => $result['access_token'],
                'expires_at' => time() + min(900, (int)$result['expires_in']),
            ],
        ];
        session_write_close();
        header('Location: reset-password-main.php', true, 303);
    } catch (Throwable $exception) {
        session_write_close();
        header('Location: forgot-password-main.php?expired=1', true, 303);
    }
    exit;
}

/** Return a short-lived recovery token without granting a normal workspace login. */
function auth_recovery_token(): ?string
{
    $recovery = $_SESSION['password_recovery'] ?? [];
    if (!is_string($recovery['token'] ?? null) || ($recovery['expires_at'] ?? 0) <= time()) {
        unset($_SESSION['password_recovery']);
        return null;
    }
    return $recovery['token'];
}
