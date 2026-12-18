//===================================================================================================
// MODULE VARIABLES
//===================================================================================================

var projectsDetailRequest = null;
var projectsDetailSequence = 0;
var projectsLastFocusedElement = null;

//===================================================================================================
// BIND EVENTS
//===================================================================================================

bindEvent('click.projectsStatus', '[data-projects-status]', function () {
    document.getElementById('projectsWorkspace').setAttribute('data-projects-filter', this.getAttribute('data-projects-status'));
    projects_filter();
});

bindEvent('input.projectsSearch', '#projectsSearch', function () {
    projects_filter();
});

bindEvent('click.projectsReset', '#btnProjectsReset', function () {
    document.getElementById('projectsWorkspace').setAttribute('data-projects-filter', 'all');
    document.getElementById('projectsSearch').value = '';
    projects_filter();
    document.getElementById('projectsSearch').focus();
});

bindEvent('click.projectsOpen', '[data-projects-open]', function () {
    projectsLastFocusedElement = this;
    projects_open(this.getAttribute('data-projects-open'));
});

bindEvent('click.projectsBack', '#btnProjectsBack', function () {
    projects_back();
});

bindEvent('click.projectsRetry', '#btnProjectsRetry', function () {
    projects_open(document.getElementById('projectsDetailView').getAttribute('data-projects-selected'));
});

bindEvent('click.projectsTaskStatus', '[data-projects-task-tab]', function () {
    document.querySelector('.projects-tasks-panel').setAttribute('data-projects-task-filter', this.getAttribute('data-projects-task-tab'));
    projects_tasks_filter();
});

bindEvent('change.projectsTaskComplete', '[data-projects-task-complete]', function () {
    var projectsRow = this.closest('[data-projects-task-status]');
    this.checked = false;

    showConfirm({
        title: 'Complete this task?',
        msg: 'Mark "' + projectsRow.querySelector('.projects-task-title').textContent + '" as complete?',
        confirmText: 'Complete task',
        cancelText: 'Cancel',
        onConfirm: function () {
            projects_complete_task(projectsRow);
        }
    });
});

//===================================================================================================
// ALL FUNCTIONS RELATED TO PROJECTS
//===================================================================================================

// Load the project list when the shared shell opens this module.
function projects_init() {
    projectsLastFocusedElement = null;
    return projects_summary();
}

// Request the static list and finish the shared module loading sequence.
function projects_summary() {
    return $.post('modules/projects/components/ProjectList_Summary.php', {}, function (html) {
        $('#projectsSummaryContainer').html(html);

        var projectsRows = Array.from(document.querySelectorAll('[data-projects-row]'));

        document.querySelectorAll('[data-projects-metric]').forEach(function (metric) {
            var projectsStatus = metric.getAttribute('data-projects-metric');

            metric.textContent = projectsRows.filter(function (row) {
                return projectsStatus === 'total' || row.getAttribute('data-projects-state') === projectsStatus;
            }).length;
        });

        projects_filter();
    }).fail(function (xhr, status, error) {
        if (status === 'abort') {
            return;
        }

        $('#projectsSummaryContainer').text('Unable to load projects. Please refresh the page to try again.');
        handleAjaxError(xhr, status, error);
    }).always(function () {
        app_module_component_ready('projectsSummaryContainer');
    });
}

// Filter the loaded projects while preserving the current search when a project opens.
function projects_filter() {
    var projectsWorkspace = document.getElementById('projectsWorkspace');
    var projectsEmpty = document.getElementById('projectsEmpty');

    if (!projectsWorkspace || !projectsEmpty) {
        return;
    }

    var projectsStatus = projectsWorkspace.getAttribute('data-projects-filter');
    var projectsSearch = document.getElementById('projectsSearch').value.trim().toLowerCase();
    var projectsVisible = 0;

    document.querySelectorAll('[data-projects-status]').forEach(function (button) {
        var projectsSelected = button.getAttribute('data-projects-status') === projectsStatus;

        button.classList.toggle('is-active', projectsSelected);
        button.setAttribute('aria-pressed', String(projectsSelected));
    });

    document.querySelectorAll('[data-projects-row]').forEach(function (row) {
        var projectsText = row.querySelector('.projects-name').textContent + ' ' + row.querySelector('.projects-category').textContent;
        var projectsMatch = (projectsStatus === 'all' || row.getAttribute('data-projects-state') === projectsStatus)
            && projectsText.toLowerCase().includes(projectsSearch);

        row.hidden = !projectsMatch;

        if (projectsMatch) {
            projectsVisible++;
        }
    });

    projectsWorkspace.querySelector('.projects-table-scroll').hidden = projectsVisible === 0;
    projectsEmpty.hidden = projectsVisible !== 0;
    document.getElementById('projectsResults').textContent = projectsVisible + (projectsVisible === 1 ? ' project' : ' projects');
}

