<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/projects-helpers.php';

$conn = null;
try {
    $projectID = projects_id($_POST['ProjectID'] ?? '0', true);
    $fields = ['ProjectTitle', 'ProjectDescription', 'ProjectCategory', 'ProjectStatus', 'ProjectDueDate'];
    foreach ($fields as $field) {
        if (isset($_POST[$field]) && (!is_string($_POST[$field]) || !mb_check_encoding($_POST[$field], 'UTF-8'))) {
            throw new AppValidationException('Invalid project input.');
        }
    }
    $title = trim($_POST['ProjectTitle'] ?? '');
    $description = trim($_POST['ProjectDescription'] ?? '');
    $category = trim($_POST['ProjectCategory'] ?? '') ?: 'General';
    $status = $_POST['ProjectStatus'] ?? 'PLANNING';
    $dueDate = $_POST['ProjectDueDate'] ?? '';

    if ($title === '' || mb_strlen($title) > 150) {
        throw new AppValidationException('Enter a project title of up to 150 characters.');
    }
    if (mb_strlen($description) > 2000 || mb_strlen($category) > 80) {
        throw new AppValidationException('Project description must be up to 2000 characters and category up to 80.');
    }
    if (!in_array($status, ['PLANNING', 'ONGOING', 'COMPLETED'], true)) {
        throw new AppValidationException('Choose a valid project status.');
    }
    if ($dueDate !== '') {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $dueDate) ? DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate) : false;
        if (!$date || $date->format('Y-m-d') !== $dueDate || $date->format('Y') === '0000') {
            throw new AppValidationException('Enter a valid project due date.');
        }
    }

    $conn = task_monitoring_database_connection();
    $conn->beginTransaction();
    $values = [$title, $description === '' ? null : $description, $category, $status, $dueDate === '' ? null : $dueDate];

    if ($projectID > 0) {
        projects_require_access($conn, $projectID, $taskMonitoringUserID, 'owner');
        $stmt = $conn->prepare("
            UPDATE public.dbprojects
            SET title = ?, description = ?, category = ?, status = ?, due_date = ?
            WHERE id = ?
            RETURNING id
        ");
        $stmt->execute([...$values, $projectID]);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO public.dbprojects (title, description, category, status, due_date, owner_id)
            VALUES (?, ?, ?, ?, ?, ?)
            RETURNING id
        ");
        $stmt->execute([...$values, $taskMonitoringUserID]);
    }
    $savedID = $stmt->fetchColumn();
    $stmt->closeCursor();
    $conn->commit();
    app_json_response(200, 'success', $projectID > 0 ? 'Project updated successfully.' : 'Project created successfully.', $conn, ['ProjectID' => (string)$savedID]);
} catch (Throwable $e) {
    app_handle_exception($e, $conn);
}
