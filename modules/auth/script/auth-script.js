//===================================================================================================
// BIND EVENTS
//===================================================================================================

bindEvent('submit.auth', '[data-auth-form]', function () {
    auth_submit(this);
});

$(document).ready(function () {
    if (document.getElementById('authLoginForm') && window.location.hash) {
        auth_confirmation_notice();
    }
});

bindEvent('click.authPasswordVisibility', '[data-auth-toggle]', function () {
    auth_toggle_password(this);
});

bindEvent('input.authPasswordConfirmation', '[data-auth-password], [data-auth-confirm]', function () {
    this.form.querySelector('[data-auth-confirm]').setCustomValidity('');
});

//===================================================================================================
// SHARED FUNCTIONS
//===================================================================================================

function auth_toggle_password(button) {
    var passwordInput = document.getElementById(button.getAttribute('data-auth-toggle'));
    var showPassword = passwordInput.type === 'password';

    passwordInput.type = showPassword ? 'text' : 'password';
    button.textContent = showPassword ? 'Hide' : 'Show';
    button.setAttribute('aria-pressed', showPassword ? 'true' : 'false');
    button.setAttribute('aria-label', (showPassword ? 'Hide ' : 'Show ') + passwordInput.labels[0].textContent.toLowerCase());
}

//===================================================================================================
// ALL FUNCTIONS RELATED TO AUTH
//===================================================================================================

/** Clear the email confirmation fragment. Only password login creates a PHP session here. */
function auth_confirmation_notice() {
    var params = new URLSearchParams(window.location.hash.slice(1));
    if (!params.has('access_token') && !params.has('error')) {
        return;
    }

    window.history.replaceState(null, '', window.location.pathname);
    if (params.has('error')) {
        showMessage('This email link is invalid or has expired.', 'warning');
    } else {
        showToast('You can now log in with your email and password.', 'info');
    }
}

/** Submit authentication and password recovery forms through their respective actions. */
function auth_submit(form) {
    var operation = form.getAttribute('data-auth-form');
    var passwordInput = form.querySelector('[data-auth-password]');
    var confirmationInput = form.querySelector('[data-auth-confirm]');

    if (confirmationInput) {
        confirmationInput.setCustomValidity(passwordInput.value === confirmationInput.value ? '' : 'Passwords do not match.');
    }

    if (!form.reportValidity()) {
        return;
    }

    if (['login', 'signup', 'forgot-password', 'reset-password'].indexOf(operation) === -1) {
        return;
    }

    var submit = form.querySelector('[type="submit"]');
    if (submit.disabled) {
        return;
    }

    submit.disabled = true;
    startProcessLoader();
    $.ajax({
        url: form.action,
        type: 'POST',
        data: $(form).serialize(),
        dataType: 'json'
    }).done(function (response) {
        handleAjaxResponse(response, function (result) {
            if (result.data && (result.data.confirmEmail || result.data.recoveryEmail || result.data.resetComplete)) {
                form.reset();
                form.hidden = true;
                document.getElementById('authTitle').textContent = result.data.resetComplete ? 'Password updated' : 'Check your email';
                document.querySelector('.auth-heading p').textContent = result.msg;
                return;
            }
            window.location.replace('../../index.php');
        }, 'select');
    }).fail(handleAjaxError).always(function () {
        submit.disabled = false;
    });
}
