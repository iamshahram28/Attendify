<?php
require_once __DIR__ . '/helpers.php';   // also loads config.php

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_errno) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Could not connect to the database. Please check Includes/config.php and that MySQL is running.');
}
$conn->set_charset('utf8mb4');

// Friendly message (instead of a cryptic SQL error) when the database has not been imported or is out of date.
// Checked once per browser session.
if (empty($_SESSION['schema_ok'])) {
    $probe = $conn->query("SHOW COLUMNS FROM tblattendance LIKE 'subjectId'");
    if ($probe && $probe->num_rows > 0) {
        $_SESSION['schema_ok'] = true;
    } else {
        http_response_code(500);
        exit('The database is not ready. A new install must import database/attendancemsystem.sql; '
           . 'a database from the previous version must be upgraded once with database/upgrade_to_subjects.sql (see README.md).');
    }
}
