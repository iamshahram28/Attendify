<?php
/*
 * Include at the top of every protected page.
 * Requires a signed-in user whose role matches the folder (Admin / ClassTeacher / Student),
 * confirms the account still exists, and signs the user out after SESSION_TIMEOUT seconds of inactivity.
 */
require_once __DIR__ . '/dbcon.php';
app_session_start();
header('Cache-Control: no-store');

/** End the request for a visitor who is not allowed here (401 for AJAX calls, redirect otherwise). */
function auth_fail($to) {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
        http_response_code(401);
        exit('Session expired. Please sign in again.');
    }
    redirect($to);
}

// The folder decides which role may open the page. Match case-insensitively (Windows/macOS are
// case-insensitive) and deny anything that is not recognised.
$__file = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']) ?: $_SERVER['SCRIPT_NAME']);
$__need = ['admin' => 'admin', 'classteacher' => 'teacher', 'student' => 'student'][strtolower(basename(dirname($__file)))] ?? null;

if ($__need === null || !isset($_SESSION['userId'], $_SESSION['role']) || $_SESSION['role'] !== $__need) {
    auth_fail('../index.php');
}
if (isset($_SESSION['LAST']) && (time() - $_SESSION['LAST'] > SESSION_TIMEOUT)) {
    $_SESSION = [];
    session_destroy();
    auth_fail('../index.php?expired=1');
}

// The account must still exist (it may have been deleted).
$__map = role_by_session($__need);
if (!db_one($conn, "SELECT Id FROM {$__map[0]} WHERE Id = ?", 'i', [(int)$_SESSION['userId']])) {
    $_SESSION = [];
    session_destroy();
    auth_fail('../index.php');
}
$_SESSION['LAST'] = time();
