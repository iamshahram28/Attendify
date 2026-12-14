<?php
require_once __DIR__ . '/Includes/dbcon.php';

// Brand-new installation (no administrator yet): go to the first-run setup page.
if ((int)db_value($conn, "SELECT COUNT(*) FROM tbladmin") === 0) { redirect('setup.php'); }

$map = role_map();
$loginMsg = '';
$userType = 'Administrator';

// Already signed in? Go straight to the dashboard.
if (isset($_SESSION['userId'], $_SESSION['role'])) {
    $mine = role_by_session($_SESSION['role']);
    if ($mine) { redirect($mine[3]); }
}

if (isset($_GET['expired'])) { $loginMsg = alert_html('warning', 'Your session expired. Please sign in again.'); }
if (isset($_GET['reset']))   { $loginMsg = alert_html('success', 'Password changed. You can now sign in.'); }
if (isset($_GET['setup']))   { $loginMsg = alert_html('success', 'Administrator created. Sign in with the email and password you just chose.'); }

if (isset($_POST['login'])) {
    $userType = post_str('userType', 30);
    $username = post_str('username', 100);
    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $loginMsg = alert_html('danger', 'Your form expired. Please try again.');
    } elseif (login_blocked($conn, $username)) {
        $loginMsg = alert_html('danger', 'Too many failed attempts for this account. Please wait 15 minutes and try again.');
    } else {
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $ok = false;

        if (isset($map[$userType]) && $username !== '' && $password !== '') {
            list($table, $col, $role, $dest) = $map[$userType]; // values come from a fixed whitelist
            $row = db_one($conn, "SELECT * FROM $table WHERE $col = ? LIMIT 1", 's', [$username]);

            if ($row && check_password($password, $row['password'])) {
                $ok = true;
                if (password_is_legacy($row['password'])) { // silently upgrade old MD5 / plain-text passwords
                    db_exec($conn, "UPDATE $table SET password = ? WHERE Id = ?", 'si', [password_hash($password, PASSWORD_DEFAULT), (int)$row['Id']]);
                }
                session_regenerate_id(true);
                $_SESSION['userId'] = (int)$row['Id'];
                $_SESSION['role']   = $role;
                $_SESSION['LAST'] = time();
                login_clear($conn, $username);
                redirect($dest);
            }
        }
        if (!$ok) {
            login_fail($conn, $username);
            $loginMsg = alert_html('danger', 'Invalid username or password.');
        }
    }
}

auth_start('Sign in', 'Sign in to your account');
echo $loginMsg;
?>
<form method="post" action="index.php">
    <?php echo csrf_field(); ?>
    <div class="form-group">
        <label for="userType">Sign in as</label>
        <select id="userType" name="userType" class="form-control" required>
            <?php foreach (array_keys($map) as $label): ?>
                <option value="<?php echo e($label); ?>"<?php echo $label === $userType ? ' selected' : ''; ?>><?php echo e($label); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label for="username">Email address / Admission number</label>
        <input type="text" id="username" name="username" class="form-control" required maxlength="100" autocomplete="username" autofocus>
    </div>
    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" required autocomplete="current-password">
    </div>
    <div class="form-group">
        <button type="submit" name="login" value="1" class="btn btn-primary btn-block">Sign in</button>
    </div>
</form>
<hr>
<div class="text-center">
    <a class="font-weight-bold small" href="forgotPassword.php">Forgot password? (Administrator / Teacher)</a>
</div>
<?php auth_end();
