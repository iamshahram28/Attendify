<?php
// <select> of a class's arms. ?cid=CLASS_ID [&sel=ARM_ID pre-selected]
require_once __DIR__ . '/../Includes/session.php';

$cid = get_int('cid');
$sel = get_int('sel');
$rs  = db_result($conn, "SELECT Id, classArmName FROM tblclassarms WHERE classId = ? ORDER BY classArmName", 's', [(string)$cid]);

echo '<select required name="classArmId" id="classArmId" class="form-control" aria-label="Class arm">';
echo '<option value="">--Select Class Arm--</option>';
$n = 0;
while ($row = $rs->fetch_assoc()) {
    $n++;
    echo '<option value="' . e($row['Id']) . '"' . ((int)$row['Id'] === $sel ? ' selected' : '') . '>' . e($row['classArmName']) . '</option>';
}
echo '</select>';
if ($n === 0) { echo '<small class="form-text text-danger">This class has no arms yet.</small>'; }
