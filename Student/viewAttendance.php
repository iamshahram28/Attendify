<?php
require_once __DIR__ . '/../Includes/session.php';

$me = db_one($conn, "SELECT admissionNumber FROM tblstudents WHERE Id = ?", 'i', [(int)$_SESSION['userId']]);
if (!$me) { redirect('logout.php'); }

// Subjects that appear in this student's record (used for the filter)
$subjects = [];
$sr = db_result($conn, "SELECT DISTINCT sub.Id, sub.subjectName FROM tblattendance a JOIN tblsubjects sub ON sub.Id = a.subjectId WHERE a.admissionNo = ? ORDER BY sub.subjectName", 's', [$me['admissionNumber']]);
while ($s = $sr->fetch_assoc()) { $subjects[(int)$s['Id']] = $s['subjectName']; }

$statusMsg = '';
$from = $to = '';
$subjectId = 0;
$sql = "SELECT a.dateTimeTaken, a.status, sub.subjectName, st.sessionName, t.termName
    FROM tblattendance a
    JOIN tblsubjects sub ON sub.Id = a.subjectId
    JOIN tblsessionterm st ON st.Id = a.sessionTermId
    JOIN tblterm t ON t.Id = st.termId
    WHERE a.admissionNo = ?";
$types  = 's';
$params = [$me['admissionNumber']];

if (isset($_POST['view'])) {
    csrf_require_post();
    $from = post_str('fromDate', 10);
    $to   = post_str('toDate', 10);
    $subjectId = post_int('subject');
    if (($from !== '' && !valid_date($from)) || ($to !== '' && !valid_date($to))) {
        $statusMsg = alert_html('danger', 'Please enter valid dates.');
        $from = $to = '';
    } elseif ($from !== '' && $to !== '' && $from > $to) {
        $statusMsg = alert_html('danger', 'The "from" date must not be after the "to" date.');
        $from = $to = '';
    } else {
        if ($from !== '') { $sql .= " AND a.dateTimeTaken >= ?"; $types .= 's'; $params[] = $from; }
        if ($to !== '')   { $sql .= " AND a.dateTimeTaken <= ?"; $types .= 's'; $params[] = $to; }
        if ($subjectId && isset($subjects[$subjectId])) { $sql .= " AND a.subjectId = ?"; $types .= 'i'; $params[] = $subjectId; } else { $subjectId = 0; }
    }
}
$rows = [];
$rs = db_result($conn, $sql . " ORDER BY a.dateTimeTaken DESC, sub.subjectName", $types, $params);
while ($r = $rs->fetch_assoc()) { $rows[] = $r; }

portal_start('My Attendance', 'My Attendance');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary">Filter (optional)</h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <form method="post">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-4">
          <label for="subject">Subject</label>
          <select id="subject" name="subject" class="form-control">
            <option value="0">All subjects</option>
            <?php foreach ($subjects as $id => $name): ?>
              <option value="<?php echo (int)$id; ?>"<?php echo $id === $subjectId ? ' selected' : ''; ?>><?php echo e($name); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-xl-4">
          <label for="fromDate">From</label>
          <input type="date" class="form-control" id="fromDate" name="fromDate" value="<?php echo e($from); ?>">
        </div>
        <div class="col-xl-4">
          <label for="toDate">To</label>
          <input type="date" class="form-control" id="toDate" name="toDate" value="<?php echo e($to); ?>">
        </div>
      </div>
      <button type="submit" name="view" value="1" class="btn btn-primary">Filter</button>
      <a href="viewAttendance.php" class="btn btn-light ml-2">Reset</a>
    </form>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">My attendance records</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover js-datatable">
      <thead class="thead-light"><tr><th>#</th><th>Date</th><th>Subject</th><th>Session</th><th>Term</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?php echo $i + 1; ?></td>
          <td data-order="<?php echo e($r['dateTimeTaken']); ?>"><?php echo e(fmt_date($r['dateTimeTaken'])); ?></td>
          <td><?php echo e($r['subjectName']); ?></td>
          <td><?php echo e($r['sessionName']); ?></td>
          <td><?php echo e($r['termName']); ?></td>
          <td><?php echo status_badge($r['status']); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end(true);
