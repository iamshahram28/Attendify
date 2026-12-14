<?php
// Health check for the administrator: server, database and configuration problems, in plain language.
require_once __DIR__ . '/../Includes/session.php';

$checks = [];   // [group, label, status ok|warn|fail, detail]
function check(&$checks, $group, $label, $status, $detail = '') { $checks[] = [$group, $label, $status, $detail]; }

//------------------------Server------------------------
check($checks, 'Server', 'PHP version', version_compare(PHP_VERSION, '7.3.0', '>=') ? 'ok' : 'fail', PHP_VERSION . ' (needs 7.3 or newer)');
check($checks, 'Server', 'MySQL driver (mysqlnd)', method_exists('mysqli_stmt', 'get_result') ? 'ok' : 'fail', method_exists('mysqli_stmt', 'get_result') ? 'Available' : 'The mysqlnd driver is missing - ask your host to enable it.');
check($checks, 'Server', 'Multi-byte strings (mbstring)', function_exists('mb_substr') ? 'ok' : 'warn', function_exists('mb_substr') ? 'Available' : 'Not installed; names with non-English letters may be cut incorrectly.');
check($checks, 'Server', 'Database server', 'ok', $conn->server_info);
check($checks, 'Server', 'Time zone', APP_TIMEZONE === 'UTC' ? 'warn' : 'ok', APP_TIMEZONE === 'UTC' ? 'UTC - if you are not in UTC, set APP_TIMEZONE in Includes/config.php so "today" is correct.' : APP_TIMEZONE . ' (now ' . date('d M Y H:i') . ')');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
check($checks, 'Server', 'HTTPS', ($https || is_local_request()) ? 'ok' : 'warn', $https ? 'Secure connection' : (is_local_request() ? 'Not needed on localhost' : 'Not using HTTPS - passwords travel unencrypted. Enable SSL on your host.'));
check($checks, 'Server', 'Error display', APP_DEBUG ? 'warn' : 'ok', APP_DEBUG ? 'APP_DEBUG is true: set it to false before going live.' : 'Off (errors are logged, not shown)');

