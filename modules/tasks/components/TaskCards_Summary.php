<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/tasks-helpers.php';

header('Content-Type: text/html; charset=utf-8');

date_default_timezone_set('Asia/Manila');

$taskMonitoringToday = new DateTimeImmutable('today');
$conn = null;

try {
    $conn = task_monitoring_database_connection();
    $stmt = $conn->prepare("
        SELECT
            id AS \"TaskID\",
            title AS \"TaskTitle\",
            description AS \"TaskDescription\",
            status AS \"TaskStatus\",
            due_date AS \"DueDate\",
            category AS \"Category\",
            priority AS \"Priority\",
            estimate_minutes
        FROM public.dbtasks
        WHERE user_id = ? AND project_id IS NULL
        ORDER BY status, sort_order, id
    ");
    $stmt->execute([$taskMonitoringUserID]);
} catch (Throwable $e) {
    http_response_code(500);
    app_handle_exception($e, $conn);
}

$taskMonitoringColumns = [
    'pending' => [
        'label' => 'Pending',
        'description' => 'Ready to be picked up',
        'empty_message' => 'No pending Task for now',
    ],
    'ongoing' => [
        'label' => 'Ongoing',
        'description' => 'Currently in progress',
        'empty_message' => 'No ongoing Task for now',
    ],
    'complete' => [
        'label' => 'Complete',
        'description' => 'Finished and archived',
        'empty_message' => '',
    ],
    'late' => [
        'label' => 'Late',
        'description' => 'Detected automatically',
        'empty_message' => 'No late tasks',
    ],
];

$taskMonitoringGroupedTasks = [
    'pending' => [],
    'ongoing' => [],
    'complete' => [],
    'late' => [],
];

$taskMonitoringDueTodayCount = 0;

while ($taskMonitoringTask = $stmt->fetch()) {
    $taskMonitoringDescription = tasks_description_content($taskMonitoringTask['TaskDescription'] ?? '');
    $taskMonitoringTask['TaskDescription'] = $taskMonitoringDescription['value'];
    $taskMonitoringTask['DescriptionText'] = $taskMonitoringDescription['text'];
    $taskMonitoringTask['Estimate'] = (int)$taskMonitoringTask['estimate_minutes'] > 0
        ? $taskMonitoringTask['estimate_minutes'] . 'm'
        : 'Not set';
    $taskMonitoringDueDate = new DateTimeImmutable($taskMonitoringTask['DueDate']);

    if ($taskMonitoringTask['TaskStatus'] === 'COMPLETED') {
        $taskMonitoringDisplayStatus = 'complete';
    } elseif ($taskMonitoringDueDate < $taskMonitoringToday) {
        $taskMonitoringDisplayStatus = 'late';
    } elseif ($taskMonitoringTask['TaskStatus'] === 'ONGOING') {
        $taskMonitoringDisplayStatus = 'ongoing';
    } else {
        $taskMonitoringDisplayStatus = 'pending';
    }

    $taskMonitoringTask['DisplayStatus'] = $taskMonitoringDisplayStatus;
    $taskMonitoringGroupedTasks[$taskMonitoringDisplayStatus][] = $taskMonitoringTask;

    if (
        $taskMonitoringTask['TaskStatus'] !== 'COMPLETED'
        && $taskMonitoringDueDate == $taskMonitoringToday
    ) {
        $taskMonitoringDueTodayCount++;
    }
}

$taskMonitoringActiveCount = count($taskMonitoringGroupedTasks['pending'])
    + count($taskMonitoringGroupedTasks['ongoing'])
    + count($taskMonitoringGroupedTasks['late']);
$taskMonitoringCompletedCount = count($taskMonitoringGroupedTasks['complete']);
$taskMonitoringInitialCardLimit = 3;
?>
<div
    data-task-summary
    data-active-count="<?php echo $taskMonitoringActiveCount; ?>"
    data-due-today-count="<?php echo $taskMonitoringDueTodayCount; ?>"
    data-completed-count="<?php echo $taskMonitoringCompletedCount; ?>"
>
    <div
        class="task-monitoring-list-only task-monitoring-list-tabs"
        role="group"
        aria-label="Filter tasks by status"
    >
        <span
            class="task-monitoring-tab-indicator"
            data-list-tab-indicator
            aria-hidden="true"
        ></span>
        <button
            class="task-monitoring-tab is-active"
            type="button"
            data-list-status="all"
            aria-pressed="true"
        >
            All tasks
        </button>
        <?php foreach ($taskMonitoringColumns as $taskMonitoringStatusKey => $taskMonitoringColumn) { ?>
            <button
                class="task-monitoring-tab"
                type="button"
                data-list-status="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                aria-pressed="false"
            >
                <?php echo normalize_html_entities($taskMonitoringColumn['label']); ?>
            </button>
        <?php } ?>
    </div>
    <div
        class="task-monitoring-list-only task-monitoring-list-heading"
        aria-hidden="true"
    >
        <span class="task-monitoring-task-heading">Task</span>
        <span>Due date</span>
        <span>Priority</span>
        <span data-list-status-heading>Status</span>
        <span>Actions</span>
    </div>
    <div
        class="task-monitoring-mobile-tabs"
        aria-label="Task statuses"
    >
        <?php foreach ($taskMonitoringColumns as $taskMonitoringStatusKey => $taskMonitoringColumn) { ?>
            <button
                class="task-monitoring-tab<?php echo $taskMonitoringStatusKey === 'pending' ? ' is-active' : ''; ?>"
                type="button"
                data-mobile-status="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
            >
                <span><?php echo normalize_html_entities($taskMonitoringColumn['label']); ?></span>
                (<span
                    data-mobile-count="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                ><?php echo count($taskMonitoringGroupedTasks[$taskMonitoringStatusKey]); ?></span>)
            </button>
        <?php } ?>
    </div>

    <div class="task-monitoring-board">
        <?php foreach ($taskMonitoringColumns as $taskMonitoringStatusKey => $taskMonitoringColumn) { ?>
            <section
                class="task-monitoring-column is-<?php
                    echo normalize_html_entities($taskMonitoringStatusKey);
                    echo $taskMonitoringStatusKey === 'pending'
                        ? ' is-mobile-active'
                        : '';
                ?>"
                data-task-column="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                data-empty-message="<?php echo normalize_html_entities($taskMonitoringColumn['empty_message']); ?>"
                aria-labelledby="taskMonitoringColumn<?php echo ucfirst($taskMonitoringStatusKey); ?>"
            >
                <header class="task-monitoring-column-header">
                    <div class="task-monitoring-column-identity">
                        <span
                            class="task-monitoring-status-dot"
                            aria-hidden="true"
                        ></span>
                        <div>
                            <h3
                                class="task-monitoring-column-title"
                                id="taskMonitoringColumn<?php echo ucfirst($taskMonitoringStatusKey); ?>"
                            >
                                <?php echo normalize_html_entities($taskMonitoringColumn['label']); ?>
                            </h3>
                            <p class="task-monitoring-column-description">
                                <?php echo normalize_html_entities($taskMonitoringColumn['description']); ?>
                            </p>
                        </div>
                    </div>
                    <span
                        class="task-monitoring-column-count"
                        data-column-count="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                    >
                        <?php echo count($taskMonitoringGroupedTasks[$taskMonitoringStatusKey]); ?>
                    </span>
                </header>

                <div
                    class="task-monitoring-card-list"
                    data-task-drop-zone="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                    data-drop-enabled="<?php echo $taskMonitoringStatusKey === 'late' ? 'false' : 'true'; ?>"
                >
                    <?php foreach (
                        $taskMonitoringGroupedTasks[$taskMonitoringStatusKey]
                        as $taskMonitoringTaskIndex => $taskMonitoringTask
                    ) { ?>
                        <?php
                        $taskMonitoringCardDueDate = new DateTimeImmutable($taskMonitoringTask['DueDate']);

                        if ($taskMonitoringTask['DisplayStatus'] === 'complete') {
                            $taskMonitoringDueLabel = 'Completed';
                        } elseif ($taskMonitoringCardDueDate == $taskMonitoringToday) {
                            $taskMonitoringDueLabel = 'Due today';
                        } elseif ($taskMonitoringCardDueDate == $taskMonitoringToday->modify('+1 day')) {
                            $taskMonitoringDueLabel = 'Due tomorrow';
                        } elseif ($taskMonitoringCardDueDate < $taskMonitoringToday) {
                            $taskMonitoringLateDays = (int)$taskMonitoringCardDueDate
                                ->diff($taskMonitoringToday)
                                ->format('%a');
                            $taskMonitoringDueLabel = $taskMonitoringLateDays
                                . ($taskMonitoringLateDays === 1 ? ' day late' : ' days late');
                        } else {
                            $taskMonitoringDueLabel = 'Due ' . $taskMonitoringCardDueDate->format('M j');
                        }
                        ?>
                        <article
                            class="task-monitoring-card<?php
                                echo $taskMonitoringTaskIndex >= $taskMonitoringInitialCardLimit
                                    ? ' task-monitoring-page-hidden'
                                    : '';
                            ?>"
                            draggable="true"
                            data-task-card
                            data-task-id="<?php echo (int)$taskMonitoringTask['TaskID']; ?>"
                            data-status="<?php echo normalize_html_entities($taskMonitoringTask['DisplayStatus']); ?>"
                            data-stored-status="<?php
                                echo normalize_html_entities($taskMonitoringTask['TaskStatus']);
                            ?>"
                            data-title="<?php echo normalize_html_entities($taskMonitoringTask['TaskTitle']); ?>"
                            data-description="<?php
                                echo htmlspecialchars($taskMonitoringTask['TaskDescription'], ENT_QUOTES, 'UTF-8');
                            ?>"
                            data-description-text="<?php
                                echo htmlspecialchars($taskMonitoringTask['DescriptionText'], ENT_QUOTES, 'UTF-8');
                            ?>"
                            data-due-date="<?php echo normalize_html_entities($taskMonitoringTask['DueDate']); ?>"
                            data-category="<?php echo normalize_html_entities($taskMonitoringTask['Category']); ?>"
                            data-priority="<?php echo normalize_html_entities($taskMonitoringTask['Priority']); ?>"
                            data-estimate="<?php echo normalize_html_entities($taskMonitoringTask['Estimate']); ?>"
                        >
                            <label class="task-monitoring-list-only task-monitoring-complete-control">
                                <input
                                    type="checkbox"
                                    data-task-complete
                                    aria-label="<?php
                                        echo $taskMonitoringTask['DisplayStatus'] === 'complete'
                                            ? 'Completed: '
                                            : 'Mark complete: ';
                                        echo normalize_html_entities($taskMonitoringTask['TaskTitle']);
                                    ?>"
                                    <?php
                                        echo $taskMonitoringTask['DisplayStatus'] === 'complete'
                                            ? 'checked disabled'
                                            : '';
                                    ?>
                                >
                            </label>
                            <div class="task-monitoring-card-top">
                                <span class="task-monitoring-category">
                                    <?php echo normalize_html_entities($taskMonitoringTask['Category']); ?>
                                </span>
                                <span class="task-monitoring-card-top-actions">
                                    <button
                                        class="task-monitoring-card-icon-button"
                                        type="button"
                                        aria-label="View <?php
                                            echo normalize_html_entities($taskMonitoringTask['TaskTitle']);
                                        ?>"
                                        title="View task"
                                        data-task-view
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6S2.5 12 2.5 12Z"
                                            ></path>
                                            <circle
                                                cx="12"
                                                cy="12"
                                                r="2.5"
                                            ></circle>
                                        </svg>
                                    </button>
                                    <button
                                        class="task-monitoring-card-menu"
                                        type="button"
                                        aria-label="Edit <?php
                                            echo normalize_html_entities($taskMonitoringTask['TaskTitle']);
                                        ?>"
                                        title="Edit task"
                                        data-task-edit
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="currentColor"
                                            aria-hidden="true"
                                        >
                                            <circle cx="5" cy="12" r="1.5"></circle>
                                            <circle cx="12" cy="12" r="1.5"></circle>
                                            <circle cx="19" cy="12" r="1.5"></circle>
                                        </svg>
                                    </button>
                                </span>
                            </div>
                            <h3><?php echo normalize_html_entities($taskMonitoringTask['TaskTitle']); ?></h3>
                            <span
                                class="task-monitoring-list-only task-monitoring-list-status"
                                data-list-card-status
                            >
                                <?php echo normalize_html_entities($taskMonitoringColumn['label']); ?>
                            </span>
                            <p class="task-monitoring-card-description">
                                <?php echo htmlspecialchars($taskMonitoringTask['DescriptionText'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <div class="task-monitoring-card-meta">
                                <span class="task-monitoring-meta-item is-due">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.9"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <rect
                                            x="3"
                                            y="5"
                                            width="18"
                                            height="16"
                                            rx="2"
                                        ></rect>
                                        <path d="M16 3v4M8 3v4M3 10h18"></path>
                                    </svg>
                                    <?php echo normalize_html_entities($taskMonitoringDueLabel); ?>
                                </span>
                                <span class="task-monitoring-meta-item">
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.9"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="9"
                                        ></circle>
                                        <path d="M12 7v5l3 2"></path>
                                    </svg>
                                    <?php echo normalize_html_entities($taskMonitoringTask['Estimate']); ?>
                                </span>
                                <span
                                    class="task-monitoring-priority is-<?php
                                        echo strtolower(normalize_html_entities($taskMonitoringTask['Priority']));
                                    ?>"
                                >
                                    <?php echo normalize_html_entities($taskMonitoringTask['Priority']); ?>
                                </span>
                            </div>
                            <footer class="task-monitoring-card-footer">
                                <span class="task-monitoring-assignee">
                                    <span class="task-monitoring-assignee-avatar"><?php require dirname(__DIR__, 2) . '/auth/profile-avatar.php'; ?></span>
                                    You
                                </span>
                                <span
                                    class="task-monitoring-card-actions"
                                    data-task-card-actions
                                >
                                    <?php if ($taskMonitoringTask['DisplayStatus'] === 'complete') { ?>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-status="pending"
                                        >
                                            Reopen
                                        </button>
                                    <?php } elseif ($taskMonitoringTask['DisplayStatus'] === 'late') { ?>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-edit
                                        >
                                            Edit due
                                        </button>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-status="complete"
                                        >
                                            Complete
                                        </button>
                                    <?php } elseif ($taskMonitoringTask['TaskStatus'] === 'PENDING') { ?>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-status="ongoing"
                                        >
                                            Start
                                        </button>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-status="complete"
                                        >
                                            Complete
                                        </button>
                                    <?php } else { ?>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-status="pending"
                                        >
                                            Pause
                                        </button>
                                        <button
                                            class="task-monitoring-card-action"
                                            type="button"
                                            data-task-status="complete"
                                        >
                                            Complete
                                        </button>
                                    <?php } ?>
                                </span>
                            </footer>
                        </article>
                    <?php } ?>

                    <div
                        class="task-monitoring-empty-state<?php
                            echo count($taskMonitoringGroupedTasks[$taskMonitoringStatusKey]) === 0
                                && $taskMonitoringColumn['empty_message'] !== ''
                                ? ' is-visible'
                                : '';
                        ?>"
                        data-empty-state
                    >
                        <?php if ($taskMonitoringColumn['empty_message'] !== '') { ?>
                            <p><?php echo normalize_html_entities($taskMonitoringColumn['empty_message']); ?></p>
                        <?php } ?>
                    </div>
                </div>

                <footer class="task-monitoring-column-footer">
                    <span class="task-monitoring-result-count">
                        Showing
                        <strong
                            data-visible-card-count="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                        >
                            <?php
                                echo min(
                                    $taskMonitoringInitialCardLimit,
                                    count($taskMonitoringGroupedTasks[$taskMonitoringStatusKey])
                                );
                            ?>
                        </strong>
                        of
                        <strong
                            data-total-card-count="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                        >
                            <?php echo count($taskMonitoringGroupedTasks[$taskMonitoringStatusKey]); ?>
                        </strong>
                    </span>
                    <?php if ($taskMonitoringStatusKey === 'complete') { ?>
                        <button
                            class="task-monitoring-load-button"
                            type="button"
                            data-task-load-more="complete"
                        >
                            View history
                        </button>
                    <?php } else { ?>
                        <button
                            class="task-monitoring-load-button"
                            type="button"
                            data-task-load-more="<?php echo normalize_html_entities($taskMonitoringStatusKey); ?>"
                            <?php
                                echo count(
                                    $taskMonitoringGroupedTasks[$taskMonitoringStatusKey]
                                ) <= $taskMonitoringInitialCardLimit
                                    ? 'hidden'
                                    : '';
                            ?>
                        >
                            Load more
                        </button>
                    <?php } ?>
                </footer>
            </section>
        <?php } ?>
    </div>
    <div
        class="task-monitoring-list-only task-monitoring-list-empty"
        data-list-empty
        data-empty-message="No tasks for now"
        hidden
    >
        <p data-list-empty-message>No tasks for now</p>
    </div>
    <footer class="task-monitoring-list-only task-monitoring-list-pagination">
        <span data-list-results></span>
        <div>
            <button
                class="task-monitoring-load-button"
                type="button"
                data-list-page="-1"
                aria-label="Previous task page"
            >
                Previous
            </button>
            <span data-list-page-label></span>
            <button
                class="task-monitoring-load-button"
                type="button"
                data-list-page="1"
                aria-label="Next task page"
            >
                Next
            </button>
        </div>
    </footer>
</div>
