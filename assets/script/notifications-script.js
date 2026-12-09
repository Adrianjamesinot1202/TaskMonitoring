//===================================================================================================
// MODULE VARIABLES
//===================================================================================================

var appToastTimer = null;
var appMessageContext = null;

//===================================================================================================
// BIND EVENTS
//===================================================================================================

bindEvent('click.appMessageClose', '[data-app-message-close]', function () {
    closeMessage();
});

//===================================================================================================
// SHARED NOTIFICATION FUNCTIONS
//===================================================================================================

/** Display a short-lived status notification using the shared toast container. */
function showToast(message, type) {
    var toast = document.getElementById('appToast');
    var toastMessage = document.getElementById('appToastMessage');
    var toastMark = document.getElementById('appToastMark');
    var marks = { success: '✓', warning: '!', error: '×', info: 'i' };

    if (!toast || !toastMessage || !toastMark) {
        return;
    }

    type = Object.prototype.hasOwnProperty.call(marks, type) ? type : 'info';
    window.clearTimeout(appToastTimer);
    toast.setAttribute('data-toast-type', type);
    toastMessage.textContent = String(message || '');
    toastMark.textContent = marks[type];
    toast.classList.add('is-visible');

    appToastTimer = window.setTimeout(function () {
        toast.classList.remove('is-visible');
    }, type === 'error' || type === 'warning' ? 6000 : 3200);
}

/**
 * Display a warning or error in the shared acknowledgement modal using plain text.
 * Keep the underlying form intact and dismiss the process loader before acknowledgement.
 */
function showMessage(message, type = 'warning', title = '') {
    var dialog = document.getElementById('appMessageDialog');

    if (!dialog) {
        showToast(message, type);
        return;
    }

    var isWarning = type === 'warning';

    if (appModalRequested !== dialog || !appMessageContext) {
        appMessageContext = {
            parent: appModalRequested,
            focus: window.appProcessLoaderLastFocusedElement || document.activeElement,
            sequence: appModalSequence
        };
    }

    if (typeof window.endProcessLoader === 'function') {
        window.endProcessLoader(0);
    }

    document.getElementById('appMessageTitle').textContent = title || (
        isWarning ? 'Check your input' : 'Unable to complete action'
    );
    document.getElementById('appMessageText').textContent = String(message || 'Please try again.');
    dialog.setAttribute('data-message-type', isWarning ? 'warning' : 'error');

    app_modal_show(dialog).then(function () {
        if (appModalRequested === dialog) {
            dialog.querySelector('[data-app-message-close]').focus();
        }
    });
}

/** Close the message modal and return focus to the visible control that opened it. */
function closeMessage(restoreParent = true) {
    var dialog = document.getElementById('appMessageDialog');
    var context = appMessageContext;
    appMessageContext = null;

    if (!dialog) {
        return;
    }

    return app_modal_hide(dialog).then(function () {
        if (!restoreParent || !context || context.sequence !== appModalSequence) {
            return;
        }

        var restore = context.parent ? app_modal_show(context.parent) : Promise.resolve();

        return restore.then(function () {
            if (context.sequence === appModalSequence && context.focus && context.focus.isConnected
                && !context.focus.closest('[inert], .modal:not(.show)')) {
                context.focus.focus({ preventScroll: true });
            }
        });
    });
}

/** Route successful AJAX responses to toasts and validation/error responses to the message modal. */
function handleAjaxResponse(response, onSuccess, actionType, modalSelector) {
    var parsedResponse;
    var successMessages = {
        save: 'Record saved successfully.',
        update: 'Record updated successfully.',
        delete: 'Record deleted successfully.',
        post: 'Record posted successfully.',
        send: 'Sent successfully.',
        approve: 'Approved successfully.',
        reject: 'Rejected successfully.'
    };

    try {
        try {
            parsedResponse = typeof response === 'string' ? JSON.parse(response) : response;
        } catch (parseError) {
            parsedResponse = null;
        }

        var isSuccess = parsedResponse && parsedResponse.status === 'success';

        if (isSuccess) {
            if (typeof onSuccess === 'function') {
                onSuccess(parsedResponse);
            }

            if (String(actionType || 'save').toLowerCase() !== 'select') {
                showToast(parsedResponse.msg || successMessages[actionType] || successMessages.save, 'success');
            }

            return;
        }

        if (modalSelector) {
            $(modalSelector).each(function () {
                if (window.bootstrap && window.bootstrap.Modal) {
                    var modalInstance = window.bootstrap.Modal.getInstance(this);

                    if (modalInstance) {
                        modalInstance.hide();
                    }
                }

                this.classList.remove('is-open');
                this.setAttribute('aria-hidden', 'true');
            });
            document.body.style.overflow = '';
        }

        if (typeof response === 'string' && /<!doctype|<html|<script/i.test(response)
            && typeof window.AlertSessionExpired === 'function') {
            window.AlertSessionExpired();
            return;
        }

        var message = parsedResponse && typeof parsedResponse.msg === 'string'
            ? parsedResponse.msg
            : 'Unable to read the server response. Please try again.';
        showMessage(
            message,
            parsedResponse && parsedResponse.status === 'warning' ? 'warning' : 'error',
            parsedResponse && typeof parsedResponse.title === 'string' ? parsedResponse.title : ''
        );
    } finally {
        if (typeof window.endProcessLoader === 'function') {
            window.endProcessLoader();
        }
    }
}

/** Display failed requests in the message modal while silently ignoring intentional aborts. */
function handleAjaxError(xhr, status, error) {
    try {
        if (status === 'abort') {
            return;
        }

        var response = xhr && xhr.responseJSON;
        var responseText = xhr && typeof xhr.responseText === 'string' ? xhr.responseText : '';

        if (!response && responseText) {
            try {
                response = JSON.parse(responseText);
            } catch (parseError) {
                response = null;
            }
        }

        if (/<!doctype|<html|<script/i.test(responseText) && typeof window.AlertSessionExpired === 'function') {
            window.AlertSessionExpired();
            return;
        }

        if (response && typeof response.msg === 'string') {
            showMessage(
                response.msg,
                response.status === 'warning' ? 'warning' : 'error',
                typeof response.title === 'string' ? response.title : ''
            );
        } else {
            showMessage(
                status === 'timeout'
                    ? 'The request timed out. Please try again.'
                    : 'Unable to complete the request. Please try again.',
                'error'
            );
        }
    } finally {
        if (typeof window.endProcessLoader === 'function') {
            window.endProcessLoader();
        }
    }
}
