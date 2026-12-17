-- ========================================================
-- Student Ranking & Performance Analysis System
-- Data Structures & Algorithms Lab Project
-- Database Schema & Sample Dataset for XAMPP MySQL
-- ========================================================

CREATE DATABASE IF NOT EXISTS `student_ranking_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `student_ranking_db`;

-- Drop tables in proper foreign key order if re-importing
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `marks`;
DROP TABLE IF EXISTS `teacher_allocations`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `subjects`;
DROP TABLE IF EXISTS `classes`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users table (Stores login credentials for Admin, Teachers, and Students)
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(60) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'teacher', 'student') NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) DEFAULT '',
    `phone` VARCHAR(20) DEFAULT '',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Classes table
CREATE TABLE `classes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `class_name` VARCHAR(50) NOT NULL,
    `section` VARCHAR(10) NOT NULL,
    `academic_year` VARCHAR(20) DEFAULT '2026-2027',
    UNIQUE KEY `unique_class_section` (`class_name`, `section`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Subjects table
CREATE TABLE `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_code` VARCHAR(20) NOT NULL UNIQUE,
    `subject_name` VARCHAR(100) NOT NULL,
    `max_marks` INT NOT NULL DEFAULT 100,
    `pass_marks` INT NOT NULL DEFAULT 40
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Teachers table
CREATE TABLE `teachers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `employee_code` VARCHAR(30) NOT NULL UNIQUE,
    `department` VARCHAR(60) DEFAULT 'Computer Science',
    `qualification` VARCHAR(60) DEFAULT 'M.Tech / Ph.D',
    CONSTRAINT `fk_teacher_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Students table
CREATE TABLE `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `roll_no` VARCHAR(30) NOT NULL UNIQUE,
    `class_id` INT NOT NULL,
    `gender` VARCHAR(10) DEFAULT 'Male',
    `guardian_name` VARCHAR(100) DEFAULT '',
    CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_student_class` FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Teacher Allocations (Maps teacher to class and subject)
CREATE TABLE `teacher_allocations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `teacher_id` INT NOT NULL,
    `class_id` INT NOT NULL,
    `subject_id` INT NOT NULL,
    UNIQUE KEY `unique_allocation` (`teacher_id`, `class_id`, `subject_id`),
    CONSTRAINT `fk_alloc_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_alloc_class` FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_alloc_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Marks table (Includes teacher who entered/updated the mark)
CREATE TABLE `marks` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `subject_id` INT NOT NULL,
    `class_id` INT NOT NULL,
    `marks_obtained` DECIMAL(5,2) NOT NULL,
    `entered_by_teacher_id` INT NOT NULL,
    `remarks` VARCHAR(255) DEFAULT '',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_student_subject` (`student_id`, `subject_id`),
    CONSTRAINT `fk_mark_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mark_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mark_class` FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mark_teacher` FOREIGN KEY (`entered_by_teacher_id`) REFERENCES `teachers`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ========================================================
-- SAMPLE DATA POPULATION
-- Passwords:
-- Admin: admin123 (or admin)
-- Teachers: 123456
-- Students: 123456 (default password as requested)
-- Note: Storing plain text or standard hash. To support both
-- legacy simple testing and bcrypt, backend checks plain or hashed.
-- ========================================================

-- Insert Admin
INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `email`, `phone`) VALUES
(1, 'admin', 'admin123', 'admin', 'System Administrator', 'admin@dsa-college.edu', '9876543210');

-- Insert Classes
INSERT INTO `classes` (`id`, `class_name`, `section`, `academic_year`) VALUES
(1, 'CSE-Year2', 'A', '2026-2027'),
(2, 'CSE-Year2', 'B', '2026-2027');

-- Insert Subjects
INSERT INTO `subjects` (`id`, `subject_code`, `subject_name`, `max_marks`, `pass_marks`) VALUES
(1, 'CS201', 'Data Structures', 100, 40),
(2, 'CS202', 'Design and Analysis of Algorithms', 100, 40),
(3, 'CS203', 'Database Management Systems', 100, 40),
(4, 'CS204', 'Discrete Mathematics', 100, 40);

-- Insert Teacher Users
INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `email`, `phone`) VALUES
(2, 'teacher_sarah', '123456', 'teacher', 'Prof. Sarah Johnson', 'sarah.johnson@dsa-college.edu', '9876500001'),
(3, 'teacher_alan', '123456', 'teacher', 'Prof. Alan Turing', 'alan.turing@dsa-college.edu', '9876500002'),
(4, 'teacher_ada', '123456', 'teacher', 'Prof. Ada Lovelace', 'ada.lovelace@dsa-college.edu', '9876500003');

-- Insert Teacher Profiles
INSERT INTO `teachers` (`id`, `user_id`, `employee_code`, `department`, `qualification`) VALUES
(1, 2, 'T101', 'Computer Science & Engineering', 'M.Tech (DSA Spec.)'),
(2, 3, 'T102', 'Computer Science & Engineering', 'Ph.D in Computing'),
(3, 4, 'T103', 'Applied Mathematics & CS', 'Ph.D in Discrete Math');

-- Allocations:
-- Prof. Sarah Johnson (T101) teaches:
--   - CS201 (Data Structures) for Class 1 (CSE-Year2 A)
--   - CS201 (Data Structures) for Class 2 (CSE-Year2 B)
-- Prof. Alan Turing (T102) teaches:
--   - CS202 (Algorithms) for Class 1 (CSE-Year2 A)
--   - CS203 (DBMS) for Class 1 (CSE-Year2 A)
-- Prof. Ada Lovelace (T103) teaches:
--   - CS204 (Discrete Math) for Class 1 (CSE-Year2 A)
--   - CS202 (Algorithms) for Class 2 (CSE-Year2 B)
INSERT INTO `teacher_allocations` (`teacher_id`, `class_id`, `subject_id`) VALUES
(1, 1, 1),
(1, 2, 1),
(2, 1, 2),
(2, 1, 3),
(3, 1, 4),
(3, 2, 2);

-- Insert Student Users (Default password is '123456')
INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `email`, `phone`) VALUES
(5, 'ST101', '123456', 'student', 'Aarav Sharma', 'aarav.st101@student.edu', '9123456701'),
(6, 'ST102', '123456', 'student', 'Diya Patel', 'diya.st102@student.edu', '9123456702'),
(7, 'ST103', '123456', 'student', 'Rohan Verma', 'rohan.st103@student.edu', '9123456703'),
(8, 'ST104', '123456', 'student', 'Ananya Iyer', 'ananya.st104@student.edu', '9123456704'),
(9, 'ST105', '123456', 'student', 'Vikram Singh', 'vikram.st105@student.edu', '9123456705'),
(10, 'ST106', '123456', 'student', 'Meera Nair', 'meera.st106@student.edu', '9123456706'),
(11, 'ST107', '123456', 'student', 'Karthik Rao', 'karthik.st107@student.edu', '9123456707'),
(12, 'ST108', '123456', 'student', 'Sneha Kulkarni', 'sneha.st108@student.edu', '9123456708');

-- Insert Students (Mapped to Classes: ST101-ST105 in Class 1 "CSE-Year2 A", ST106-ST108 in Class 2 "CSE-Year2 B")
INSERT INTO `students` (`id`, `user_id`, `roll_no`, `class_id`, `gender`, `guardian_name`) VALUES
(1, 5, 'ST101', 1, 'Male', 'Rajesh Sharma'),
(2, 6, 'ST102', 1, 'Female', 'Suresh Patel'),
(3, 7, 'ST103', 1, 'Male', 'Sunil Verma'),
(4, 8, 'ST104', 1, 'Female', 'Subramanian Iyer'),
(5, 9, 'ST105', 1, 'Male', 'Manjit Singh'),
(6, 10, 'ST106', 2, 'Female', 'Raghavan Nair'),
(7, 11, 'ST107', 2, 'Male', 'Venkatesh Rao'),
(8, 12, 'ST108', 2, 'Female', 'Prakash Kulkarni');

-- Insert Realistic Marks for Class 1 (CSE-Year2 A) students
-- Note: Marks are entered by the respective assigned teachers!
-- CS201 (Data Structures) entered by Teacher 1 (Prof. Sarah Johnson)
INSERT INTO `marks` (`student_id`, `subject_id`, `class_id`, `marks_obtained`, `entered_by_teacher_id`, `remarks`) VALUES
(1, 1, 1, 95.00, 1, 'Excellent understanding of trees & heaps'),
(2, 1, 1, 88.50, 1, 'Very good linked list implementations'),
(3, 1, 1, 72.00, 1, 'Good, needs more practice on graphs'),
(4, 1, 1, 98.00, 1, 'Outstanding performance in DS lab'),
(5, 1, 1, 64.50, 1, 'Fair, improve recursion concepts');

-- CS202 (Algorithms) entered by Teacher 2 (Prof. Alan Turing)
INSERT INTO `marks` (`student_id`, `subject_id`, `class_id`, `marks_obtained`, `entered_by_teacher_id`, `remarks`) VALUES
(1, 2, 1, 91.00, 2, 'Strong dynamic programming logic'),
(2, 2, 1, 84.00, 2, 'Good time complexity analysis'),
(3, 2, 1, 79.50, 2, 'Decent divide-and-conquer solutions'),
(4, 2, 1, 94.00, 2, 'Top tier algorithm design'),
(5, 2, 1, 68.00, 2, 'Average, review greedy algorithms');

-- CS203 (DBMS) entered by Teacher 2 (Prof. Alan Turing)
INSERT INTO `marks` (`student_id`, `subject_id`, `class_id`, `marks_obtained`, `entered_by_teacher_id`, `remarks`) VALUES
(1, 3, 1, 89.00, 2, 'Good SQL joins and indexing'),
(2, 3, 1, 90.00, 2, 'Excellent schema normalization'),
(3, 3, 1, 81.00, 2, 'Solid query optimization knowledge'),
(4, 3, 1, 96.50, 2, 'Perfect understanding of transactions'),
(5, 3, 1, 70.00, 2, 'Review B+ trees and storage');

-- CS204 (Discrete Math) entered by Teacher 3 (Prof. Ada Lovelace)
INSERT INTO `marks` (`student_id`, `subject_id`, `class_id`, `marks_obtained`, `entered_by_teacher_id`, `remarks`) VALUES
(1, 4, 1, 93.50, 3, 'Great grasp on graph theory and proofs'),
(2, 4, 1, 86.00, 3, 'Good combinations and permutations'),
(3, 4, 1, 75.00, 3, 'Needs revision on recurrence relations'),
(4, 4, 1, 97.00, 3, 'Brilliant mathematical proofs'),
(5, 4, 1, 62.00, 3, 'Work on propositional logic');

-- Insert Marks for Class 2 (CSE-Year2 B)
INSERT INTO `marks` (`student_id`, `subject_id`, `class_id`, `marks_obtained`, `entered_by_teacher_id`, `remarks`) VALUES
(6, 1, 2, 91.50, 1, 'Very good code structure'),
(7, 1, 2, 83.00, 1, 'Good work on binary search trees'),
(8, 1, 2, 78.00, 1, 'Satisfactory lab evaluation'),
(6, 2, 2, 88.00, 3, 'Clean algorithm proofs'),
(7, 2, 2, 85.50, 3, 'Good sorting implementations'),
(8, 2, 2, 74.00, 3, 'Fair understanding of asymptotic notation');