// Open one project's static task and collaborator fragment, ignoring stale requests.
function projects_open(projectsID) {
    var projectsContainer = document.getElementById('projectsDetailContainer');
    var projectsSequence = ++projectsDetailSequence;

    if (projectsDetailRequest && projectsDetailRequest.readyState !== 4) {
        projectsDetailRequest.abort();
    }

    document.getElementById('projectsListView').hidden = true;
    document.getElementById('projectsDetailView').hidden = false;
    document.getElementById('projectsDetailView').setAttribute('data-projects-selected', projectsID);
    document.getElementById('projectsDetailError').hidden = true;
    document.getElementById('btnProjectsBack').focus({ preventScroll: true });
    projectsContainer.setAttribute('aria-busy', 'true');
    projectsContainer.innerHTML = loading('Opening project...');

    projectsDetailRequest = $.post('modules/projects/components/Project_Details.php', { ProjectID: projectsID }, function (html) {
        if (projectsSequence !== projectsDetailSequence || !projectsContainer.isConnected) {
            return;
        }

        $(projectsContainer).html(html);
        projects_tasks_filter();
        document.title = document.getElementById('projectsDetailTitle').textContent + ' | Projects | Task Monitoring';
        document.getElementById('projectsDetailTitle').focus({ preventScroll: true });
    }).fail(function (xhr, status) {
        if (status === 'abort' || projectsSequence !== projectsDetailSequence || !projectsContainer.isConnected) {
            return;
        }

        projectsContainer.replaceChildren();
        document.getElementById('projectsDetailError').hidden = false;
        document.getElementById('btnProjectsRetry').focus({ preventScroll: true });
    }).always(function () {
        if (projectsSequence === projectsDetailSequence && projectsContainer.isConnected) {
            projectsContainer.setAttribute('aria-busy', 'false');
        }
    });

    appModuleComponentRequests.push(projectsDetailRequest);
}

// Return to the same project list without losing its filters or keyboard position.
function projects_back() {
    projectsDetailSequence++;

    if (projectsDetailRequest && projectsDetailRequest.readyState !== 4) {
        projectsDetailRequest.abort();
    }

    document.getElementById('projectsDetailView').hidden = true;
    document.getElementById('projectsListView').hidden = false;
    document.getElementById('projectsDetailContainer').setAttribute('aria-busy', 'false');
    document.title = 'Projects | Task Monitoring';

    if (projectsLastFocusedElement && projectsLastFocusedElement.isConnected) {
        projectsLastFocusedElement.focus({ preventScroll: true });
    }
}

// Refresh task tabs, visible rows, and completion totals using only the preview content.
function projects_tasks_filter() {
    var projectsPanel = document.querySelector('.projects-tasks-panel');
    var projectsStatus = projectsPanel.getAttribute('data-projects-task-filter');
    var projectsCounts = { all: 0, pending: 0, ongoing: 0, complete: 0, late: 0 };
    var projectsVisible = 0;

    projectsPanel.querySelectorAll('[data-projects-task-status]').forEach(function (row) {
        var projectsTaskStatus = row.getAttribute('data-projects-task-status');

        projectsCounts.all++;
        projectsCounts[projectsTaskStatus]++;
        row.hidden = projectsStatus !== 'all' && projectsTaskStatus !== projectsStatus;

        if (!row.hidden) {
            projectsVisible++;
        }
    });

    projectsPanel.querySelectorAll('[data-projects-task-tab]').forEach(function (button) {
        var projectsTabStatus = button.getAttribute('data-projects-task-tab');
        var projectsSelected = projectsTabStatus === projectsStatus;

        button.classList.toggle('is-active', projectsSelected);
        button.setAttribute('aria-pressed', String(projectsSelected));
        button.querySelector('[data-projects-tab-count]').textContent = projectsCounts[projectsTabStatus];
    });

    var projectsMessages = {
        all: 'No tasks for now',
        pending: 'No pending Task for now',
        ongoing: 'No ongoing Task for now',
        complete: '',
        late: 'No late tasks'
    };
    var projectsEmpty = document.getElementById('projectsTaskEmpty');

    projectsPanel.classList.toggle('is-status-filtered', projectsStatus !== 'all');
    projectsPanel.querySelector('.projects-task-table-scroll').hidden = projectsVisible === 0;
    projectsEmpty.textContent = projectsMessages[projectsStatus];
    projectsEmpty.hidden = projectsVisible !== 0 || projectsStatus === 'complete';
    projectsPanel.querySelector('[data-projects-task-count]').textContent = projectsCounts.all;
    projectsPanel.querySelector('[data-projects-task-progress]').textContent = projectsCounts.complete + ' of ' + projectsCounts.all + ' tasks complete';
    projectsPanel.querySelector('[data-projects-task-results]').textContent = projectsVisible + (projectsVisible === 1 ? ' task' : ' tasks');
}

// Preview task completion after confirmation; no database request is made.
function projects_complete_task(projectsRow) {
    if (!projectsRow.isConnected || document.getElementById('projectsDetailView').hidden) {
        return;
    }

    var projectsCheckbox = projectsRow.querySelector('[data-projects-task-complete]');

    projectsCheckbox.checked = true;
    projectsCheckbox.disabled = true;
    projectsRow.classList.add('is-completing');

    window.setTimeout(function () {
        if (!projectsRow.isConnected || document.getElementById('projectsDetailView').hidden) {
            return;
        }

        projectsRow.setAttribute('data-projects-task-status', 'complete');
        projectsRow.querySelector('.projects-task-due').textContent = 'Completed';
        projectsRow.querySelector('.projects-task-status').textContent = 'Complete';
        projectsCheckbox.setAttribute('aria-label', 'Completed: ' + projectsRow.querySelector('.projects-task-title').textContent);
        projectsRow.classList.remove('is-completing');
        projects_tasks_filter();

        if (document.activeElement === document.body || projectsRow.contains(document.activeElement)) {
            document.querySelector('[data-projects-task-tab][aria-pressed="true"]').focus();
        }
    }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 220);
}
