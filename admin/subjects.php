<?php
/**
 * Administrator Portal - Manage Curriculum Subjects
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Manage Subjects";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$error = '';
$action = $_GET['action'] ?? '';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    if ($postAction === 'add') {
        $code = clean($_POST['subject_code'] ?? '');
        $name = clean($_POST['subject_name'] ?? '');
        $maxMarks = (int)($_POST['max_marks'] ?? 100);
        $passMarks = (int)($_POST['pass_marks'] ?? 40);

        if (empty($code) || empty($name)) {
            $error = "Subject Code and Name are required.";
        } else {
            $existing = dbFetchOne("SELECT id FROM subjects WHERE subject_code = ?", [$code]);
            if ($existing) {
                $error = "A subject with Code '{$code}' already exists.";
            } else {
                dbExecute("INSERT INTO subjects (subject_code, subject_name, max_marks, pass_marks) VALUES (?, ?, ?, ?)",
                          [$code, $name, $maxMarks, $passMarks]);
                setFlash('success', "Subject {$code} - {$name} added successfully!");
                header("Location: subjects.php");
                exit;
            }
        }
    } elseif ($postAction === 'edit') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $name = clean($_POST['subject_name'] ?? '');
        $maxMarks = (int)($_POST['max_marks'] ?? 100);
        $passMarks = (int)($_POST['pass_marks'] ?? 40);

        if (empty($name)) {
            $error = "Subject Name is required.";
        } else {
            dbExecute("UPDATE subjects SET subject_name = ?, max_marks = ?, pass_marks = ? WHERE id = ?",
                      [$name, $maxMarks, $passMarks, $subjectId]);
            setFlash('success', "Subject details updated successfully.");
            header("Location: subjects.php");
            exit;
        }
    }
}

if ($action === 'delete' && $editId > 0) {
    dbExecute("DELETE FROM subjects WHERE id = ?", [$editId]);
    setFlash('success', "Subject deleted successfully.");
    header("Location: subjects.php");
    exit;
}

$editSubject = null;
if ($action === 'edit' && $editId > 0) {
    $editSubject = dbFetchOne("SELECT * FROM subjects WHERE id = ?", [$editId]);
}

$subjects = dbFetchAll("SELECT s.*, 
                               COUNT(DISTINCT ta.teacher_id) AS teacher_count,
                               COUNT(DISTINCT m.id) AS marks_count
                        FROM subjects s
                        LEFT JOIN teacher_allocations ta ON s.id = ta.subject_id
                        LEFT JOIN marks m ON s.id = m.subject_id
                        GROUP BY s.id
                        ORDER BY s.subject_code ASC");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Manage Subjects</h1>
        <p class="page-subtitle">Configure curriculum courses, evaluation rubrics, and maximum marks.</p>
    </div>
    <div>
        <a href="#add_subject_card" class="btn btn-primary btn-sm">➕ Add New Subject</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <span><?= clean($error) ?></span>
    </div>
<?php endif; ?>

<?php if ($editSubject): ?>
    <div class="card" style="border: 2px solid var(--primary); margin-bottom: 2rem;">
        <div class="card-title">
            <span>✏️ Edit Subject: <?= clean($editSubject['subject_code']) ?> - <?= clean($editSubject['subject_name']) ?></span>
            <a href="subjects.php" class="btn btn-secondary btn-sm">Close Edit</a>
        </div>

        <form method="POST" action="subjects.php">
            <input type="hidden" name="post_action" value="edit">
            <input type="hidden" name="subject_id" value="<?= clean($editSubject['id']) ?>">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Subject Code (Read-only)</label>
                    <input type="text" class="form-control" value="<?= clean($editSubject['subject_code']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject Name</label>
                    <input type="text" name="subject_name" class="form-control" value="<?= clean($editSubject['subject_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Maximum Marks</label>
                    <input type="number" name="max_marks" class="form-control" value="<?= clean($editSubject['max_marks']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Passing Marks</label>
                    <input type="number" name="pass_marks" class="form-control" value="<?= clean($editSubject['pass_marks']) ?>" required>
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                <button type="submit" class="btn btn-primary">Update Subject</button>
                <a href="subjects.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-title">
        <span>📚 Curriculum Subjects (<?= count($subjects) ?> Total)</span>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Subject Name</th>
                    <th>Max Marks</th>
                    <th>Pass Marks</th>
                    <th>Assigned Faculty</th>
                    <th>Graded Entries</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $sb): ?>
                    <tr>
                        <td><strong><?= clean($sb['subject_code']) ?></strong></td>
                        <td><?= clean($sb['subject_name']) ?></td>
                        <td><?= clean($sb['max_marks']) ?></td>
                        <td><?= clean($sb['pass_marks']) ?></td>
                        <td><?= clean($sb['teacher_count']) ?> Faculty</td>
                        <td>
                            <span class="badge badge-<?= $sb['marks_count'] > 0 ? 'success' : 'neutral' ?>">
                                <?= clean($sb['marks_count']) ?> Marks Recorded
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; gap: 0.35rem;">
                                <a href="subjects.php?action=edit&id=<?= clean($sb['id']) ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
                                <a href="subjects.php?action=delete&id=<?= clean($sb['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="subject <?= clean($sb['subject_name']) ?>">🗑️</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="add_subject_card">
    <div class="card-title">
        <span>➕ Add New Curriculum Subject</span>
    </div>

    <form method="POST" action="subjects.php">
        <input type="hidden" name="post_action" value="add">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label class="form-label">Subject Code</label>
                <input type="text" name="subject_code" class="form-control" placeholder="e.g. CS205" required>
            </div>
            <div class="form-group">
                <label class="form-label">Subject Name</label>
                <input type="text" name="subject_name" class="form-control" placeholder="e.g. Computer Networks" required>
            </div>
            <div class="form-group">
                <label class="form-label">Maximum Marks</label>
                <input type="number" name="max_marks" class="form-control" value="100" required>
            </div>
            <div class="form-group">
                <label class="form-label">Passing Marks</label>
                <input type="number" name="pass_marks" class="form-control" value="40" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Save Subject</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
