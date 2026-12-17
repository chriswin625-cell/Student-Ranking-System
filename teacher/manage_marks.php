<?php
/**
 * Teacher Portal - Manage Marks (View, Edit, Delete)
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Manage Marks";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('teacher');

$currentUser = currentUser();
$teacherProfile = $currentUser['profile'];
$teacherId = (int)$teacherProfile['id'];

// Get filter inputs
$filterClass = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
$filterSubject = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

// Get teacher's allocated classes for filter dropdown
$classes = dbFetchAll("SELECT DISTINCT c.id, c.class_name, c.section 
                       FROM classes c
                       JOIN teacher_allocations ta ON c.id = ta.class_id
                       WHERE ta.teacher_id = ?
                       ORDER BY c.class_name ASC", [$teacherId]);

// Get teacher's allocated subjects for filter dropdown
$subjects = dbFetchAll("SELECT DISTINCT s.id, s.subject_code, s.subject_name 
                        FROM subjects s
                        JOIN teacher_allocations ta ON s.id = ta.subject_id
                        WHERE ta.teacher_id = ?
                        ORDER BY s.subject_code ASC", [$teacherId]);

// Build query to fetch marks for classes/subjects taught by this teacher
$sql = "SELECT m.id, m.marks_obtained, m.remarks, m.updated_at,
               s.id AS student_id, s.roll_no, u.full_name AS student_name,
               c.id AS class_id, c.class_name, c.section,
               sub.id AS subject_id, sub.subject_code, sub.subject_name, sub.max_marks,
               tu.full_name AS teacher_name, t.employee_code,
               m.entered_by_teacher_id
        FROM marks m
        JOIN students s ON m.student_id = s.id
        JOIN users u ON s.user_id = u.id
        JOIN classes c ON m.class_id = c.id
        JOIN subjects sub ON m.subject_id = sub.id
        JOIN teachers t ON m.entered_by_teacher_id = t.id
        JOIN users tu ON t.user_id = tu.id
        JOIN teacher_allocations ta ON (ta.class_id = m.class_id AND ta.subject_id = m.subject_id)
        WHERE ta.teacher_id = ?";

$params = [$teacherId];

if ($filterClass > 0) {
    $sql .= " AND m.class_id = ?";
    $params[] = $filterClass;
}
if ($filterSubject > 0) {
    $sql .= " AND m.subject_id = ?";
    $params[] = $filterSubject;
}

$sql .= " ORDER BY c.class_name ASC, s.roll_no ASC, sub.subject_code ASC";

$marksList = dbFetchAll($sql, $params);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Manage Student Marks</h1>
        <p class="page-subtitle">Review, update, or remove marks for subjects and classes you teach.</p>
    </div>
    <div>
        <a href="enter_marks.php" class="btn btn-primary">➕ Enter New Mark</a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card" style="padding: 1rem 1.5rem; margin-bottom: 1.5rem;">
    <form method="GET" action="manage_marks.php" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 180px;">
            <label class="form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;">Filter by Class</label>
            <select name="class_id" class="form-select" onchange="this.form.submit()">
                <option value="0">All My Classes</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= clean($c['id']) ?>" <?= ($filterClass == $c['id']) ? 'selected' : '' ?>>
                        <?= clean($c['class_name'] . ' - ' . $c['section']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex: 1; min-width: 180px;">
            <label class="form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;">Filter by Subject</label>
            <select name="subject_id" class="form-select" onchange="this.form.submit()">
                <option value="0">All My Subjects</option>
                <?php foreach ($subjects as $sb): ?>
                    <option value="<?= clean($sb['id']) ?>" <?= ($filterSubject == $sb['id']) ? 'selected' : '' ?>>
                        <?= clean($sb['subject_code'] . ' - ' . $sb['subject_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($filterClass > 0 || $filterSubject > 0): ?>
            <a href="manage_marks.php" class="btn btn-secondary btn-sm" style="margin-bottom: 2px;">Clear Filters</a>
        <?php endif; ?>
    </form>
</div>

<!-- Marks Table -->
<div class="card">
    <div class="card-title">
        <span>📋 Marks Records (<?= count($marksList) ?> Found)</span>
        <span style="font-size: 0.85rem; color: #64748b;">* Evaluator recorded for each entry</span>
    </div>

    <?php if (empty($marksList)): ?>
        <p style="color: #64748b; padding: 1.5rem 0; text-align: center;">No marks found matching your current filters. Click "Enter New Mark" to add student grades.</p>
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
                        <th>Max Marks</th>
                        <th>Percentage</th>
                        <th>Entered By Faculty</th>
                        <th>Remarks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($marksList as $m): 
                        $pct = ($m['max_marks'] > 0) ? ($m['marks_obtained'] / $m['max_marks']) * 100 : 0;
                    ?>
                        <tr>
                            <td><strong><?= clean($m['roll_no']) ?></strong></td>
                            <td><?= clean($m['student_name']) ?></td>
                            <td><?= clean($m['class_name'] . ' - ' . $m['section']) ?></td>
                            <td><?= clean($m['subject_code']) ?></td>
                            <td><strong style="font-size: 1.05rem;"><?= number_format($m['marks_obtained'], 2) ?></strong></td>
                            <td><?= clean($m['max_marks']) ?></td>
                            <td>
                                <span class="badge badge-<?= $pct >= 75 ? 'success' : ($pct >= 40 ? 'primary' : 'danger') ?>">
                                    <?= number_format($pct, 1) ?>%
                                </span>
                            </td>
                            <td>
                                <span class="teacher-tag">
                                    👨‍🏫 <?= clean($m['teacher_name']) ?> (<?= clean($m['employee_code']) ?>)
                                </span>
                            </td>
                            <td><small style="color: #64748b;"><?= clean($m['remarks'] ?: '-') ?></small></td>
                            <td>
                                <div style="display: flex; gap: 0.35rem;">
                                    <a href="enter_marks.php?pre_class=<?= clean($m['class_id']) ?>&pre_sub=<?= clean($m['subject_id']) ?>" class="btn btn-secondary btn-sm" title="Edit Mark">
                                        ✏️ Edit
                                    </a>
                                    <a href="delete_mark.php?id=<?= clean($m['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="mark for <?= clean($m['student_name']) ?>" title="Delete Mark">
                                        🗑️ Delete
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
