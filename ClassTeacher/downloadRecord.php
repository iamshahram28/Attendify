<?php
// Today's attendance for all of the teacher's subjects, downloaded as a CSV file (opens in Excel / Sheets).
require_once __DIR__ . '/../Includes/session.php';

$dateTaken = date('Y-m-d');
$ids  = array_keys(teacher_subjects($conn));
$rows = $ids ? attendance_rows($conn, "att.dateTimeTaken = ? AND att.subjectId IN (" . placeholders(count($ids)) . ")", 's' . str_repeat('i', count($ids)), array_merge([$dateTaken], $ids)) : [];

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="Attendify-attendance-' . $dateTaken . '.csv"');
header('Expires: 0');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accented names correctly
fputcsv($out, ['#', 'First Name', 'Last Name', 'Other Name', 'Admission No', 'Class', 'Class Arm', 'Subject', 'Session', 'Term', 'Status', 'Date'], ',', '"', '\\');
foreach ($rows as $i => $r) {
    fputcsv($out, [$i + 1, csv_safe($r['firstName']), csv_safe($r['lastName']), csv_safe($r['otherName']), csv_safe($r['admissionNumber']),
                   csv_safe($r['className']), csv_safe($r['classArmName']), csv_safe($r['subjectName']), csv_safe($r['sessionName']), csv_safe($r['termName']),
                   $r['status'] === '1' ? 'Present' : 'Absent', $r['dateTimeTaken']], ',', '"', '\\');
}
fclose($out);
