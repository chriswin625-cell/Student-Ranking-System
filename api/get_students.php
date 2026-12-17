<?php
/**
 * AJAX Endpoint: Get students enrolled in a class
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
    echo json_encode(['success' => false, 'students' => []]);
    exit;
}

$sql = "SELECT s.id, s.roll_no, u.full_name AS name 
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE s.class_id = ?
        ORDER BY s.roll_no ASC";

$students = dbFetchAll($sql, [$classId]);

echo json_encode(['success' => true, 'students' => $students]);
