<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/tasks-helpers.php';

header('Content-Type: application/json; charset=utf-8');
$conn = null;

try {
    $taskID = filter_var(
        sanitize_input($_POST['TaskID'] ?? ''),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if (!$taskID) {
        throw new AppValidationException('Invalid task ID.');
    }
    $projectID = projects_id($_POST['ProjectID'] ?? '0', true);

    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();
    [$scope, $scopeValue] = tasks_record_scope($conn, $projectID, $taskMonitoringUserID, 'write');

    $stmt = $conn->prepare("SELECT id, title FROM public.dbtasks WHERE id = ? AND $scope FOR UPDATE");
    $stmt->execute([$taskID, $scopeValue]);
    $task = $stmt->fetch();
    if (!$task) {
        throw new AppValidationException('Task already deleted or not found.');
    }

    $stmt = $conn->prepare("DELETE FROM public.dbtasks WHERE id = ? AND $scope");
    $stmt->execute([$taskID, $scopeValue]);
    $conn->commit();

    app_json_response(200, 'success', 'Task deleted successfully.', $conn);
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
