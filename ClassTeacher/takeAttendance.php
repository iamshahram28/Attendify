<?php
require_once __DIR__ . '/../Includes/session.php';

$subjects  = teacher_subjects($conn);
$subjectId = selected_subject($subjects);
$subject   = $subjects[$subjectId] ?? null;
$statusMsg = '';

$dateTaken = date('Y-m-d');
$sess = db_one($conn, "SELECT Id FROM tblsessionterm WHERE isActive = '1' LIMIT 1");
$sessionTermId = $sess ? (string)$sess['Id'] : '';

$students = [];
if ($subject) {
    $rs = db_result($conn, "SELECT firstName, lastName, otherName, admissionNumber FROM tblstudents WHERE classArmId = ? ORDER BY LENGTH(admissionNumber), admissionNumber", 's', [(string)$subject['classArmId']]);
    while ($s = $rs->fetch_assoc()) { $students[] = $s; }
}

if ($subject && $sessionTermId === '') {
    $statusMsg = alert_html('danger', 'No active session/term. Ask the administrator to activate one before taking attendance.');
} elseif ($subject && isset($_POST['save'])) {
    csrf_require_post();
    $checked = (isset($_POST['check']) && is_array($_POST['check'])) ? $_POST['check'] : [];
    $ok = true;
    // One record per student, per subject, per day: ticked = present, everyone else = absent. Saving again corrects today's record.
    $conn->begin_transaction();
    foreach ($students as $s) {
        $present = in_array($s['admissionNumber'], $checked, true) ? '1' : '0';
        $ok = $ok && db_exec($conn,
            "INSERT INTO tblattendance (admissionNo, subjectId, sessionTermId, status, dateTimeTaken) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status), sessionTermId = VALUES(sessionTermId)",
            'sisss', [$s['admissionNumber'], $subjectId, $sessionTermId, $present, $dateTaken]) !== false;
    }
    if ($ok) {
        $conn->commit();
        $statusMsg = alert_html('success', 'Attendance saved. You can still correct it today.');
    } else {
        $conn->rollback();
        $statusMsg = alert_html('danger', 'Attendance could not be saved. Please try again.');
    }
}

$presentToday = [];
$recorded = false;
if ($subject) {
    $pr = db_result($conn, "SELECT admissionNo, status FROM tblattendance WHERE subjectId = ? AND dateTimeTaken = ?", 'is', [$subjectId, $dateTaken]);
    while ($r = $pr->fetch_assoc()) {
        $recorded = true;
        if ($r['status'] === '1') { $presentToday[] = (string)$r['admissionNo']; }
    }
}

portal_start('Take Attendance', 'Take Attendance - ' . date('l, d M Y'));
if (!$subject): ?>
  <div class="alert alert-warning">No subjects have been assigned to you yet. Please ask the administrator.</div>
<?php else: ?>
<div class="card mb-4">
  <div class="card-body py-3"><?php subject_picker($subjects, $subjectId); ?></div>
</div>

<form method="post" autocomplete="off">
  <?php echo csrf_field(); ?>
  <input type="hidden" name="subject" value="<?php echo (int)$subjectId; ?>">
  <div class="card mb-4">
    <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
      <div>
        <h6 class="m-0 font-weight-bold text-primary"><?php echo e(subject_label($subject)); ?></h6>
        <small class="text-muted"><?php echo $recorded ? 'Attendance for today is recorded. Tick the students who are present and save to correct it.' : 'Attendance for today has not been recorded yet. Tick the students who are present, then save.'; ?></small>
      </div>
      <?php echo $statusMsg; ?>
    </div>
    <div class="table-responsive p-3">
      <table class="table align-items-center table-flush table-hover js-datatable" data-no-paging="1">
        <thead class="thead-light">
          <tr><th>#</th><th>First Name</th><th>Last Name</th><th>Other Name</th><th>Admission No</th><th class="text-center"><label class="mb-0"><input type="checkbox" id="checkAll" class="att-check"> Present</label></th></tr>
        </thead>
        <tbody>
        <?php foreach ($students as $i => $s): ?>
          <tr>
            <td><?php echo $i + 1; ?></td>
            <td><?php echo e($s['firstName']); ?></td>
            <td><?php echo e($s['lastName']); ?></td>
            <td><?php echo e($s['otherName']); ?></td>
            <td><?php echo e($s['admissionNumber']); ?></td>
            <td class="text-center"><input type="checkbox" class="att-check" name="check[]" value="<?php echo e($s['admissionNumber']); ?>" aria-label="Present: <?php echo e($s['firstName'] . ' ' . $s['lastName']); ?>"<?php echo in_array((string)$s['admissionNumber'], $presentToday, true) ? ' checked' : ''; ?>></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card-footer">
      <button type="submit" name="save" value="1" class="btn btn-primary"<?php echo ($sessionTermId === '' || !$students) ? ' disabled' : ''; ?>>Save Attendance</button>
      <?php if (!$students): ?><span class="text-muted ml-2">There are no students in this class arm yet.</span><?php endif; ?>
    </div>
  </div>
</form>
<?php endif;
portal_end($subject !== null);
