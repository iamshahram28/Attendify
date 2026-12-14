<?php
require_once __DIR__ . '/../Includes/session.php';

$active = db_one($conn, "SELECT s.sessionName, t.termName FROM tblsessionterm s JOIN tblterm t ON t.Id = s.termId WHERE s.isActive = '1' LIMIT 1");
$cards = [
    ['Students',          db_value($conn, "SELECT COUNT(*) FROM tblstudents"),       'fa-users',              'text-info',      'createStudents.php'],
    ['Teachers',          db_value($conn, "SELECT COUNT(*) FROM tblclassteacher"),   'fa-chalkboard-teacher', 'text-danger',    'createClassTeacher.php'],
    ['Classes',           db_value($conn, "SELECT COUNT(*) FROM tblclass"),          'fa-chalkboard',         'text-primary',   'createClass.php'],
    ['Class Arms',        db_value($conn, "SELECT COUNT(*) FROM tblclassarms"),      'fa-code-branch',        'text-success',   'createClassArms.php'],
    ['Subjects',          db_value($conn, "SELECT COUNT(*) FROM tblsubjects"),       'fa-book',               'text-warning',   'createSubjects.php'],
    ['Session &amp; Terms', db_value($conn, "SELECT COUNT(*) FROM tblsessionterm"),  'fa-calendar-alt',       'text-warning',   'createSessionTerm.php'],
    ['Attendance Records', db_value($conn, "SELECT COUNT(*) FROM tblattendance"),    'fa-clipboard-list',     'text-secondary', null],
    ['Active Session',    $active ? $active['sessionName'] . ' - ' . $active['termName'] : 'None set', 'fa-calendar-check', 'text-success', 'createSessionTerm.php'],
];

portal_start('Dashboard', 'Administrator Dashboard');
?>
<div class="row mb-3">
  <?php foreach ($cards as $c): ?>
  <div class="col-xl-3 col-md-6 mb-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col mr-2">
            <div class="text-xs font-weight-bold text-uppercase mb-1"><?php echo $c[0]; ?></div>
            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo e($c[1]); ?></div>
            <?php if ($c[4]): ?><a class="small stretched-link" href="<?php echo e($c[4]); ?>">Manage</a><?php endif; ?>
          </div>
          <div class="col-auto"><i class="fas <?php echo e($c[2]); ?> fa-2x <?php echo e($c[3]); ?>"></i></div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php portal_end();