//------------------------Database------------------------
$expected = ['tbladmin', 'tblclass', 'tblclassarms', 'tblclassteacher', 'tblsubjects', 'tblstudents', 'tblterm', 'tblsessionterm', 'tblattendance', 'tblpasswordreset', 'tblloginattempts'];
$engines = [];
$rs = db_result($conn, "SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
while ($r = $rs->fetch_assoc()) { $engines[strtolower($r['TABLE_NAME'])] = $r['ENGINE']; }
$missing = array_values(array_filter($expected, function ($t) use ($engines) { return !isset($engines[$t]); }));
check($checks, 'Database', 'Tables', $missing ? 'fail' : 'ok', $missing ? 'Missing: ' . implode(', ', $missing) . ' - import / upgrade the database (see README).' : 'All ' . count($expected) . ' tables present');
$notInno = array_values(array_filter($expected, function ($t) use ($engines) { return isset($engines[$t]) && strcasecmp((string)$engines[$t], 'InnoDB') !== 0; }));
check($checks, 'Database', 'Storage engine', $notInno ? 'fail' : 'ok', $notInno ? 'Not InnoDB: ' . implode(', ', $notInno) . ' (needed for data-integrity rules).' : 'InnoDB');
$fks = (int)db_value($conn, "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
check($checks, 'Database', 'Integrity rules (foreign keys)', $fks >= 3 ? 'ok' : 'fail', $fks . ' found (3 expected)');
$sess = db_one($conn, "SELECT s.sessionName, t.termName FROM tblsessionterm s JOIN tblterm t ON t.Id = s.termId WHERE s.isActive = '1' LIMIT 1");
check($checks, 'Database', 'Active session / term', $sess ? 'ok' : 'fail', $sess ? $sess['sessionName'] . ' - ' . $sess['termName'] : 'None - teachers cannot take attendance. Activate one on the Session & Term page.');

//------------------------School setup------------------------
$noSubjectArms = (int)db_value($conn, "SELECT COUNT(*) FROM tblclassarms a WHERE NOT EXISTS (SELECT 1 FROM tblsubjects s WHERE s.classArmId = a.Id)");
check($checks, 'School setup', 'Class arms without subjects', $noSubjectArms ? 'warn' : 'ok', $noSubjectArms ? $noSubjectArms . ' arm(s) have no subjects, so no attendance can be taken there.' : 'Every arm has at least one subject');
$stuNoSubj = (int)db_value($conn, "SELECT COUNT(*) FROM tblstudents st WHERE NOT EXISTS (SELECT 1 FROM tblsubjects s WHERE s.classArmId = st.classArmId)");
check($checks, 'School setup', 'Students whose arm has no subjects', $stuNoSubj ? 'warn' : 'ok', $stuNoSubj ? $stuNoSubj . ' student(s) will never appear on an attendance sheet.' : 'None');
$idleTeachers = (int)db_value($conn, "SELECT COUNT(*) FROM tblclassteacher t WHERE NOT EXISTS (SELECT 1 FROM tblsubjects s WHERE s.teacherId = t.Id)");
check($checks, 'School setup', 'Teachers without subjects', $idleTeachers ? 'warn' : 'ok', $idleTeachers ? $idleTeachers . ' teacher(s) have nothing to take attendance for.' : 'None');
$badArm = (int)db_value($conn, "SELECT COUNT(*) FROM tblstudents st LEFT JOIN tblclassarms a ON a.Id = st.classArmId AND a.classId = st.classId WHERE a.Id IS NULL");
check($checks, 'School setup', 'Students with an invalid class/arm', $badArm ? 'fail' : 'ok', $badArm ? $badArm . ' student(s) point to a class/arm that no longer exists - edit them on the Students page.' : 'None');

//------------------------Security------------------------
$defaultPw = 0; $defaultMail = 0;
$ar = db_result($conn, "SELECT emailAddress, password FROM tbladmin");
while ($a = $ar->fetch_assoc()) {
    if (check_password('Password@123', $a['password'])) { $defaultPw++; }
    if (strtolower($a['emailAddress']) === 'admin@mail.com') { $defaultMail++; }
}
check($checks, 'Security', 'Default administrator password', $defaultPw ? 'fail' : 'ok', $defaultPw ? 'Still "Password@123" (it is in the README). Change it now on the Change Password page.' : 'Changed');
check($checks, 'Security', 'Default administrator email', $defaultMail ? 'warn' : 'ok', $defaultMail ? 'Still admin@mail.com. Change it on the Change Password page.' : 'Changed');
$demoTeachers = (int)db_value($conn, "SELECT COUNT(*) FROM tblclassteacher WHERE emailAddress IN ('teacher@mail.com','teacher2@mail.com','teacher3@gmail.com','teacher4@mail.com')");
$demoStudents = (int)db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE admissionNumber IN ('AMS005','AMS007','AMS011','AMS012','AMS015','AMS017','AMS019','AMS021','AMS110','AMS133','AMS135','AMS144','AMS148','AMS151','AMS159','AMS161')");
check($checks, 'Security', 'Demo data', ($demoTeachers || $demoStudents) ? 'warn' : 'ok', ($demoTeachers || $demoStudents) ? "Demo accounts still exist ($demoTeachers teachers, $demoStudents students) with publicly known passwords. Delete them before going live." : 'None found');
$root = dirname(__DIR__);
check($checks, 'Security', 'Protected folders', (is_file($root . '/Includes/.htaccess') && is_file($root . '/database/.htaccess')) ? 'ok' : 'warn',
      (is_file($root . '/Includes/.htaccess') && is_file($root . '/database/.htaccess')) ? '.htaccess files present (Apache)' : 'The .htaccess files in Includes/ and database/ are missing - upload them too.');

$count = ['ok' => 0, 'warn' => 0, 'fail' => 0];
foreach ($checks as $c) { $count[$c[2]]++; }
$badge = ['ok' => 'badge-success">OK', 'warn' => 'badge-warning">Warning', 'fail' => 'badge-danger">Problem'];

portal_start('System Check', 'System Check');
?>
<div class="alert alert-<?php echo $count['fail'] ? 'danger' : ($count['warn'] ? 'warning' : 'success'); ?>">
  <?php if ($count['fail']): ?><b><?php echo $count['fail']; ?> problem(s)</b> must be fixed before using the system for real.
  <?php elseif ($count['warn']): ?>No blocking problems, but <b><?php echo $count['warn']; ?> warning(s)</b> should be looked at before going live.
  <?php else: ?><b>Everything looks good.</b> The system is ready.<?php endif; ?>
  <a href="systemCheck.php" class="alert-link ml-2">Check again</a>
</div>
<div class="card mb-4">
  <div class="table-responsive p-3">
    <table class="table align-items-center table-flush">
      <thead class="thead-light"><tr><th>Area</th><th>Check</th><th>Result</th><th>Details</th></tr></thead>
      <tbody>
      <?php foreach ($checks as $c): ?>
        <tr>
          <td><?php echo e($c[0]); ?></td>
          <td><?php echo e($c[1]); ?></td>
          <td><span class="badge <?php echo $badge[$c[2]]; ?></span></td>
          <td><?php echo e($c[3]); ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php portal_end();
