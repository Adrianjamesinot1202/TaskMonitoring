<?php
if (!isset($appDisplayName, $appInitials)) {
    http_response_code(404);
    exit;
}
?>
<div class="app-profile-dropdown">
    <button
        class="task-monitoring-user-avatar"
        type="button"
        id="appProfileToggle"
        aria-label="Account menu: <?php echo $appDisplayName; ?>"
        aria-expanded="false"
        aria-controls="appProfileMenu"
        title="<?php echo $appDisplayName; ?>"
    >
        <?php require __DIR__ . '/profile-avatar.php'; ?>
    </button>
    <div class="app-profile-menu" id="appProfileMenu" hidden>
        <div class="app-profile-menu-heading">
            <strong data-app-profile-name><?php echo $appDisplayName; ?></strong>
        </div>
        <button class="app-profile-menu-item" type="button" id="appProfileEdit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="7" r="3"></circle>
                <path d="M5 20v-2a7 7 0 0 1 14 0v2"></path>
            </svg>
            Update profile
        </button>
        <button class="app-profile-menu-item app-profile-menu-logout" type="button" id="appLogout">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5M9 12h12m-5-5 5 5-5 5"></path>
            </svg>
            Log out
        </button>
    </div>
</div>
