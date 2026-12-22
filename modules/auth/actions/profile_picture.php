<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/auth-helpers.php';
require_once dirname(__DIR__, 3) . '/app-helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

auth_start_session();
if (!auth_signed_in()) {
    http_response_code(401);
    exit;
}
$userID = $_SESSION['user_id'];
$token = $_SESSION['access_token'];
session_write_close();

try {
    $stmt = task_monitoring_database_connection()->prepare('SELECT avatar_url FROM public.dbprofile WHERE user_id = ?');
    $stmt->execute([$userID]);
    $path = auth_profile_avatar_path($stmt->fetchColumn() ?: null, $userID);
    if ($path === null) {
        http_response_code(404);
        exit;
    }

    $picture = app_storage_request('GET', 'profile-pictures', $path, $token);
    if (!in_array($picture['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new RuntimeException('Invalid stored image content type.');
    }

    header('Content-Type: ' . $picture['mime']);
    header('X-Content-Type-Options: nosniff');
    echo $picture['body'];
} catch (Throwable $e) {
    http_response_code(404);
}
