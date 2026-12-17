<?php
/**
 * AJAX Endpoint: Get subjects allocated to a class (and teacher if logged in)
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$classId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
if ($classId <= 0) {
    echo json_encode(['success' => false, 'subjects' => []]);
    exit;
}

$user = currentUser();

if ($user['role'] === 'teacher') {
    $teacherId = (int)$user['profile']['id'];
    // Only return subjects allocated to this teacher for this specific class
    $sql = "SELECT s.id, s.subject_code, s.subject_name, s.max_marks 
            FROM subjects s
            JOIN teacher_allocations ta ON s.id = ta.subject_id
            WHERE ta.class_id = ? AND ta.teacher_id = ?
            ORDER BY s.subject_code ASC";
    $subjects = dbFetchAll($sql, [$classId, $teacherId]);
} else {
    // Admin or student
    $sql = "SELECT id, subject_code, subject_name, max_marks FROM subjects ORDER BY subject_code ASC";
    $subjects = dbFetchAll($sql);
}

echo json_encode(['success' => true, 'subjects' => $subjects]);
