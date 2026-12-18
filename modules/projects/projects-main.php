<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ../../index.php#projects');
    exit;
}

require_once dirname(__DIR__, 2) . '/check_session.php';

header('Content-Type: text/html; charset=utf-8');

date_default_timezone_set('Asia/Manila');

$projectsToday = new DateTimeImmutable('today');
?>
<header class="task-monitoring-topbar">
    <div class="task-monitoring-heading">
        <h1>Projects</h1>
        <p><?php echo $projectsToday->format('l, F j, Y'); ?></p>
    </div>
    <div class="task-monitoring-topbar-actions">
        <button
            class="task-monitoring-icon-button"
            type="button"
            aria-label="Notifications"
            data-prototype-action="Notifications"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path>
            </svg>
            <span class="task-monitoring-notification-dot" aria-hidden="true"></span>
        </button>
        <span class="task-monitoring-user-avatar" role="img" aria-label="User profile: <?php echo $appDisplayName; ?>" title="<?php echo $appDisplayName; ?>"><?php echo $appInitials; ?></span>
    </div>
</header>

<section class="projects-workspace" id="projectsWorkspace" aria-label="Projects workspace" data-projects-filter="all">
    <div id="projectsListView">
        <div class="projects-overview" aria-label="Project overview">
            <div class="projects-metric">
                <span>Total projects</span>
                <strong data-projects-metric="total">&mdash;</strong>
            </div>
            <div class="projects-metric">
                <span>In progress</span>
                <strong data-projects-metric="active">&mdash;</strong>
            </div>
            <div class="projects-metric">
                <span>Complete</span>
                <strong data-projects-metric="complete">&mdash;</strong>
            </div>
            <p class="projects-preview-label">Design preview <span>Sample projects</span></p>
        </div>

        <div class="projects-toolbar">
            <div>
                <h2 id="projectsWorkspaceTitle">My projects</h2>
                <p>Choose a project to see its tasks and collaborators.</p>
            </div>
            <button class="task-monitoring-primary-button" type="button" data-prototype-action="Create project">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14"></path>
                </svg>
                <span>New Project</span>
            </button>
        </div>

        <div class="projects-controls">
            <div class="projects-filters" role="group" aria-label="Filter projects by status">
                <button class="projects-filter is-active" type="button" data-projects-status="all" aria-pressed="true">All projects</button>
                <button class="projects-filter" type="button" data-projects-status="active" aria-pressed="false">In progress</button>
                <button class="projects-filter" type="button" data-projects-status="planning" aria-pressed="false">Planning</button>
                <button class="projects-filter" type="button" data-projects-status="complete" aria-pressed="false">Complete</button>
            </div>
            <label class="projects-search" for="projectsSearch">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m16 16 4 4"></path>
                </svg>
                <input id="projectsSearch" type="search" placeholder="Find a project" aria-label="Find a project" autocomplete="off">
            </label>
        </div>

        <div id="projectsSummaryContainer" data-module-component>
            <p class="projects-loading">Loading projects...</p>
        </div>
    </div>

    <section id="projectsDetailView" aria-label="Project workspace" hidden>
        <button class="projects-back-button" id="btnProjectsBack" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m10 5-7 7 7 7M3 12h18"></path>
            </svg>
            All projects
        </button>
        <div id="projectsDetailContainer" aria-busy="false"></div>
        <div class="projects-empty" id="projectsDetailError" role="alert" hidden>
            <h2>Unable to open this project</h2>
            <p>Please try again.</p>
            <button class="task-monitoring-secondary-button" id="btnProjectsRetry" type="button">Try again</button>
        </div>
    </section>
</section>
