<?php
// Bulk-add students from a CSV file into one class arm.
require_once __DIR__ . '/../Includes/session.php';

const IMPORT_MAX_ROWS = 200;

// Sample file to fill in
if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="Attendify-students-template.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['firstName', 'lastName', 'otherName', 'admissionNumber'], ',', '"', '\\');
    fputcsv($out, ['Ayesha', 'Khan', '', 'BSCS28-001'], ',', '"', '\\');
    fputcsv($out, ['Ali', 'Raza', 'Ahmed', 'BSCS28-002'], ',', '"', '\\');
    fclose($out);
    exit;
}

$statusMsg = '';
$created = [];   // [admissionNumber, full name, temporary password]
$skipped = [];   // [line number, reason]
$old = [];

if (isset($_POST['import'])) {
    csrf_require_post();
    $old = $_POST;
    $classId    = post_int('classId');
    $classArmId = post_int('classArmId');
    $file = $_FILES['csvfile'] ?? null;

    if (!$classId || !$classArmId || db_value($conn, "SELECT COUNT(*) FROM tblclassarms WHERE Id = ? AND classId = ?", 'is', [$classArmId, (string)$classId]) == 0) {
        $statusMsg = alert_html('danger', 'Please choose a class and a class arm.');
    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $statusMsg = alert_html('danger', 'Please choose a CSV file to upload (it may be too large for the server).');
    } elseif ($file['size'] > 1000000) {
        $statusMsg = alert_html('danger', 'The file is too large (limit 1 MB).');
    } elseif (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        $statusMsg = alert_html('danger', 'Please upload a .csv file. In Excel use File > Save As > CSV.');
    } else {
        @set_time_limit(180);   // each password is hashed, which takes a moment per student
        $fh = fopen($file['tmp_name'], 'r');
        $line = 0;
        $seen = [];
        while (($cells = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            $line++;
            if ($line === 1 && isset($cells[0])) { $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$cells[0]); }
            $cells = array_map(function ($c) { return trim((string)$c); }, $cells);
            if (count(array_filter($cells, 'strlen')) === 0) { continue; }                       // blank line
            if ($line === 1 && in_array(strtolower(str_replace(' ', '', $cells[0])), ['firstname', 'first_name'], true)) { continue; } // header row
            if (count($created) + count($skipped) >= IMPORT_MAX_ROWS) { $skipped[] = [$line, 'Row limit reached (' . IMPORT_MAX_ROWS . ' per import). Import the rest in a second file.']; break; }

            if (count($cells) === 3)      { list($first, $last, $adm) = $cells; $other = ''; }
            elseif (count($cells) >= 4)   { list($first, $last, $other, $adm) = $cells; }
            else                          { $skipped[] = [$line, 'Expected: firstName, lastName, otherName, admissionNumber']; continue; }
            $first = str_cut($first, 50); $last = str_cut($last, 50); $other = str_cut($other, 50);

            $err = student_error($conn, $first, $last, $adm, $classId, $classArmId);
            if ($err === '' && isset($seen[strtolower($adm)])) { $err = 'Repeated in this file.'; }
            if ($err === '' && db_value($conn, "SELECT COUNT(*) FROM tblstudents WHERE admissionNumber = ?", 's', [$adm]) > 0) { $err = 'Admission number already exists.'; }
            if ($err !== '') { $skipped[] = [$line, $adm . ': ' . $err]; continue; }

            $tmp = random_password();
            if (db_exec($conn, "INSERT INTO tblstudents (firstName, lastName, otherName, admissionNumber, password, classId, classArmId, dateCreated) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        'ssssssss', [$first, $last, $other, $adm, password_hash($tmp, PASSWORD_DEFAULT), (string)$classId, (string)$classArmId, date('Y-m-d')]) !== false) {
                $seen[strtolower($adm)] = true;
                $created[] = [$adm, trim($first . ' ' . $last), $tmp];
            } else {
                $skipped[] = [$line, $adm . ': could not be saved.'];
            }
        }
        fclose($fh);
        $statusMsg = (count($created) || count($skipped)) ? '' : alert_html('warning', 'The file contained no students.');
    }
}

$classes = db_result($conn, "SELECT Id, className FROM tblclass ORDER BY className");
portal_start('Import Students', 'Import Students from CSV');
?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex flex-wrap align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-primary">Upload a CSV file</h6>
    <?php echo $statusMsg; ?>
  </div>
  <div class="card-body">
    <p class="text-muted">Columns: <code>firstName, lastName, otherName, admissionNumber</code> (otherName may be empty; a header row is optional).
      All students in the file go into the class arm you choose below. Up to <?php echo IMPORT_MAX_ROWS; ?> students per file.
      <a href="?template=1"><i class="fas fa-download"></i> Download a sample file</a></p>
    <form method="post" enctype="multipart/form-data" autocomplete="off">
      <?php echo csrf_field(); ?>
      <div class="form-group row mb-3">
        <div class="col-xl-4">
          <label for="classId">Class <span class="text-danger">*</span></label>
          <select required name="classId" id="classId" class="form-control" data-arms="#armBox" data-arms-url="ajaxClassArms.php" data-selected="<?php echo (int)($old['classArmId'] ?? 0); ?>">
            <option value="">--Select Class--</option>
            <?php while ($c = $classes->fetch_assoc()): ?>
              <option value="<?php echo (int)$c['Id']; ?>"<?php echo ((string)($old['classId'] ?? '') === (string)$c['Id']) ? ' selected' : ''; ?>><?php echo e($c['className']); ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="col-xl-4">
          <label for="classArmId">Class arm <span class="text-danger">*</span></label>
          <div id="armBox"><select required id="classArmId" name="classArmId" class="form-control" aria-label="Class arm"><option value="">--Select Class First--</option></select></div>
        </div>
        <div class="col-xl-4">
          <label for="csvfile">CSV file <span class="text-danger">*</span></label>
          <input type="file" class="form-control-file" id="csvfile" name="csvfile" accept=".csv,text/csv" required>
        </div>
      </div>
      <button type="submit" name="import" value="1" class="btn btn-primary">Import</button>
      <a href="createStudents.php" class="btn btn-light ml-2">Back to Students</a>
    </form>
  </div>
</div>

<?php if ($created): ?>
<div class="card mb-4">
  <div class="card-header py-3 d-flex align-items-center justify-content-between">
    <h6 class="m-0 font-weight-bold text-success"><?php echo count($created); ?> student(s) added</h6>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-print="1"><i class="fas fa-print"></i> Print</button>
  </div>
  <div class="card-body pb-0"><div class="alert alert-warning py-2">These temporary passwords are shown <b>only once</b>. Print or copy them now and hand them to the students.</div></div>
  <div class="table-responsive p-3">
    <table class="table table-sm table-bordered">
      <thead class="thead-light"><tr><th>#</th><th>Admission No (login)</th><th>Name</th><th>Temporary password</th></tr></thead>
      <tbody>
      <?php foreach ($created as $i => $c): ?>
        <tr><td><?php echo $i + 1; ?></td><td><?php echo e($c[0]); ?></td><td><?php echo e($c[1]); ?></td><td><code><?php echo e($c[2]); ?></code></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php if ($skipped): ?>
<div class="card mb-4">
  <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-danger"><?php echo count($skipped); ?> row(s) skipped</h6></div>
  <div class="table-responsive p-3">
    <table class="table table-sm table-bordered">
      <thead class="thead-light"><tr><th>Line</th><th>Reason</th></tr></thead>
      <tbody>
      <?php foreach ($skipped as $s): ?>
        <tr><td><?php echo (int)$s[0]; ?></td><td><?php echo e($s[1]); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif;
portal_end();
