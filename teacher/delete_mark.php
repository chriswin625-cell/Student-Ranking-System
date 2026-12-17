<?php
/**
 * Teacher Portal - Delete Mark Action Handler
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('teacher');

$currentUser = currentUser();
$teacherProfile = $currentUser['profile'];
$teacherId = (int)$teacherProfile['id'];

$markId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($markId > 0) {
    // Verify that the mark belongs to a class/subject this teacher is allocated to
    $mark = dbFetchOne("SELECT m.id, m.student_id, m.class_id, m.subject_id, 
                               u.full_name AS student_name, sub.subject_name 
                        FROM marks m
                        JOIN students s ON m.student_id = s.id
                        JOIN users u ON s.user_id = u.id
                        JOIN subjects sub ON m.subject_id = sub.id
                        JOIN teacher_allocations ta ON (ta.class_id = m.class_id AND ta.subject_id = m.subject_id)
                        WHERE m.id = ? AND ta.teacher_id = ?", [$markId, $teacherId]);

    if ($mark) {
        dbExecute("DELETE FROM marks WHERE id = ?", [$markId]);
        setFlash('success', "Mark record for {$mark['student_name']} in {$mark['subject_name']} deleted successfully.");
    } else {
        setFlash('danger', "Permission denied or mark record not found.");
    }
}

header("Location: manage_marks.php");
exit;
