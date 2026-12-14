-- ============================================================================
-- Attendify - UPGRADE for an existing database (class -> arm -> SUBJECT -> teacher)
--
-- Use this ONLY if you already imported the previous version and want to keep your data.
-- A fresh install should import attendancemsystem.sql instead.
--
-- BEFORE YOU RUN IT: export a backup of the database (phpMyAdmin -> Export -> Go).
-- Run it ONCE (phpMyAdmin -> select the database -> SQL tab -> paste -> Go).
--
-- What it does:
--   * creates the subjects table
--   * gives every existing teacher one starter subject called "General" in their current class arm,
--     and moves that arm's existing attendance onto it (rename it afterwards on the Subjects page)
--   * removes the class/arm columns from teachers (a teacher is now linked to subjects, not to one arm)
--   * attendance becomes per subject per day
--   Attendance of arms that no longer have a teacher (teacher was deleted) cannot be linked to a
--   subject and is removed.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `tblsubjects` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `classId` varchar(10) NOT NULL,
  `classArmId` varchar(10) NOT NULL,
  `subjectName` varchar(50) NOT NULL,
  `teacherId` int(10) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_subject_per_arm` (`classArmId`, `subjectName`),
  KEY `idx_subject_teacher` (`teacherId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One starter subject per teacher, in the arm they currently teach
INSERT INTO `tblsubjects` (`classId`, `classArmId`, `subjectName`, `teacherId`)
  SELECT `classId`, `classArmId`, 'General', `Id` FROM `tblclassteacher`;

-- Attendance: add the subject, link the old rows, drop rows that cannot be linked
ALTER TABLE `tblattendance` ADD COLUMN `subjectId` int(10) NOT NULL DEFAULT 0 AFTER `admissionNo`;
UPDATE `tblattendance` a
  JOIN `tblsubjects` s ON s.`classId` = a.`classId` AND s.`classArmId` = a.`classArmId`
  SET a.`subjectId` = s.`Id`;
DELETE FROM `tblattendance` WHERE `subjectId` = 0;
ALTER TABLE `tblattendance` ALTER COLUMN `subjectId` DROP DEFAULT;

-- New unique key first (the student foreign key needs an index that starts with admissionNo), then drop the old ones
ALTER TABLE `tblattendance` ADD UNIQUE KEY `uq_att_student_subject_day` (`admissionNo`, `subjectId`, `dateTimeTaken`);
ALTER TABLE `tblattendance` DROP INDEX `uq_att_student_day`;
ALTER TABLE `tblattendance` DROP INDEX `idx_att_class_date`;
ALTER TABLE `tblattendance` DROP COLUMN `classId`, DROP COLUMN `classArmId`;
ALTER TABLE `tblattendance` ADD KEY `idx_att_subject_date` (`subjectId`, `dateTimeTaken`);

-- Teachers are no longer tied to one arm; arms no longer need the "assigned" flag
ALTER TABLE `tblclassteacher` DROP INDEX `uq_teacher_arm`;
ALTER TABLE `tblclassteacher` DROP COLUMN `classId`, DROP COLUMN `classArmId`;
ALTER TABLE `tblclassarms` DROP COLUMN `isAssigned`;

-- Constraints
ALTER TABLE `tblsubjects`
  ADD CONSTRAINT `fk_subject_teacher` FOREIGN KEY (`teacherId`) REFERENCES `tblclassteacher` (`Id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `tblattendance`
  ADD CONSTRAINT `fk_att_subject` FOREIGN KEY (`subjectId`) REFERENCES `tblsubjects` (`Id`) ON DELETE RESTRICT ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;
