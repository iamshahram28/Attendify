-- ============================================================================
-- Attendify - OPTIONAL demo data. Import AFTER attendancemsystem.sql, only to try the system out.
-- It contains publicly known passwords: never use it on a real site.
-- ---------------------------------------------------------------------------
-- Demo data:  admin@mail.com / Password@123,  teacher@mail.com / pass123 (teaches Mathematics and Computer Science in class Nine),  AMS110 / 12345
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO `tbladmin` (`Id`, `firstName`, `lastName`, `emailAddress`, `password`) VALUES
(1, 'Admin', 'User', 'admin@mail.com', '$2y$10$T9gfS27P.rTqnry2u/XTYeaG6QixGBmgp3JjHJnkP9MdjpAnuXeIu');

INSERT INTO `tblclass` (`Id`, `className`) VALUES (1, 'Seven'), (3, 'Eight'), (4, 'Nine');

INSERT INTO `tblclassarms` (`Id`, `classId`, `classArmName`) VALUES
(2, '1', 'S1'),
(4, '1', 'S2'),
(5, '3', 'E1'),
(6, '4', 'N1');

INSERT INTO `tblclassteacher` (`Id`, `firstName`, `lastName`, `emailAddress`, `password`, `phoneNo`, `dateCreated`) VALUES
(1, 'Will', 'Kibagendi', 'teacher2@mail.com', '$2y$10$xGWPmyUvjfNskDvf5qelYeda7.LJILfpSuN5OdJZRupZ5qDzDT9sK', '09089898999', '2020-10-01'),
(4, 'Demola', 'Ade', 'teacher3@gmail.com', '$2y$10$xGWPmyUvjfNskDvf5qelYeda7.LJILfpSuN5OdJZRupZ5qDzDT9sK', '09672002882', '2020-10-01'),
(5, 'Ryan', 'Mbeche', 'teacher4@mail.com', '$2y$10$xGWPmyUvjfNskDvf5qelYeda7.LJILfpSuN5OdJZRupZ5qDzDT9sK', '7014560000', '2020-10-01'),
(6, 'John', 'Keroche', 'teacher@mail.com', '$2y$10$xGWPmyUvjfNskDvf5qelYeda7.LJILfpSuN5OdJZRupZ5qDzDT9sK', '0100000030', '2020-10-01');

INSERT INTO `tblsubjects` (`Id`, `classId`, `classArmId`, `subjectName`, `teacherId`) VALUES
(1, '1', '2', 'Mathematics', 1),
(2, '1', '2', 'Science', 4),
(3, '1', '4', 'Mathematics', 4),
(4, '1', '4', 'English', 1),
(5, '3', '5', 'English', 5),
(6, '3', '5', 'Science', 5),
(7, '4', '6', 'Mathematics', 6),
(8, '4', '6', 'Computer Science', 6);

INSERT INTO `tblsessionterm` (`Id`, `sessionName`, `termId`, `isActive`, `dateCreated`) VALUES
(1, '2021/2022', '1', '1', '2020-10-01'),
(3, '2021/2022', '2', '0', '2020-10-01');

