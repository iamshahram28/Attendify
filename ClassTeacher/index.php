<?php
require_once __DIR__ . '/../Includes/session.php';

$today = date('Y-m-d');
$rs = db_result($conn, "SELECT s.Id, s.subjectName, c.className, a.classArmName,
        (SELECT COUNT(*) FROM tblstudents st WHERE st.classArmId = s.classArmId) AS students,
        (SELECT COUNT(*) FROM tblattendance t WHERE t.subjectId = s.Id AND t.dateTimeTaken = ?) AS taken,
        (SELECT COUNT(*) FROM tblattendance t WHERE t.subjectId = s.Id AND t.dateTimeTaken = ? AND t.status = '1') AS present
    FROM tblsubjects s
    JOIN tblclass c ON c.Id = s.classId
    JOIN tblclassarms a ON a.Id = s.classArmId
    WHERE s.teacherId = ?
    ORDER BY c.className, a.classArmName, s.subjectName", 'ssi', [$today, $today, (int)$_SESSION['userId']]);
$subjects = [];
$totalStudents = $notTaken = 0;
while ($r = $rs->fetch_assoc()) {
    $subjects[] = $r;
    $totalStudents += (int)$r['students'];
    if ((int)$r['taken'] === 0 && (int)$r['students'] > 0) { $notTaken++; }
}
$records = (int)db_value($conn, "SELECT COUNT(*) FROM tblattendance att JOIN tblsubjects s ON s.Id = att.subjectId WHERE s.teacherId = ?", 'i', [(int)$_SESSION['userId']]);

$cards = [
    ['My subjects',            count($subjects), 'fa-book',            'text-primary'],
    ['Student seats',          $totalStudents,   'fa-users',           'text-info'],
    ['Not taken today',        $notTaken,        'fa-hourglass-half',  'text-warning'],
    ['Attendance records',     $records,         'fa-clipboard-list',  'text-secondary'],
];

portal_start('Dashboard', 'Teacher Dashboard');
?>
<div class="row mb-3">
  <?php foreach ($cards as $c): ?>
  <div class="col-xl-3 col-md-6 mb-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col mr-2">
            <div class="text-xs font-weight-bold text-uppercase mb-1"><?php echo e($c[0]); ?></div>
            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo e($c[1]); ?></div>
          </div>
          <div class="col-auto"><i class="fas <?php echo e($c[2]); ?> fa-2x <?php echo e($c[3]); ?>"></i></div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">My subjects - today, <?php echo e(date('d M Y')); ?></h6></div>
  <?php if (!$subjects): ?>
    <div class="card-body"><div class="alert alert-warning mb-0">No subjects have been assigned to you yet. Please ask the administrator.</div></div>
  <?php else: ?>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover">
      <thead class="thead-light"><tr><th>Subject</th><th>Class</th><th>Arm</th><th>Students</th><th>Today</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($subjects as $r): ?>
        <tr>
          <td><?php echo e($r['subjectName']); ?></td>
          <td><?php echo e($r['className']); ?></td>
          <td><?php echo e($r['classArmName']); ?></td>
          <td><?php echo (int)$r['students']; ?></td>
          <td><?php echo (int)$r['taken'] > 0
                ? '<span class="badge badge-success">Present ' . (int)$r['present'] . '</span> <span class="badge badge-danger">Absent ' . ((int)$r['taken'] - (int)$r['present']) . '</span>'
                : '<span class="badge badge-secondary">Not taken</span>'; ?></td>
          <td><a href="takeAttendance.php?subject=<?php echo (int)$r['Id']; ?>"><i class="fas fa-fw fa-clipboard-check"></i>Take attendance</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php portal_end();
