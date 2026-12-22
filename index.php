<?php
declare(strict_types=1);

if (isset($_GET['code']) && is_string($_GET['code']) && strlen($_GET['code']) <= 1024) {
    header('Location: modules/auth/login-main.php?code=' . rawurlencode($_GET['code']), true, 303);
    exit;
}

define('APP_WORKSPACE_PAGE', true);
require_once __DIR__ . '/check_session.php';
$appVersion = require __DIR__ . '/config/app-version.php';

// Only the former local test account keeps the original browser note keys.
$appLocalConfig = is_file(__DIR__ . '/config/connection.local.php')
    ? require __DIR__ . '/config/connection.local.php' : [];
$appLegacyOwner = getenv('SUPABASE_TASK_USER_ID') ?: ($appLocalConfig['task_user_id'] ?? '');
$appNoteScope = $appLegacyOwner === $taskMonitoringUserID ? '' : ':' . $taskMonitoringUserID;

date_default_timezone_set('Asia/Manila');

$appToday = new DateTimeImmutable('today');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($appCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Task Monitoring</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400..800&amp;display=swap">
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap-modal.min.css">
    <link rel="stylesheet" href="assets/vendor/quill/quill.snow.css">
    <link rel="stylesheet" href="assets/style/app-style.css?v=<?php echo filemtime(__DIR__ . '/assets/style/app-style.css'); ?>">
    <link rel="stylesheet" href="modules/tasks/style/tasks-style.css?v=<?php echo filemtime(__DIR__ . '/modules/tasks/style/tasks-style.css'); ?>">
    <link rel="stylesheet" href="modules/dashboard/style/dashboard-style.css?v=<?php echo filemtime(__DIR__ . '/modules/dashboard/style/dashboard-style.css'); ?>">
    <link rel="stylesheet" href="modules/projects/style/projects-style.css?v=<?php echo filemtime(__DIR__ . '/modules/projects/style/projects-style.css'); ?>">
    <link rel="stylesheet" href="modules/calendar/style/calendar-style.css?v=<?php echo filemtime(__DIR__ . '/modules/calendar/style/calendar-style.css'); ?>">
</head>
<body data-task-page="dashboard" data-note-scope="<?php echo $appNoteScope; ?>">
    <div class="task-monitoring-app">
        <aside class="task-monitoring-sidebar" aria-label="Primary navigation">
            <div>
                <div class="task-monitoring-brand">
                    <div class="task-monitoring-brand-text">
                        <p class="task-monitoring-brand-name">Task Monitor</p>
                        <p class="task-monitoring-brand-copy">A Personal Project by Aj</p>
                    </div>
                </div>

                <p class="task-monitoring-nav-label">Workspace</p>
                <nav class="task-monitoring-nav">
                    <a class="task-monitoring-nav-item is-active" href="#dashboard" data-module-link data-module="dashboard" aria-current="page" aria-label="Dashboard" title="Dashboard">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z"></path>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <a class="task-monitoring-nav-item" href="#projects" data-module-link data-module="projects" aria-label="Projects" title="Projects">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 7V5a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"></path>
                        </svg>
                        <span>Projects</span>
                    </a>
                    <a class="task-monitoring-nav-item" href="#tasks" data-module-link data-module="tasks" aria-label="Tasks" title="Tasks">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="4" width="7" height="16" rx="2"></rect>
                            <rect x="14" y="4" width="7" height="16" rx="2"></rect>
                        </svg>
                        <span>Tasks</span>
                    </a>
                    <a class="task-monitoring-nav-item" href="#calendar" data-module-link data-module="calendar" aria-label="Calendar" title="Calendar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="2"></rect>
                            <path d="M16 3v4M8 3v4M3 10h18"></path>
                        </svg>
                        <span>Calendar</span>
                    </a>
                    <button class="task-monitoring-nav-item is-disabled" type="button" tabindex="-1">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 19V9M10 19V5M16 19v-7M22 19V2"></path>
                        </svg>
                        <span>Reports</span>
                    </button>
                </nav>
            </div>

            <div class="task-monitoring-sidebar-footer">
                <span class="app-version-label" title="Task Monitor version <?php echo $appVersion; ?>">v<?php echo $appVersion; ?></span>
            </div>
        </aside>

        <main class="task-monitoring-main" id="appModuleStage">
            <div class="app-module-loader" id="appModuleLoader" role="status" aria-live="polite" aria-atomic="true" hidden>
                <div class="app-module-loader-content">
                    <span class="app-module-loader-spinner" aria-hidden="true"></span>
                    <p id="appModuleLoaderText">Loading workspace...</p>
                </div>
            </div>
            <section class="app-module-error" id="appModuleError" role="alert" hidden>
                <p id="appModuleErrorText">Unable to open this module. Please try again.</p>
                <button class="task-monitoring-secondary-button" type="button" data-module-retry>Try again</button>
            </section>
            <div id="appModuleContent">
                <noscript>Please enable JavaScript to load your workspace.</noscript>
            </div>
        </main>
    </div>

    <div
        class="modal fade task-monitoring-task-modal"
        id="taskMonitoringModal"
        tabindex="-1"
        aria-hidden="true"
        aria-labelledby="taskMonitoringModalTitle"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered">
            <section class="modal-content task-monitoring-modal">
                <header class="task-monitoring-modal-header">
                    <div>
                        <h2 id="taskMonitoringModalTitle">Add a new task</h2>
                        <p>Keep it clear and give it a realistic due date.</p>
                    </div>
                    <button class="task-monitoring-modal-close" type="button" aria-label="Close modal" data-task-modal-close>×</button>
                </header>

                <form id="taskMonitoringForm" operation="0" recID="" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($appCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" id="taskMonitoringProjectID" name="ProjectID" value="0">
                    <div class="task-monitoring-form-body">
                        <div class="task-monitoring-field">
                            <label for="taskMonitoringTitle">Task title <span>*</span></label>
                            <input id="taskMonitoringTitle" name="TaskTitle" type="text" maxlength="150" placeholder="What needs to be done?" autocomplete="off" required>
                        </div>

                        <div class="task-monitoring-field">
                            <label id="taskMonitoringDescriptionLabel">Description</label>
                            <div class="task-monitoring-description-editor">
                                <div
                                    id="taskMonitoringDescriptionToolbar"
                                    role="toolbar"
                                    aria-label="Description formatting"
                                >
                                    <span class="ql-formats">
                                        <button
                                            class="ql-bold"
                                            type="button"
                                            aria-label="Bold"
                                            title="Bold (Ctrl+B)"
                                        ></button>
                                        <button
                                            class="ql-italic"
                                            type="button"
                                            aria-label="Italic"
                                            title="Italic (Ctrl+I)"
                                        ></button>
                                        <button
                                            class="ql-underline"
                                            type="button"
                                            aria-label="Underline"
                                            title="Underline (Ctrl+U)"
                                        ></button>
                                        <button
                                            class="ql-strike"
                                            type="button"
                                            aria-label="Strikethrough"
                                            title="Strikethrough"
                                        ></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button
                                            class="ql-list"
                                            value="bullet"
                                            type="button"
                                            aria-label="Bullet list"
                                            title="Bullet list"
                                        ></button>
                                        <button
                                            class="ql-list"
                                            value="ordered"
                                            type="button"
                                            aria-label="Numbered list"
                                            title="Numbered list"
                                        ></button>
                                    </span>
                                    <span class="ql-formats">
                                        <button
                                            class="ql-clean"
                                            type="button"
                                            aria-label="Clear formatting"
                                            title="Clear formatting"
                                        ></button>
                                    </span>
                                </div>
                                <div id="taskMonitoringDescriptionEditor"></div>
                            </div>
                            <textarea id="taskMonitoringDescription" name="TaskDescription" hidden></textarea>
                            <div class="task-monitoring-description-footer">
                                <p class="task-monitoring-field-hint" id="taskMonitoringDescriptionHint">
                                    Optional. Add details or a short checklist.
                                </p>
                                <span id="taskMonitoringDescriptionCount">0 / 1000</span>
                            </div>
                        </div>

                        <div class="task-monitoring-form-row">
                            <div class="task-monitoring-field">
                                <label for="taskMonitoringDueDate">Due date <span>*</span></label>
                                <input id="taskMonitoringDueDate" name="DueDate" type="date" value="<?php echo $appToday->format('Y-m-d'); ?>" required>
                            </div>
                            <div class="task-monitoring-field">
                                <label for="taskMonitoringStatus">Status <span>*</span></label>
                                <select id="taskMonitoringStatus" name="TaskStatus" required>
                                    <option value="PENDING">Pending</option>
                                    <option value="ONGOING">Ongoing</option>
                                    <option value="COMPLETED">Complete</option>
                                </select>
                            </div>
                        </div>

                        <div class="task-monitoring-form-row">
                            <div class="task-monitoring-field">
                                <label for="taskMonitoringCategory">Category</label>
                                <input id="taskMonitoringCategory" name="Category" type="text" maxlength="60" placeholder="Example: Office" autocomplete="off">
                            </div>
                            <div class="task-monitoring-field">
                                <label for="taskMonitoringPriority">Priority</label>
                                <select id="taskMonitoringPriority" name="Priority">
                                    <option value="LOW">Low</option>
                                    <option value="MEDIUM" selected>Medium</option>
                                    <option value="HIGH">High</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <footer class="task-monitoring-modal-footer">
                        <button class="task-monitoring-secondary-button" id="btnTaskMonitoringDelete" type="button" hidden>Delete task</button>
                        <button class="task-monitoring-secondary-button" type="button" data-task-modal-close>Cancel</button>
                        <button class="task-monitoring-primary-button" type="submit">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 6L9 17l-5-5"></path>
                            </svg>
                            <span id="taskMonitoringSubmitText">Save Task</span>
                        </button>
                    </footer>
                </form>
            </section>
        </div>
    </div>

    <div
        class="modal fade task-monitoring-task-modal task-monitoring-details-wrapper"
        id="taskMonitoringDetailsModal"
        tabindex="-1"
        aria-hidden="true"
        aria-labelledby="taskMonitoringDetailsTitle"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="task-monitoring-details-container" id="taskMonitoringDetailsContainer"></div>
        </div>
    </div>

    <div class="modal fade app-shared-modal projects-editor-modal" id="projectsModal" tabindex="-1" aria-hidden="true" aria-labelledby="projectsModalTitle" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <section class="modal-content task-monitoring-modal">
                <header class="task-monitoring-modal-header">
                    <h2 id="projectsModalTitle">New project</h2>
                    <button class="task-monitoring-modal-close" type="button" aria-label="Close project form" data-projects-close>&times;</button>
                </header>
                <form id="projectsForm" autocomplete="off">
                    <input type="hidden" name="ProjectID" id="projectsFormID" value="0">
                    <div class="task-monitoring-form-body">
                        <div class="task-monitoring-field">
                            <label for="projectsFormTitle">Project name <span>*</span></label>
                            <input id="projectsFormTitle" name="ProjectTitle" maxlength="150" required>
                        </div>
                        <div class="task-monitoring-field">
                            <label for="projectsFormDescription">Description</label>
                            <textarea id="projectsFormDescription" name="ProjectDescription" maxlength="2000" rows="3"></textarea>
                        </div>
                        <div class="task-monitoring-form-row">
                            <div class="task-monitoring-field">
                                <label for="projectsFormCategory">Category</label>
                                <input id="projectsFormCategory" name="ProjectCategory" maxlength="80" placeholder="General">
                            </div>
                            <div class="task-monitoring-field">
                                <label for="projectsFormDueDate">Due date</label>
                                <input id="projectsFormDueDate" name="ProjectDueDate" type="date">
                            </div>
                        </div>
                        <div class="task-monitoring-field">
                            <label for="projectsFormStatus">Status</label>
                            <select id="projectsFormStatus" name="ProjectStatus">
                                <option value="PLANNING">Planning</option>
                                <option value="ONGOING">In progress</option>
                                <option value="COMPLETED">Complete</option>
                            </select>
                        </div>
                    </div>
                    <div class="task-monitoring-modal-footer">
                        <button class="task-monitoring-secondary-button projects-delete-button" id="btnDeleteProject" type="button" hidden>Delete project</button>
                        <button class="task-monitoring-secondary-button" type="button" data-projects-close>Cancel</button>
                        <button class="task-monitoring-primary-button" type="submit">Save project</button>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <div class="modal fade app-shared-modal" id="projectsMemberModal" tabindex="-1" aria-hidden="true" aria-labelledby="projectsMemberTitle" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <section class="modal-content task-monitoring-modal">
                <header class="task-monitoring-modal-header">
                    <h2 id="projectsMemberTitle">Add collaborator</h2>
                    <button class="task-monitoring-modal-close" type="button" aria-label="Close collaborator form" data-projects-member-close>&times;</button>
                </header>
                <form id="projectsMemberForm" autocomplete="off">
                    <input type="hidden" name="ProjectID" id="projectsMemberProjectID">
                    <div class="task-monitoring-form-body">
                        <div class="task-monitoring-field">
                            <label for="projectsMemberAccount">Username or email <span>*</span></label>
                            <input id="projectsMemberAccount" name="Account" maxlength="254" placeholder="Registered account" required>
                        </div>
                        <div class="task-monitoring-field">
                            <label for="projectsMemberRole">Role</label>
                            <select id="projectsMemberRole" name="Role">
                                <option value="COLLABORATOR">Collaborator (can edit tasks)</option>
                                <option value="VIEWER">Viewer (read only)</option>
                            </select>
                        </div>
                    </div>
                    <div class="task-monitoring-modal-footer">
                        <button class="task-monitoring-secondary-button" type="button" data-projects-member-close>Cancel</button>
                        <button class="task-monitoring-primary-button" type="submit">Save access</button>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <div
        class="modal fade app-shared-modal"
        id="appProfileModal"
        tabindex="-1"
        aria-hidden="true"
        aria-labelledby="appProfileTitle"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered">
            <section class="modal-content task-monitoring-modal">
                <header class="task-monitoring-modal-header">
                    <h2 id="appProfileTitle">Update profile</h2>
                    <button class="task-monitoring-modal-close" type="button" aria-label="Close profile" data-app-profile-close>&times;</button>
                </header>
                <form id="appProfileForm" autocomplete="off" enctype="multipart/form-data">
                    <div class="task-monitoring-form-body" id="appProfileFields"></div>
                    <div class="task-monitoring-modal-footer">
                        <button class="task-monitoring-secondary-button" type="button" data-app-profile-close>Cancel</button>
                        <button class="task-monitoring-primary-button" type="submit" id="appProfileSave" disabled>Save changes</button>
                    </div>
                </form>
            </section>
        </div>
    </div>

    <div class="app-process-loader" id="loadingOverlay" role="status" aria-live="polite" aria-atomic="true" tabindex="-1" hidden>
        <div class="app-module-loader-content">
            <span class="app-module-loader-spinner" aria-hidden="true"></span>
            <p>Processing...</p>
        </div>
    </div>

    <div
        class="modal fade app-shared-modal"
        id="appConfirmDialog"
        tabindex="-1"
        aria-hidden="true"
        aria-labelledby="appConfirmTitle"
        aria-describedby="appConfirmMessage"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content app-confirm-dialog">
                <h2 id="appConfirmTitle">Confirm action</h2>
                <p id="appConfirmMessage"></p>
                <div class="app-confirm-actions">
                    <button class="task-monitoring-secondary-button" type="button" data-app-confirm-cancel>Cancel</button>
                    <button class="task-monitoring-primary-button" id="appConfirmAccept" type="button" data-app-confirm-accept>Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <dialog
        class="app-confirm-overlay"
        id="appConfirmOverlay"
        role="alertdialog"
        aria-modal="true"
        closedby="none"
        aria-labelledby="appConfirmTitle"
        aria-describedby="appConfirmMessage"
    ></dialog>

    <div
        class="modal fade app-shared-modal"
        id="appMessageDialog"
        tabindex="-1"
        aria-hidden="true"
        aria-labelledby="appMessageTitle"
        aria-describedby="appMessageText"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content app-message-dialog">
                <h2 id="appMessageTitle">Check your input</h2>
                <p id="appMessageText"></p>
                <div class="app-message-actions">
                    <button
                        class="task-monitoring-primary-button"
                        type="button"
                        data-app-message-close
                    >
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="app-toast" id="appToast" role="status" aria-live="polite" aria-atomic="true">
        <span class="app-toast-mark" id="appToastMark" aria-hidden="true"></span>
        <p id="appToastMessage"></p>
    </div>

    <script
        defer
        src="https://code.jquery.com/jquery-3.7.1.min.js"
    ></script>
    <script defer src="assets/vendor/bootstrap/bootstrap.min.js"></script>
    <script defer src="assets/vendor/quill/quill.js"></script>
    <script
        defer
        src="assets/script/app-script.js?v=<?php echo (new DateTime())->format('YmdHis'); ?>"
    ></script>
    <script
        defer
        src="assets/script/notifications-script.js?v=<?php echo (new DateTime())->format('YmdHis'); ?>"
    ></script>
    <script
        defer
        src="modules/auth/script/profile-script.js?v=<?php echo (new DateTime())->format('YmdHis'); ?>"
    ></script>
    <script
        defer
        src="modules/tasks/script/tasks-script.js?v=<?php echo (new DateTime())->format('YmdHis'); ?>"
    ></script>
    <script
        defer
        src="modules/dashboard/script/dashboard-script.js?v=<?php echo (new DateTime())->format('YmdHis'); ?>"
    ></script>
    <script
        defer
        src="modules/projects/script/projects-script.js?v=<?php echo filemtime(__DIR__ . '/modules/projects/script/projects-script.js'); ?>"
    ></script>
    <script
        defer
        src="modules/calendar/script/calendar-script.js?v=<?php echo filemtime(__DIR__ . '/modules/calendar/script/calendar-script.js'); ?>"
    ></script>
</body>
</html>
