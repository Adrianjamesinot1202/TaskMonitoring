<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';

header('Content-Type: application/json; charset=utf-8');
$conn = null;

try {
    $input = sanitize_input($_POST);
    $taskID = filter_var(
        $input['TaskID'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $status = $input['TaskStatus'] ?? '';
    if (!$taskID || !is_string($status) || !in_array($status, ['PENDING', 'ONGOING', 'COMPLETED'], true)) {
        throw new AppValidationException('Choose a valid task and status.');
    }

    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();

    $stmt = $conn->prepare('SELECT id FROM public.dbtasks WHERE id = ? AND user_id = ? FOR UPDATE');
    $stmt->execute([$taskID, $taskMonitoringUserID]);
    if (!$stmt->fetchColumn()) {
        throw new AppValidationException('Task not found. Refresh the list and try again.');
    }

    $stmt = $conn->prepare('UPDATE public.dbtasks SET status = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$status, $taskID, $taskMonitoringUserID]);
    $conn->commit();

    app_json_response(200, 'success', 'Task status updated successfully.', $conn);
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
