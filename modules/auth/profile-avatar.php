<?php
if (!isset($appInitials, $appAvatarUrl)) {
    http_response_code(404);
    exit;
}
?>
<span data-app-avatar-initials><?php echo $appInitials; ?></span>
<img
    class="app-avatar-image"
    data-app-avatar-image
    alt=""
    <?php if ($appAvatarUrl !== '') { ?>
        src="<?php echo htmlspecialchars($appAvatarUrl, ENT_QUOTES, 'UTF-8'); ?>"
    <?php } else { ?>
        hidden
    <?php } ?>
>
