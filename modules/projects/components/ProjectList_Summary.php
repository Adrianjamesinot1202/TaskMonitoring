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

$projectsToday = new DateTimeImmutable('today');
$projectsSamples = require dirname(__DIR__) . '/projects-preview.php';
?>
<div class="projects-table-scroll">
    <table class="projects-table">
        <caption class="task-monitoring-visually-hidden">Projects. Select a project name to open its tasks and collaborators.</caption>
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
            <?php foreach ($projectsSamples as $projectsID => $projectsSample) {
                $projectsCompleted = 0;

                foreach ($projectsSample['tasks'] as $projectsTask) {
                    if ($projectsTask['status'] === 'complete') {
                        $projectsCompleted++;
                    }
                }

                $projectsTotal = count($projectsSample['tasks']);
                $projectsProgress = (int) round($projectsCompleted / $projectsTotal * 100);
                $projectsDueDate = $projectsToday->modify(sprintf('%+d days', $projectsSample['due_days']));
            ?>
                <tr data-projects-row data-projects-state="<?php echo normalize_html_entities($projectsSample['status']); ?>">
                    <td>
                        <button class="projects-name-button" type="button" data-projects-open="<?php echo normalize_html_entities($projectsID); ?>">
                            <span class="projects-symbol is-<?php echo normalize_html_entities($projectsSample['accent']); ?>" aria-hidden="true"><?php echo normalize_html_entities($projectsSample['initials']); ?></span>
                            <span>
                                <strong class="projects-name"><?php echo normalize_html_entities($projectsSample['title']); ?></strong>
                                <span class="projects-category"><?php echo normalize_html_entities($projectsSample['category']); ?></span>
                            </span>
                        </button>
                    </td>
                    <td><span class="projects-status is-<?php echo normalize_html_entities($projectsSample['status']); ?>"><?php echo normalize_html_entities($projectsSample['label']); ?></span></td>
                    <td>
                        <div class="projects-list-progress">
                            <span><?php echo $projectsCompleted; ?> / <?php echo $projectsTotal; ?> tasks <strong><?php echo $projectsProgress; ?>%</strong></span>
                            <progress class="projects-progress" value="<?php echo $projectsCompleted; ?>" max="<?php echo $projectsTotal; ?>" aria-label="<?php echo normalize_html_entities($projectsSample['title']); ?> task progress"><?php echo $projectsProgress; ?>%</progress>
                        </div>
                    </td>
                    <td><time datetime="<?php echo $projectsDueDate->format('Y-m-d'); ?>"><?php echo $projectsDueDate->format('M j, Y'); ?></time></td>
                    <td>
                        <button class="projects-open-button" type="button" data-projects-open="<?php echo normalize_html_entities($projectsID); ?>" aria-label="Open <?php echo normalize_html_entities($projectsSample['title']); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"></path></svg>
                        </button>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<div class="projects-empty" id="projectsEmpty" hidden>
    <h3>No matching projects</h3>
    <p>Try another name or change the status filter.</p>
    <button class="task-monitoring-secondary-button" id="btnProjectsReset" type="button">Clear filters</button>
</div>
<p class="projects-results" id="projectsResults" role="status" aria-live="polite" aria-atomic="true"></p>
