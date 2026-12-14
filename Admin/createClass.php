<?php
require_once __DIR__ . '/../Includes/session.php';

$statusMsg = flash_get();
$row = null;
$Id  = get_int('Id');
$action = $_GET['action'] ?? '';

if (isset($_POST['save']) || isset($_POST['update'])) { csrf_require_post(); }

//------------------------SAVE------------------------
if (isset($_POST['save'])) {
    $className = post_str('className', 50);
    if ($className === '') {
        $statusMsg = alert_html('danger', 'Please enter a class name.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclass WHERE className = ?", 's', [$className]) > 0) {
        $statusMsg = alert_html('danger', 'This class already exists!');
    } elseif (db_exec($conn, "INSERT INTO tblclass (className) VALUES (?)", 's', [$className]) !== false) {
        flash_set('success', 'Class created successfully.');
        redirect('createClass.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

//------------------------EDIT / UPDATE------------------------
if ($Id && $action === 'edit') {
    $row = db_one($conn, "SELECT * FROM tblclass WHERE Id = ?", 'i', [$Id]);
    if ($row && isset($_POST['update'])) {
        $className = post_str('className', 50);
        if ($className === '') {
            $statusMsg = alert_html('danger', 'Please enter a class name.');
        } elseif (db_value($conn, "SELECT COUNT(*) FROM tblclass WHERE className = ? AND Id <> ?", 'si', [$className, $Id]) > 0) {
            $statusMsg = alert_html('danger', 'Another class already has that name.');
        } elseif (db_exec($conn, "UPDATE tblclass SET className = ? WHERE Id = ?", 'si', [$className, $Id]) !== false) {
            flash_set('success', 'Class updated successfully.');
            redirect('createClass.php');
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------DELETE------------------------
if ($Id && $action === 'delete') {
    csrf_require_get();
    $cid = (string)$Id;
    if (db_value($conn, "SELECT COUNT(*) FROM tblclassarms WHERE classId = ?", 's', [$cid]) > 0
        || db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE classId = ?", 's', [$cid]) > 0
        || db_value($conn, "SELECT COUNT(*) FROM tblsubjects WHERE classId = ?", 's', [$cid]) > 0) {
        $statusMsg = alert_html('danger', 'This class still has class arms, subjects or students. Remove them first.');
    } elseif (db_exec($conn, "DELETE FROM tblclass WHERE Id = ?", 'i', [$Id]) !== false) {
        flash_set('success', 'Class deleted.');
        redirect('createClass.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

portal_start('Classes', 'Classes');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary"><?php echo $row ? 'Edit Class' : 'Create Class'; ?></h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="className">Class name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="className" name="className" value="<?php echo e($row['className'] ?? ''); ?>" maxlength="50" required>
        </div>
      </div>
      <?php if ($row): ?>
        <button type="submit" name="update" value="1" class="btn btn-warning">Update</button>
        <a href="createClass.php" class="btn btn-light ml-2">Cancel</a>
      <?php else: ?>
        <button type="submit" name="save" value="1" class="btn btn-primary">Save</button>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">All Classes</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Class Name</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $sn = 0; $rs = db_result($conn, "SELECT Id, className FROM tblclass ORDER BY className");
      while ($r = $rs->fetch_assoc()): $sn++; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e($r['className']); ?></td>
          <td class="row-actions">
            <a href="?action=edit&amp;Id=<?php echo (int)$r['Id']; ?>"><i class="fas fa-fw fa-edit"></i>Edit</a>
            <a href="?action=delete&amp;Id=<?php echo (int)$r['Id']; ?>&amp;token=<?php echo e(csrf_token()); ?>" class="text-danger" data-confirm="Delete this class? This cannot be undone."><i class="fas fa-fw fa-trash"></i>Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
