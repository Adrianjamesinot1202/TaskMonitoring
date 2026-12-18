//===================================================================================================
// MODULE VARIABLES
//===================================================================================================

var appModuleFiles = {
    dashboard: 'modules/dashboard/dashboard-main.php',
    projects: 'modules/projects/projects-main.php',
    tasks: 'modules/tasks/tasks-main.php',
    calendar: 'modules/calendar/calendar-main.php'
};
var appModuleNames = { dashboard: 'Dashboard', projects: 'Projects', tasks: 'Tasks', calendar: 'Calendar' };
var appModuleActive = '';
var appModuleRequested = '';
var appModuleNavigationPending = false;
var appModuleLoadingPage = false;
var appModuleRequest = null;
var appModuleComponentRequests = [];
var appModuleSequence = 0;
var appModuleLoaderGuardTimer = null;
var appModuleLoaderHideTimer = null;
var appProcessLoaderSequence = 0;
var appProcessLoaderInertElements = [];
var appProcessLoaderLastFocusedElement = null;
var appModalQueue = Promise.resolve();
var appModalRequested = null;
var appModalSequence = 0;
var appConfirmContext = null;

// Shared delegated event binding for module scripts.
if (typeof window.bindEvent !== 'function') {
    window.bindEvent = function (eventName, selector, callback) {
        $(document).off(eventName, selector).on(eventName, selector, function (event) {
            if (event.type === 'submit') {
                event.preventDefault();
            }

            return callback.call(this, event);
        });
    };
}

//===================================================================================================
// BIND EVENTS
//===================================================================================================

if (typeof window.jQuery === 'function') {
    if (document.getElementById('appModuleContent')) {
        $.ajaxPrefilter(function (options, originalOptions, xhr) {
            if (!options.crossDomain && options.type.toUpperCase() === 'POST') {
                xhr.setRequestHeader('X-CSRF-Token', $('meta[name="csrf-token"]').attr('content'));
            }
        });

        $(document).on('ajaxError.appSession', function (event, xhr) {
            if (xhr.status === 401) {
                window.location.replace('modules/auth/login-main.php');
            }
        });

        $(window).on('pageshow.appSession', function (event) {
            if (event.originalEvent.persisted) {
                window.location.reload();
            }
        });
    }

    bindEvent('click.appLogout', '#appLogout', function () {
        app_logout();
    });

    $(document).ready(function () {
        if (document.getElementById('appModuleContent')) {
            app_module_load(app_module_from_location(), false);
        }
    });

    bindEvent('click.appModuleNavigation', '[data-module-link]', function (event) {
        app_module_navigate(this, event);
    });

    bindEvent('click.appModuleRetry', '[data-module-retry]', function () {
        app_module_load(appModuleRequested, true);
    });

    bindEvent('click.appConfirmCancel', '[data-app-confirm-cancel]', function () {
        app_confirm_close(false);
    });

    bindEvent('click.appConfirmAccept', '[data-app-confirm-accept]', function () {
        app_confirm_close(true);
    });

    bindEvent('click.appConfirmOverlay', '#appConfirmOverlay', function (event) {
        app_confirm_attention(event);
    });

    bindEvent('keydown.appConfirmOverlay', '#appConfirmOverlay', function (event) {
        if (event.key === 'Escape') {
            event.preventDefault();
            app_confirm_attention(event);
        }
    });

    bindEvent('animationend.appConfirmOverlay', '#appConfirmOverlay', function (event) {
        if (event.target !== this) {
            return;
        }

        if (event.originalEvent.animationName === 'appConfirmEnter') {
            this.classList.remove('is-opening');
        } else if (event.originalEvent.animationName === 'appConfirmAttention') {
            this.classList.remove('is-pulsing');
        }
    });

    $(window).on('popstate.appModuleNavigation hashchange.appModuleNavigation', function () {
        if (!document.getElementById('appModuleContent')) {
            return;
        }

        var moduleName = app_module_from_location();

        if (moduleName === appModuleRequested && (appModuleNavigationPending || appModuleLoadingPage)) {
            return;
        }

        app_module_load(moduleName, false);
    });
}

//===================================================================================================
// SHARED FUNCTIONS
//===================================================================================================

/** End the current session and leave the workspace. */
function app_logout() {
    startProcessLoader();
    $.post('modules/auth/actions/logout.php', {}).done(function (response) {
        handleAjaxResponse(response, function () {
            window.location.replace('modules/auth/login-main.php');
        }, 'select');
    }).fail(handleAjaxError);
}

/** Wait for Bootstrap's transition to finish before another modal uses its backdrop or focus trap. */
function app_modal_transition(modal, visible) {
    if (!modal || modal.classList.contains('show') === visible) {
        return Promise.resolve();
    }

    return new Promise(function (resolve) {
        $(modal).one(visible ? 'shown.bs.modal' : 'hidden.bs.modal', function () {
            resolve();
        });

        var instance = bootstrap.Modal.getOrCreateInstance(modal);

        if (visible) {
            instance.show();
        } else {
            instance.hide();
        }
    });
}

