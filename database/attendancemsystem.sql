-- ============================================================================
-- Attendify - database schema (clean install: no accounts, no demo data)
-- Requires MySQL 5.7+ / MariaDB 10.3+ (the XAMPP default is fine).
-- Create an empty database named `attendancemsystem`, select it, then import this file.
-- All tables are InnoDB / utf8mb4.
-- The first time you open the website it asks you to create the administrator account.
-- Optional: import demo_data.sql afterwards to try the system with sample classes and students.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE `tbladmin` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `firstName` varchar(50) NOT NULL,
  `lastName` varchar(50) NOT NULL DEFAULT '',
  `emailAddress` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_admin_email` (`emailAddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tblclass` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `className` varchar(50) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_class_name` (`className`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tblclassarms` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `classId` varchar(10) NOT NULL,
  `classArmName` varchar(50) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_arm_per_class` (`classId`, `classArmName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tblclassteacher` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `firstName` varchar(50) NOT NULL,
  `lastName` varchar(50) NOT NULL,
  `emailAddress` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phoneNo` varchar(20) NOT NULL,
  `dateCreated` date NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_teacher_email` (`emailAddress`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Class -> Class arm -> Subject -> one teacher (a teacher may teach many subjects)
CREATE TABLE `tblsubjects` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `classId` varchar(10) NOT NULL,
  `classArmId` varchar(10) NOT NULL,
  `subjectName` varchar(50) NOT NULL,
  `teacherId` int(10) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_subject_per_arm` (`classArmId`, `subjectName`),
  KEY `idx_subject_teacher` (`teacherId`),
  CONSTRAINT `fk_subject_teacher` FOREIGN KEY (`teacherId`) REFERENCES `tblclassteacher` (`Id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tblstudents` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `firstName` varchar(50) NOT NULL,
  `lastName` varchar(50) NOT NULL,
  `otherName` varchar(50) NOT NULL DEFAULT '',
  `admissionNumber` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `classId` varchar(10) NOT NULL,
  `classArmId` varchar(10) NOT NULL,
  `dateCreated` date NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_student_admno` (`admissionNumber`),
  KEY `idx_student_class` (`classId`, `classArmId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tblterm` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `termName` varchar(20) NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_term_name` (`termName`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `tblsessionterm` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `sessionName` varchar(20) NOT NULL,
  `termId` varchar(10) NOT NULL,
  `isActive` char(1) NOT NULL DEFAULT '0',
  `dateCreated` date NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_session_term` (`sessionName`, `termId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One record per student, per subject, per day. Renaming or deleting a student cascades here automatically;
-- a subject that has attendance cannot be deleted (RESTRICT).
CREATE TABLE `tblattendance` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `admissionNo` varchar(50) NOT NULL,
  `subjectId` int(10) NOT NULL,
  `sessionTermId` varchar(10) NOT NULL,
  `status` char(1) NOT NULL DEFAULT '0',
  `dateTimeTaken` date NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_att_student_subject_day` (`admissionNo`, `subjectId`, `dateTimeTaken`),
  KEY `idx_att_subject_date` (`subjectId`, `dateTimeTaken`),
  CONSTRAINT `fk_att_student` FOREIGN KEY (`admissionNo`) REFERENCES `tblstudents` (`admissionNumber`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_att_subject` FOREIGN KEY (`subjectId`) REFERENCES `tblsubjects` (`Id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Forgot-password tokens (only a SHA-256 hash of the token is stored)
CREATE TABLE `tblpasswordreset` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `userType` varchar(10) NOT NULL,
  `userId` int(10) NOT NULL,
  `tokenHash` char(64) NOT NULL,
  `expiresAt` datetime NOT NULL,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_reset_user` (`userType`, `userId`),
  KEY `idx_reset_token` (`tokenHash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Failed-login / reset-request log used for throttling (5 per 15 minutes per IP)
CREATE TABLE `tblloginattempts` (
  `Id` int(10) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL,
  `attemptedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Id`),
  KEY `idx_attempt_ip` (`ip`, `attemptedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The three terms every session can use
INSERT INTO `tblterm` (`Id`, `termName`) VALUES (1, 'First'), (2, 'Second'), (3, 'Third');

SET FOREIGN_KEY_CHECKS = 1;
