<?php
require_once __DIR__ . '/../Includes/session.php';

$me = db_one($conn, "SELECT s.firstName, s.lastName, s.admissionNumber, s.classArmId, c.className, a.classArmName
    FROM tblstudents s
    LEFT JOIN tblclass c ON c.Id = s.classId
    LEFT JOIN tblclassarms a ON a.Id = s.classArmId
    WHERE s.Id = ?", 'i', [(int)$_SESSION['userId']]);
if (!$me) { redirect('logout.php'); }

$st = db_one($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(status = '1'), 0) AS present FROM tblattendance WHERE admissionNo = ?", 's', [$me['admissionNumber']]);
$total   = (int)$st['total'];
$present = (int)$st['present'];
$absent  = $total - $present;
$pct     = $total > 0 ? round($present * 100 / $total, 1) : 0;
$barClass = $pct >= 75 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger');

// Every subject of the student's class arm, with the student's own record in it
$bySubject = db_result($conn, "SELECT sub.subjectName, t.firstName, t.lastName, COUNT(a.Id) AS total, COALESCE(SUM(a.status = '1'), 0) AS present
    FROM tblsubjects sub
    JOIN tblclassteacher t ON t.Id = sub.teacherId
    LEFT JOIN tblattendance a ON a.subjectId = sub.Id AND a.admissionNo = ?
    WHERE sub.classArmId = ?
    GROUP BY sub.Id, sub.subjectName, t.firstName, t.lastName
    ORDER BY sub.subjectName", 'ss', [$me['admissionNumber'], (string)$me['classArmId']]);

$recent = db_result($conn, "SELECT a.dateTimeTaken, a.status, sub.subjectName, st.sessionName, t.termName
    FROM tblattendance a
    JOIN tblsubjects sub ON sub.Id = a.subjectId
    JOIN tblsessionterm st ON st.Id = a.sessionTermId
    JOIN tblterm t ON t.Id = st.termId
    WHERE a.admissionNo = ?
    ORDER BY a.dateTimeTaken DESC, a.Id DESC LIMIT 10", 's', [$me['admissionNumber']]);

$cards = [
    ['Classes recorded', $total,     'fa-calendar',   'text-primary'],
    ['Present',          $present,   'fa-user-check', 'text-success'],
    ['Absent',           $absent,    'fa-user-times', 'text-danger'],
    ['Attendance rate',  $pct . '%', 'fa-percentage', 'text-info'],
];

portal_start('Dashboard', 'Student Dashboard');
?>
<div class="alert alert-light border">
  <b><?php echo e($me['firstName'] . ' ' . $me['lastName']); ?></b> &middot;
  Admission No: <b><?php echo e($me['admissionNumber']); ?></b> &middot;
  Class: <b><?php echo e(trim($me['className'] . ' - ' . $me['classArmName'], ' -')); ?></b>
</div>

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
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Overall attendance</h6></div>
  <div class="card-body">
    <div class="progress" style="height: 1.5rem;">
      <div class="progress-bar <?php echo $barClass; ?>" role="progressbar" style="width: <?php echo (float)$pct; ?>%" aria-valuenow="<?php echo (float)$pct; ?>" aria-valuemin="0" aria-valuemax="100"><?php echo $pct; ?>%</div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">My subjects</h6></div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover">
      <thead class="thead-light"><tr><th>Subject</th><th>Teacher</th><th>Present</th><th>Absent</th><th>Rate</th></tr></thead>
      <tbody>
      <?php $n = 0; while ($r = $bySubject->fetch_assoc()): $n++;
        $tot = (int)$r['total']; $pr = (int)$r['present']; $rate = $tot > 0 ? round($pr * 100 / $tot, 1) . '%' : '-'; ?>
        <tr>
          <td><?php echo e($r['subjectName']); ?></td>
          <td><?php echo e($r['firstName'] . ' ' . $r['lastName']); ?></td>
          <td><?php echo $pr; ?></td>
          <td><?php echo $tot - $pr; ?></td>
          <td><?php echo e($rate); ?></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($n === 0): ?><tr><td colspan="5" class="text-center text-muted">No subjects have been set up for your class yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header py-3 d-flex align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary">Recent attendance</h6>
    <a href="viewAttendance.php" class="small">View all</a>
  </div>
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush table-hover">
      <thead class="thead-light"><tr><th>Date</th><th>Subject</th><th>Session</th><th>Term</th><th>Status</th></tr></thead>
      <tbody>
      <?php $n = 0; while ($r = $recent->fetch_assoc()): $n++; ?>
        <tr>
          <td><?php echo e(fmt_date($r['dateTimeTaken'])); ?></td>
          <td><?php echo e($r['subjectName']); ?></td>
          <td><?php echo e($r['sessionName']); ?></td>
          <td><?php echo e($r['termName']); ?></td>
          <td><?php echo status_badge($r['status']); ?></td>
        </tr>
      <?php endwhile; ?>
      <?php if ($n === 0): ?><tr><td colspan="5" class="text-center text-muted">No attendance has been recorded for you yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end();
