<?php
require_once __DIR__ . '/Includes/dbcon.php';

$tables = ['admin' => 'tbladmin', 'teacher' => 'tblclassteacher'];
$type  = (string)($_GET['type']  ?? $_POST['type']  ?? '');
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$msg = '';
$valid = false;
$rec = null;

if (isset($tables[$type]) && preg_match('/^[0-9a-f]{64}$/', $token)) {
    $rec = db_one($conn, "SELECT * FROM tblpasswordreset WHERE userType = ? AND tokenHash = ? AND expiresAt > NOW() LIMIT 1",
                  'ss', [$type, hash('sha256', $token)]);
    $valid = (bool)$rec;
}

if ($valid && isset($_POST['reset'])) {
    $pw1 = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $pw2 = isset($_POST['confirm'])  && is_string($_POST['confirm'])  ? $_POST['confirm']  : '';
    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $msg = alert_html('danger', 'Your form expired. Please reload the page and try again.');
    } elseif ($pw1 !== $pw2) {
        $msg = alert_html('danger', 'The two passwords do not match.');
    } elseif (($err = password_policy_error($pw1)) !== '') {
        $msg = alert_html('danger', $err);
    } else {
        $table = $tables[$type];
        db_exec($conn, "UPDATE $table SET password = ? WHERE Id = ?", 'si', [password_hash($pw1, PASSWORD_DEFAULT), (int)$rec['userId']]);
        db_exec($conn, "DELETE FROM tblpasswordreset WHERE userType = ? AND userId = ?", 'si', [$type, (int)$rec['userId']]);
        redirect('index.php?reset=1');
    }
}

auth_start('Reset password', 'Choose a new password');
echo $msg;
if (!$valid) {
    echo alert_html('danger', 'This reset link is invalid or has expired.');
    echo '<div class="text-center"><a href="forgotPassword.php">Request a new link</a></div>';
} else {
?>
<form method="post" action="resetPassword.php">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="type" value="<?php echo e($type); ?>">
    <input type="hidden" name="token" value="<?php echo e($token); ?>">
    <div class="form-group">
        <label for="password">New password</label>
        <input type="password" id="password" name="password" class="form-control" required minlength="8" autocomplete="new-password" autofocus>
        <small class="form-text text-muted">At least 8 characters, with a letter and a number.</small>
    </div>
    <div class="form-group">
        <label for="confirm">Confirm new password</label>
        <input type="password" id="confirm" name="confirm" class="form-control" required minlength="8" autocomplete="new-password">
    </div>
    <button type="submit" name="reset" value="1" class="btn btn-primary btn-block">Save new password</button>
</form>
<?php
}
echo '<hr><div class="text-center"><a class="small" href="index.php">Back to sign in</a></div>';
auth_end();
