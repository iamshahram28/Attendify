<?php
require_once __DIR__ . '/../Includes/session.php';

$subjects = teacher_subjects($conn);
$ids  = array_keys($subjects);
$arms = array_values(array_unique(array_map(function ($s) { return (string)$s['classArmId']; }, $subjects)));

$students = [];
if ($arms) {
    $rs = db_result($conn, "SELECT admissionNumber, firstName, lastName FROM tblstudents WHERE classArmId IN (" . placeholders(count($arms)) . ") ORDER BY LENGTH(admissionNumber), admissionNumber",
                    str_repeat('s', count($arms)), $arms);
    while ($s = $rs->fetch_assoc()) { $students[] = $s; }
}

$statusMsg = '';
$searched  = false;
$rows = [];
$in = ['admissionNumber' => '', 'subject' => '0', 'type' => '1', 'singleDate' => '', 'fromDate' => '', 'toDate' => ''];

if ($subjects && isset($_POST['view'])) {
    csrf_require_post();
    foreach (['admissionNumber' => 50, 'subject' => 10, 'type' => 1, 'singleDate' => 10, 'fromDate' => 10, 'toDate' => 10] as $k => $max) { $in[$k] = post_str($k, $max); }

    // Only the teacher's own subjects are ever searched; "0" means all of them.
    $subjectFilter = ($in['subject'] !== '0' && isset($subjects[(int)$in['subject']])) ? [(int)$in['subject']] : $ids;
    $where  = "att.admissionNo = ? AND att.subjectId IN (" . placeholders(count($subjectFilter)) . ")";
    $types  = 's' . str_repeat('i', count($subjectFilter));
    $params = array_merge([$in['admissionNumber']], $subjectFilter);
    $error  = '';

    if ($in['admissionNumber'] === '') {
        $error = 'Please select a student.';
    } elseif ($in['type'] === '2') {          // single date
        if (!valid_date($in['singleDate'])) { $error = 'Please choose a valid date.'; }
        $where .= " AND att.dateTimeTaken = ?"; $types .= 's'; $params[] = $in['singleDate'];
    } elseif ($in['type'] === '3') {          // date range
        if (!valid_date($in['fromDate']) || !valid_date($in['toDate'])) { $error = 'Please choose a valid start and end date.'; }
        elseif ($in['fromDate'] > $in['toDate']) { $error = 'The start date must not be after the end date.'; }
        $where .= " AND att.dateTimeTaken BETWEEN ? AND ?"; $types .= 'ss'; $params[] = $in['fromDate']; $params[] = $in['toDate'];
    } elseif ($in['type'] !== '1') {          // 1 = all attendance
        $error = 'Please choose a type.';
    }

    if ($error !== '') {
        $statusMsg = alert_html('danger', $error);
    } else {
        $searched = true;
        $rows = attendance_rows($conn, $where, $types, $params);
    }
}

portal_start('Student Attendance', 'View Student Attendance');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary">View a student's attendance in my subjects</h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <?php if (!$students): ?>
      <div class="alert alert-warning mb-0">There are no students in your classes yet.</div>
    <?php else: ?>
    <form method="post">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="admissionNumber">Student <span class="text-danger">*</span></label>
          <select required id="admissionNumber" name="admissionNumber" class="form-control">
            <option value="">--Select Student--</option>
            <?php foreach ($students as $s): ?>
              <option value="<?php echo e($s['admissionNumber']); ?>"<?php echo $in['admissionNumber'] === (string)$s['admissionNumber'] ? ' selected' : ''; ?>><?php echo e($s['firstName'] . ' ' . $s['lastName'] . ' (' . $s['admissionNumber'] . ')'); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-xl-6">
          <label for="subject">Subject</label>
          <select id="subject" name="subject" class="form-control">
            <option value="0">All my subjects</option>
            <?php foreach ($subjects as $id => $s): ?>
              <option value="<?php echo (int)$id; ?>"<?php echo $in['subject'] === (string)$id ? ' selected' : ''; ?>><?php echo e(subject_label($s)); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group row mb-3">
        <div class="col-xl-6">
          <label for="type">Type <span class="text-danger">*</span></label>
          <select required id="type" name="type" class="form-control" data-toggle-parts="1">
            <option value="1"<?php echo $in['type'] === '1' ? ' selected' : ''; ?>>All</option>
            <option value="2"<?php echo $in['type'] === '2' ? ' selected' : ''; ?>>By single date</option>
            <option value="3"<?php echo $in['type'] === '3' ? ' selected' : ''; ?>>By date range</option>
          </select>
        </div>
      </div>
      <div class="form-group row mb-3" data-show-for="2" style="display:none">
        <div class="col-xl-6">
          <label for="singleDate">Date <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="singleDate" name="singleDate" value="<?php echo e($in['singleDate']); ?>" max="<?php echo e(date('Y-m-d')); ?>" required>
        </div>
      </div>
      <div class="form-group row mb-3" data-show-for="3" style="display:none">
        <div class="col-xl-6">
          <label for="fromDate">From <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="fromDate" name="fromDate" value="<?php echo e($in['fromDate']); ?>" max="<?php echo e(date('Y-m-d')); ?>" required>
        </div>
        <div class="col-xl-6">
          <label for="toDate">To <span class="text-danger">*</span></label>
          <input type="date" class="form-control" id="toDate" name="toDate" value="<?php echo e($in['toDate']); ?>" max="<?php echo e(date('Y-m-d')); ?>" required>
        </div>
      </div>
      <button type="submit" name="view" value="1" class="btn btn-primary">View Attendance</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($searched): ?>
<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Student attendance</h6></div>
  <?php if (!$rows): ?>
    <div class="card-body"><div class="alert alert-warning mb-0">No attendance records found for that selection.</div></div>
  <?php else:
    $presentCount = 0; foreach ($rows as $r) { if ($r['status'] === '1') { $presentCount++; } } ?>
  <div class="card-body pb-0"><span class="badge badge-success">Present: <?php echo $presentCount; ?></span> <span class="badge badge-danger">Absent: <?php echo count($rows) - $presentCount; ?></span></div>
  <?php attendance_table($rows); endif; ?>
</div>
<?php endif;
portal_end($searched && $rows);
