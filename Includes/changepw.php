<?php
/* Change-password page shared by all three portals (each portal's changePassword.php includes this). */
$statusMsg = '';
$tbl = role_by_session($_SESSION['role'])[0];

if (isset($_POST['change'])) {
    csrf_require_post();
    $cur  = isset($_POST['current'])  && is_string($_POST['current'])  ? $_POST['current']  : '';
    $new  = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $conf = isset($_POST['confirm'])  && is_string($_POST['confirm'])  ? $_POST['confirm']  : '';
    $u = db_one($conn, "SELECT password FROM $tbl WHERE Id = ?", 'i', [(int)$_SESSION['userId']]);

    if (!$u || !check_password($cur, $u['password'])) {
        $statusMsg = alert_html('danger', 'Your current password is incorrect.');
    } elseif ($new !== $conf) {
        $statusMsg = alert_html('danger', 'The new passwords do not match.');
    } elseif (($err = password_policy_error($new)) !== '') {
        $statusMsg = alert_html('danger', $err);
    } elseif ($new === $cur) {
        $statusMsg = alert_html('danger', 'The new password must be different from the current one.');
    } elseif (db_exec($conn, "UPDATE $tbl SET password = ? WHERE Id = ?", 'si', [password_hash($new, PASSWORD_DEFAULT), (int)$_SESSION['userId']]) !== false) {
        session_regenerate_id(true);
        $statusMsg = alert_html('success', 'Password changed successfully.');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

//------------------------CHANGE E-MAIL (administrator only)------------------------
$emailMsg = '';
$isAdmin  = ($_SESSION['role'] === 'admin');
if ($isAdmin && isset($_POST['changeEmail'])) {
    csrf_require_post();
    $newEmail = post_str('newEmail', 100);
    $cur2 = isset($_POST['currentForEmail']) && is_string($_POST['currentForEmail']) ? $_POST['currentForEmail'] : '';
    $u = db_one($conn, "SELECT password FROM tbladmin WHERE Id = ?", 'i', [(int)$_SESSION['userId']]);
    if (!$u || !check_password($cur2, $u['password'])) {
        $emailMsg = alert_html('danger', 'Your current password is incorrect.');
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $emailMsg = alert_html('danger', 'Please enter a valid email address.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tbladmin WHERE emailAddress = ? AND Id <> ?", 'si', [$newEmail, (int)$_SESSION['userId']]) > 0) {
        $emailMsg = alert_html('danger', 'Another administrator already uses that email address.');
    } elseif (db_exec($conn, "UPDATE tbladmin SET emailAddress = ? WHERE Id = ?", 'si', [$newEmail, (int)$_SESSION['userId']]) !== false) {
        $emailMsg = alert_html('success', 'Email address changed. Use it the next time you sign in.');
    } else {
        $emailMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}
$curEmail = $isAdmin ? (string)db_value($conn, "SELECT emailAddress FROM tbladmin WHERE Id = ?", 'i', [(int)$_SESSION['userId']]) : '';

portal_start('Change Password');
?>
<div class="row">
  <div class="col-lg-6">
    <div class="card mb-4">
      <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Change your password</h6></div>
      <div class="card-body">
        <?php echo $statusMsg; ?>
        <form method="post" action="changePassword.php">
          <?php echo csrf_field(); ?>
          <div class="form-group">
            <label for="current">Current password</label>
            <input type="password" id="current" name="current" class="form-control" required autocomplete="current-password">
          </div>
          <div class="form-group">
            <label for="password">New password</label>
            <input type="password" id="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
            <small class="form-text text-muted">At least 8 characters, with a letter and a number.</small>
          </div>
          <div class="form-group">
            <label for="confirm">Confirm new password</label>
            <input type="password" id="confirm" name="confirm" class="form-control" required minlength="8" autocomplete="new-password">
          </div>
          <button type="submit" name="change" value="1" class="btn btn-primary">Change password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php if ($isAdmin): ?>
<div class="row">
  <div class="col-lg-6">
    <div class="card mb-4">
      <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Change your sign-in email</h6></div>
      <div class="card-body">
        <?php echo $emailMsg; ?>
        <form method="post" action="changePassword.php">
          <?php echo csrf_field(); ?>
          <div class="form-group">
            <label for="newEmail">Email address</label>
            <input type="email" id="newEmail" name="newEmail" class="form-control" value="<?php echo e($curEmail); ?>" required maxlength="100" autocomplete="email">
          </div>
          <div class="form-group">
            <label for="currentForEmail">Current password</label>
            <input type="password" id="currentForEmail" name="currentForEmail" class="form-control" required autocomplete="current-password">
          </div>
          <button type="submit" name="changeEmail" value="1" class="btn btn-primary">Change email</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php portal_end();
