<?php
/*
 * Shared helpers: session handling, output escaping, CSRF protection, prepared-statement
 * wrappers, password handling, login throttling and the common page layout.
 */
if (defined('APP_HELPERS_LOADED')) { return; }
define('APP_HELPERS_LOADED', true);

if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Configuration file missing: copy Includes/config.sample.php to Includes/config.php and edit it (see README.md).');
}
require_once __DIR__ . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set(APP_TIMEZONE);

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

/* ---------- Session ---------- */
function app_session_start() {
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('AMSSESSID');
    session_start();
}
app_session_start();

/* ---------- Output / input ---------- */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function alert_html($type, $message) {
    return "<div class='alert alert-" . e($type) . " mb-3 py-2' role='alert'>" . e($message) . "</div>";
}

/** Cut a string to $max characters (multi-byte safe when mbstring is installed). */
function str_cut($v, $max) {
    $v = (string)$v;
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}

function post_str($key, $max = 255) {
    return str_cut(isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '', $max);
}

function post_int($key) {
    return (isset($_POST[$key]) && ctype_digit((string)$_POST[$key])) ? (int)$_POST[$key] : 0;
}

function get_int($key) {
    return (isset($_GET[$key]) && is_string($_GET[$key]) && ctype_digit($_GET[$key])) ? (int)$_GET[$key] : 0;
}

function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function fmt_date($d) {
    $t = strtotime((string)$d);
    return $t ? date('d M Y', $t) : (string)$d;
}

/** One-shot message that survives a redirect (post/redirect/get). */
function flash_set($type, $message) { $_SESSION['flash'] = [$type, $message]; }
function flash_get() {
    if (empty($_SESSION['flash'])) { return ''; }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return alert_html($f[0], $f[1]);
}

function status_badge($status) {
    return ((string)$status === '1')
        ? '<span class="badge badge-success">Present</span>'
        : '<span class="badge badge-danger">Absent</span>';
}

