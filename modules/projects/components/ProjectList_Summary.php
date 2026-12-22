<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__) . '/projects-helpers.php';

header('Content-Type: text/html; charset=utf-8');

try {
    $conn = task_monitoring_database_connection();
    $stmt = projects_list($conn, $taskMonitoringUserID);
} catch (Throwable $e) {
    app_handle_exception($e);
}
?>
<div class="projects-table-scroll">
    <table class="projects-table">
        <caption class="task-monitoring-visually-hidden">Projects. Select a project to open its tasks and collaborators.</caption>
        <thead>
            <tr>
                <th scope="col">Project</th>
                <th scope="col">Status</th>
                <th scope="col">Task progress</th>
                <th scope="col">Due date</th>
                <th scope="col"><span class="task-monitoring-visually-hidden">Open project</span></th>
            </tr>
        </thead>
        <tbody>
            <?php while ($project = $stmt->fetch()) {
                $id = (string)$project['id'];
                $completed = (int)$project['completed_tasks'];
                $total = (int)$project['total_tasks'];
                $progress = $total ? (int)round($completed / $total * 100) : 0;
                [$statusKey, $statusLabel] = projects_status_display($project['status']);
                $dueDate = $project['due_date'] ? new DateTimeImmutable($project['due_date']) : null;
            ?>
                <tr data-projects-row data-projects-state="<?php echo $statusKey; ?>">
                    <td>
                        <button class="projects-name-button" type="button" data-projects-open="<?php echo $id; ?>">
                            <span class="projects-symbol is-violet" aria-hidden="true"><?php echo normalize_html_entities(projects_initials($project['title'])); ?></span>
                            <span>
                                <strong class="projects-name"><?php echo normalize_html_entities($project['title']); ?></strong>
                                <span class="projects-category"><?php echo normalize_html_entities($project['category']); ?></span>
                            </span>
                        </button>
                    </td>
                    <td><span class="projects-status is-<?php echo $statusKey; ?>"><?php echo $statusLabel; ?></span></td>
                    <td>
                        <div class="projects-list-progress">
                            <span><?php echo $completed; ?> / <?php echo $total; ?> tasks <strong><?php echo $progress; ?>%</strong></span>
                            <progress class="projects-progress" value="<?php echo $completed; ?>" max="<?php echo max(1, $total); ?>" aria-label="Task progress"><?php echo $progress; ?>%</progress>
                        </div>
                    </td>
                    <td>
                        <?php if ($dueDate) { ?>
                            <time datetime="<?php echo $dueDate->format('Y-m-d'); ?>"><?php echo $dueDate->format('M j, Y'); ?></time>
                        <?php } else { ?>
                            &mdash;
                        <?php } ?>
                    </td>
                    <td>
                        <button class="projects-open-button" type="button" data-projects-open="<?php echo $id; ?>" aria-label="Open <?php echo normalize_html_entities($project['title']); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"></path></svg>
                        </button>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<div class="projects-empty" id="projectsEmpty" hidden>
    <h3 id="projectsEmptyTitle">No matching projects</h3>
    <p id="projectsEmptyText">Try another name or change the status filter.</p>
    <button class="task-monitoring-secondary-button" id="btnProjectsReset" type="button">Clear filters</button>
    <button class="task-monitoring-secondary-button" id="btnProjectsEmptyNew" type="button" data-projects-new hidden>Create project</button>
</div>
<p class="projects-results" id="projectsResults" role="status" aria-live="polite" aria-atomic="true"></p>
