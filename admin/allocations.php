<?php
/**
 * Administrator Portal - Teaching Allocations
 * Assign Teacher -> Class -> Subject
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Teacher Allocations";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$error = '';
$action = $_GET['action'] ?? '';
$deleteId = isset($_GET['del']) ? (int)$_GET['del'] : 0;

// Handle Add Allocation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $classId = (int)($_POST['class_id'] ?? 0);
    $subjectId = (int)($_POST['subject_id'] ?? 0);

    if ($teacherId <= 0 || $classId <= 0 || $subjectId <= 0) {
        $error = "Please select Teacher, Class, and Subject.";
    } else {
        $existing = dbFetchOne("SELECT id FROM teacher_allocations WHERE teacher_id = ? AND class_id = ? AND subject_id = ?",
                               [$teacherId, $classId, $subjectId]);
        if ($existing) {
            $error = "This teaching allocation already exists.";
        } else {
            dbExecute("INSERT INTO teacher_allocations (teacher_id, class_id, subject_id) VALUES (?, ?, ?)",
                      [$teacherId, $classId, $subjectId]);
            setFlash('success', "Teaching assignment created successfully!");
            header("Location: allocations.php");
            exit;
        }
    }
}

// Handle Delete Allocation
if ($deleteId > 0) {
    dbExecute("DELETE FROM teacher_allocations WHERE id = ?", [$deleteId]);
    setFlash('success', "Teaching assignment removed.");
    header("Location: allocations.php");
    exit;
}

// Fetch lists for allocation form
$teachers = dbFetchAll("SELECT t.id, t.employee_code, u.full_name FROM teachers t JOIN users u ON t.user_id = u.id ORDER BY u.full_name ASC");
$classes = dbFetchAll("SELECT id, class_name, section FROM classes ORDER BY class_name ASC");
$subjects = dbFetchAll("SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_code ASC");

// Fetch active allocations
$allocations = dbFetchAll("SELECT ta.id, 
                                  t.employee_code, tu.full_name AS teacher_name,
                                  c.class_name, c.section,
                                  s.subject_code, s.subject_name
                           FROM teacher_allocations ta
                           JOIN teachers t ON ta.teacher_id = t.id
                           JOIN users tu ON t.user_id = tu.id
                           JOIN classes c ON ta.class_id = c.id
                           JOIN subjects s ON ta.subject_id = s.id
                           ORDER BY c.class_name ASC, s.subject_code ASC");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Faculty Teaching Allocations</h1>
        <p class="page-subtitle">Assign which teacher is authorized to teach and grade specific subjects in each class.</p>
    </div>
    <div>
        <a href="#new_alloc_card" class="btn btn-primary btn-sm">➕ Assign Faculty</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <span><?= clean($error) ?></span>
    </div>
<?php endif; ?>

<!-- Allocations Table -->
<div class="card">
    <div class="card-title">
        <span>📋 Current Teaching Allocations (<?= count($allocations) ?> Total)</span>
    </div>

    <?php if (empty($allocations)): ?>
        <p style="color: #64748b; padding: 1.5rem 0; text-align: center;">No teaching allocations assigned yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Class &amp; Section</th>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                        <th>Assigned Faculty Member</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allocations as $al): ?>
                        <tr>
                            <td><strong><?= clean($al['class_name'] . ' - ' . $al['section']) ?></strong></td>
                            <td><?= clean($al['subject_code']) ?></td>
                            <td><?= clean($al['subject_name']) ?></td>
                            <td>
                                <span class="teacher-tag">
                                    👨‍🏫 <?= clean($al['teacher_name']) ?> (<?= clean($al['employee_code']) ?>)
                                </span>
                            </td>
                            <td>
                                <a href="allocations.php?del=<?= clean($al['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="this teaching assignment">
                                    Remove
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Assign Faculty Card -->
<div class="card" id="new_alloc_card">
    <div class="card-title">
        <span>➕ Assign Faculty to Class &amp; Subject</span>
    </div>

    <form method="POST" action="allocations.php">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            
            <div class="form-group">
                <label class="form-label">Select Faculty Member</label>
                <select name="teacher_id" class="form-select" required>
                    <option value="">-- Choose Teacher --</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= clean($t['id']) ?>"><?= clean($t['full_name']) ?> (<?= clean($t['employee_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Select Class Cohort</label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Choose Class --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= clean($c['id']) ?>"><?= clean($c['class_name'] . ' - ' . $c['section']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Select Curriculum Subject</label>
                <select name="subject_id" class="form-select" required>
                    <option value="">-- Choose Subject --</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= clean($s['id']) ?>"><?= clean($s['subject_code']) ?> - <?= clean($s['subject_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Create Teaching Allocation</button>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
