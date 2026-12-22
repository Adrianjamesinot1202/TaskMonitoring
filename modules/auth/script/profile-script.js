//===================================================================================================
// MODULE VARIABLES
//===================================================================================================

var authProfileRequest = null;
var authProfileOriginal = '';
var authProfileSaving = false;
var authProfilePreviewURL = '';
var authProfileOriginalPicture = '';

//===================================================================================================
// BIND EVENTS
//===================================================================================================

bindEvent('click.authProfileToggle', '#appProfileToggle', function () {
    var menu = document.getElementById('appProfileMenu');
    menu.hidden = !menu.hidden;
    this.setAttribute('aria-expanded', String(!menu.hidden));
});

bindEvent('click.authProfileOutside', 'body', function (event) {
    if (!$(event.target).closest('.app-profile-dropdown').length) {
        auth_profile_menu_close();
    }
});

bindEvent('focusin.authProfileOutside', 'body', function (event) {
    if (!$(event.target).closest('.app-profile-dropdown').length) {
        auth_profile_menu_close();
    }
});

bindEvent('keydown.authProfileMenu', '.app-profile-dropdown', function (event) {
    if (event.key === 'Escape' && !document.getElementById('appProfileMenu').hidden) {
        event.preventDefault();
        auth_profile_menu_close(true);
    }
});

bindEvent('click.authProfileEdit', '#appProfileEdit', function () {
    auth_profile_menu_close(true);
    auth_profile_open();
});

bindEvent('click.authProfileClose', '[data-app-profile-close]', function () {
    auth_profile_request_close();
});

bindEvent('change.authProfilePicture', '#appProfilePicture', function () {
    auth_profile_preview_picture(this);
});

bindEvent('click.authProfileRemovePicture', '#appProfileRemoveButton', function () {
    auth_profile_remove_picture();
});

document.addEventListener('error', function (event) {
    if (event.target.matches && event.target.matches('[data-app-avatar-image]')) {
        event.target.hidden = true;
    }
}, true);

bindEvent('submit.authProfileSave', '#appProfileForm', function () {
    if (authProfileSaving || document.getElementById('appProfileSave').disabled || !this.reportValidity()) {
        return;
    }
    showConfirm({
        title: 'Update profile',
        msg: 'Save these changes to your profile?',
        confirmText: 'Save changes',
        keepParentVisible: true,
        onConfirm: auth_profile_save
    });
});

//===================================================================================================
// SHARED FUNCTIONS
//===================================================================================================

/** Close the account menu and optionally return focus to its button. */
function auth_profile_menu_close(restoreFocus) {
    var menu = document.getElementById('appProfileMenu');
    var button = document.getElementById('appProfileToggle');

    if (!menu || !button || menu.hidden) {
        return;
    }
    menu.hidden = true;
    button.setAttribute('aria-expanded', 'false');
    if (restoreFocus) {
        button.focus();
    }
}

/** Update the visible user name and initials using the response from the server. */
function auth_profile_apply(profile) {
    $('[data-app-profile-name]').text(profile.FullName);
    $('[data-app-profile-greeting]').text('Good day, ' + profile.FullName);
    $('[data-app-avatar-initials]').text(profile.Initials);
    $('#appProfileToggle').attr({
        title: profile.FullName,
        'aria-label': 'Account menu: ' + profile.FullName
    });
    document.querySelectorAll('#appProfileToggle [data-app-avatar-image], .task-monitoring-assignee-avatar [data-app-avatar-image]').forEach(function (image) {
        auth_profile_set_image(image, profile.AvatarUrl);
    });
}

/** Display a picture, or reveal the initials beneath it when there is no picture. */
function auth_profile_set_image(image, url) {
    if (url) {
        image.src = url;
        image.hidden = false;
    } else {
        image.hidden = true;
        image.removeAttribute('src');
    }
}

/** Release the temporary browser URL used for an unsaved picture preview. */
function auth_profile_release_preview() {
    if (authProfilePreviewURL) {
        URL.revokeObjectURL(authProfilePreviewURL);
        authProfilePreviewURL = '';
    }
}

