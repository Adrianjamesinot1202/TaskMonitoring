<?php
declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/check_session.php';
require_once dirname(__DIR__, 3) . '/config/connection.php';

header('Content-Type: text/html; charset=utf-8');

try {
    $conn = task_monitoring_database_connection();
    $stmt = $conn->prepare("
        SELECT full_name, first_name, middle_name, last_name, birth_date, username, avatar_url
        FROM public.dbprofile
        WHERE user_id = ?
    ");
    $stmt->execute([$taskMonitoringUserID]);
    $profile = $stmt->fetch() ?: [];
    $appAvatarUrl = auth_profile_avatar_url(auth_profile_avatar_path($profile['avatar_url'] ?? null, $taskMonitoringUserID));
    $firstName = $profile['first_name'] ?? '';
    $middleName = $profile['middle_name'] ?? '';
    $lastName = $profile['last_name'] ?? '';
    $legacyName = trim((string)($profile['full_name'] ?? ''));
    $reviewName = false;

    if ($firstName === '' && $middleName === '' && $lastName === '' && $legacyName !== '') {
        $parts = preg_split('/\s+/u', $legacyName, -1, PREG_SPLIT_NO_EMPTY);
        $firstName = array_shift($parts) ?? '';
        $lastName = array_pop($parts) ?? '';
        $middleName = implode(' ', $parts);
        $reviewName = true;
    }
    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
} catch (Throwable $e) {
    app_handle_exception($e);
}
?>
<div class="app-profile-picture-field">
    <div class="app-profile-picture-preview" id="appProfilePicturePreview">
        <?php require dirname(__DIR__) . '/profile-avatar.php'; ?>
    </div>
    <div class="app-profile-picture-controls">
        <label for="appProfilePicture" class="task-monitoring-secondary-button app-profile-upload-button">Choose picture</label>
        <input
            class="task-monitoring-visually-hidden"
            id="appProfilePicture"
            name="ProfilePicture"
            type="file"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            aria-describedby="appProfilePictureHint"
        >
        <input type="hidden" id="appProfileRemovePicture" name="RemovePicture" value="0">
        <button type="button" class="app-profile-remove-picture" id="appProfileRemoveButton" <?php echo $appAvatarUrl === '' ? 'hidden' : ''; ?>>Remove</button>
        <p id="appProfilePictureHint">JPG, PNG or WebP. Max 5 MB.</p>
        <p class="app-profile-file-name" id="appProfileFileName"></p>
    </div>
</div>
<div class="task-monitoring-field">
    <label for="appProfileFirstName">First name <span>*</span></label>
    <input
        id="appProfileFirstName"
        name="FirstName"
        type="text"
        maxlength="100"
        autocomplete="given-name"
        placeholder="First name"
        value="<?php echo htmlspecialchars($firstName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
        required
    >
    <?php if ($reviewName) { ?>
        <p class="task-monitoring-field-hint">Review your name fields before saving.</p>
    <?php } ?>
</div>
<div class="task-monitoring-form-row">
    <div class="task-monitoring-field">
        <label for="appProfileMiddleName">Middle name</label>
        <input
            id="appProfileMiddleName"
            name="MiddleName"
            type="text"
            maxlength="100"
            autocomplete="additional-name"
            placeholder="Middle name"
            value="<?php echo htmlspecialchars($middleName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
        >
    </div>
    <div class="task-monitoring-field">
        <label for="appProfileLastName">Last name</label>
        <input
            id="appProfileLastName"
            name="LastName"
            type="text"
            maxlength="100"
            autocomplete="family-name"
            placeholder="Last name"
            value="<?php echo htmlspecialchars($lastName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
        >
    </div>
</div>
<div class="task-monitoring-field">
    <label for="appProfileBirthDate">Birthdate</label>
    <input
        id="appProfileBirthDate"
        name="BirthDate"
        type="date"
        autocomplete="bday"
        max="<?php echo $today; ?>"
        value="<?php echo htmlspecialchars($profile['birth_date'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
    >
</div>
<div class="task-monitoring-field">
    <label for="appProfileUsername">Username</label>
    <input
        id="appProfileUsername"
        name="Username"
        type="text"
        maxlength="30"
        autocomplete="username"
        placeholder="Choose a username"
        value="<?php echo htmlspecialchars($profile['username'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
    >
</div>
