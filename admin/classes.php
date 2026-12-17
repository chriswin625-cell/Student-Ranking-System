<?php
/**
 * Administrator Portal - Manage Classes & Batches
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Manage Classes";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$error = '';
$action = $_GET['action'] ?? '';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'add') {
        $name = clean($_POST['class_name'] ?? '');
        $section = clean($_POST['section'] ?? '');
        $year = clean($_POST['academic_year'] ?? '2026-2027');

        if (empty($name) || empty($section)) {
            $error = "Class Name and Section are required.";
        } else {
            $existing = dbFetchOne("SELECT id FROM classes WHERE class_name = ? AND section = ?", [$name, $section]);
            if ($existing) {
                $error = "A class with Name '{$name}' and Section '{$section}' already exists.";
            } else {
                dbExecute("INSERT INTO classes (class_name, section, academic_year) VALUES (?, ?, ?)", [$name, $section, $year]);
                setFlash('success', "Class {$name} - {$section} added successfully!");
                header("Location: classes.php");
                exit;
            }
        }
    } elseif ($postAction === 'edit') {
        $classId = (int)($_POST['class_id'] ?? 0);
        $name = clean($_POST['class_name'] ?? '');
        $section = clean($_POST['section'] ?? '');
        $year = clean($_POST['academic_year'] ?? '2026-2027');

        if (empty($name) || empty($section)) {
            $error = "Class Name and Section are required.";
        } else {
            dbExecute("UPDATE classes SET class_name = ?, section = ?, academic_year = ? WHERE id = ?", [$name, $section, $year, $classId]);
            setFlash('success', "Class details updated successfully.");
            header("Location: classes.php");
            exit;
        }
    }
}

if ($action === 'delete' && $editId > 0) {
    dbExecute("DELETE FROM classes WHERE id = ?", [$editId]);
    setFlash('success', "Class deleted successfully.");
    header("Location: classes.php");
    exit;
}

$editClass = null;
if ($action === 'edit' && $editId > 0) {
    $editClass = dbFetchOne("SELECT * FROM classes WHERE id = ?", [$editId]);
}

$classes = dbFetchAll("SELECT c.*, 
                              COUNT(DISTINCT s.id) AS student_count,
                              COUNT(DISTINCT ta.id) AS teacher_count
                       FROM classes c
                       LEFT JOIN students s ON c.id = s.class_id
                       LEFT JOIN teacher_allocations ta ON c.id = ta.class_id
                       GROUP BY c.id
                       ORDER BY c.class_name ASC, c.section ASC");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Manage Academic Classes</h1>
        <p class="page-subtitle">Configure class cohorts, sections, and academic year terms.</p>
    </div>
    <div>
        <a href="#add_class_card" class="btn btn-primary btn-sm">➕ Add New Class</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <span><?= clean($error) ?></span>
    </div>
<?php endif; ?>

<?php if ($editClass): ?>
    <div class="card" style="border: 2px solid var(--primary); margin-bottom: 2rem;">
        <div class="card-title">
            <span>✏️ Edit Class: <?= clean($editClass['class_name'] . ' - ' . $editClass['section']) ?></span>
            <a href="classes.php" class="btn btn-secondary btn-sm">Close Edit</a>
        </div>

        <form method="POST" action="classes.php">
            <input type="hidden" name="post_action" value="edit">
            <input type="hidden" name="class_id" value="<?= clean($editClass['id']) ?>">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Class Name</label>
                    <input type="text" name="class_name" class="form-control" value="<?= clean($editClass['class_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Section</label>
                    <input type="text" name="section" class="form-control" value="<?= clean($editClass['section']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Academic Year</label>
                    <input type="text" name="academic_year" class="form-control" value="<?= clean($editClass['academic_year']) ?>" required>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                <button type="submit" class="btn btn-primary">Update Class</button>
                <a href="classes.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-title">
        <span>🏫 Current Classes (<?= count($classes) ?> Active)</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Class Name</th>
                    <th>Section</th>
                    <th>Academic Year</th>
                    <th>Students Enrolled</th>
                    <th>Teaching Allocations</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td>#<?= clean($c['id']) ?></td>
                        <td><strong><?= clean($c['class_name']) ?></strong></td>
                        <td><span class="badge badge-primary"><?= clean($c['section']) ?></span></td>
                        <td><?= clean($c['academic_year']) ?></td>
                        <td>
                            <a href="students.php?filter_class=<?= clean($c['id']) ?>" class="badge badge-<?= $c['student_count'] > 0 ? 'success' : 'neutral' ?>">
                                <?= clean($c['student_count']) ?> Students
                            </a>
                        </td>
                        <td><?= clean($c['teacher_count']) ?> Allocated</td>
                        <td>
                            <div style="display: flex; gap: 0.35rem;">
                                <a href="classes.php?action=edit&id=<?= clean($c['id']) ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
                                <a href="classes.php?action=delete&id=<?= clean($c['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="class <?= clean($c['class_name'] . ' - ' . $c['section']) ?>">🗑️</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="add_class_card">
    <div class="card-title">
        <span>➕ Add New Class</span>
    </div>

    <form method="POST" action="classes.php">
        <input type="hidden" name="post_action" value="add">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label class="form-label">Class Name</label>
                <input type="text" name="class_name" class="form-control" placeholder="e.g. CSE-Year3" required>
            </div>
            <div class="form-group">
                <label class="form-label">Section</label>
                <input type="text" name="section" class="form-control" placeholder="e.g. A" required>
            </div>
            <div class="form-group">
                <label class="form-label">Academic Year</label>
                <input type="text" name="academic_year" class="form-control" value="2026-2027" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Save Class</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
