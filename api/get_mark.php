<?php
/**
 * AJAX Endpoint: Check if a mark already exists for a student and subject
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
$subjectId = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

if ($studentId <= 0 || $subjectId <= 0) {
    echo json_encode(['success' => false, 'exists' => false]);
    exit;
}

$sql = "SELECT m.id, m.marks_obtained, m.remarks, u.full_name AS entered_by_name, t.employee_code 
        FROM marks m
        JOIN teachers t ON m.entered_by_teacher_id = t.id
        JOIN users u ON t.user_id = u.id
        WHERE m.student_id = ? AND m.subject_id = ?";

$mark = dbFetchOne($sql, [$studentId, $subjectId]);

if ($mark) {
    echo json_encode([
        'success'        => true,
        'exists'         => true,
        'id'             => $mark['id'],
        'marks_obtained' => (float)$mark['marks_obtained'],
        'remarks'        => $mark['remarks'],
        'entered_by'     => $mark['entered_by_name'] . ' (' . $mark['employee_code'] . ')'
    ]);
} else {
    echo json_encode(['success' => true, 'exists' => false]);
}
