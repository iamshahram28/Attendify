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
    $classId     = post_int('classId');
    $classArmId  = post_int('classArmId');
    $subjectName = post_str('subjectName', 50);
    $teacherId   = post_int('teacherId');

    if ($subjectName === '' || !$classId || !$classArmId || !$teacherId) {
        $statusMsg = alert_html('danger', 'Please choose a class, an arm and a teacher, and enter the subject name.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclassarms WHERE Id = ? AND classId = ?", 'is', [$classArmId, (string)$classId]) == 0) {
        $statusMsg = alert_html('danger', 'That class arm does not belong to the selected class.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclassteacher WHERE Id = ?", 'i', [$teacherId]) == 0) {
        $statusMsg = alert_html('danger', 'Please choose a valid teacher.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblsubjects WHERE classArmId = ? AND subjectName = ?", 'ss', [(string)$classArmId, $subjectName]) > 0) {
        $statusMsg = alert_html('danger', 'This arm already has a subject with that name!');
    } elseif (db_exec($conn, "INSERT INTO tblsubjects (classId, classArmId, subjectName, teacherId) VALUES (?, ?, ?, ?)",
                      'sssi', [(string)$classId, (string)$classArmId, $subjectName, $teacherId]) !== false) {
        flash_set('success', 'Subject created successfully.');
        redirect('createSubjects.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

//------------------------EDIT / UPDATE (name and teacher; class and arm stay fixed)------------------------
if ($Id && $action === 'edit') {
    $row = db_one($conn, "SELECT s.*, c.className, a.classArmName FROM tblsubjects s
                          JOIN tblclass c ON c.Id = s.classId JOIN tblclassarms a ON a.Id = s.classArmId WHERE s.Id = ?", 'i', [$Id]);
    if ($row && isset($_POST['update'])) {
        $old = $_POST;
        $subjectName = post_str('subjectName', 50);
        $teacherId   = post_int('teacherId');
        if ($subjectName === '' || !$teacherId || db_value($conn, "SELECT COUNT(*) FROM tblclassteacher WHERE Id = ?", 'i', [$teacherId]) == 0) {
            $statusMsg = alert_html('danger', 'Please enter the subject name and choose a teacher.');
        } elseif (db_value($conn, "SELECT COUNT(*) FROM tblsubjects WHERE classArmId = ? AND subjectName = ? AND Id <> ?", 'ssi', [(string)$row['classArmId'], $subjectName, $Id]) > 0) {
            $statusMsg = alert_html('danger', 'This arm already has a subject with that name!');
        } elseif (db_exec($conn, "UPDATE tblsubjects SET subjectName = ?, teacherId = ? WHERE Id = ?", 'sii', [$subjectName, $teacherId, $Id]) !== false) {
            flash_set('success', 'Subject updated successfully.');
            redirect('createSubjects.php');
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------DELETE------------------------
if ($Id && $action === 'delete') {
    csrf_require_get();
    if (db_value($conn, "SELECT COUNT(*) FROM tblattendance WHERE subjectId = ?", 'i', [$Id]) > 0) {
        $statusMsg = alert_html('danger', 'Attendance has already been recorded for this subject, so it cannot be deleted. You can rename it or change its teacher instead.');
    } elseif (db_exec($conn, "DELETE FROM tblsubjects WHERE Id = ?", 'i', [$Id]) > 0) {
        flash_set('success', 'Subject deleted.');
        redirect('createSubjects.php');
    } else {
        $statusMsg = alert_html('danger', 'Subject not found or an error occurred.');
    }
}

$f = $old ?: ($row ?: []);
$classes  = db_result($conn, "SELECT Id, className FROM tblclass ORDER BY className");
$teachers = db_result($conn, "SELECT Id, firstName, lastName FROM tblclassteacher ORDER BY firstName, lastName");
$teacherOptions = [];
while ($t = $teachers->fetch_assoc()) { $teacherOptions[] = $t; }
$classOptions = [];
while ($c = $classes->fetch_assoc()) { $classOptions[] = $c; }
$ready = $classOptions && $teacherOptions;

portal_start('Subjects', 'Subjects');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary"><?php echo $row ? 'Edit Subject' : 'Create Subject'; ?></h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <?php if (!$ready): ?>
      <div class="alert alert-warning mb-0">Before adding subjects you need at least one <a href="createClass.php">class</a> (with <a href="createClassArms.php">arms</a>) and one <a href="createClassTeacher.php">teacher</a>.</div>
    <?php else: ?>
    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <?php if ($row): ?>
          <div class="col-xl-6">
            <label>Class and arm</label>
            <input type="text" class="form-control" value="<?php echo e($row['className'] . ' - ' . $row['classArmName']); ?>" disabled>
            <small class="form-text text-muted">Fixed. To use a different arm, create a new subject there.</small>
          </div>
        <?php else: ?>
          <div class="col-xl-6">
            <label for="classId">Class <span class="text-danger">*</span></label>
            <select required name="classId" id="classId" class="form-control" data-arms="#armBox" data-arms-url="ajaxClassArms.php" data-selected="<?php echo (int)($f['classArmId'] ?? 0); ?>">
              <option value="">--Select Class--</option>
              <?php foreach ($classOptions as $c): ?>
                <option value="<?php echo (int)$c['Id']; ?>"<?php echo ((string)($f['classId'] ?? '') === (string)$c['Id']) ? ' selected' : ''; ?>><?php echo e($c['className']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-xl-6">
            <label for="classArmId">Class arm <span class="text-danger">*</span></label>
            <div id="armBox"><select required id="classArmId" name="classArmId" class="form-control" aria-label="Class arm"><option value="">--Select Class First--</option></select></div>
          </div>
        <?php endif; ?>
      </div>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="subjectName">Subject name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="subjectName" name="subjectName" value="<?php echo e($f['subjectName'] ?? ''); ?>" placeholder="e.g. Data Structures" maxlength="50" required>
        </div>
        <div class="col-xl-6">
          <label for="teacherId">Teacher <span class="text-danger">*</span></label>
          <select required name="teacherId" id="teacherId" class="form-control">
            <option value="">--Select Teacher--</option>
            <?php foreach ($teacherOptions as $t): ?>
              <option value="<?php echo (int)$t['Id']; ?>"<?php echo ((string)($f['teacherId'] ?? '') === (string)$t['Id']) ? ' selected' : ''; ?>><?php echo e($t['firstName'] . ' ' . $t['lastName']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <?php if ($row): ?>
        <button type="submit" name="update" value="1" class="btn btn-warning">Update</button>
        <a href="createSubjects.php" class="btn btn-light ml-2">Cancel</a>
      <?php else: ?>
        <button type="submit" name="save" value="1" class="btn btn-primary">Save</button>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">All Subjects</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Class</th><th>Class Arm</th><th>Subject</th><th>Teacher</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $sn = 0;
      $rs = db_result($conn, "SELECT s.Id, s.subjectName, c.className, a.classArmName, t.firstName, t.lastName
                              FROM tblsubjects s
                              JOIN tblclass c ON c.Id = s.classId
                              JOIN tblclassarms a ON a.Id = s.classArmId
                              JOIN tblclassteacher t ON t.Id = s.teacherId
                              ORDER BY c.className, a.classArmName, s.subjectName");
      while ($r = $rs->fetch_assoc()): $sn++; $rid = (int)$r['Id']; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e($r['className']); ?></td>
          <td><?php echo e($r['classArmName']); ?></td>
          <td><?php echo e($r['subjectName']); ?></td>
          <td><?php echo e($r['firstName'] . ' ' . $r['lastName']); ?></td>
          <td class="row-actions">
            <a href="?action=edit&amp;Id=<?php echo $rid; ?>"><i class="fas fa-fw fa-edit"></i>Edit</a>
            <a href="?action=delete&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo e(csrf_token()); ?>" class="text-danger" data-confirm="Delete this subject? This cannot be undone."><i class="fas fa-fw fa-trash"></i>Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
