<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/projects-helpers.php';

$conn = null;
try {
    $projectID = projects_id($_POST['ProjectID'] ?? '');
    $account = is_string($_POST['Account'] ?? null) ? trim($_POST['Account']) : '';
    $role = $_POST['Role'] ?? 'COLLABORATOR';

    if ($account === '' || mb_strlen($account) > 254 || !in_array($role, ['COLLABORATOR', 'VIEWER'], true)) {
        throw new AppValidationException('Enter a registered username or email and choose a role.');
    }

    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();
    $project = projects_require_access($conn, $projectID, $taskMonitoringUserID, 'owner');

    if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
        $stmt = $conn->prepare("SELECT id FROM auth.users WHERE LOWER(email) = LOWER(?) AND email_confirmed_at IS NOT NULL");
    } else {
        $stmt = $conn->prepare("
            SELECT u.id FROM public.dbprofile p
            JOIN auth.users u ON u.id = p.user_id
            WHERE LOWER(p.username) = LOWER(?) AND u.email_confirmed_at IS NOT NULL
        ");
    }
    $stmt->execute([$account]);
    $memberID = $stmt->fetchColumn();

    if (!$memberID) {
        throw new AppValidationException('No registered, confirmed account matches that username or email.');
    }
    if ($memberID === $project['owner_id']) {
        throw new AppValidationException('The project owner is already a member.');
    }

    $stmt = $conn->prepare("
        INSERT INTO public.dbproject_collaborators (project_id, user_id, role)
        VALUES (?, ?, ?)
        ON CONFLICT (project_id, user_id) DO UPDATE SET role = EXCLUDED.role
    ");
    $stmt->execute([$projectID, $memberID, $role]);
    $conn->commit();
    app_json_response(200, 'success', 'Collaborator access saved.', $conn);
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