/** Preview a selected picture before the user saves the profile. */
function auth_profile_preview_picture(input) {
    auth_profile_release_preview();
    var file = input.files[0];
    var image = document.querySelector('#appProfilePicturePreview [data-app-avatar-image]');

    if (file && (file.size > 5 * 1024 * 1024 || !/\.(jpe?g|png|webp)$/i.test(file.name))) {
        input.value = '';
        file = null;
        showMessage('Choose a JPG, PNG or WebP picture up to 5 MB.', 'warning');
    }

    if (file) {
        $('#appProfileRemovePicture').val('0');
        authProfilePreviewURL = URL.createObjectURL(file);
        auth_profile_set_image(image, authProfilePreviewURL);
        $('#appProfileFileName').text(file.name);
        $('#appProfileRemoveButton').prop('hidden', false);
    } else {
        var removed = $('#appProfileRemovePicture').val() === '1';
        auth_profile_set_image(image, removed ? '' : authProfileOriginalPicture);
        $('#appProfileFileName').text('');
        $('#appProfileRemoveButton').prop('hidden', removed || !authProfileOriginalPicture);
    }
}

/** Mark a picture for removal when the profile is saved. */
function auth_profile_remove_picture() {
    auth_profile_release_preview();
    $('#appProfilePicture').val('');
    $('#appProfileRemovePicture').val(authProfileOriginalPicture ? '1' : '0');
    auth_profile_set_image(document.querySelector('#appProfilePicturePreview [data-app-avatar-image]'), '');
    $('#appProfileFileName').text('');
    $('#appProfileRemoveButton').prop('hidden', true);
}

//===================================================================================================
// ALL FUNCTIONS RELATED TO PROFILE
//===================================================================================================

/** Fetch the signed-in user's current profile into the shared modal. */
function auth_profile_open() {
    var modal = document.getElementById('appProfileModal');
    var fields = $('#appProfileFields');

    if (authProfileRequest) {
        authProfileRequest.abort();
    }
    auth_profile_release_preview();
    authProfileOriginal = '';
    authProfileOriginalPicture = '';
    $('#appProfileSave').prop('disabled', true);
    fields.html(loading('Loading profile...'));
    app_modal_show(modal);

    authProfileRequest = $.post('modules/auth/components/Profile_Details.php', {}, function (html) {
        if (appModalRequested !== modal) {
            return;
        }
        fields.html(html);
        authProfileOriginal = $('#appProfileForm').serialize();
        authProfileOriginalPicture = $('#appProfilePicturePreview [data-app-avatar-image]').attr('src') || '';
        $('#appProfileSave').prop('disabled', false);
    }).fail(function (xhr, status, error) {
        if (status !== 'abort' && appModalRequested === modal) {
            fields.text('Unable to load your profile.');
            handleAjaxError(xhr, status, error);
        }
    });
}

/** Ask before closing an edited profile form. */
function auth_profile_request_close() {
    if (authProfileSaving) {
        return;
    }
    var fileInput = document.getElementById('appProfilePicture');
    if (authProfileOriginal !== '' && ($('#appProfileForm').serialize() !== authProfileOriginal
        || (fileInput && fileInput.files.length))) {
        showConfirm({
            title: 'Discard changes?',
            msg: 'Your unsaved profile changes will be lost.',
            confirmText: 'Discard',
            keepParentVisible: true,
            onConfirm: auth_profile_close
        });
        return;
    }
    auth_profile_close();
}

/** Close the shared profile modal and cancel any unfinished detail request. */
function auth_profile_close() {
    if (authProfileRequest) {
        authProfileRequest.abort();
    }
    auth_profile_release_preview();
    app_modal_hide(document.getElementById('appProfileModal')).then(function () {
        $('#appProfileToggle').trigger('focus');
    });
}

/** Save profile changes and refresh the account name in the current module. */
function auth_profile_save() {
    if (authProfileSaving) {
        return;
    }

    authProfileSaving = true;
    $('#appProfileSave').prop('disabled', true);
    startProcessLoader();

    $.ajax({
        url: 'modules/auth/actions/update_profile.php',
        type: 'POST',
        data: new FormData(document.getElementById('appProfileForm')),
        processData: false,
        contentType: false,
        dataType: 'json'
    }).done(function (response) {
        handleAjaxResponse(response, function (result) {
            auth_profile_apply(result.data);
            auth_profile_close();
        }, 'update');
    }).fail(handleAjaxError).always(function () {
        authProfileSaving = false;
        $('#appProfileSave').prop('disabled', false);
    });
}