INSERT INTO `tblstudents` (`Id`, `firstName`, `lastName`, `otherName`, `admissionNumber`, `password`, `classId`, `classArmId`, `dateCreated`) VALUES
(1, 'Thomas', 'Omari', '', 'AMS005', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '1', '2', '2020-10-01'),
(3, 'Samuel', 'Ondieki', '', 'AMS007', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '1', '2', '2020-10-01'),
(4, 'Milagros', 'Oloo', '', 'AMS011', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '1', '2', '2020-10-01'),
(5, 'Luis', 'Ayo', '', 'AMS012', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '1', '4', '2020-10-01'),
(6, 'Sandra', 'Sagero', '', 'AMS015', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '1', '4', '2020-10-01'),
(7, 'Smith', 'Makori', 'Mack', 'AMS017', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '1', '4', '2020-10-01'),
(8, 'Juliana', 'Kerubo', '', 'AMS019', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '3', '5', '2020-10-01'),
(9, 'Richard', 'Semo', '', 'AMS021', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '3', '5', '2020-10-01'),
(10, 'Jon', 'Mbeeka', '', 'AMS110', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(11, 'Aida', 'Moraa', '', 'AMS133', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(12, 'Miguel', 'Bush', '', 'AMS135', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(13, 'Sergio', 'Hammons', '', 'AMS144', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(14, 'Lyn', 'Rogers', '', 'AMS148', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(15, 'James', 'Dominick', '', 'AMS151', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(16, 'Ethel', 'Quin', '', 'AMS159', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01'),
(17, 'Roland', 'Estrada', '', 'AMS161', '$2y$10$FKUR/xkMM7d0aVUTA83U/udqlNDNTyXv6t6EHuwrz9GgM8BKbs5.a', '4', '6', '2020-10-01');

INSERT INTO `tblattendance` (`Id`, `admissionNo`, `subjectId`, `sessionTermId`, `status`, `dateTimeTaken`) VALUES
(162, 'AMS005', '1', '1', '1', '2020-11-01'),
(163, 'AMS007', '1', '1', '1', '2020-11-01'),
(164, 'AMS011', '1', '1', '1', '2020-11-01'),
(170, 'AMS012', '3', '1', '1', '2020-11-01'),
(171, 'AMS015', '3', '1', '0', '2020-11-01'),
(172, 'AMS017', '3', '1', '1', '2020-11-01'),
(173, 'AMS005', '1', '1', '1', '2020-11-19'),
(174, 'AMS007', '1', '1', '1', '2020-11-19'),
(175, 'AMS011', '1', '1', '1', '2020-11-19'),
(176, 'AMS012', '3', '1', '0', '2021-07-15'),
(177, 'AMS015', '3', '1', '0', '2021-07-15'),
(178, 'AMS017', '3', '1', '0', '2021-07-15'),
(179, 'AMS005', '1', '1', '0', '2021-09-27'),
(180, 'AMS007', '1', '1', '1', '2021-09-27'),
(181, 'AMS011', '1', '1', '1', '2021-09-27'),
(182, 'AMS005', '1', '1', '0', '2021-10-06'),
(183, 'AMS007', '1', '1', '0', '2021-10-06'),
(184, 'AMS011', '1', '1', '1', '2021-10-06'),
(185, 'AMS005', '1', '1', '0', '2021-10-07'),
(186, 'AMS007', '1', '1', '0', '2021-10-07'),
(187, 'AMS011', '1', '1', '0', '2021-10-07'),
(188, 'AMS110', '7', '1', '1', '2021-10-07'),
(189, 'AMS133', '7', '1', '0', '2021-10-07'),
(190, 'AMS135', '7', '1', '0', '2021-10-07'),
(191, 'AMS144', '7', '1', '1', '2021-10-07'),
(192, 'AMS148', '7', '1', '0', '2021-10-07'),
(193, 'AMS151', '7', '1', '1', '2021-10-07'),
(194, 'AMS159', '7', '1', '1', '2021-10-07'),
(195, 'AMS161', '7', '1', '1', '2021-10-07'),
(196, 'AMS110', '7', '1', '1', '2022-06-06'),
(197, 'AMS133', '7', '1', '0', '2022-06-06'),
(198, 'AMS135', '7', '1', '0', '2022-06-06'),
(199, 'AMS144', '7', '1', '1', '2022-06-06'),
(200, 'AMS148', '7', '1', '0', '2022-06-06'),
(201, 'AMS151', '7', '1', '1', '2022-06-06'),
(202, 'AMS159', '7', '1', '1', '2022-06-06'),
(203, 'AMS161', '7', '1', '1', '2022-06-06');

ALTER TABLE `tbladmin`        AUTO_INCREMENT = 2;
ALTER TABLE `tblclass`        AUTO_INCREMENT = 5;
ALTER TABLE `tblclassarms`    AUTO_INCREMENT = 7;
ALTER TABLE `tblclassteacher` AUTO_INCREMENT = 7;
ALTER TABLE `tblsubjects`     AUTO_INCREMENT = 9;
ALTER TABLE `tblsessionterm`  AUTO_INCREMENT = 4;
ALTER TABLE `tblstudents`     AUTO_INCREMENT = 18;
ALTER TABLE `tblattendance`   AUTO_INCREMENT = 204;

SET FOREIGN_KEY_CHECKS = 1;
