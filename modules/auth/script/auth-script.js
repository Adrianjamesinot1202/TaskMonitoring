//===================================================================================================
// BIND EVENTS
//===================================================================================================

bindEvent('submit.authPreview', '[data-auth-form]', function () {
    auth_submit_preview(this);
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

function auth_submit_preview(form) {
    var passwordInput = form.querySelector('[data-auth-password]');
    var confirmationInput = form.querySelector('[data-auth-confirm]');

    if (confirmationInput) {
        confirmationInput.setCustomValidity(passwordInput.value === confirmationInput.value ? '' : 'Passwords do not match.');
    }

    if (!form.reportValidity()) {
        return;
    }

    showToast('Design preview only. Authentication will be connected later.', 'info');
}
