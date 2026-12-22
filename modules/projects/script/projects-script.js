//===================================================================================================
// MODULE VARIABLES
//===================================================================================================

var projectsDetailRequest = null;
var projectsListRequest = null;
var projectsDetailSequence = 0;
var projectsPendingSelection = null;
var projectsMutationPending = false;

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
    projects_open_requested(this.getAttribute('data-projects-open'));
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

bindEvent('click.projectsNew', '[data-projects-new]', function () {
    projects_open_editor(false);
});

bindEvent('click.projectsEdit', '[data-projects-edit]', function () {
    projects_open_editor(true);
});

bindEvent('click.projectsClose', '[data-projects-close]', function () {
    projects_confirm_close('projectsModal');
});

bindEvent('click.projectsCloseMember', '[data-projects-member-close]', function () {
    projects_confirm_close('projectsMemberModal');
});

bindEvent('submit.projectsSave', '#projectsForm', function () {
    if (projectsMutationPending || !this.reportValidity()) return;
    var data = $(this).serialize();
    showConfirm({
        title: 'Save project?',
        msg: 'Save the project details?',
        confirmText: 'Save project',
        keepParentVisible: true,
        onConfirm: function () {
            projects_submit_action('save_project.php', data, function (response) {
                app_modal_hide(document.getElementById('projectsModal'));
                projects_open_requested(response.data.ProjectID, true);
            }, 'save');
        }
    });
});

bindEvent('click.projectsDelete', '#btnDeleteProject', function () {
    var id = document.getElementById('projectsFormID').value;
    showConfirm({
        danger: true,
        title: 'Delete project?',
        msg: 'The project and its collaborator access will be removed. Its tasks will be kept as personal tasks.',
        confirmText: 'Delete project',
        keepParentVisible: true,
        onConfirm: function () {
            projects_submit_action('delete_project.php', { ProjectID: id }, function () {
                app_modal_hide(document.getElementById('projectsModal'));
                projects_back();
            }, 'delete');
        }
    });
});

bindEvent('click.projectsAddTask', '[data-projects-add-task]', function () {
    tasks_open_add(null, projects_selected_id());
});

bindEvent('click.projectsAddMember', '[data-projects-add-member]', function () {
    var form = document.getElementById('projectsMemberForm');
    form.reset();
    document.getElementById('projectsMemberProjectID').value = projects_selected_id();
    app_modal_show(document.getElementById('projectsMemberModal'));
});

bindEvent('submit.projectsSaveMember', '#projectsMemberForm', function () {
    if (projectsMutationPending || !this.reportValidity()) return;
    var data = $(this).serialize();
    showConfirm({
        title: 'Save collaborator access?',
        msg: 'Grant this registered user the selected project access.',
        confirmText: 'Save access',
        keepParentVisible: true,
        onConfirm: function () {
            projects_submit_action('add_collaborator.php', data, function () {
                app_modal_hide(document.getElementById('projectsMemberModal'));
                projects_refresh_detail();
            }, 'save');
        }
    });
});

bindEvent('click.projectsRemoveMember', '[data-projects-remove-member]', function () {
    var userID = this.getAttribute('data-projects-remove-member');
    var projectID = projects_selected_id();
    showConfirm({
        danger: true,
        title: 'Remove collaborator?',
        msg: 'This user will lose access to the project.',
        confirmText: 'Remove',
        onConfirm: function () {
            projects_submit_action('remove_collaborator.php', { ProjectID: projectID, UserID: userID }, projects_refresh_detail, 'delete');
        }
    });
});

//===================================================================================================
// ALL FUNCTIONS RELATED TO PROJECTS
//===================================================================================================

// Load the project list when the shared shell opens this module.
function projects_init() {
    var pendingID = projectsPendingSelection;
    projectsPendingSelection = null;
    return projects_summary().done(function () {
        if (pendingID && document.getElementById('projectsDetailView')) {
            projects_open(pendingID);
        }
    });
}

// Request the project list and finish the shared module loading sequence.
function projects_summary() {
    var container = document.getElementById('projectsSummaryContainer');
    if (projectsListRequest && projectsListRequest.readyState !== 4) {
        projectsListRequest.abort();
    }
    $(container).html(loading('Loading projects...'));
    projectsListRequest = $.post('modules/projects/components/ProjectList_Summary.php', {}, function (html) {
        if (!container.isConnected) return;
        $(container).html(html);

        var projectsRows = Array.from(document.querySelectorAll('[data-projects-row]'));

        document.querySelectorAll('[data-projects-metric]').forEach(function (metric) {
            var projectsStatus = metric.getAttribute('data-projects-metric');

            metric.textContent = projectsRows.filter(function (row) {
                return projectsStatus === 'total' || row.getAttribute('data-projects-state') === projectsStatus;
            }).length;
        });

        projects_filter();
    }).fail(function (xhr, status, error) {
        if (status === 'abort' || !container.isConnected) {
            return;
        }

        $(container).text('Unable to load projects. Please refresh the page to try again.');
        handleAjaxError(xhr, status, error);
    }).always(function () {
        if (container.isConnected) app_module_component_ready('projectsSummaryContainer');
    });
    appModuleComponentRequests.push(projectsListRequest);
    return projectsListRequest;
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
    var projectCount = document.querySelectorAll('[data-projects-row]').length;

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
    document.getElementById('projectsEmptyTitle').textContent = projectCount ? 'No matching projects' : 'No projects yet';
    document.getElementById('projectsEmptyText').textContent = projectCount ? 'Try another name or change the status filter.' : 'Create a project to organize your tasks.';
    document.getElementById('btnProjectsReset').hidden = !projectCount;
    document.getElementById('btnProjectsEmptyNew').hidden = Boolean(projectCount);
    document.getElementById('projectsResults').textContent = projectsVisible + (projectsVisible === 1 ? ' project' : ' projects');
}

