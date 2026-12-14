<?php
require_once __DIR__ . '/Includes/dbcon.php';

$msg = '';
$devLink = '';
// Students have no email address on file, so they ask an administrator for a reset.
$types = ['admin' => ['tbladmin', 'Administrator'], 'teacher' => ['tblclassteacher', 'Teacher']];

if (isset($_POST['submit'])) {
    $type  = post_str('userType', 10);
    $email = post_str('email', 100);
    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $msg = alert_html('danger', 'Your form expired. Please try again.');
    } elseif (login_blocked($conn, $email)) {
        $msg = alert_html('danger', 'Too many requests. Please wait 15 minutes and try again.');
    } else {
        login_fail($conn, $email); // counted, so this form cannot be used to spam an address

        if (isset($types[$type]) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $table = $types[$type][0];
            $user = db_one($conn, "SELECT Id, firstName FROM $table WHERE emailAddress = ? LIMIT 1", 's', [$email]);
            if ($user) {
                $token = bin2hex(random_bytes(32));
                db_exec($conn, "DELETE FROM tblpasswordreset WHERE expiresAt < NOW() OR (userType = ? AND userId = ?)", 'si', [$type, (int)$user['Id']]);
                // Expiry is computed by the database so it always agrees with NOW() in the reset check.
                db_exec($conn, "INSERT INTO tblpasswordreset (userType, userId, tokenHash, expiresAt) VALUES (?, ?, ?, NOW() + INTERVAL 1 HOUR)",
                        'sis', [$type, (int)$user['Id'], hash('sha256', $token)]);
                $link = app_base_url() . '/resetPassword.php?type=' . urlencode($type) . '&token=' . $token;

                $body = "Hello " . $user['firstName'] . ",\r\n\r\nUse the link below to choose a new password (valid for 1 hour):\r\n" . $link
                      . "\r\n\r\nIf you did not ask for this, ignore this email.";
                @mail($email, APP_NAME . ' - password reset', $body, 'From: ' . MAIL_FROM);

                // Shown on screen only to someone using the server itself (localhost), never to remote visitors.
                if (SHOW_RESET_LINK_ON_SCREEN && is_local_request()) { $devLink = $link; }
            }
        }
        // Same answer whether or not the account exists, so the form cannot be used to find valid emails.
        $msg = alert_html('success', 'If that account exists, a password reset link has been sent.');
    }
}

auth_start('Forgot password', 'Forgot your password?');
echo $msg;
if ($devLink !== '') {
    echo '<div class="alert alert-info small">Local mode - email is not configured, so use this link: <a href="' . e($devLink) . '">Reset my password</a></div>';
}
?>
<p class="text-muted small text-center">Enter the email address on your account and we will send you a reset link. Students should ask an administrator to reset their password.</p>
<form method="post" action="forgotPassword.php">
    <?php echo csrf_field(); ?>
    <div class="form-group">
        <label for="userType">Account type</label>
        <select id="userType" name="userType" class="form-control" required>
            <?php foreach ($types as $key => $t): ?>
                <option value="<?php echo e($key); ?>"><?php echo e($t[1]); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" class="form-control" required maxlength="100" autocomplete="email" autofocus>
    </div>
    <button type="submit" name="submit" value="1" class="btn btn-primary btn-block">Send reset link</button>
</form>
<hr>
<div class="text-center"><a class="small" href="index.php">Back to sign in</a></div>
<?php auth_end();