/** Show one Bootstrap modal at a time, retaining the hidden form's existing DOM and values. */
function app_modal_show(modal) {
    var sequence = appModalSequence;
    appModalRequested = modal;

    appModalQueue = appModalQueue.then(function () {
        if (sequence !== appModalSequence || appModalRequested !== modal) {
            return;
        }

        var current = document.querySelector('.modal.show');

        if (current === modal) {
            return;
        }

        return app_modal_transition(current, false).then(function () {
            if (sequence === appModalSequence && appModalRequested === modal) {
                return app_modal_transition(modal, true);
            }
        });
    });

    return appModalQueue;
}

/** Hide a Bootstrap modal after any pending show/hide transition has completed. */
function app_modal_hide(modal) {
    var sequence = appModalSequence;

    if (appModalRequested === modal) {
        appModalRequested = null;
    }

    appModalQueue = appModalQueue.then(function () {
        if (sequence === appModalSequence) {
            return app_modal_transition(modal, false);
        }
    });

    return appModalQueue;
}

/** Give outside-click feedback for a confirmation layered above an open task form. */
function app_confirm_attention(event) {
    var overlay = document.getElementById('appConfirmOverlay');

    if (overlay.classList.contains('is-opening') || overlay.classList.contains('is-closing')) {
        return;
    }

    if (event.type === 'click') {
        if (event.target !== overlay) {
            return;
        }

        var bounds = overlay.getBoundingClientRect();

        if (event.clientX >= bounds.left && event.clientX <= bounds.right
            && event.clientY >= bounds.top && event.clientY <= bounds.bottom) {
            return;
        }
    }

    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        overlay.classList.remove('is-pulsing');
        void overlay.offsetWidth;
        overlay.classList.add('is-pulsing');
    }
}

/** Close a confirmation, optionally restore its form, then run the accepted action once. */
function app_confirm_close(accepted) {
    var context = appConfirmContext;
    appConfirmContext = null;

    if (!context) {
        return;
    }

    if (context.overlay) {
        var overlay = document.getElementById('appConfirmOverlay');
        var content = overlay.querySelector('.app-confirm-dialog');

        overlay.classList.remove('is-opening', 'is-pulsing');
        overlay.classList.add('is-closing');

        // Keep the dialog modal until its panel and backdrop have finished fading out.
        var closing = Promise.all(overlay.getAnimations().map(function (animation) {
            return animation.finished.catch(function () {});
        })).then(function () {
            overlay.close();
            overlay.classList.remove('is-closing');
            document.querySelector('#appConfirmDialog .modal-dialog').appendChild(content);

            if (context.sequence !== appModalSequence) {
                return;
            }

            if (context.focus && context.focus.isConnected && !context.focus.closest('[inert]')) {
                context.focus.focus({ preventScroll: true });
            }

            if (accepted && typeof context.callback === 'function') {
                context.callback();
            }
        });

        appModalQueue = appModalQueue.then(function () {
            return closing;
        });

        return closing;
    }

    app_modal_hide(document.getElementById('appConfirmDialog')).then(function () {
        if (context.sequence !== appModalSequence) {
            return;
        }

        var restore = context.parent && (!accepted || context.restoreOnConfirm)
            ? app_modal_show(context.parent)
            : Promise.resolve();

        restore.then(function () {
            if (context.sequence !== appModalSequence) {
                return;
            }

            if (context.focus && context.focus.isConnected
                && !context.focus.closest('[inert], .modal:not(.show)')) {
                context.focus.focus({ preventScroll: true });
            }

            if (accepted && typeof context.callback === 'function') {
                context.callback();
            }
        });
    });
}

/**
 * Return spinner HTML for a component waiting for an AJAX response.
 * The optional message is inserted as text so it cannot inject HTML.
 */
function loading(message = 'Loading...') {
    var loader = document.createElement('div');
    var spinner = document.createElement('span');
    var caption = document.createElement('p');

    loader.className = 'app-component-loader';
    loader.setAttribute('role', 'status');
    loader.setAttribute('aria-live', 'polite');
    spinner.className = 'app-module-loader-spinner';
    spinner.setAttribute('aria-hidden', 'true');
    caption.textContent = String(message);
    loader.appendChild(spinner);
    loader.appendChild(caption);

    return loader.outerHTML;
}

/**
 * Show the shared loadingOverlay before a save, update, or delete request.
 * Prevent scrolling and background interaction until endProcessLoader() finishes.
 */
