<?php
require_once __DIR__ . '/../Includes/session.php';

$statusMsg = flash_get();
$row = null;
$old = [];
$Id  = get_int('Id');
$action = $_GET['action'] ?? '';

if (isset($_POST['save']) || isset($_POST['update'])) { csrf_require_post(); }

/** Validate the submitted teacher fields; returns an error string or ''. */
function teacher_error($first, $last, $email, $phone) {
    if ($first === '' || $last === '') { return 'First name and last name are required.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { return 'Please enter a valid email address.'; }
    if (!preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) { return 'Please enter a valid phone number.'; }
    return '';
}

//------------------------SAVE------------------------
if (isset($_POST['save'])) {
    $old = $_POST;
    $firstName    = post_str('firstName', 50);
    $lastName     = post_str('lastName', 50);
    $emailAddress = post_str('emailAddress', 100);
    $phoneNo      = post_str('phoneNo', 20);

    $err = teacher_error($firstName, $lastName, $emailAddress, $phoneNo);
    if ($err !== '') {
        $statusMsg = alert_html('danger', $err);
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclassteacher WHERE emailAddress = ?", 's', [$emailAddress]) > 0) {
        $statusMsg = alert_html('danger', 'This email address already exists!');
    } else {
        $tmp = random_password();
        if (db_exec($conn,
                "INSERT INTO tblclassteacher (firstName, lastName, emailAddress, password, phoneNo, dateCreated) VALUES (?, ?, ?, ?, ?, ?)",
                'ssssss', [$firstName, $lastName, $emailAddress, password_hash($tmp, PASSWORD_DEFAULT), $phoneNo, date('Y-m-d')]) !== false) {
            $old = [];
            $statusMsg = "<div class='alert alert-success mb-3 py-2'>Teacher created. Temporary password: <b>" . e($tmp) . "</b> (shown only once - give it to the teacher). Now assign subjects on the <a href='createSubjects.php' class='alert-link'>Subjects</a> page.</div>";
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------EDIT / UPDATE------------------------
if ($Id && $action === 'edit') {
    $row = db_one($conn, "SELECT * FROM tblclassteacher WHERE Id = ?", 'i', [$Id]);
    if ($row && isset($_POST['update'])) {
        $old = $_POST;
        $firstName    = post_str('firstName', 50);
        $lastName     = post_str('lastName', 50);
        $emailAddress = post_str('emailAddress', 100);
        $phoneNo      = post_str('phoneNo', 20);

        $err = teacher_error($firstName, $lastName, $emailAddress, $phoneNo);
        if ($err !== '') {
            $statusMsg = alert_html('danger', $err);
        } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclassteacher WHERE emailAddress = ? AND Id <> ?", 'si', [$emailAddress, $Id]) > 0) {
            $statusMsg = alert_html('danger', 'This email address already exists!');
        } elseif (db_exec($conn, "UPDATE tblclassteacher SET firstName = ?, lastName = ?, emailAddress = ?, phoneNo = ? WHERE Id = ?",
                          'ssssi', [$firstName, $lastName, $emailAddress, $phoneNo, $Id]) !== false) {
            flash_set('success', 'Teacher updated successfully.');
            redirect('createClassTeacher.php');
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------DELETE------------------------
if ($Id && $action === 'delete') {
    csrf_require_get();
    if (db_value($conn, "SELECT COUNT(*) FROM tblsubjects WHERE teacherId = ?", 'i', [$Id]) > 0) {
        $statusMsg = alert_html('danger', 'This teacher still teaches subjects. Give those subjects to another teacher on the Subjects page first.');
    } elseif (db_exec($conn, "DELETE FROM tblclassteacher WHERE Id = ?", 'i', [$Id]) > 0) {
        flash_set('success', 'Teacher deleted.');
        redirect('createClassTeacher.php');
    } else {
        $statusMsg = alert_html('danger', 'Teacher not found or an error occurred.');
    }
}

//------------------------RESET PASSWORD------------------------
if ($Id && $action === 'resetpw') {
    csrf_require_get();
    $t = db_one($conn, "SELECT firstName, lastName FROM tblclassteacher WHERE Id = ?", 'i', [$Id]);
    if ($t) {
        $tmp = random_password();
        if (db_exec($conn, "UPDATE tblclassteacher SET password = ? WHERE Id = ?", 'si', [password_hash($tmp, PASSWORD_DEFAULT), $Id]) !== false) {
            $statusMsg = "<div class='alert alert-success mb-3 py-2'>New temporary password for " . e($t['firstName'] . ' ' . $t['lastName']) . ": <b>" . e($tmp) . "</b> (shown only once)</div>";
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    } else {
        $statusMsg = alert_html('danger', 'Teacher not found.');
    }
}

$f = $old ?: ($row ?: []);   // values shown in the form
portal_start('Teachers', 'Teachers');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary"><?php echo $row ? 'Edit Teacher' : 'Create Teacher'; ?></h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="firstName">First name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="firstName" name="firstName" value="<?php echo e($f['firstName'] ?? ''); ?>" maxlength="50" required>
        </div>
        <div class="col-xl-6">
          <label for="lastName">Last name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="lastName" name="lastName" value="<?php echo e($f['lastName'] ?? ''); ?>" maxlength="50" required>
        </div>
      </div>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="emailAddress">Email address <span class="text-danger">*</span></label>
          <input type="email" class="form-control" id="emailAddress" name="emailAddress" value="<?php echo e($f['emailAddress'] ?? ''); ?>" maxlength="100" required>
        </div>
        <div class="col-xl-6">
          <label for="phoneNo">Phone number <span class="text-danger">*</span></label>
          <input type="tel" class="form-control" id="phoneNo" name="phoneNo" value="<?php echo e($f['phoneNo'] ?? ''); ?>" maxlength="20" required>
        </div>
      </div>
      <?php if ($row): ?>
        <button type="submit" name="update" value="1" class="btn btn-warning">Update</button>
        <a href="createClassTeacher.php" class="btn btn-light ml-2">Cancel</a>
      <?php else: ?>
        <button type="submit" name="save" value="1" class="btn btn-primary">Save</button>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">All Teachers</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Subjects taught</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $sn = 0;
      $rs = db_result($conn, "SELECT t.Id, t.firstName, t.lastName, t.emailAddress, t.phoneNo, t.dateCreated,
                                     (SELECT COUNT(*) FROM tblsubjects s WHERE s.teacherId = t.Id) AS subjects
                              FROM tblclassteacher t ORDER BY t.firstName, t.lastName");
      while ($r = $rs->fetch_assoc()): $sn++; $tok = e(csrf_token()); $rid = (int)$r['Id']; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e($r['firstName'] . ' ' . $r['lastName']); ?></td>
          <td><?php echo e($r['emailAddress']); ?></td>
          <td><?php echo e($r['phoneNo']); ?></td>
          <td><?php echo (int)$r['subjects']; ?></td>
          <td data-order="<?php echo e($r['dateCreated']); ?>"><?php echo e(fmt_date($r['dateCreated'])); ?></td>
          <td class="row-actions">
            <a href="?action=edit&amp;Id=<?php echo $rid; ?>"><i class="fas fa-fw fa-edit"></i>Edit</a>
            <a href="?action=resetpw&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo $tok; ?>" data-confirm="Reset this teacher's password? A new temporary password will be shown."><i class="fas fa-fw fa-key"></i>Reset password</a>
            <a href="?action=delete&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo $tok; ?>" class="text-danger" data-confirm="Delete this teacher? This cannot be undone."><i class="fas fa-fw fa-trash"></i>Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
