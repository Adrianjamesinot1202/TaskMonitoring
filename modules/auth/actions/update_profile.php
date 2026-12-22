<?php
declare(strict_types=1);

// Keep the session locked until the database and session display name are updated.
define('APP_KEEP_SESSION_OPEN', true);
require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__, 3) . '/app-helpers.php';

$conn = null;
$uploadedPath = null;
$bucket = 'profile-pictures';
$accessToken = $_SESSION['access_token'];

try {
    $names = [];
    $nameParts = [];
    $nameFields = [
        'FirstName' => 'First name',
        'MiddleName' => 'Middle name',
        'LastName' => 'Last name',
    ];

    foreach ($nameFields as $field => $label) {
        $name = $_POST[$field] ?? '';
        if (!is_string($name) || !mb_check_encoding($name, 'UTF-8')) {
            throw new AppValidationException('Enter a valid ' . strtolower($label) . '.');
        }
        $name = trim($name);
        if (mb_strlen($name) > 100 || preg_match('/[\x00-\x1F\x7F]/', $name)) {
            throw new AppValidationException($label . ' must be up to 100 characters.');
        }
        if ($name !== '' && !preg_match('/\S/u', $name)) {
            $name = '';
        }
        $names[$field] = $name;
        if ($name !== '') {
            $nameParts[] = $name;
        }
    }

    if ($names['FirstName'] === '') {
        throw new AppValidationException('Enter your first name.');
    }

    $fullName = implode(' ', $nameParts);
    $username = $_POST['Username'] ?? '';
    $birthDate = $_POST['BirthDate'] ?? '';

    if (!is_string($username)) {
        throw new AppValidationException('Enter a valid username.');
    }
    $username = trim($username);

    if (!is_string($birthDate)) {
        throw new AppValidationException('Enter a valid birthdate.');
    }
    if ($birthDate !== '') {
        $timezone = new DateTimeZone('Asia/Manila');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $birthDate)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate, $timezone)
            : false;
        $today = new DateTimeImmutable('today', $timezone);
        if (!$date || $date->format('Y-m-d') !== $birthDate || $date->format('Y') === '0000' || $date > $today) {
            throw new AppValidationException('Enter a valid birthdate that is not in the future.');
        }
    }

    if (!mb_check_encoding($username, 'UTF-8')
        || mb_strlen($username) > 30
        || preg_match('/[\x00-\x1F\x7F]/', $username)) {
        throw new AppValidationException('Enter a valid username of up to 30 characters.');
    }

    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();

    $stmt = $conn->prepare("
        INSERT INTO public.dbprofile (user_id, full_name, first_name, middle_name, last_name, birth_date, username)
        VALUES (?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT (user_id) DO UPDATE
        SET full_name = EXCLUDED.full_name,
            first_name = EXCLUDED.first_name,
            middle_name = EXCLUDED.middle_name,
            last_name = EXCLUDED.last_name,
            birth_date = EXCLUDED.birth_date,
            username = EXCLUDED.username
        RETURNING avatar_url
    ");
    $stmt->execute([
        $taskMonitoringUserID,
        $fullName,
        $names['FirstName'],
        $names['MiddleName'] === '' ? null : $names['MiddleName'],
        $names['LastName'] === '' ? null : $names['LastName'],
        $birthDate === '' ? null : $birthDate,
        $username === '' ? null : $username,
    ]);
    $oldAvatar = auth_profile_avatar_path($stmt->fetchColumn() ?: null, $taskMonitoringUserID);
    $stmt->closeCursor();
    $avatar = $oldAvatar;
    $file = $_FILES['ProfilePicture'] ?? null;
    $removePicture = ($_POST['RemovePicture'] ?? '') === '1';

    if ($file !== null && (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        if (!is_array($file)) {
            throw new AppValidationException('Choose a valid profile picture.');
        }

        $rules = [
            'description' => 'Profile picture',
            'max_mb' => 5,
            'accept_extensions' => [
                'jpg' => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png' => ['image/png'],
                'webp' => ['image/webp'],
            ],
            'max_image_pixels' => 20000000,
        ];
        $upload = app_upload_file($file, $bucket, $taskMonitoringUserID, $accessToken, $rules);
        $uploadedPath = $upload['path'];
        $avatar = $uploadedPath;
    } elseif ($removePicture) {
        $avatar = null;
    }

    if ($uploadedPath !== null || $removePicture) {
        $stmt = $conn->prepare("
            UPDATE public.dbprofile
            SET avatar_url = ?
            WHERE user_id = ?
        ");
        $stmt->execute([$avatar, $taskMonitoringUserID]);
    }
    $conn->commit();
    $uploadedPath = null;

    auth_set_profile_name($fullName);
    $_SESSION['avatar_path'] = $avatar;
    $initials = $_SESSION['initials'];
    session_write_close();

    if ($oldAvatar !== null && $oldAvatar !== $avatar) {
        try {
            app_delete_uploaded_file($bucket, $oldAvatar, $accessToken);
        } catch (Throwable $cleanupError) {
            error_log('Unable to remove the replaced profile picture.');
        }
    }

    app_json_response(200, 'success', 'Profile updated successfully.', $conn, [
        'FullName' => $fullName,
        'Initials' => $initials,
        'AvatarUrl' => auth_profile_avatar_url($avatar),
    ]);
} catch (Throwable $e) {
    if ($conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    if ($uploadedPath !== null) {
        try {
            app_delete_uploaded_file($bucket, $uploadedPath, $accessToken);
        } catch (Throwable $cleanupError) {
            error_log('Unable to clean up an incomplete profile picture update.');
        }
    }
    if ($e instanceof PDOException && $e->getCode() === '23505') {
        $e = new AppValidationException('This username is already taken.');
    }
    app_handle_exception($e, $conn);
}
