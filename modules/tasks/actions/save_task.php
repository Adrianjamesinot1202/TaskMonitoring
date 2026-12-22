<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/tasks-helpers.php';

header('Content-Type: application/json; charset=utf-8');
$conn = null;

try {
    $input = sanitize_input($_POST);
    $formFields = [
        'TaskID',
        'TaskTitle',
        'TaskDescription',
        'TaskStatus',
        'DueDate',
        'Category',
        'Priority',
    ];

    foreach ($formFields as $field) {
        if (isset($input[$field]) && !is_string($input[$field])) {
            throw new AppValidationException('Invalid form input.');
        }
    }

    $taskID = filter_var(
        $input['TaskID'] ?? '0',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0]]
    );
    $projectID = projects_id($input['ProjectID'] ?? '0', true);
    $title = normalize_html_entities($input['TaskTitle'] ?? '', true);
    $descriptionContent = tasks_description_content(trim($_POST['TaskDescription'] ?? ''));
    $description = $descriptionContent['value'];
    $status = $input['TaskStatus'] ?? 'PENDING';
    $dueDate = $input['DueDate'] ?? '';

    $category = normalize_html_entities($input['Category'] ?? '', true);
    if ($category === '') {
        $category = 'General';
    }

    $priority = $input['Priority'] ?? 'MEDIUM';
    $errors = [];

    if ($title === '' || mb_strlen($title) > 150) {
        $errors['TaskTitle'] = 'Enter a title of 1–150 characters.';
    }

    if (mb_strlen($descriptionContent['text']) > 1000) {
        $errors['TaskDescription'] = 'Description must be 1000 characters or fewer.';
    }

    if (mb_strlen($category) > 80) {
        $errors['Category'] = 'Category must be 80 characters or fewer.';
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    if (!$date || $date->format('Y-m-d') !== $dueDate) {
        $errors['DueDate'] = 'Enter a valid due date.';
    }

    if (!in_array($status, ['PENDING', 'ONGOING', 'COMPLETED'], true)) {
        $errors['TaskStatus'] = 'Choose a valid status.';
    }

    if (!in_array($priority, ['LOW', 'MEDIUM', 'HIGH'], true)) {
        $errors['Priority'] = 'Choose a valid priority.';
    }

    if ($taskID === false) {
        throw new AppValidationException('Invalid task ID.');
    }

    if ($errors) {
        throw new AppValidationException((string)reset($errors), $errors);
    }

    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();
    [$scope, $scopeValue] = tasks_record_scope($conn, $projectID, $taskMonitoringUserID, 'write');

    $stmt = $conn->prepare('SELECT 1 FROM auth.users WHERE id = ?');
    $stmt->execute([$taskMonitoringUserID]);
    if (!$stmt->fetchColumn()) {
        throw new AppValidationException('The configured task owner does not exist in Supabase Auth.');
    }

    if ($taskID > 0) {
        $stmt = $conn->prepare("SELECT id FROM public.dbtasks WHERE id = ? AND $scope FOR UPDATE");
        $stmt->execute([$taskID, $scopeValue]);
        if (!$stmt->fetchColumn()) {
            throw new AppValidationException('Task not found. Refresh the list and try again.');
        }

        $stmt = $conn->prepare("
            UPDATE public.dbtasks
            SET title = ?,
                description = ?,
                status = ?,
                due_date = ?,
                category = ?,
                priority = ?
            WHERE id = ?
              AND $scope
            RETURNING id
        ");
        $stmt->execute([
            $title,
            $description === '' ? null : $description,
            $status,
            $dueDate,
            $category,
            $priority,
            $taskID,
            $scopeValue
        ]);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO public.dbtasks (
                user_id,
                title,
                description,
                status,
                due_date,
                category,
                priority,
                project_id
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            RETURNING id
        ");
        $stmt->execute([
            $taskMonitoringUserID,
            $title,
            $description === '' ? null : $description,
            $status,
            $dueDate,
            $category,
            $priority,
            $projectID > 0 ? $projectID : null
        ]);
    }
    $savedTaskID = $stmt->fetchColumn();
    $stmt->closeCursor();
    $conn->commit();

    app_json_response(
        200,
        'success',
        $taskID > 0 ? 'Task updated successfully.' : 'Task created successfully.',
        $conn,
        ['TaskID' => $savedTaskID]
    );
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
