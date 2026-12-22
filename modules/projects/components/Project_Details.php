<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/projects-helpers.php';
require_once dirname(__DIR__, 2) . '/tasks/tasks-helpers.php';

header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('Asia/Manila');

try {
    $projectID = projects_id($_POST['ProjectID'] ?? '');
    $conn = task_monitoring_database_connection();
    $project = projects_require_access($conn, $projectID, $taskMonitoringUserID);
    $canManage = $project['member_role'] === 'OWNER';
    $canEditTasks = in_array($project['member_role'], ['OWNER', 'COLLABORATOR'], true);
    [$statusKey, $statusLabel] = projects_status_display($project['status']);
    $today = new DateTimeImmutable('today');
    $dueDate = $project['due_date'] ? new DateTimeImmutable($project['due_date']) : null;
    $finishedDate = $project['completed_at'] ? new DateTimeImmutable($project['completed_at']) : null;

    $tasks = $conn->prepare("
        SELECT id, title, description, status, due_date, category, priority
        FROM public.dbtasks
        WHERE project_id = ?
        ORDER BY status, sort_order, id
    ");
    $tasks->execute([$projectID]);

    $members = $conn->prepare("
        SELECT m.user_id, m.role, COALESCE(NULLIF(p.full_name, ''), NULLIF(p.username, ''), 'Member') AS name
        FROM (
            SELECT owner_id AS user_id, 'OWNER' AS role FROM public.dbprojects WHERE id = ?
            UNION ALL
            SELECT user_id, role FROM public.dbproject_collaborators WHERE project_id = ? AND user_id <> ?
        ) m
        LEFT JOIN public.dbprofile p ON p.user_id = m.user_id
        ORDER BY CASE WHEN m.role = 'OWNER' THEN 0 ELSE 1 END, name
    ");
    $members->execute([$projectID, $projectID, $project['owner_id']]);
    $collaborators = $members->fetchAll();
} catch (Throwable $e) {
    http_response_code($e instanceof AppValidationException ? 404 : 500);
    app_handle_exception($e);
}
$taskStatuses = ['all' => 'All tasks', 'pending' => 'Pending', 'ongoing' => 'Ongoing', 'complete' => 'Complete', 'late' => 'Late'];
?>
<header class="projects-detail-header">
    <div class="projects-detail-heading">
        <span class="projects-symbol is-violet" aria-hidden="true"><?php echo normalize_html_entities(projects_initials($project['title'])); ?></span>
        <div>
            <h2 id="projectsDetailTitle" tabindex="-1"><?php echo normalize_html_entities($project['title']); ?></h2>
            <?php if ($project['description']) { ?><p><?php echo nl2br(normalize_html_entities($project['description'])); ?></p><?php } ?>
        </div>
    </div>
    <div class="projects-detail-actions">
        <span class="projects-status is-<?php echo $statusKey; ?>"><?php echo $statusLabel; ?></span>
        <?php if ($canManage) { ?>
            <button class="task-monitoring-secondary-button" type="button" data-projects-edit>Edit project</button>
        <?php } ?>
    </div>
</header>

<div class="projects-detail-layout"
     data-projects-detail="<?php echo $projectID; ?>"
     data-title="<?php echo htmlspecialchars($project['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
     data-description="<?php echo htmlspecialchars($project['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
     data-category="<?php echo htmlspecialchars($project['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
     data-project-status="<?php echo $project['status']; ?>"
     data-due-date="<?php echo $dueDate ? $dueDate->format('Y-m-d') : ''; ?>">
    <section class="projects-tasks-panel" aria-labelledby="projectsTasksTitle" data-projects-task-filter="all">
        <div class="projects-panel-header">
            <div>
                <h3 id="projectsTasksTitle">Tasks <span data-projects-task-count></span></h3>
                <p data-projects-task-progress></p>
            </div>
            <?php if ($canEditTasks) { ?>
                <button class="task-monitoring-primary-button" type="button" data-projects-add-task>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                    Add Task
                </button>
            <?php } ?>
        </div>
        <div class="projects-task-filters" role="group" aria-label="Filter project tasks by status">
            <?php foreach ($taskStatuses as $key => $label) { ?>
                <button class="projects-filter<?php echo $key === 'all' ? ' is-active' : ''; ?>" type="button" data-projects-task-tab="<?php echo $key; ?>" aria-pressed="<?php echo $key === 'all' ? 'true' : 'false'; ?>">
                    <?php echo $label; ?>
                    <span data-projects-tab-count="<?php echo $key; ?>">0</span>
                </button>
            <?php } ?>
        </div>
        <div class="projects-task-table-scroll">
            <table class="projects-task-table">
                <caption class="task-monitoring-visually-hidden">Project tasks</caption>
                <thead>
                    <tr>
                        <th scope="col">Task</th>
                        <th scope="col">Due date</th>
                        <th scope="col">Priority</th>
                        <th scope="col" class="projects-task-status-column">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($task = $tasks->fetch()) {
                        $taskDue = new DateTimeImmutable($task['due_date']);
                        $taskStatus = $task['status'] === 'COMPLETED' ? 'complete' : ($taskDue < $today ? 'late' : strtolower($task['status']));
                        $taskDateLabel = $taskDue == $today ? 'Due today' : 'Due ' . $taskDue->format('M j');
                        if ($taskStatus === 'complete') {
                            $taskDateLabel = 'Completed';
                        } elseif ($taskStatus === 'late') {
                            $days = $taskDue->diff($today)->days;
                            $taskDateLabel = $days . ($days === 1 ? ' day late' : ' days late');
                        }
                        $description = tasks_description_content($task['description'] ?? '');
                    ?>
                        <tr class="projects-task-row" data-task-card data-task-id="<?php echo $task['id']; ?>"
                            data-project-id="<?php echo $projectID; ?>"
                            data-status="<?php echo $taskStatus; ?>"
                            data-projects-task-status="<?php echo $taskStatus; ?>"
                            data-stored-status="<?php echo $task['status']; ?>"
                            data-title="<?php echo htmlspecialchars($task['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            data-description="<?php echo htmlspecialchars($description['value'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            data-due-date="<?php echo $taskDue->format('Y-m-d'); ?>"
                            data-category="<?php echo htmlspecialchars($task['category'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                            data-priority="<?php echo $task['priority']; ?>">
                            <td>
                                <label class="projects-task-name">
                                    <span class="task-monitoring-complete-control">
                                        <input type="checkbox" data-task-complete aria-label="<?php echo $taskStatus === 'complete' ? 'Completed: ' : 'Mark complete: '; ?><?php echo normalize_html_entities($task['title']); ?>" <?php echo $taskStatus === 'complete' ? 'checked ' : ''; ?><?php echo (!$canEditTasks || $taskStatus === 'complete') ? 'disabled' : ''; ?>>
                                    </span>
                                    <span class="projects-task-title"><?php echo normalize_html_entities($task['title']); ?></span>
                                </label>
                            </td>
                            <td><time class="projects-task-due" datetime="<?php echo $taskDue->format('Y-m-d'); ?>"><?php echo $taskDateLabel; ?></time></td>
                            <td><span class="projects-priority is-<?php echo strtolower($task['priority']); ?>"><?php echo $task['priority']; ?></span></td>
                            <td class="projects-task-status-column"><span class="projects-task-status"><?php echo $taskStatuses[$taskStatus]; ?></span></td>
                            <td>
                                <div class="projects-task-actions">
                                    <button type="button" class="projects-action-button" data-task-view aria-label="View <?php echo normalize_html_entities($task['title']); ?>" title="View task">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.8-7 10-7 10 7 10 7-3.8 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    </button>
                                    <?php if ($canEditTasks) { ?>
                                        <button type="button" class="projects-action-button" data-task-edit aria-label="Edit <?php echo normalize_html_entities($task['title']); ?>" title="Edit task">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 5 5 5M4 20l5-1 12-12-5-5L4 14l-1 6Z"></path></svg>
                                        </button>
                                    <?php } ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <p class="projects-task-empty" id="projectsTaskEmpty" hidden></p>
        <p class="projects-task-results" data-projects-task-results role="status"></p>
    </section>

    <aside class="projects-collaborators-panel" aria-labelledby="projectsCollaboratorsTitle">
        <div class="projects-panel-header">
            <h3 id="projectsCollaboratorsTitle">Collaborators <span><?php echo count($collaborators); ?></span></h3>
        </div>
        <ul class="projects-collaborators-list">
            <?php foreach ($collaborators as $member) {
                $isYou = $member['user_id'] === $taskMonitoringUserID;
                $name = $isYou ? $appDisplayName : normalize_html_entities($member['name']);
            ?>
                <li>
                    <span class="projects-collaborator-avatar is-<?php echo $member['role'] === 'OWNER' ? 'amber' : 'violet'; ?>" aria-hidden="true"><?php echo $isYou ? $appInitials : normalize_html_entities(projects_initials($member['name'])); ?></span>
                    <div class="projects-member-details">
                        <p><?php echo $name; ?><?php if ($isYou) { ?> <span>(You)</span><?php } ?></p>
                        <span><?php echo ucfirst(strtolower($member['role'])); ?></span>
                    </div>
                    <?php if ($canManage && $member['role'] !== 'OWNER') { ?>
                        <button type="button" class="projects-action-button projects-member-remove" data-projects-remove-member="<?php echo $member['user_id']; ?>" aria-label="Remove collaborator" title="Remove collaborator">&times;</button>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
        <?php if ($canManage) { ?>
            <button class="task-monitoring-secondary-button projects-invite-button" type="button" data-projects-add-member>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="7" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2M20 8v6M17 11h6"></path></svg>
                Add collaborator
            </button>
        <?php } ?>
        <div class="projects-sidebar-summary">
            <p>Project details</p>
            <dl>
                <div><dt>Category</dt><dd><?php echo normalize_html_entities($project['category']); ?></dd></div>
                <div><dt>Due date</dt><dd><?php echo $dueDate ? $dueDate->format('M j, Y') : 'Not set'; ?></dd></div>
                <?php if ($finishedDate && $project['status'] === 'COMPLETED') { ?>
                    <div><dt>Finished</dt><dd><?php echo $finishedDate->format('M j, Y'); ?></dd></div>
                <?php } ?>
            </dl>
        </div>
    </aside>
</div>
