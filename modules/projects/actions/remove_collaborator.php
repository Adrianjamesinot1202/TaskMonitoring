<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/projects-helpers.php';

$conn = null;
try {
    $projectID = projects_id($_POST['ProjectID'] ?? '');
    $memberID = $_POST['UserID'] ?? '';
    if (!is_string($memberID) || !preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD', $memberID)) {
        throw new AppValidationException('Invalid collaborator.');
    }
    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();
    projects_require_access($conn, $projectID, $taskMonitoringUserID, 'owner');
    $stmt = $conn->prepare('DELETE FROM public.dbproject_collaborators WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectID, $memberID]);
    $conn->commit();
    app_json_response(200, 'success', 'Collaborator removed.', $conn);
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
