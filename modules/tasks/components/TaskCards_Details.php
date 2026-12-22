<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/tasks-helpers.php';

header('Content-Type: text/html; charset=utf-8');

date_default_timezone_set('Asia/Manila');

$conn = null;

try {
    $taskMonitoringTaskID = filter_var(
        sanitize_input($_POST['TaskID'] ?? ''),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if (!$taskMonitoringTaskID) {
        throw new AppValidationException('Invalid task ID.');
    }

    $conn = task_monitoring_database_connection();
    $projectID = projects_id($_POST['ProjectID'] ?? '0', true);
    [$scope, $scopeValue, $memberRole] = tasks_record_scope($conn, $projectID, $taskMonitoringUserID);
    $taskCanEdit = $memberRole !== 'VIEWER';
    $stmt = $conn->prepare("
        SELECT
            title,
            description,
            status,
            due_date,
            category,
            priority,
            estimate_minutes,
            user_id
        FROM public.dbtasks
        WHERE id = ?
          AND $scope
    ");
    $stmt->execute([$taskMonitoringTaskID, $scopeValue]);
    $task = $stmt->fetch();
    if (!$task) {
        throw new AppValidationException('Task not found. Refresh the list and try again.');
    }
    $taskCreator = $task['user_id'] === $taskMonitoringUserID ? 'You' : 'Project member';
    if ($projectID > 0 && $task['user_id'] !== $taskMonitoringUserID) {
        $stmt = $conn->prepare("SELECT COALESCE(NULLIF(full_name, ''), NULLIF(username, ''), 'Project member') FROM public.dbprofile WHERE user_id = ?");
        $stmt->execute([$task['user_id']]);
        $taskCreator = $stmt->fetchColumn() ?: 'Project member';
    }
} catch (Throwable $e) {
    http_response_code(404);
    app_handle_exception($e, $conn);
}

$taskMonitoringTitle = $task['title'];
$taskMonitoringDescription = tasks_description_content(
    $task['description'] === null || $task['description'] === ''
        ? 'No description was provided.'
        : $task['description']
);
$taskMonitoringDueDateValue = $task['due_date'];
$taskMonitoringStatus = $task['status'] === 'COMPLETED'
    ? 'complete'
    : ($task['due_date'] < date('Y-m-d')
        ? 'late'
        : strtolower($task['status']));
$taskMonitoringCategory = $task['category'];
$taskMonitoringPriority = ucfirst(strtolower($task['priority']));
$taskMonitoringEstimate = (int)$task['estimate_minutes'] > 0
    ? $task['estimate_minutes'] . 'm'
    : 'Not set';

$taskMonitoringAllowedStatuses = ['pending', 'ongoing', 'complete', 'late'];

if (!in_array($taskMonitoringStatus, $taskMonitoringAllowedStatuses, true)) {
    $taskMonitoringStatus = 'pending';
}

$taskMonitoringStatusLabels = [
    'pending' => 'Pending',
    'ongoing' => 'Ongoing',
    'complete' => 'Complete',
    'late' => 'Late',
];

$taskMonitoringDueDateLabel = 'No due date';

if ($taskMonitoringDueDateValue !== '') {
    $taskMonitoringDueDate = DateTimeImmutable::createFromFormat('!Y-m-d', $taskMonitoringDueDateValue);

    if ($taskMonitoringDueDate instanceof DateTimeImmutable) {
        $taskMonitoringDueDateLabel = $taskMonitoringDueDate->format('F j, Y');
    }
}
?>
<section
    class="modal-content task-monitoring-modal task-monitoring-details-modal"
    data-task-details-dialog
>
    <header class="task-monitoring-modal-header task-monitoring-details-header">
        <div>
            <span
                class="task-monitoring-details-status is-<?php echo normalize_html_entities($taskMonitoringStatus); ?>"
            >
                <?php echo normalize_html_entities($taskMonitoringStatusLabels[$taskMonitoringStatus]); ?>
            </span>
            <h2 id="taskMonitoringDetailsTitle">
                <?php echo normalize_html_entities($taskMonitoringTitle); ?>
            </h2>
            <p>Task #<?php echo $taskMonitoringTaskID; ?></p>
        </div>
        <button
            class="task-monitoring-modal-close"
            type="button"
            aria-label="Close task details"
            data-task-details-close
        >
            ×
        </button>
    </header>

    <div class="task-monitoring-details-body">
        <section
            class="task-monitoring-details-description"
            aria-labelledby="taskMonitoringDetailsDescriptionTitle"
        >
            <h3 id="taskMonitoringDetailsDescriptionTitle">Description</h3>
            <div class="task-monitoring-description-content">
                <?php echo $taskMonitoringDescription['html']; ?>
            </div>
        </section>

        <div class="task-monitoring-details-grid">
            <article class="task-monitoring-details-item">
                <span>Due date</span>
                <strong><?php echo normalize_html_entities($taskMonitoringDueDateLabel); ?></strong>
            </article>
            <article class="task-monitoring-details-item">
                <span>Priority</span>
                <strong
                    class="task-monitoring-details-priority is-<?php
                        echo strtolower(normalize_html_entities($taskMonitoringPriority));
                    ?>"
                >
                    <?php echo normalize_html_entities($taskMonitoringPriority); ?>
                </strong>
            </article>
            <article class="task-monitoring-details-item">
                <span>Category</span>
                <strong><?php echo normalize_html_entities($taskMonitoringCategory); ?></strong>
            </article>
            <article class="task-monitoring-details-item">
                <span>Time estimate</span>
                <strong><?php echo normalize_html_entities($taskMonitoringEstimate); ?></strong>
            </article>
            <article class="task-monitoring-details-item">
                <span><?php echo $projectID > 0 ? 'Created by' : 'Assigned to'; ?></span>
                <strong class="task-monitoring-details-assignee">
                    <?php if ($taskCreator === 'You') { ?>
                        <span class="task-monitoring-assignee-avatar"><?php require dirname(__DIR__, 2) . '/auth/profile-avatar.php'; ?></span>
                    <?php } ?>
                    <?php echo normalize_html_entities($taskCreator); ?>
                </strong>
            </article>
            <article class="task-monitoring-details-item">
                <span>Current status</span>
                <strong><?php
                    echo normalize_html_entities($taskMonitoringStatusLabels[$taskMonitoringStatus]);
                ?></strong>
            </article>
        </div>
    </div>

    <footer class="task-monitoring-modal-footer">
        <button
            class="task-monitoring-secondary-button"
            type="button"
            data-task-details-close
        >
            Close
        </button>
        <?php if ($taskCanEdit) { ?>
        <button
            class="task-monitoring-primary-button"
            type="button"
            data-task-details-edit="<?php echo $taskMonitoringTaskID; ?>"
        >
            Edit task
        </button>
        <?php } ?>
    </footer>
</section>
