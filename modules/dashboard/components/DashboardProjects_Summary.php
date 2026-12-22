<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';
require_once dirname(__DIR__, 2) . '/projects/projects-helpers.php';

header('Content-Type: text/html; charset=utf-8');

try {
    $conn = task_monitoring_database_connection();
    $stmt = projects_list($conn, $taskMonitoringUserID);
    $projects = [];
    while (count($projects) < 4 && ($project = $stmt->fetch())) {
        $projects[] = $project;
    }
} catch (Throwable $e) {
    app_handle_exception($e);
}
?>
<header class="task-monitoring-widget-header">
    <div class="task-monitoring-widget-title">
        <span class="task-monitoring-widget-icon is-projects" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 7V5a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"></path>
            </svg>
        </span>
        <h2 id="taskMonitoringProjectsTitle">Projects</h2>
    </div>
    <?php if ($projects) { ?>
        <button type="button" class="task-monitoring-secondary-button dashboard-project-add" data-projects-new>New project</button>
    <?php } ?>
</header>
<?php if (!$projects) { ?>
    <div class="task-monitoring-projects-empty">
        <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="14" y="6" width="36" height="52" rx="6"></rect>
            <path d="M24 6H40M23 22H41M23 31H41M23 40H35"></path>
        </svg>
        <h3>No projects yet</h3>
        <p>Give related tasks a place of their own.</p>
        <button class="task-monitoring-secondary-button" type="button" data-projects-new>Create project</button>
    </div>
<?php } else { ?>
    <div class="dashboard-project-list">
        <?php foreach ($projects as $project) {
            [$key, $label] = projects_status_display($project['status']);
        ?>
            <button class="dashboard-project-row" type="button" data-projects-open="<?php echo $project['id']; ?>">
                <span class="projects-symbol is-violet" aria-hidden="true"><?php echo normalize_html_entities(projects_initials($project['title'])); ?></span>
                <span class="dashboard-project-copy">
                    <strong><?php echo normalize_html_entities($project['title']); ?></strong>
                    <span><?php echo $project['completed_tasks']; ?> / <?php echo $project['total_tasks']; ?> tasks</span>
                </span>
                <span class="projects-status is-<?php echo $key; ?>"><?php echo $label; ?></span>
            </button>
        <?php } ?>
        <a class="dashboard-project-all" href="#projects" data-module-link data-module="projects">View all projects &rarr;</a>
    </div>
<?php } ?>