function startProcessLoader() {
    var loader = document.getElementById('loadingOverlay');

    if (!loader) {
        return;
    }

    appProcessLoaderSequence++;

    if (loader.hidden) {
        appProcessLoaderLastFocusedElement = document.activeElement;
    }

    Array.prototype.forEach.call(document.body.children, function (element) {
        if (element !== loader && element.id !== 'appToast' && element.id !== 'appMessageDialog'
            && !element.hasAttribute('inert')
            && !/^(SCRIPT|STYLE|LINK|TEMPLATE)$/.test(element.tagName)) {
            element.setAttribute('inert', '');
            appProcessLoaderInertElements.push(element);
        }
    });

    loader.hidden = false;
    loader.style.display = 'flex';
    document.body.classList.add('loading-active');
    loader.focus({ preventScroll: true });
}

/**
 * Hide the process overlay after delay milliseconds (1000 by default).
 * Restore background interaction, scrolling, and the previously focused control.
 * Ignore an old completion timer if another process has since started.
 */
function endProcessLoader(delay = 1000) {
    var loader = document.getElementById('loadingOverlay');

    if (!loader || loader.hidden) {
        return;
    }

    var sequence = appProcessLoaderSequence;
    var wait = typeof delay === 'number' && Number.isFinite(delay) ? Math.max(0, delay) : 1000;

    window.setTimeout(function () {
        if (sequence !== appProcessLoaderSequence || loader.hidden) {
            return;
        }

        var restoreFocus = document.activeElement === loader || document.activeElement === document.body;

        loader.hidden = true;
        loader.style.display = 'none';
        document.body.classList.remove('loading-active');
        appProcessLoaderInertElements.forEach(function (element) {
            element.removeAttribute('inert');
        });
        appProcessLoaderInertElements = [];

        if (restoreFocus && appProcessLoaderLastFocusedElement
            && appProcessLoaderLastFocusedElement.isConnected
            && !appProcessLoaderLastFocusedElement.closest('[inert], .modal:not(.show)')) {
            appProcessLoaderLastFocusedElement.focus({ preventScroll: true });
        }

        appProcessLoaderLastFocusedElement = null;
    }, wait);
}

