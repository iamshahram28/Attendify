<?php
// First-run page: creates the first administrator. It is only available while no administrator exists.
require_once __DIR__ . '/Includes/dbcon.php';

if ((int)db_value($conn, "SELECT COUNT(*) FROM tbladmin") > 0) { redirect('index.php'); }

$msg = '';
$in = ['firstName' => '', 'lastName' => '', 'email' => ''];

if (isset($_POST['create'])) {
    $in['firstName'] = post_str('firstName', 50);
    $in['lastName']  = post_str('lastName', 50);
    $in['email']     = post_str('email', 100);
    $pw1 = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $pw2 = isset($_POST['confirm'])  && is_string($_POST['confirm'])  ? $_POST['confirm']  : '';

    if (!csrf_valid($_POST['csrf'] ?? '')) {
        $msg = alert_html('danger', 'Your form expired. Please try again.');
    } elseif ($in['firstName'] === '' || $in['lastName'] === '') {
        $msg = alert_html('danger', 'Please enter your first and last name.');
    } elseif (!filter_var($in['email'], FILTER_VALIDATE_EMAIL)) {
        $msg = alert_html('danger', 'Please enter a valid email address.');
    } elseif ($pw1 !== $pw2) {
        $msg = alert_html('danger', 'The two passwords do not match.');
    } elseif (($err = password_policy_error($pw1)) !== '') {
        $msg = alert_html('danger', $err);
    } else {
        // Inserts only while the table is still empty, so two people cannot both create an administrator.
        $n = db_exec($conn, "INSERT INTO tbladmin (firstName, lastName, emailAddress, password)
                             SELECT ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tbladmin)",
                     'ssss', [$in['firstName'], $in['lastName'], $in['email'], password_hash($pw1, PASSWORD_DEFAULT)]);
        if ($n > 0) { redirect('index.php?setup=1'); }
        $msg = ($n === false) ? alert_html('danger', 'An error occurred. Please try again.') : alert_html('warning', 'An administrator already exists. Please sign in.');
    }
}

auth_start('Set up', 'Welcome! Create the administrator account');
echo $msg;
?>
<p class="text-muted small text-center">This is the first run. The administrator manages classes, subjects, teachers and students.</p>
<form method="post" action="setup.php" autocomplete="off">
    <?php echo csrf_field(); ?>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="firstName">First name</label>
            <input type="text" id="firstName" name="firstName" class="form-control" value="<?php echo e($in['firstName']); ?>" required maxlength="50" autofocus>
        </div>
        <div class="form-group col-md-6">
            <label for="lastName">Last name</label>
            <input type="text" id="lastName" name="lastName" class="form-control" value="<?php echo e($in['lastName']); ?>" required maxlength="50">
        </div>
    </div>
    <div class="form-group">
        <label for="email">Email address (your sign-in name)</label>
        <input type="email" id="email" name="email" class="form-control" value="<?php echo e($in['email']); ?>" required maxlength="100">
    </div>
    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
        <small class="form-text text-muted">At least 8 characters, with a letter and a number.</small>
    </div>
    <div class="form-group">
        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" class="form-control" required minlength="8" autocomplete="new-password">
    </div>
    <button type="submit" name="create" value="1" class="btn btn-primary btn-block">Create administrator</button>
</form>
<?php auth_end();
