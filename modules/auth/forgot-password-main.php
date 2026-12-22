<?php
declare(strict_types=1);

require_once __DIR__ . '/auth-helpers.php';

$authCsrfToken = auth_guest_page();
header('Content-Type: text/html; charset=utf-8');
$authAssetVersion = (new DateTime())->format('YmdHis');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot password | Task Monitor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400..800&amp;display=swap">
    <link rel="stylesheet" href="../../assets/vendor/bootstrap/bootstrap-modal.min.css">
    <link rel="stylesheet" href="../../assets/style/app-style.css?v=<?php echo $authAssetVersion; ?>">
    <link rel="stylesheet" href="style/auth-style.css?v=<?php echo $authAssetVersion; ?>">
    <script defer src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script defer src="../../assets/vendor/bootstrap/bootstrap.min.js"></script>
    <script defer src="../../assets/script/app-script.js?v=<?php echo $authAssetVersion; ?>"></script>
    <script defer src="../../assets/script/notifications-script.js?v=<?php echo $authAssetVersion; ?>"></script>
    <script defer src="script/auth-script.js?v=<?php echo $authAssetVersion; ?>"></script>
</head>
<body class="auth-page">
    <main class="auth-layout">
        <a class="auth-brand" href="login-main.php">Task Monitor</a>
        <section class="auth-card" aria-labelledby="authTitle">
            <header class="auth-heading">
                <h1 id="authTitle">Forgot password?</h1>
                <p>Enter your email to request a reset link.</p>
            </header>
            <?php if (($_GET['expired'] ?? '') === '1') { ?>
                <p class="auth-recovery-notice" role="alert">Request a new reset link and open it in the same browser.</p>
            <?php } ?>
            <form class="auth-form" id="authForgotPasswordForm" method="post" action="actions/forgot_password.php" data-auth-form="forgot-password">
                <input type="hidden" name="csrf_token" value="<?php echo $authCsrfToken; ?>">
                <div class="auth-field">
                    <label for="authEmail">Email address</label>
                    <input id="authEmail" name="Email" type="email" placeholder="you@example.com" maxlength="254" autocomplete="email" required>
                </div>
                <button class="task-monitoring-primary-button auth-submit" type="submit">Send reset link</button>
            </form>
            <p class="auth-footer"><a href="login-main.php">&larr; Back to login</a></p>
        </section>
        <noscript><p class="auth-script-notice">Enable JavaScript to continue.</p></noscript>
    </main>
    <div class="app-process-loader" id="loadingOverlay" role="status" aria-live="polite" aria-atomic="true" tabindex="-1" hidden>
        <div class="app-module-loader-content">
            <span class="app-module-loader-spinner" aria-hidden="true"></span>
            <p>Processing...</p>
        </div>
    </div>
    <div
        class="modal fade app-shared-modal"
        id="appMessageDialog"
        tabindex="-1"
        aria-hidden="true"
        aria-labelledby="appMessageTitle"
        aria-describedby="appMessageText"
        data-bs-backdrop="static"
        data-bs-keyboard="false"
    >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content app-message-dialog">
                <h2 id="appMessageTitle">Check your input</h2>
                <p id="appMessageText"></p>
                <div class="app-message-actions">
                    <button
                        class="task-monitoring-primary-button"
                        type="button"
                        data-app-message-close
                    >
                        OK
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="app-toast" id="appToast" role="status" aria-live="polite" aria-atomic="true">
        <span class="app-toast-mark" id="appToastMark" aria-hidden="true"></span>
        <p id="appToastMessage"></p>
    </div>
</body>
</html>
