<?php
declare(strict_types=1);

require_once __DIR__ . '/auth-helpers.php';

$authCsrfToken = auth_guest_page();
header('Content-Type: text/html; charset=utf-8');
$authAssetVersion = (new DateTime())->format('YmdHis');
$authToday = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up | Task Monitor</title>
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
    <main class="auth-layout auth-layout-signup">
        <a class="auth-brand" href="login-main.php">Task Monitor</a>
        <section class="auth-card" aria-labelledby="authTitle">
            <header class="auth-heading">
                <h1 id="authTitle">Create your account</h1>
                <p>Confirm your email to finish registration.</p>
            </header>
            <form class="auth-form" id="authSignupForm" method="post" action="actions/signup.php" data-auth-form="signup">
                <input type="hidden" name="csrf_token" value="<?php echo $authCsrfToken; ?>">
                <div class="auth-field-row">
                    <div class="auth-field">
                        <label for="authFirstName">First name <span aria-hidden="true">*</span></label>
                        <input id="authFirstName" name="FirstName" type="text" placeholder="First name" maxlength="100" autocomplete="given-name" required>
                    </div>
                    <div class="auth-field">
                        <label for="authMiddleName">Middle name</label>
                        <input id="authMiddleName" name="MiddleName" type="text" placeholder="Optional" maxlength="100" autocomplete="additional-name">
                    </div>
                </div>
                <div class="auth-field-row">
                    <div class="auth-field">
                        <label for="authLastName">Last name</label>
                        <input id="authLastName" name="LastName" type="text" placeholder="Last name" maxlength="100" autocomplete="family-name">
                    </div>
                    <div class="auth-field">
                        <label for="authBirthDate">Birthdate</label>
                        <input id="authBirthDate" name="BirthDate" type="date" autocomplete="bday" max="<?php echo $authToday; ?>">
                    </div>
                </div>
                <div class="auth-field">
                    <label for="authUsername">Username</label>
                    <input id="authUsername" name="Username" type="text" placeholder="Optional" maxlength="30" autocomplete="off">
                </div>
                <div class="auth-field">
                    <label for="authEmail">Email address</label>
                    <input id="authEmail" name="Email" type="email" placeholder="you@example.com" maxlength="254" autocomplete="email" required>
                </div>
                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="authPassword">Password</label>
                        <button class="auth-password-toggle" type="button" data-auth-toggle="authPassword" aria-controls="authPassword" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    <input id="authPassword" name="Password" type="password" placeholder="Create a password" minlength="8" autocomplete="new-password" aria-describedby="authPasswordHint" data-auth-password required>
                    <p class="auth-field-hint" id="authPasswordHint">Use at least 8 characters.</p>
                </div>
                <div class="auth-field">
                    <div class="auth-label-row">
                        <label for="authConfirmPassword">Confirm password</label>
                        <button class="auth-password-toggle" type="button" data-auth-toggle="authConfirmPassword" aria-controls="authConfirmPassword" aria-label="Show confirm password" aria-pressed="false">Show</button>
                    </div>
                    <input id="authConfirmPassword" name="ConfirmPassword" type="password" placeholder="Enter your password again" minlength="8" autocomplete="new-password" data-auth-confirm required>
                </div>
                <button class="task-monitoring-primary-button auth-submit" type="submit">Create account</button>
            </form>
            <p class="auth-footer">Already have an account? <a href="login-main.php">Log in</a></p>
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
