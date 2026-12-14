<?php
require_once __DIR__ . '/../Includes/session.php';

$statusMsg = flash_get();
$row = null;
$Id  = get_int('Id');
$action = $_GET['action'] ?? '';

if (isset($_POST['save']) || isset($_POST['update'])) { csrf_require_post(); }

//------------------------SAVE------------------------
if (isset($_POST['save'])) {
    $sessionName = post_str('sessionName', 20);
    $termId      = post_int('termId');
    if ($sessionName === '' || !$termId || db_value($conn, "SELECT COUNT(*) FROM tblterm WHERE Id = ?", 'i', [$termId]) == 0) {
        $statusMsg = alert_html('danger', 'Please enter a session (e.g. 2025/2026) and choose a term.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblsessionterm WHERE sessionName = ? AND termId = ?", 'ss', [$sessionName, (string)$termId]) > 0) {
        $statusMsg = alert_html('danger', 'This session and term already exists!');
    } elseif (db_exec($conn, "INSERT INTO tblsessionterm (sessionName, termId, isActive, dateCreated) VALUES (?, ?, '0', ?)", 'sss', [$sessionName, (string)$termId, date('Y-m-d')]) !== false) {
        flash_set('success', 'Session and term created. Use "Activate" to make it the current one.');
        redirect('createSessionTerm.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

//------------------------EDIT / UPDATE------------------------
if ($Id && $action === 'edit') {
    $row = db_one($conn, "SELECT * FROM tblsessionterm WHERE Id = ?", 'i', [$Id]);
    if ($row && isset($_POST['update'])) {
        $sessionName = post_str('sessionName', 20);
        $termId      = post_int('termId');
        if ($sessionName === '' || !$termId || db_value($conn, "SELECT COUNT(*) FROM tblterm WHERE Id = ?", 'i', [$termId]) == 0) {
            $statusMsg = alert_html('danger', 'Please enter a session and choose a term.');
        } elseif (db_value($conn, "SELECT COUNT(*) FROM tblsessionterm WHERE sessionName = ? AND termId = ? AND Id <> ?", 'ssi', [$sessionName, (string)$termId, $Id]) > 0) {
            $statusMsg = alert_html('danger', 'This session and term already exists!');
        } elseif (db_exec($conn, "UPDATE tblsessionterm SET sessionName = ?, termId = ? WHERE Id = ?", 'ssi', [$sessionName, (string)$termId, $Id]) !== false) {
            flash_set('success', 'Session and term updated.');
            redirect('createSessionTerm.php');
        } else {
            $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
        }
    }
}

//------------------------DELETE------------------------
if ($Id && $action === 'delete') {
    csrf_require_get();
    $target = db_one($conn, "SELECT isActive FROM tblsessionterm WHERE Id = ?", 'i', [$Id]);
    if (!$target) {
        $statusMsg = alert_html('danger', 'Session not found.');
    } elseif ($target['isActive'] === '1') {
        $statusMsg = alert_html('danger', 'This is the active session. Activate another one before deleting it.');
    } elseif (db_value($conn, "SELECT COUNT(*) FROM tblattendance WHERE sessionTermId = ?", 's', [(string)$Id]) > 0) {
        $statusMsg = alert_html('danger', 'Attendance has already been recorded for this session/term, so it cannot be deleted.');
    } elseif (db_exec($conn, "DELETE FROM tblsessionterm WHERE Id = ?", 'i', [$Id]) !== false) {
        flash_set('success', 'Session and term deleted.');
        redirect('createSessionTerm.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

//------------------------ACTIVATE (one active at a time)------------------------
if ($Id && $action === 'activate') {
    csrf_require_get();
    if (db_value($conn, "SELECT COUNT(*) FROM tblsessionterm WHERE Id = ?", 'i', [$Id]) == 0) {
        $statusMsg = alert_html('danger', 'Session not found.');
    } elseif (db_exec($conn, "UPDATE tblsessionterm SET isActive = CASE WHEN Id = ? THEN '1' ELSE '0' END", 'i', [$Id]) !== false) {
        flash_set('success', 'Session activated. Attendance will now be recorded against it.');
        redirect('createSessionTerm.php');
    } else {
        $statusMsg = alert_html('danger', 'An error occurred. Please try again.');
    }
}

$terms = db_result($conn, "SELECT Id, termName FROM tblterm ORDER BY Id");

portal_start('Session & Term', 'Session and Term');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary"><?php echo $row ? 'Edit Session and Term' : 'Create Session and Term'; ?></h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <form method="post" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="sessionName">Session <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="sessionName" name="sessionName" value="<?php echo e($row['sessionName'] ?? ''); ?>" placeholder="e.g. 2025/2026" maxlength="20" required>
        </div>
        <div class="col-xl-6">
          <label for="termId">Term <span class="text-danger">*</span></label>
          <select required name="termId" id="termId" class="form-control">
            <option value="">--Select Term--</option>
            <?php while ($t = $terms->fetch_assoc()): ?>
              <option value="<?php echo (int)$t['Id']; ?>"<?php echo ($row && (string)$row['termId'] === (string)$t['Id']) ? ' selected' : ''; ?>><?php echo e($t['termName']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
      </div>
      <?php if ($row): ?>
        <button type="submit" name="update" value="1" class="btn btn-warning">Update</button>
        <a href="createSessionTerm.php" class="btn btn-light ml-2">Cancel</a>
      <?php else: ?>
        <button type="submit" name="save" value="1" class="btn btn-primary">Save</button>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">All Sessions and Terms</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Session</th><th>Term</th><th>Status</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $sn = 0;
      $rs = db_result($conn, "SELECT s.Id, s.sessionName, s.isActive, s.dateCreated, t.termName FROM tblsessionterm s JOIN tblterm t ON t.Id = s.termId ORDER BY s.sessionName DESC, t.Id");
      while ($r = $rs->fetch_assoc()): $sn++; $tok = e(csrf_token()); $rid = (int)$r['Id']; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e($r['sessionName']); ?></td>
          <td><?php echo e($r['termName']); ?></td>
          <td><?php echo $r['isActive'] === '1' ? '<span class="badge badge-success">Active</span>' : '<span class="badge badge-secondary">Inactive</span>'; ?></td>
          <td data-order="<?php echo e($r['dateCreated']); ?>"><?php echo e(fmt_date($r['dateCreated'])); ?></td>
          <td class="row-actions">
            <?php if ($r['isActive'] !== '1'): ?>
              <a href="?action=activate&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo $tok; ?>" data-confirm="Make this the active session? The current one will be deactivated."><i class="fas fa-fw fa-check-circle"></i>Activate</a>
            <?php endif; ?>
            <a href="?action=edit&amp;Id=<?php echo $rid; ?>"><i class="fas fa-fw fa-edit"></i>Edit</a>
            <a href="?action=delete&amp;Id=<?php echo $rid; ?>&amp;token=<?php echo $tok; ?>" class="text-danger" data-confirm="Delete this session and term? This cannot be undone."><i class="fas fa-fw fa-trash"></i>Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
