<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

require_once dirname(__DIR__, 3) . '/check_session.php';

header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('Asia/Manila');

$projectsSamples = require dirname(__DIR__) . '/projects-preview.php';
$projectsID = sanitize_input($_POST['ProjectID'] ?? '');

if (!is_string($projectsID) || !isset($projectsSamples[$projectsID])) {
    http_response_code(404);
    exit;
}

$projectsSample = $projectsSamples[$projectsID];
$projectsToday = new DateTimeImmutable('today');
$projectsDueDate = $projectsToday->modify(sprintf('%+d days', $projectsSample['due_days']));
$projectsStatusLabels = ['all' => 'All tasks', 'pending' => 'Pending', 'ongoing' => 'Ongoing', 'complete' => 'Complete', 'late' => 'Late'];
?>
<header class="projects-detail-header">
    <div class="projects-detail-heading">
        <span class="projects-symbol is-<?php echo normalize_html_entities($projectsSample['accent']); ?>" aria-hidden="true"><?php echo normalize_html_entities($projectsSample['initials']); ?></span>
        <div>
            <h2 id="projectsDetailTitle" tabindex="-1"><?php echo normalize_html_entities($projectsSample['title']); ?></h2>
            <p><?php echo normalize_html_entities($projectsSample['description']); ?></p>
        </div>
    </div>
    <span class="projects-status is-<?php echo normalize_html_entities($projectsSample['status']); ?>"><?php echo normalize_html_entities($projectsSample['label']); ?></span>
</header>

<div class="projects-detail-layout" data-projects-detail="<?php echo normalize_html_entities($projectsID); ?>">
    <section class="projects-tasks-panel" aria-labelledby="projectsTasksTitle" data-projects-task-filter="all">
        <div class="projects-panel-header">
            <div>
                <h3 id="projectsTasksTitle">Tasks <span data-projects-task-count></span></h3>
                <p data-projects-task-progress></p>
            </div>
            <button class="task-monitoring-primary-button" type="button" data-prototype-action="Add project task">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                Add Task
            </button>
        </div>
        <div class="projects-task-filters" role="group" aria-label="Filter project tasks by status">
            <?php foreach ($projectsStatusLabels as $projectsStatusKey => $projectsStatusLabel) { ?>
                <button class="projects-filter<?php echo $projectsStatusKey === 'all' ? ' is-active' : ''; ?>" type="button" data-projects-task-tab="<?php echo normalize_html_entities($projectsStatusKey); ?>" aria-pressed="<?php echo $projectsStatusKey === 'all' ? 'true' : 'false'; ?>">
                    <?php echo normalize_html_entities($projectsStatusLabel); ?>
                    <span data-projects-tab-count="<?php echo normalize_html_entities($projectsStatusKey); ?>">0</span>
                </button>
            <?php } ?>
        </div>
        <div class="projects-task-table-scroll">
            <table class="projects-task-table">
                <caption class="task-monitoring-visually-hidden">Tasks for <?php echo normalize_html_entities($projectsSample['title']); ?></caption>
                <thead>
                    <tr>
                        <th scope="col">Task</th>
                        <th scope="col">Due date</th>
                        <th scope="col">Priority</th>
                        <th scope="col" class="projects-task-status-column">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projectsSample['tasks'] as $projectsTask) {
                        $projectsTaskStatus = $projectsTask['status'] !== 'complete' && $projectsTask['due_days'] < 0 ? 'late' : $projectsTask['status'];
                        $projectsTaskDue = $projectsToday->modify(sprintf('%+d days', $projectsTask['due_days']));
                        $projectsTaskDateLabel = $projectsTask['due_days'] === 0 ? 'Due today' : 'Due ' . $projectsTaskDue->format('M j');

                        if ($projectsTaskStatus === 'complete') {
                            $projectsTaskDateLabel = 'Completed';
                        } elseif ($projectsTaskStatus === 'late') {
                            $projectsTaskDateLabel = abs($projectsTask['due_days']) . ' days late';
                        }
                    ?>
                        <tr class="projects-task-row" data-projects-task-status="<?php echo normalize_html_entities($projectsTaskStatus); ?>">
                            <td>
                                <label class="projects-task-name">
                                    <span class="task-monitoring-complete-control">
                                        <input type="checkbox" data-projects-task-complete aria-label="<?php echo $projectsTaskStatus === 'complete' ? 'Completed: ' : 'Mark complete: '; ?><?php echo normalize_html_entities($projectsTask['title']); ?>" <?php echo $projectsTaskStatus === 'complete' ? 'checked disabled' : ''; ?>>
                                    </span>
                                    <span class="projects-task-title"><?php echo normalize_html_entities($projectsTask['title']); ?></span>
                                </label>
                            </td>
                            <td><time class="projects-task-due" datetime="<?php echo $projectsTaskDue->format('Y-m-d'); ?>"><?php echo normalize_html_entities($projectsTaskDateLabel); ?></time></td>
                            <td><span class="projects-priority is-<?php echo normalize_html_entities($projectsTask['priority']); ?>"><?php echo normalize_html_entities(strtoupper($projectsTask['priority'])); ?></span></td>
                            <td class="projects-task-status-column"><span class="projects-task-status"><?php echo normalize_html_entities($projectsStatusLabels[$projectsTaskStatus]); ?></span></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
        <p class="projects-task-empty" id="projectsTaskEmpty" hidden></p>
        <p class="projects-task-results" data-projects-task-results role="status" aria-live="polite" aria-atomic="true"></p>
    </section>

    <aside class="projects-collaborators-panel" aria-labelledby="projectsCollaboratorsTitle">
        <div class="projects-panel-header">
            <h3 id="projectsCollaboratorsTitle">Collaborators <span><?php echo count($projectsSample['collaborators']); ?></span></h3>
        </div>
        <ul class="projects-collaborators-list">
            <?php foreach ($projectsSample['collaborators'] as $projectsCollaborator) { ?>
                <li>
                    <span class="projects-collaborator-avatar is-<?php echo normalize_html_entities($projectsCollaborator['accent']); ?>" aria-hidden="true"><?php echo normalize_html_entities($projectsCollaborator['initials']); ?></span>
                    <div>
                        <p><?php echo normalize_html_entities($projectsCollaborator['name']); ?><?php if ($projectsCollaborator['you']) { ?> <span>(You)</span><?php } ?></p>
                        <span><?php echo normalize_html_entities($projectsCollaborator['role']); ?></span>
                    </div>
                </li>
            <?php } ?>
        </ul>
        <button class="task-monitoring-secondary-button projects-invite-button" type="button" data-prototype-action="Invite collaborator">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2M20 8v6M17 11h6"></path></svg>
            Invite collaborator
        </button>
        <div class="projects-sidebar-summary">
            <p>Project details</p>
            <dl>
                <div><dt>Category</dt><dd><?php echo normalize_html_entities($projectsSample['category']); ?></dd></div>
                <div><dt><?php echo $projectsSample['status'] === 'complete' ? 'Finished' : 'Due date'; ?></dt><dd><time datetime="<?php echo $projectsDueDate->format('Y-m-d'); ?>"><?php echo $projectsDueDate->format('M j, Y'); ?></time></dd></div>
            </dl>
        </div>
        <p class="projects-collaborators-preview">Sample collaborators</p>
    </aside>
</div>
