<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ../../index.php#tasks');
    exit;
}

require_once dirname(__DIR__, 2) . '/check_session.php';

header('Content-Type: text/html; charset=utf-8');

date_default_timezone_set('Asia/Manila');

$tasksToday = new DateTimeImmutable('today');
?>
<header class="task-monitoring-topbar">
    <div class="task-monitoring-heading">
        <h1>Tasks</h1>
        <p><?php echo $tasksToday->format('l, F j, Y'); ?></p>
    </div>
    <div class="task-monitoring-topbar-actions">
        <button
            class="task-monitoring-icon-button"
            type="button"
            aria-label="Notifications"
            data-prototype-action="Notifications"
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
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path>
                <path d="M10 21h4"></path>
            </svg>
            <span
                class="task-monitoring-notification-dot"
                aria-hidden="true"
            ></span>
        </button>
        <span
            class="task-monitoring-user-avatar"
            role="img"
            aria-label="User profile: <?php echo $appDisplayName; ?>"
            title="<?php echo $appDisplayName; ?>"
        >
            <?php echo $appInitials; ?>
        </span>
    </div>
</header>

<section
    id="taskMonitoringBoard"
    aria-labelledby="taskMonitoringBoardTitle"
>
    <div class="task-monitoring-toolbar task-monitoring-task-controls">
        <div class="task-monitoring-toolbar-actions">
            <button
                class="task-monitoring-primary-button"
                id="btnTaskMonitoringAdd"
                type="button"
                aria-label="Add task"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    aria-hidden="true"
                >
                    <path d="M12 5v14M5 12h14"></path>
                </svg>
                <span>Add Task</span>
            </button>
        </div>
        <div class="task-monitoring-toolbar-tools">
            <div class="task-monitoring-view-control" id="taskMonitoringViewControl">
                <button
                    class="task-monitoring-control-button"
                    id="btnTaskMonitoringViewMode"
                    type="button"
                    title="Choose task view"
                    aria-label="Choose task view. Current view: Cards"
                    aria-expanded="false"
                    aria-controls="taskMonitoringViewMenu"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                        data-task-view-icon="board"
                    >
                        <rect x="4" y="4" width="6" height="16" rx="1.5"></rect>
                        <rect x="14" y="4" width="6" height="16" rx="1.5"></rect>
                    </svg>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        aria-hidden="true"
                        data-task-view-icon="list"
                        hidden
                    >
                        <path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"></path>
                    </svg>
                    <svg
                        class="task-monitoring-control-chevron"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <path d="m7 10 5 5 5-5"></path>
                    </svg>
                </button>
                <div
                    class="task-monitoring-view-menu"
                    id="taskMonitoringViewMenu"
                    role="group"
                    aria-label="Task view"
                    hidden
                >
                    <button
                        class="task-monitoring-view-button is-active"
                        type="button"
                        data-task-layout="board"
                        aria-pressed="true"
                        aria-controls="taskMonitoringSummaryContainer"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <rect x="4" y="4" width="6" height="16" rx="1.5"></rect>
                            <rect x="14" y="4" width="6" height="16" rx="1.5"></rect>
                        </svg>
                        <span>Cards</span>
                    </button>
                    <button
                        class="task-monitoring-view-button"
                        type="button"
                        data-task-layout="list"
                        aria-pressed="false"
                        aria-controls="taskMonitoringSummaryContainer"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"></path>
                        </svg>
                        <span>List</span>
                    </button>
                </div>
            </div>
            <div class="task-monitoring-search-control" id="taskMonitoringSearchControl">
                <div
                    class="task-monitoring-search-field"
                    id="taskMonitoringSearchField"
                    aria-hidden="true"
                    inert
                >
                    <input
                        id="taskMonitoringSearch"
                        type="search"
                        placeholder="Search tasks"
                        aria-label="Search tasks"
                        autocomplete="off"
                        tabindex="-1"
                    >
                </div>
                <button
                    class="task-monitoring-control-button"
                    id="btnTaskMonitoringSearchToggle"
                    type="button"
                    title="Search tasks"
                    aria-label="Search tasks"
                    aria-expanded="false"
                    aria-controls="taskMonitoringSearchField"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.9"
                        stroke-linecap="round"
                        aria-hidden="true"
                        data-task-search-icon="search"
                    >
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m16 16 4 4"></path>
                    </svg>
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.9"
                        stroke-linecap="round"
                        aria-hidden="true"
                        data-task-search-icon="close"
                        hidden
                    >
                        <path d="m6 6 12 12M18 6 6 18"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div class="task-monitoring-section-title task-monitoring-board-heading">
        <h2 id="taskMonitoringBoardTitle">My tasks</h2>
    </div>

    <div
        id="taskMonitoringSummaryContainer"
        data-module-component
        aria-live="polite"
    >
        <div class="task-monitoring-empty-state is-visible">
            <p>Loading tasks...</p>
        </div>
    </div>
</section>
