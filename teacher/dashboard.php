<?php
/**
 * Teacher Portal - Dashboard Overview & Allocated Classes
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Teacher Dashboard";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('teacher');

$currentUser = currentUser();
$teacherProfile = $currentUser['profile'];

if (!$teacherProfile) {
    die("Teacher profile not found. Please contact administrator.");
}

$teacherId = (int)$teacherProfile['id'];

// Get all teaching allocations for this teacher
$allocSql = "SELECT ta.id, c.id AS class_id, c.class_name, c.section, c.academic_year,
                    s.id AS subject_id, s.subject_code, s.subject_name, s.max_marks
             FROM teacher_allocations ta
             JOIN classes c ON ta.class_id = c.id
             JOIN subjects s ON ta.subject_id = s.id
             WHERE ta.teacher_id = ?
             ORDER BY c.class_name ASC, s.subject_code ASC";
$allocations = dbFetchAll($allocSql, [$teacherId]);

// Total marks entered by this teacher
$markCount = dbFetchOne("SELECT COUNT(*) AS total FROM marks WHERE entered_by_teacher_id = ?", [$teacherId])['total'];

// Recent marks entered by this teacher
$recentSql = "SELECT m.id, m.marks_obtained, m.remarks, m.updated_at,
                     s.roll_no, u.full_name AS student_name,
                     c.class_name, c.section,
                     sub.subject_code, sub.subject_name, sub.max_marks
              FROM marks m
              JOIN students s ON m.student_id = s.id
              JOIN users u ON s.user_id = u.id
              JOIN classes c ON m.class_id = c.id
              JOIN subjects sub ON m.subject_id = sub.id
              WHERE m.entered_by_teacher_id = ?
              ORDER BY m.updated_at DESC
              LIMIT 6";
$recentMarks = dbFetchAll($recentSql, [$teacherId]);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= clean($currentUser['name']) ?></h1>
        <p class="page-subtitle">
            Employee Code: <strong><?= clean($teacherProfile['employee_code']) ?></strong> &bull; 
            Department: <strong><?= clean($teacherProfile['department']) ?></strong> &bull; 
            Qualification: <strong><?= clean($teacherProfile['qualification']) ?></strong>
        </p>
    </div>
    <div style="display: flex; gap: 0.75rem;">
        <a href="enter_marks.php" class="btn btn-primary">✏️ Enter Marks</a>
        <a href="manage_marks.php" class="btn btn-secondary">📋 Manage Marks</a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="metrics-grid">
    <div class="metric-card accent-rank">
        <div class="metric-label">Assigned Classes</div>
        <div class="metric-value"><?= count(array_unique(array_column($allocations, 'class_id'))) ?></div>
        <div class="metric-sub">Active course sections</div>
    </div>

    <div class="metric-card accent-percentage">
        <div class="metric-label">Subjects Taught</div>
        <div class="metric-value"><?= count(array_unique(array_column($allocations, 'subject_id'))) ?></div>
        <div class="metric-sub">Curriculum subjects</div>
    </div>

    <div class="metric-card accent-percentile">
        <div class="metric-label">Marks Recorded</div>
        <div class="metric-value"><?= clean($markCount) ?></div>
        <div class="metric-sub">Recorded by your account</div>
    </div>
</div>

<!-- Teaching Allocations Card -->
<div class="card">
    <div class="card-title">
        <span>📚 Your Teaching Allocations (Classes &amp; Subjects You Teach)</span>
    </div>

    <?php if (empty($allocations)): ?>
        <p style="color: #64748b;">No teaching allocations assigned yet. Please contact the administrator.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Class &amp; Section</th>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Max Marks</th>
                        <th>Academic Year</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allocations as $al): ?>
                        <tr>
                            <td><strong><?= clean($al['class_name'] . ' - ' . $al['section']) ?></strong></td>
                            <td><?= clean($al['subject_code']) ?></td>
                            <td><?= clean($al['subject_name']) ?></td>
                            <td><?= clean($al['max_marks']) ?></td>
                            <td><?= clean($al['academic_year']) ?></td>
                            <td>
                                <a href="enter_marks.php?pre_class=<?= clean($al['class_id']) ?>&pre_sub=<?= clean($al['subject_id']) ?>" class="btn btn-primary btn-sm">
                                    Enter Marks
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Recently Entered Marks Table -->
<div class="card">
    <div class="card-title">
        <span>🕒 Recently Recorded Marks</span>
        <a href="manage_marks.php" class="card-header-action btn btn-secondary btn-sm">View All Marks</a>
    </div>

    <?php if (empty($recentMarks)): ?>
        <p style="color: #64748b;">You haven't recorded any marks yet. Click "Enter Marks" to begin.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Marks Obtained</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentMarks as $rm): ?>
                        <tr>
                            <td><strong><?= clean($rm['roll_no']) ?></strong></td>
                            <td><?= clean($rm['student_name']) ?></td>
                            <td><?= clean($rm['class_name'] . ' - ' . $rm['section']) ?></td>
                            <td><?= clean($rm['subject_code'] . ' - ' . $rm['subject_name']) ?></td>
                            <td><strong><?= number_format($rm['marks_obtained'], 2) ?></strong> / <?= clean($rm['max_marks']) ?></td>
                            <td><small style="color: #64748b;"><?= clean(date('d M Y, h:i A', strtotime($rm['updated_at']))) ?></small></td>
                            <td>
                                <a href="enter_marks.php?pre_class=<?= clean($rm['class_name']) ?>" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="delete_mark.php?id=<?= clean($rm['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="this student's mark">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
