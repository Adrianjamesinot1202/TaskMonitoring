<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/projects-helpers.php';

$conn = null;
try {
    $projectID = projects_id($_POST['ProjectID'] ?? '');
    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();
    projects_require_access($conn, $projectID, $taskMonitoringUserID, 'owner');
    $stmt = $conn->prepare('DELETE FROM public.dbprojects WHERE id = ?');
    $stmt->execute([$projectID]);
    $conn->commit();
    app_json_response(200, 'success', 'Project deleted successfully. Its tasks have been kept.', $conn);
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
