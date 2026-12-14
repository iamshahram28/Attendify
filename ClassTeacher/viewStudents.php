<?php
require_once __DIR__ . '/../Includes/session.php';

$subjects  = teacher_subjects($conn);
$subjectId = selected_subject($subjects);
$subject   = $subjects[$subjectId] ?? null;

portal_start('View Students', 'My Students');
if (!$subject): ?>
  <div class="alert alert-warning">No subjects have been assigned to you yet. Please ask the administrator.</div>
<?php else: ?>
<div class="card mb-4">
  <div class="card-body py-3"><?php subject_picker($subjects, $subjectId); ?></div>
</div>
<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Students taking <?php echo e(subject_label($subject)); ?></h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>First Name</th><th>Last Name</th><th>Other Name</th><th>Admission No</th></tr></thead>
      <tbody>
      <?php $sn = 0;
      $rs = db_result($conn, "SELECT firstName, lastName, otherName, admissionNumber FROM tblstudents WHERE classArmId = ? ORDER BY LENGTH(admissionNumber), admissionNumber", 's', [(string)$subject['classArmId']]);
      while ($r = $rs->fetch_assoc()): $sn++; ?>
        <tr>
          <td><?php echo $sn; ?></td>
          <td><?php echo e($r['firstName']); ?></td>
          <td><?php echo e($r['lastName']); ?></td>
          <td><?php echo e($r['otherName']); ?></td>
          <td><?php echo e($r['admissionNumber']); ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif;
portal_end($subject !== null);