/** Show a reusable confirmation with optional button labels and a callback for acceptance. */
function showConfirm(opts) {
    var dialog = document.getElementById('appConfirmDialog');
    if (!dialog) {
        return;
    }
    opts = opts || {};
    var overlay = document.getElementById('appConfirmOverlay');
    var keepParent = Boolean(opts.keepParentVisible && appModalRequested && overlay);

    if (!appConfirmContext || (keepParent ? !overlay.open : appModalRequested !== dialog)) {
        appConfirmContext = {
            parent: appModalRequested,
            focus: document.activeElement,
            sequence: appModalSequence,
            overlay: keepParent
        };
    }

    if (keepParent) {
        overlay.appendChild(dialog.querySelector('.app-confirm-dialog') || overlay.firstElementChild);
        dialog = overlay;
    }

    document.getElementById('appConfirmTitle').textContent = opts.title || 'Confirm Action';
    document.getElementById('appConfirmMessage').textContent = opts.msg || 'Are you sure you want to continue?';
    document.getElementById('appConfirmAccept').textContent = opts.confirmText || (opts.danger ? 'Delete' : 'Confirm');
    dialog.querySelector('[data-app-confirm-cancel]').textContent = opts.cancelText || 'Cancel';
    dialog.classList.toggle('is-danger', Boolean(opts.danger));
    appConfirmContext.callback = opts.onConfirm;
    appConfirmContext.restoreOnConfirm = opts.restoreOnConfirm !== false;

    if (keepParent) {
        if (!dialog.open) {
            dialog.classList.remove('is-closing', 'is-pulsing');
            dialog.classList.toggle('is-opening', !window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            dialog.showModal();
        }

        dialog.querySelector('[data-app-confirm-cancel]').focus();
        return;
    }

    app_modal_show(dialog).then(function () {
        if (appModalRequested === dialog) {
            dialog.querySelector('[data-app-confirm-cancel]').focus();
        }
    });
}

function app_module_from_location() {
    var moduleName = window.location.hash.slice(1);

    return Object.prototype.hasOwnProperty.call(appModuleFiles, moduleName) ? moduleName : 'dashboard';
}

function app_module_loader_show(message) {
    var loader = document.getElementById('appModuleLoader');
    var content = document.getElementById('appModuleContent');

    window.clearTimeout(appModuleLoaderHideTimer);
    window.clearTimeout(appModuleLoaderGuardTimer);
    document.getElementById('appModuleLoaderText').textContent = message;
    loader.hidden = false;
    loader.classList.remove('is-finished');
    document.body.classList.add('is-module-loading');
    document.body.classList.remove('is-module-ready');
    content.inert = true;
    content.setAttribute('aria-busy', 'true');

    // The sidebar stays usable even if an individual component stalls.
    appModuleLoaderGuardTimer = window.setTimeout(app_module_loader_hide, 10000);
}

function app_module_loader_hide() {
    var loader = document.getElementById('appModuleLoader');
    var content = document.getElementById('appModuleContent');
    // Move keyboard focus after sidebar navigation, without focusing the greeting on startup.
    var focusHeading = appModuleNavigationPending && document.activeElement
        && document.activeElement.matches('[data-module-link]:focus-visible');

    window.clearTimeout(appModuleLoaderGuardTimer);
    window.clearTimeout(appModuleLoaderHideTimer);
    appModuleNavigationPending = false;
    document.body.classList.remove('is-module-loading');
    document.body.classList.add('is-module-ready');
    content.inert = false;
    content.setAttribute('aria-busy', 'false');
    loader.classList.add('is-finished');

    if (focusHeading && !appModuleLoadingPage) {
        var heading = content.querySelector('h1');

        if (heading) {
            heading.setAttribute('tabindex', '-1');
            heading.focus({ preventScroll: true });
        }
    }

    appModuleLoaderHideTimer = window.setTimeout(function () {
        loader.hidden = true;
    }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 180);
}

function app_module_component_ready(containerID) {
    var content = document.getElementById('appModuleContent');
    var container = document.getElementById(containerID);

    if (!container || !container.hasAttribute('data-module-component') || container.hasAttribute('data-module-ready')) {
        return;
    }

    container.setAttribute('data-module-ready', 'true');

    if (!appModuleLoadingPage && !content.querySelector('[data-module-component]:not([data-module-ready])')) {
        app_module_loader_hide();
    }
}

function app_module_navigate(link, event) {
    if (event.isDefaultPrevented() || event.button > 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
        || link.hasAttribute('download') || (link.target && link.target !== '_self')) {
        return;
    }

    var moduleName = link.getAttribute('data-module');

    if (!Object.prototype.hasOwnProperty.call(appModuleFiles, moduleName)) {
        return;
    }

    event.preventDefault();
    app_module_load(moduleName, true);
}

function app_module_load(moduleName, updateHistory) {
    if (!Object.prototype.hasOwnProperty.call(appModuleFiles, moduleName)
        || (moduleName === appModuleActive && !appModuleNavigationPending && !appModuleLoadingPage)) {
        return;
    }

    var sequence = ++appModuleSequence;
    appModuleRequested = moduleName;
    appModuleLoadingPage = true;
    appModuleNavigationPending = true;
    document.getElementById('appModuleError').hidden = true;
    app_module_loader_show('Opening ' + appModuleNames[moduleName] + '...');

    if (appModuleRequest && appModuleRequest.readyState !== 4) {
        appModuleRequest.abort();
    }

    appModuleComponentRequests.forEach(function (request) {
        if (request && request.readyState !== 4) {
            request.abort();
        }
    });
    appModuleComponentRequests = [];

    appModalSequence++;
    app_confirm_close(false);
    if (typeof window.closeMessage === 'function') {
        window.closeMessage(false);
    }
    appModalRequested = null;
    appModalQueue = appModalQueue.then(function () {
        return app_modal_transition(document.querySelector('.modal.show'), false);
    });

    appModuleRequest = $.ajax({
        url: appModuleFiles[moduleName],
        type: 'POST',
        dataType: 'html',
        timeout: 10000
    }).done(function (html) {
        if (sequence !== appModuleSequence) {
            return;
        }

        $('#appModuleContent').html(html);
        document.body.setAttribute('data-task-page', moduleName);
        document.title = appModuleNames[moduleName] + ' | Task Monitoring';
        appModuleActive = moduleName;
        appModuleLoadingPage = false;

        document.querySelectorAll('[data-module-link]').forEach(function (link) {
            var isActive = link.getAttribute('data-module') === moduleName;

            link.classList.toggle('is-active', isActive);

            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        if (updateHistory && window.location.hash !== '#' + moduleName) {
            window.history.pushState({ module: moduleName }, '', '#' + moduleName);
        }

        window.scrollTo(0, 0);
        if (moduleName === 'projects') {
            appModuleComponentRequests = [projects_init()];
        } else if (moduleName === 'calendar') {
            calendar_init();
        } else {
            appModuleComponentRequests = [tasks_init()];

            if (moduleName === 'dashboard') {
                appModuleComponentRequests = appModuleComponentRequests.concat(dashboard_init());
            }
        }
    }).fail(function (xhr, status) {
        if (status === 'abort' || sequence !== appModuleSequence) {
            return;
        }

        appModuleLoadingPage = false;
        document.getElementById('appModuleErrorText').textContent = 'Could not open ' + appModuleNames[moduleName] + '. Please try again.';
        document.getElementById('appModuleError').hidden = false;
        app_module_loader_hide();
    });
}
