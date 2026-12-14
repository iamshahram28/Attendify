<?php
require_once __DIR__ . '/../Includes/session.php';

$subjects  = teacher_subjects($conn);
$subjectId = selected_subject($subjects);
$statusMsg = '';
$searched  = false;
$dateTaken = date('Y-m-d');
$rows = [];

if ($subjects && isset($_POST['view'])) {
    csrf_require_post();
    $dateTaken = post_str('dateTaken', 10);
    if (!valid_date($dateTaken)) {
        $statusMsg = alert_html('danger', 'Please choose a valid date.');
        $dateTaken = date('Y-m-d');
    } else {
        $searched = true;
        $rows = attendance_rows($conn, "att.subjectId = ? AND att.dateTimeTaken = ?", 'is', [$subjectId, $dateTaken]);
    }
}

portal_start('Subject Attendance', 'View Subject Attendance');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary">View attendance of a subject on a date</h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <?php if (!$subjects): ?>
      <div class="alert alert-warning mb-0">No subjects have been assigned to you yet. Please ask the administrator.</div>
    <?php else: ?>
    <form method="post">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="subject">Subject <span class="text-danger">*</span></label>
          <select required id="subject" name="subject" class="form-control">
            <?php foreach ($subjects as $id => $s): ?>
              <option value="<?php echo (int)$id; ?>"<?php echo $id === $subjectId ? ' selected' : ''; ?>><?php echo e(subject_label($s)); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-xl-6">
          <label for="dateTaken">Select date <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="dateTaken" name="dateTaken" value="<?php echo e($dateTaken); ?>" max="<?php echo e(date('Y-m-d')); ?>" required>
        </div>
      </div>
      <button type="submit" name="view" value="1" class="btn btn-primary">View Attendance</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($searched): ?>
<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><?php echo e(subject_label($subjects[$subjectId])); ?> on <?php echo e(fmt_date($dateTaken)); ?></h6></div>
  <?php if (!$rows): ?>
    <div class="card-body"><div class="alert alert-warning mb-0">No attendance was recorded for this subject on that date.</div></div>
  <?php else: attendance_table($rows); endif; ?>
</div>
<?php endif;
portal_end($searched && $rows);