/** Neutralise spreadsheet formulas in exported text (CSV injection). */
function csv_safe($v) {
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

/** True when the request comes from the server itself (localhost). */
function is_local_request() {
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/* ---------- CSRF ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid($token) {
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** Stop the request unless the POSTed form carries a valid token. */
function csrf_require_post() {
    if (!csrf_valid($_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Security check failed (invalid or expired form). Please go back, refresh the page and try again.');
    }
}

/** Stop the request unless the link carries a valid token (?token=...). */
function csrf_require_get() {
    if (!csrf_valid($_GET['token'] ?? '')) {
        http_response_code(419);
        exit('Security check failed (invalid or expired link). Please go back, refresh the page and try again.');
    }
}

/* ---------- Prepared statements ---------- */
function db_stmt($conn, $sql, $types = '', $params = []) {
    $st = $conn->prepare($sql);
    if (!$st) { error_log('SQL prepare failed: ' . $conn->error); return false; }
    if ($types !== '') { $st->bind_param($types, ...$params); }
    if (!$st->execute()) { error_log('SQL execute failed: ' . $st->error); $st->close(); return false; }
    return $st;
}

/** Run a SELECT and return a mysqli_result (an empty result on failure). */
function db_result($conn, $sql, $types = '', $params = []) {
    $st = db_stmt($conn, $sql, $types, $params);
    $res = $st ? $st->get_result() : false;
    if ($st) { $st->close(); }
    return $res ? $res : $conn->query('SELECT 1 FROM DUAL WHERE 1=0');
}

function db_one($conn, $sql, $types = '', $params = []) {
    $row = db_result($conn, $sql, $types, $params)->fetch_assoc();
    return $row ? $row : null;
}

/** First column of the first row (e.g. a COUNT(*)), or 0 when there is none. */
function db_value($conn, $sql, $types = '', $params = []) {
    $row = db_result($conn, $sql, $types, $params)->fetch_row();
    return $row ? $row[0] : 0;
}

/** Run INSERT/UPDATE/DELETE. Returns affected rows (int) or false on error. */
function db_exec($conn, $sql, $types = '', $params = []) {
    $st = db_stmt($conn, $sql, $types, $params);
    if (!$st) { return false; }
    $n = $st->affected_rows;
    $st->close();
    return $n;
}

/* ---------- Passwords ---------- */
function password_is_legacy($stored) {
    return !preg_match('/^\$(2y|2a|2b|argon2i|argon2id)\$/', (string)$stored);
}

/** Accepts modern hashes, and legacy MD5 / plain-text values (upgraded after login). */
function check_password($plain, $stored) {
    $stored = (string)$stored;
    if (!password_is_legacy($stored)) { return password_verify($plain, $stored); }
    return hash_equals(strtolower($stored), md5($plain)) || hash_equals($stored, $plain);
}

function password_policy_error($pw) {
    if (strlen($pw) < 8)                { return 'Password must be at least 8 characters long.'; }
    if (!preg_match('/[A-Za-z]/', $pw)) { return 'Password must contain at least one letter.'; }
    if (!preg_match('/[0-9]/', $pw))    { return 'Password must contain at least one number.'; }
    return '';
}

/** Random temporary password (no look-alike characters). */
function random_password($len = 10) {
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) { $out .= $chars[random_int(0, strlen($chars) - 1)]; }
    return $out . random_int(2, 9);
}

/** Roles that can sign in: [table, login column, session role, dashboard]. */
function role_map() {
    return [
        'Administrator' => ['tbladmin',        'emailAddress',    'admin',   'Admin/index.php'],
        'Teacher'       => ['tblclassteacher', 'emailAddress',    'teacher', 'ClassTeacher/index.php'],
        'Student'       => ['tblstudents',     'admissionNumber', 'student', 'Student/index.php'],
    ];
}

/** The role_map entry for a session role ('admin' | 'teacher' | 'student'), or null. */
function role_by_session($role) {
    foreach (role_map() as $m) { if ($m[2] === $role) { return $m; } }
    return null;
}

/* ---------- Login throttling ----------
 * Failed attempts are counted per account from one IP (5 per 15 minutes) and per IP overall (40 per 15 minutes),
 * so one mistyped password does not lock out a whole school that shares a single IP address.
 * The `ip` column stores a throttle key: "ip:<address>" or "u:<sha1(address|account)>".
 */
function client_ip() { return $_SERVER['REMOTE_ADDR'] ?? 'unknown'; }
function throttle_key_ip()          { return 'ip:' . substr(client_ip(), 0, 42); }
function throttle_key_user($user)   { return 'u:' . sha1(client_ip() . '|' . strtolower(trim((string)$user))); }

function throttle_count($conn, $key) {
    return (int)db_value($conn, "SELECT COUNT(*) FROM tblloginattempts WHERE ip = ? AND attemptedAt > (NOW() - INTERVAL 15 MINUTE)", 's', [$key]);
}

function login_blocked($conn, $user = '') {
    return throttle_count($conn, throttle_key_ip()) >= 40
        || ($user !== '' && throttle_count($conn, throttle_key_user($user)) >= 5);
}

function login_fail($conn, $user = '') {
    db_exec($conn, "DELETE FROM tblloginattempts WHERE attemptedAt < (NOW() - INTERVAL 1 DAY)");
    db_exec($conn, "INSERT INTO tblloginattempts (ip) VALUES (?)", 's', [throttle_key_ip()]);
    if ($user !== '') { db_exec($conn, "INSERT INTO tblloginattempts (ip) VALUES (?)", 's', [throttle_key_user($user)]); }
}

/** After a successful sign-in only that account's counter is reset (the per-IP counter keeps protecting against guessing). */
function login_clear($conn, $user = '') {
    if ($user !== '') { db_exec($conn, "DELETE FROM tblloginattempts WHERE ip = ?", 's', [throttle_key_user($user)]); }
}

/** Base URL of the site (used to build reset links). */
function app_base_url() {
    if (APP_URL !== '') { return rtrim(APP_URL, '/'); }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir;
}

/** Validate the submitted student fields; returns an error string or ''. */
function student_error($conn, $first, $last, $adm, $classId, $classArmId) {
    if ($first === '' || $last === '') { return 'First name and last name are required.'; }
    if (!preg_match('/^[A-Za-z0-9\-\/_]{2,30}$/', $adm)) { return 'Admission number must be 2-30 letters, numbers, - / or _.'; }
    if (!$classId || !$classArmId) { return 'Please choose a class and a class arm.'; }
    if (db_value($conn, "SELECT COUNT(*) FROM tblclassarms WHERE Id = ? AND classId = ?", 'is', [$classArmId, (string)$classId]) == 0) {
        return 'That class arm does not belong to the selected class.';
    }
    return '';
}

/* ---------- Teacher's subjects ---------- */
/** Subjects taught by the signed-in teacher, keyed by subject id (with class and arm names). */
function teacher_subjects($conn) {
    $out = [];
    $rs = db_result($conn, "SELECT s.Id, s.subjectName, s.classId, s.classArmId, c.className, a.classArmName
        FROM tblsubjects s
        JOIN tblclass c ON c.Id = s.classId
        JOIN tblclassarms a ON a.Id = s.classArmId
        WHERE s.teacherId = ?
        ORDER BY c.className, a.classArmName, s.subjectName", 'i', [(int)$_SESSION['userId']]);
    while ($r = $rs->fetch_assoc()) { $out[(int)$r['Id']] = $r; }
    return $out;
}

/** "Mathematics (Nine - N1)" */
function subject_label($s) {
    return $s['subjectName'] . ' (' . $s['className'] . ' - ' . $s['classArmName'] . ')';
}

/** The subject chosen in ?subject= / POST subject, if the teacher really teaches it; otherwise their first subject (0 if none). */
function selected_subject($subjects, $key = 'subject') {
    $id = isset($_POST[$key]) ? post_int($key) : get_int($key);
    if (isset($subjects[$id])) { return $id; }
    reset($subjects);
    return $subjects ? (int)key($subjects) : 0;
}

/** Drop-down that reloads the page (GET) when another subject is chosen. */
function subject_picker($subjects, $selected) {
    echo '<form method="get" class="form-inline"><label for="subject" class="mr-2 font-weight-bold mb-0">Subject</label>'
       . '<select id="subject" name="subject" class="form-control mr-2" data-autosubmit="1">';
    foreach ($subjects as $id => $s) {
        echo '<option value="' . (int)$id . '"' . ((int)$id === (int)$selected ? ' selected' : '') . '>' . e(subject_label($s)) . '</option>';
    }
    echo '</select><noscript><button type="submit" class="btn btn-primary">Show</button></noscript></form>';
}

/** "?, ?, ?" for an IN (...) list of $n values. */
function placeholders($n) { return implode(', ', array_fill(0, max(1, (int)$n), '?')); }

/** Attendance rows joined with student, subject, class, arm and session names. $where must be trusted SQL. */
function attendance_rows($conn, $where, $types = '', $params = []) {
    $rs = db_result($conn, "SELECT att.status, att.dateTimeTaken, sub.subjectName, c.className, a.classArmName, st.sessionName, t.termName,
            s.firstName, s.lastName, s.otherName, s.admissionNumber
            FROM tblattendance att
            JOIN tblsubjects sub ON sub.Id = att.subjectId
            JOIN tblclass c ON c.Id = sub.classId
            JOIN tblclassarms a ON a.Id = sub.classArmId
            JOIN tblsessionterm st ON st.Id = att.sessionTermId
            JOIN tblterm t ON t.Id = st.termId
            JOIN tblstudents s ON s.admissionNumber = att.admissionNo
            WHERE $where
            ORDER BY att.dateTimeTaken DESC, sub.subjectName, LENGTH(s.admissionNumber), s.admissionNumber", $types, $params);
    $rows = [];
    while ($r = $rs->fetch_assoc()) { $rows[] = $r; }
    return $rows;
}

/** The standard attendance table for rows from attendance_rows(). */
function attendance_table($rows) {
    echo '<div class="table-responsive p-3"><table class="table align-items-center table-flush table-hover js-datatable">'
       . '<thead class="thead-light"><tr><th>#</th><th>First Name</th><th>Last Name</th><th>Other Name</th><th>Admission No</th><th>Class</th><th>Class Arm</th><th>Subject</th><th>Session</th><th>Term</th><th>Status</th><th>Date</th></tr></thead><tbody>';
    foreach ($rows as $i => $r) {
        echo '<tr><td>' . ($i + 1) . '</td><td>' . e($r['firstName']) . '</td><td>' . e($r['lastName']) . '</td><td>' . e($r['otherName']) . '</td><td>' . e($r['admissionNumber'])
           . '</td><td>' . e($r['className']) . '</td><td>' . e($r['classArmName']) . '</td><td>' . e($r['subjectName']) . '</td><td>' . e($r['sessionName']) . '</td><td>' . e($r['termName'])
           . '</td><td>' . status_badge($r['status']) . '</td><td data-order="' . e($r['dateTimeTaken']) . '">' . e(fmt_date($r['dateTimeTaken'])) . '</td></tr>';
    }
    echo '</tbody></table></div>';
}

/* ---------- Page layout ---------- */
const LOGO_DIR = 'assets/img/logo/';

/** <head> of every page. $base is the path back to the project root ('' or '../'). */
function page_head($title, $base = '../') {
    $b = e($base);
    echo "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n"
       . "  <meta charset=\"utf-8\">\n"
       . "  <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
       . "  <meta name=\"description\" content=\"" . e(APP_NAME . ' - ' . APP_TAGLINE) . "\">\n"
       . "  <title>" . e($title . ' | ' . APP_NAME) . "</title>\n"
       . "  <link rel=\"icon\" type=\"image/png\" href=\"{$b}" . LOGO_DIR . "favicon.png\">\n"
       . "  <link rel=\"icon\" type=\"image/x-icon\" href=\"{$b}" . LOGO_DIR . "favicon.ico\">\n"
       . "  <link rel=\"apple-touch-icon\" href=\"{$b}" . LOGO_DIR . "apple-touch-icon.png\">\n"
       . "  <link href=\"{$b}vendor/fontawesome-free/css/all.min.css\" rel=\"stylesheet\">\n"
       . "  <link href=\"{$b}vendor/bootstrap/css/bootstrap.min.css\" rel=\"stylesheet\">\n"
       . "  <link href=\"{$b}assets/css/ruang-admin.min.css\" rel=\"stylesheet\">\n"
       . "  <link href=\"{$b}assets/css/attendify.css\" rel=\"stylesheet\">\n"
       . "</head>\n";
}

/** Script tags that close every page. */
function page_scripts($base = '../', $datatables = false) {
    $b = e($base);
    echo "<script src=\"{$b}vendor/jquery/jquery.min.js\"></script>\n"
       . "<script src=\"{$b}vendor/bootstrap/js/bootstrap.bundle.min.js\"></script>\n"
       . "<script src=\"{$b}vendor/jquery-easing/jquery.easing.min.js\"></script>\n"
       . "<script src=\"{$b}assets/js/ruang-admin.min.js\"></script>\n";
    if ($datatables) {
        echo "<script src=\"{$b}vendor/datatables/jquery.dataTables.min.js\"></script>\n"
           . "<script src=\"{$b}vendor/datatables/dataTables.bootstrap4.min.js\"></script>\n";
    }
    echo "<script src=\"{$b}assets/js/app.js\"></script>\n";
}

/** Sidebar entries per role: [label, page, icon] for links, [heading] for section titles. */
function sidebar_menu($role) {
    $menus = [
        'admin' => [
            ['Dashboard', 'index.php', 'fa-tachometer-alt'],
            ['Class Setup'],
            ['Classes', 'createClass.php', 'fa-chalkboard'],
            ['Class Arms', 'createClassArms.php', 'fa-code-branch'],
            ['Subjects', 'createSubjects.php', 'fa-book'],
            ['People'],
            ['Teachers', 'createClassTeacher.php', 'fa-chalkboard-teacher'],
            ['Students', 'createStudents.php', 'fa-user-graduate'],
            ['Import Students', 'importStudents.php', 'fa-file-upload'],
            ['Academic Calendar'],
            ['Session &amp; Term', 'createSessionTerm.php', 'fa-calendar-alt'],
            ['Account'],
            ['System Check', 'systemCheck.php', 'fa-heartbeat'],
            ['Change Password', 'changePassword.php', 'fa-key'],
        ],
        'teacher' => [
            ['Dashboard', 'index.php', 'fa-tachometer-alt'],
            ['My Classes'],
            ['View Students', 'viewStudents.php', 'fa-user-graduate'],
            ['Attendance'],
            ['Take Attendance', 'takeAttendance.php', 'fa-clipboard-check'],
            ['Subject Attendance', 'viewAttendance.php', 'fa-calendar-alt'],
            ['Student Attendance', 'viewStudentAttendance.php', 'fa-user-clock'],
            ["Today's Report (CSV)", 'downloadRecord.php', 'fa-file-download'],
            ['Account'],
            ['Change Password', 'changePassword.php', 'fa-key'],
        ],
        'student' => [
            ['Dashboard', 'index.php', 'fa-tachometer-alt'],
            ['Attendance'],
            ['My Attendance', 'viewAttendance.php', 'fa-calendar-alt'],
            ['Account'],
            ['Change Password', 'changePassword.php', 'fa-key'],
        ],
    ];
    return $menus[$role] ?? [];
}

function render_sidebar($role) {
    $current = basename($_SERVER['SCRIPT_NAME']);
    $b = '../' . LOGO_DIR;
    echo '<ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">'
       . '<li><a class="sidebar-brand brand-attendify d-flex align-items-center justify-content-center" href="index.php" title="' . e(APP_NAME) . '">'
       . '<img class="brand-full" src="' . $b . 'attendify-logo-compact.png" alt="' . e(APP_NAME) . '">'
       . '<img class="brand-mark" src="' . $b . 'attendify-mark.png" alt="' . e(APP_NAME) . '">'
       . '</a></li>';
    foreach (sidebar_menu($role) as $i => $item) {
        if (count($item) === 1) {
            echo '<li><hr class="sidebar-divider"></li><li><div class="sidebar-heading">' . $item[0] . '</div></li>';
        } else {
            echo '<li class="nav-item' . ($item[1] === $current ? ' active' : '') . '"><a class="nav-link" href="' . e($item[1]) . '">'
               . '<i class="fas fa-fw ' . e($item[2]) . '"></i><span>' . $item[0] . '</span></a></li>';
        }
    }
    echo '<li><hr class="sidebar-divider"></li></ul>';
}

/** Opens a signed-in page: head, sidebar, top bar and the page heading. Pair with portal_end(). */
function portal_start($title, $heading = null) {
    global $conn;
    $role = $_SESSION['role'];
    $map  = role_by_session($role);
    $me   = db_one($conn, "SELECT firstName, lastName FROM {$map[0]} WHERE Id = ?", 'i', [(int)$_SESSION['userId']]);
    $name = $me ? trim($me['firstName'] . ' ' . $me['lastName']) : ucfirst($role);

    page_head($title);
    echo '<body id="page-top"><div id="wrapper">';
    render_sidebar($role);
    echo '<div id="content-wrapper" class="d-flex flex-column"><div id="content">'
       . '<nav class="navbar navbar-expand navbar-light bg-gradient-primary topbar mb-4 static-top">'
       . '<button id="sidebarToggleTop" class="btn btn-link rounded-circle mr-3" type="button" aria-label="Toggle menu"><i class="fa fa-bars"></i></button>'
       . '<ul class="navbar-nav ml-auto"><li class="nav-item dropdown no-arrow">'
       . '<a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'
       . '<img class="img-profile rounded-circle" src="../assets/img/user-icn.png" alt="">'
       . '<span class="ml-2 d-none d-lg-inline text-white small"><b>Welcome ' . e($name) . '</b></span></a>'
       . '<div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">'
       . '<a class="dropdown-item" href="changePassword.php"><i class="fas fa-key fa-sm fa-fw mr-2 text-gray-400"></i>Change Password</a>'
       . '<div class="dropdown-divider"></div>'
       . '<a class="dropdown-item" href="logout.php"><i class="fas fa-power-off fa-fw mr-2 text-danger"></i>Logout</a>'
       . '</div></li></ul></nav>'
       . '<div class="container-fluid" id="container-wrapper">'
       . '<div class="d-sm-flex align-items-center justify-content-between mb-4">'
       . '<h1 class="h3 mb-0 text-gray-800">' . e($heading ?? $title) . '</h1>'
       . '<ol class="breadcrumb"><li class="breadcrumb-item"><a href="index.php">Home</a></li>'
       . ($title === 'Dashboard' ? '' : '<li class="breadcrumb-item active" aria-current="page">' . e($title) . '</li>')
       . '</ol></div>';
}

/** Closes a page opened with portal_start(). */
function portal_end($datatables = false) {
    echo '</div></div>'
       . '<footer class="sticky-footer bg-white"><div class="container my-auto"><div class="copyright text-center my-auto">'
       . '<span>&copy; ' . date('Y') . ' ' . e(APP_NAME) . ' &middot; ' . e(APP_TAGLINE) . '</span></div></div></footer>'
       . '</div></div>'
       . '<a class="scroll-to-top rounded" href="#page-top" aria-label="Back to top"><i class="fas fa-angle-up"></i></a>';
    page_scripts('../', $datatables);
    echo "</body>\n</html>\n";
}

/** Opens a centred card for the public pages (sign in, forgot / reset password). */
function auth_start($title, $heading) {
    page_head($title, '');
    echo '<body class="bg-gradient-login"><div class="container-login"><div class="row justify-content-center"><div class="col-12">'
       . '<div class="card shadow-sm my-5"><div class="card-body p-0"><div class="login-form">'
       . '<div class="text-center mb-4"><a href="index.php"><img class="auth-logo" src="' . LOGO_DIR . 'attendify-logo.png" alt="' . e(APP_NAME) . ' - ' . e(APP_TAGLINE) . '"></a></div>'
       . '<h1 class="h5 text-gray-900 text-center mb-4">' . e($heading) . '</h1>';
}

function auth_end() {
    echo '</div></div></div></div></div></div>';
    page_scripts('', false);
    echo "</body>\n</html>\n";
}
