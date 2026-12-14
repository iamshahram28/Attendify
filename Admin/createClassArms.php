<?php
require_once __DIR__ . '/../Includes/session.php';

$statusMsg = flash_get();
$row = null;
$Id  = get_int('Id');
$action = $_GET['action'] ?? '';

if (isset($_POST['save']) || isset($_POST['update'])) { csrf_require_post(); }

//------------------------SAVE------------------------
if (isset($_POST['save'])) {
    $classId      = post_int('classId');
    $classArmName = post_str('classArmName', 50);
    if ($classArmName === '' || !$classId || db_value($conn, "SELECT COUNT(*) FROM tblclass WHERE Id = ?", 'i', [$classId]) == 0) {
        $statusMsg = alert_html('danger', 'Please choose a class and enter an arm name.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclassarms WHERE classArmName = ? AND classId = ?", 'ss', [$classArmName, (string)$classId]) > 0) {
        $statusMsg = alert_html('danger', 'This class arm already exists in that class!');
    } elseif (db_exec($conn, "INSERT INTO tblclassarms (classId, classArmName) VALUES (?, ?)", 'ss', [(string)$classId, $classArmName]) !== false) {
        flash_set('success', 'Class arm created successfully.');
        redirect('createClassArms.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

//------------------------EDIT / UPDATE------------------------
if ($Id && $action === 'edit') {
    $row = db_one($conn, "SELECT * FROM tblclassarms WHERE Id = ?", 'i', [$Id]);
    if ($row && isset($_POST['update'])) {
        $classId      = post_int('classId');
        $classArmName = post_str('classArmName', 50);
        $inUse = db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE classArmId = ?", 's', [(string)$Id]) > 0
              || db_value($conn, "SELECT COUNT(*) FROM tblsubjects WHERE classArmId = ?", 's', [(string)$Id]) > 0;
        if ($classArmName === '' || !$classId || db_value($conn, "SELECT COUNT(*) FROM tblclass WHERE Id = ?", 'i', [$classId]) == 0) {
            $statusMsg = alert_html('danger', 'Please choose a class and enter an arm name.');
        } elseif ((string)$classId !== (string)$row['classId'] && $inUse) {
            $statusMsg = alert_html('danger', 'This arm has students or subjects, so it cannot be moved to another class.');
        } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclassarms WHERE classArmName = ? AND classId = ? AND Id <> ?", 'ssi', [$classArmName, (string)$classId, $Id]) > 0) {
            $statusMsg = alert_html('danger', 'Another arm in that class already has this name.');
        } elseif (db_exec($conn, "UPDATE tblclassarms SET classId = ?, classArmName = ? WHERE Id = ?", 'ssi', [(string)$classId, $classArmName, $Id]) !== false) {
            flash_set('success', 'Class arm updated successfully.');
            redirect('createClassArms.php');
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------DELETE------------------------
if ($Id && $action === 'delete') {
    csrf_require_get();
    if (db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE classArmId = ?", 's', [(string)$Id]) > 0
        || db_value($conn, "SELECT COUNT(*) FROM tblsubjects WHERE classArmId = ?", 's', [(string)$Id]) > 0) {
        $statusMsg = alert_html('danger', 'This class arm still has students or subjects. Remove them first.');
    } elseif (db_exec($conn, "DELETE FROM tblclassarms WHERE Id = ?", 'i', [$Id]) !== false) {
        flash_set('success', 'Class arm deleted.');
        redirect('createClassArms.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

$classes = db_result($conn, "SELECT Id, className FROM tblclass ORDER BY className");
$hasClasses = $classes->num_rows > 0;

portal_start('Class Arms', 'Class Arms');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary"><?php echo $row ? 'Edit Class Arm' : 'Create Class Arm'; ?></h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <?php if (!$hasClasses): ?>
      <div class="alert alert-warning mb-0">Create a <a href="createClass.php">class</a> first, then add its arms here.</div>
    <?php else: ?>
    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="classId">Class <span class="text-danger">*</span></label>
          <select required name="classId" id="classId" class="form-control">
            <option value="">--Select Class--</option>
            <?php while ($c = $classes->fetch_assoc()): ?>
              <option value="<?php echo (int)$c['Id']; ?>"<?php echo ($row && (string)$row['classId'] === (string)$c['Id']) ? ' selected' : ''; ?>><?php echo e($c['className']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-xl-6">
          <label for="classArmName">Class arm name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="classArmName" name="classArmName" value="<?php echo e($row['classArmName'] ?? ''); ?>" maxlength="50" required>
        </div>
      </div>
      <?php if ($row): ?>
        <button type="submit" name="update" value="1" class="btn btn-warning">Update</button>
        <a href="createClassArms.php" class="btn btn-light ml-2">Cancel</a>
      <?php else: ?>
        <button type="submit" name="save" value="1" class="btn btn-primary">Save</button>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">All Class Arms</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Class</th><th>Class Arm</th><th>Subjects</th><th>Students</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $sn = 0;
      $rs = db_result($conn, "SELECT a.Id, a.classArmName, c.className,
                                (SELECT COUNT(*) FROM tblsubjects x WHERE x.classArmId = a.Id) AS subjects,
                                (SELECT COUNT(*) FROM tblstudents y WHERE y.classArmId = a.Id) AS students
                              FROM tblclassarms a JOIN tblclass c ON c.Id = a.classId ORDER BY c.className, a.classArmName");
      while ($r = $rs->fetch_assoc()): $sn++; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e($r['className']); ?></td>
          <td><?php echo e($r['classArmName']); ?></td>
          <td><?php echo (int)$r['subjects']; ?></td>
          <td><?php echo (int)$r['students']; ?></td>
          <td class="row-actions">
            <a href="?action=edit&amp;Id=<?php echo (int)$r['Id']; ?>"><i class="fas fa-fw fa-edit"></i>Edit</a>
            <a href="?action=delete&amp;Id=<?php echo (int)$r['Id']; ?>&amp;token=<?php echo e(csrf_token()); ?>" class="text-danger" data-confirm="Delete this class arm? This cannot be undone."><i class="fas fa-fw fa-trash"></i>Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