// Open a project from the project list or the dashboard.
function projects_open_requested(projectsID, refresh) {
    if (document.getElementById('projectsDetailView')) {
        var view = document.getElementById('projectsDetailView');
        projects_open(projectsID, refresh && !view.hidden && projects_selected_id() === String(projectsID));
    } else {
        projectsPendingSelection = projectsID;
        app_module_load('projects', true);
    }
}

// Open the selected project and preserve its current task filter during refreshes.
function projects_open(projectsID, refresh) {
    var projectsContainer = document.getElementById('projectsDetailContainer');
    var projectsSequence = ++projectsDetailSequence;
    var panel = projectsContainer.querySelector('.projects-tasks-panel');
    var previousFilter = refresh && panel ? panel.getAttribute('data-projects-task-filter') : 'all';

    if (projectsDetailRequest && projectsDetailRequest.readyState !== 4) {
        projectsDetailRequest.abort();
    }

    document.getElementById('projectsListView').hidden = true;
    document.getElementById('projectsDetailView').hidden = false;
    document.getElementById('projectsDetailView').setAttribute('data-projects-selected', projectsID);
    document.getElementById('projectsDetailError').hidden = true;
    if (!refresh) document.getElementById('btnProjectsBack').focus({ preventScroll: true });
    projectsContainer.setAttribute('aria-busy', 'true');
    projectsContainer.innerHTML = loading('Opening project...');

    projectsDetailRequest = $.post('modules/projects/components/Project_Details.php', { ProjectID: projectsID }, function (html) {
        if (projectsSequence !== projectsDetailSequence || !projectsContainer.isConnected) {
            return;
        }

        $(projectsContainer).html(html);
        projectsContainer.querySelector('.projects-tasks-panel').setAttribute('data-projects-task-filter', previousFilter);
        projects_tasks_filter();
        document.title = document.getElementById('projectsDetailTitle').textContent + ' | Projects | Task Monitoring';
        if (!refresh) document.getElementById('projectsDetailTitle').focus({ preventScroll: true });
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
    var projectID = projects_selected_id();
    var container = document.getElementById('projectsSummaryContainer');
    projectsDetailSequence++;

    if (projectsDetailRequest && projectsDetailRequest.readyState !== 4) {
        projectsDetailRequest.abort();
    }

    document.getElementById('projectsDetailView').hidden = true;
    document.getElementById('projectsListView').hidden = false;
    document.getElementById('projectsDetailContainer').setAttribute('aria-busy', 'false');
    document.title = 'Projects | Task Monitoring';
    projects_summary().done(function () {
        if (!container.isConnected) return;
        var button = container.querySelector('[data-projects-open="' + projectID + '"]');
        if (button) button.focus({ preventScroll: true });
    });
}

// Refresh task tabs, visible rows, and completion totals.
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

/** Return the project selected in the detail view. */
function projects_selected_id() {
    var view = document.getElementById('projectsDetailView');
    return view ? view.getAttribute('data-projects-selected') : null;
}

/** Reload the current project after updating a task or collaborator. */
function projects_refresh_detail() {
    var id = projects_selected_id();
    if (id && !document.getElementById('projectsDetailView').hidden) {
        projects_open(id, true);
    }
}

/** Open the shared editor for a new project or fill it from the current detail. */
function projects_open_editor(edit) {
    var form = document.getElementById('projectsForm');
    form.reset();
    var detail = edit ? document.querySelector('[data-projects-detail]') : null;
    document.getElementById('projectsFormID').value = detail ? detail.getAttribute('data-projects-detail') : '0';
    document.getElementById('projectsModalTitle').textContent = detail ? 'Edit project' : 'New project';
    document.getElementById('btnDeleteProject').hidden = !detail;
    if (detail) {
        document.getElementById('projectsFormTitle').value = detail.dataset.title;
        document.getElementById('projectsFormDescription').value = detail.dataset.description;
        document.getElementById('projectsFormCategory').value = detail.dataset.category;
        document.getElementById('projectsFormDueDate').value = detail.dataset.dueDate;
        document.getElementById('projectsFormStatus').value = detail.dataset.projectStatus;
    }
    app_modal_show(document.getElementById('projectsModal')).then(function () {
        document.getElementById('projectsFormTitle').focus();
    });
}

/** Ask the user to discard the open project or collaborator form. */
function projects_confirm_close(modalID) {
    if (projectsMutationPending) return;
    showConfirm({
        danger: true,
        title: 'Discard changes?',
        msg: 'Discard the changes in this form?',
        confirmText: 'Discard',
        keepParentVisible: true,
        onConfirm: function () {
            app_modal_hide(document.getElementById(modalID));
        }
    });
}

/** Submit a project action through the shared loader and response notifications. */
function projects_submit_action(action, data, onSuccess, actionType) {
    if (projectsMutationPending) return;
    projectsMutationPending = true;
    startProcessLoader();
    $.ajax({
        url: 'modules/projects/actions/' + action,
        type: 'POST',
        data: data,
        dataType: 'json',
        timeout: 20000
    }).done(function (response) {
        handleAjaxResponse(response, onSuccess, actionType);
    }).fail(handleAjaxError).always(function () {
        projectsMutationPending = false;
    });
}
