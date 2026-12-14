<?php
require_once __DIR__ . '/../Includes/session.php';

$statusMsg = flash_get();
$row = null;
$old = [];
$Id  = get_int('Id');
$action = $_GET['action'] ?? '';

if (isset($_POST['save']) || isset($_POST['update'])) { csrf_require_post(); }

//------------------------SAVE------------------------
if (isset($_POST['save'])) {
    $old = $_POST;
    $firstName = post_str('firstName', 50);
    $lastName  = post_str('lastName', 50);
    $otherName = post_str('otherName', 50);
    $admissionNumber = post_str('admissionNumber', 30);
    $classId    = post_int('classId');
    $classArmId = post_int('classArmId');

    $err = student_error($conn, $firstName, $lastName, $admissionNumber, $classId, $classArmId);
    if ($err !== '') {
        $statusMsg = alert_html('danger', $err);
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE admissionNumber = ?", 's', [$admissionNumber]) > 0) {
        $statusMsg = alert_html('danger', 'This admission number already exists!');
    } else {
        $tmp = random_password();
        $ok = db_exec($conn,
            "INSERT INTO tblstudents (firstName, lastName, otherName, admissionNumber, password, classId, classArmId, dateCreated) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            'ssssssss', [$firstName, $lastName, $otherName, $admissionNumber, password_hash($tmp, PASSWORD_DEFAULT), (string)$classId, (string)$classArmId, date('Y-m-d')]);
        if ($ok !== false) {
            $old = [];
            $statusMsg = "<div class='alert alert-success mb-3 py-2'>Student created. Temporary password: <b>" . e($tmp) . "</b> (shown only once - give it to the student)</div>";
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------EDIT / UPDATE------------------------
if ($Id && $action === 'edit') {
    $row = db_one($conn, "SELECT * FROM tblstudents WHERE Id = ?", 'i', [$Id]);
    if ($row && isset($_POST['update'])) {
        $old = $_POST;
        $firstName = post_str('firstName', 50);
        $lastName  = post_str('lastName', 50);
        $otherName = post_str('otherName', 50);
        $admissionNumber = post_str('admissionNumber', 30);
        $classId    = post_int('classId');
        $classArmId = post_int('classArmId');

        $err = student_error($conn, $firstName, $lastName, $admissionNumber, $classId, $classArmId);
        if ($err !== '') {
            $statusMsg = alert_html('danger', $err);
        } elseif (db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE admissionNumber = ? AND Id <> ?", 'si', [$admissionNumber, $Id]) > 0) {
            $statusMsg = alert_html('danger', 'This admission number already exists!');
        } elseif (db_exec($conn,
                "UPDATE tblstudents SET firstName = ?, lastName = ?, otherName = ?, admissionNumber = ?, classId = ?, classArmId = ? WHERE Id = ?",
                'ssssssi', [$firstName, $lastName, $otherName, $admissionNumber, (string)$classId, (string)$classArmId, $Id]) !== false) {
            // Attendance history follows a renamed admission number automatically (foreign key cascade).
            flash_set('success', 'Student updated successfully.');
            redirect('createStudents.php');
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------DELETE------------------------
if ($Id && $action === 'delete') {
    csrf_require_get();
    // The student's attendance records are removed with them (foreign key cascade).
    if (db_exec($conn, "DELETE FROM tblstudents WHERE Id = ?", 'i', [$Id]) > 0) {
        flash_set('success', 'Student and their attendance records deleted.');
        redirect('createStudents.php');
    }
    $statusMsg = alert_html('danger', 'Student not found or an error occurred.');
}

//------------------------RESET PASSWORD------------------------
if ($Id && $action === 'resetpw') {
    csrf_require_get();
    $stu = db_one($conn, "SELECT firstName, lastName FROM tblstudents WHERE Id = ?", 'i', [$Id]);
    if ($stu) {
        $tmp = random_password();
        if (db_exec($conn, "UPDATE tblstudents SET password = ? WHERE Id = ?", 'si', [password_hash($tmp, PASSWORD_DEFAULT), $Id]) !== false) {
            $statusMsg = "<div class='alert alert-success mb-3 py-2'>New temporary password for " . e($stu['firstName'] . ' ' . $stu['lastName']) . ": <b>" . e($tmp) . "</b> (shown only once)</div>";
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    } else {
        $statusMsg = alert_html('danger', 'Student not found.');
    }
}

$f = $old ?: ($row ?: []);               // values shown in the form
$selClass = (string)($f['classId'] ?? '');
$selArm   = (int)($f['classArmId'] ?? 0);
$classes  = db_result($conn, "SELECT Id, className FROM tblclass ORDER BY className");

portal_start('Students', 'Students');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary"><?php echo $row ? 'Edit Student' : 'Create Student'; ?></h6>
    <?php if (!$row): ?><a href="importStudents.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-upload"></i> Import from CSV</a><?php endif; ?>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-4">
          <label for="firstName">First name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="firstName" name="firstName" value="<?php echo e($f['firstName'] ?? ''); ?>" maxlength="50" required>
        </div>
        <div class="col-xl-4">
          <label for="lastName">Last name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="lastName" name="lastName" value="<?php echo e($f['lastName'] ?? ''); ?>" maxlength="50" required>
        </div>
        <div class="col-xl-4">
          <label for="otherName">Other name</label>
          <input type="text" class="form-control" id="otherName" name="otherName" value="<?php echo e($f['otherName'] ?? ''); ?>" maxlength="50">
        </div>
      </div>
      <div class="form-group row mb-3">
        <div class="col-xl-4">
          <label for="admissionNumber">Admission number <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="admissionNumber" name="admissionNumber" value="<?php echo e($f['admissionNumber'] ?? ''); ?>" maxlength="30" required>
        </div>
        <div class="col-xl-4">
          <label for="classId">Class <span class="text-danger">*</span></label>
          <select required name="classId" id="classId" class="form-control" data-arms="#armBox" data-arms-url="ajaxClassArms.php" data-selected="<?php echo $selArm; ?>">
            <option value="">--Select Class--</option>
            <?php while ($c = $classes->fetch_assoc()): ?>
              <option value="<?php echo (int)$c['Id']; ?>"<?php echo $selClass === (string)$c['Id'] ? ' selected' : ''; ?>><?php echo e($c['className']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-xl-4">
          <label for="classArmId">Class arm <span class="text-danger">*</span></label>
          <div id="armBox"><select required id="classArmId" name="classArmId" class="form-control" aria-label="Class arm"><option value="">--Select Class First--</option></select></div>
        </div>
      </div>
      <?php if ($row): ?>
        <button type="submit" name="update" value="1" class="btn btn-warning">Update</button>
        <a href="createStudents.php" class="btn btn-light ml-2">Cancel</a>
      <?php else: ?>
        <button type="submit" name="save" value="1" class="btn btn-primary">Save</button>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">All Students</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Name</th><th>Admission No.</th><th>Class</th><th>Class Arm</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $sn = 0;
      $rs = db_result($conn, "SELECT s.Id, s.firstName, s.lastName, s.otherName, s.admissionNumber, s.dateCreated, c.className, a.classArmName
                              FROM tblstudents s
                              LEFT JOIN tblclass c ON c.Id = s.classId
                              LEFT JOIN tblclassarms a ON a.Id = s.classArmId
                              ORDER BY c.className, a.classArmName, LENGTH(s.admissionNumber), s.admissionNumber");
      while ($r = $rs->fetch_assoc()): $sn++; $tok = e(csrf_token()); $rid = (int)$r['Id']; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e(trim($r['firstName'] . ' ' . $r['otherName'] . ' ' . $r['lastName'])); ?></td>
          <td><?php echo e($r['admissionNumber']); ?></td>
          <td><?php echo e($r['className']); ?></td>
          <td><?php echo e($r['classArmName']); ?></td>
          <td data-order="<?php echo e($r['dateCreated']); ?>"><?php echo e(fmt_date($r['dateCreated'])); ?></td>
          <td class="row-actions">
            <a href="?action=edit&amp;Id=<?php echo $rid; ?>"><i class="fas fa-fw fa-edit"></i>Edit</a>
            <a href="?action=resetpw&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo $tok; ?>" data-confirm="Reset this student's password? A new temporary password will be shown."><i class="fas fa-fw fa-key"></i>Reset password</a>
            <a href="?action=delete&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo $tok; ?>" class="text-danger" data-confirm="Delete this student AND all of their attendance records? This cannot be undone."><i class="fas fa-fw fa-trash"></i>Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
