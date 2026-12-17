<?php
/**
 * Administrator Portal - Manage Teachers & Faculty Accounts
 * Student Ranking System (DSA Project)
 */

$pageTitle = "Manage Teachers";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$error = '';
$action = $_GET['action'] ?? '';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ============================================================================
// POST ACTION HANDLERS
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    // 1. ADD NEW TEACHER
    if ($postAction === 'add') {
        $name = clean($_POST['name'] ?? '');
        $empCode = clean($_POST['employee_code'] ?? '');
        $dept = clean($_POST['department'] ?? 'Computer Science');
        $qual = clean($_POST['qualification'] ?? 'M.Tech');
        $email = clean($_POST['email'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $password = clean($_POST['password'] ?? '123456');

        if (empty($name) || empty($empCode)) {
            $error = "Teacher Name and Employee Code are required.";
        } else {
            // Check username uniqueness
            $existing = dbFetchOne("SELECT id FROM users WHERE username = ?", [$empCode]);
            if ($existing) {
                $error = "A user with Username / Employee Code '{$empCode}' already exists.";
            } else {
                $userId = dbExecute(
                    "INSERT INTO users (username, password, role, full_name, email, phone) VALUES (?, ?, 'teacher', ?, ?, ?)",
                    [$empCode, $password, $name, $email, $phone]
                );

                dbExecute(
                    "INSERT INTO teachers (user_id, employee_code, department, qualification) VALUES (?, ?, ?, ?)",
                    [$userId, $empCode, $dept, $qual]
                );

                setFlash('success', "Teacher {$name} ({$empCode}) added successfully!");
                header("Location: teachers.php");
                exit;
            }
        }
    }

    // 2. EDIT TEACHER
    elseif ($postAction === 'edit') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $dept = clean($_POST['department'] ?? '');
        $qual = clean($_POST['qualification'] ?? '');
        $email = clean($_POST['email'] ?? '');
        $phone = clean($_POST['phone'] ?? '');

        if (empty($name)) {
            $error = "Teacher Name is required.";
        } else {
            dbExecute("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?", [$name, $email, $phone, $userId]);
            dbExecute("UPDATE teachers SET department = ?, qualification = ? WHERE id = ?", [$dept, $qual, $teacherId]);

            setFlash('success', "Teacher details for {$name} updated successfully.");
            header("Location: teachers.php");
            exit;
        }
    }

    // 3. RESET TEACHER PASSWORD
    elseif ($postAction === 'reset_pwd') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $newPassword = clean($_POST['new_password'] ?? '123456');
        dbExecute("UPDATE users SET password = ? WHERE id = ?", [$newPassword, $userId]);
        setFlash('success', "Password successfully reset for teacher account.");
        header("Location: teachers.php");
        exit;
    }
}

// 4. DELETE TEACHER
if ($action === 'delete' && $editId > 0) {
    $t = dbFetchOne("SELECT user_id, employee_code FROM teachers WHERE id = ?", [$editId]);
    if ($t) {
        dbExecute("DELETE FROM users WHERE id = ?", [$t['user_id']]);
        setFlash('success', "Teacher account {$t['employee_code']} deleted successfully.");
    }
    header("Location: teachers.php");
    exit;
}

// Fetch single teacher for edit
$editTeacher = null;
if ($action === 'edit' && $editId > 0) {
    $editTeacher = dbFetchOne("SELECT t.*, u.full_name, u.email, u.phone 
                              FROM teachers t 
                              JOIN users u ON t.user_id = u.id 
                              WHERE t.id = ?", [$editId]);
}

// Fetch all teachers
$teachers = dbFetchAll("SELECT t.id, t.employee_code, t.department, t.qualification, t.user_id,
                               u.full_name, u.email, u.phone,
                               COUNT(ta.id) AS allocation_count
                        FROM teachers t
                        JOIN users u ON t.user_id = u.id
                        LEFT JOIN teacher_allocations ta ON t.id = ta.teacher_id
                        GROUP BY t.id
                        ORDER BY u.full_name ASC");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Manage Faculty &amp; Teachers</h1>
        <p class="page-subtitle">Configure faculty accounts, department affiliations, and authentication credentials.</p>
    </div>
    <div>
        <a href="#add_teacher_section" class="btn btn-primary btn-sm">➕ Add New Teacher</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <span><?= clean($error) ?></span>
    </div>
<?php endif; ?>

<!-- Edit Teacher Form (If in edit mode) -->
<?php if ($editTeacher): ?>
    <div class="card" style="border: 2px solid var(--primary); margin-bottom: 2rem;">
        <div class="card-title">
            <span>✏️ Edit Faculty Member: <?= clean($editTeacher['full_name']) ?> (<?= clean($editTeacher['employee_code']) ?>)</span>
            <a href="teachers.php" class="btn btn-secondary btn-sm">Close Edit</a>
        </div>

        <form method="POST" action="teachers.php">
            <input type="hidden" name="post_action" value="edit">
            <input type="hidden" name="teacher_id" value="<?= clean($editTeacher['id']) ?>">
            <input type="hidden" name="user_id" value="<?= clean($editTeacher['user_id']) ?>">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?= clean($editTeacher['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Employee Code (Read-only)</label>
                    <input type="text" class="form-control" value="<?= clean($editTeacher['employee_code']) ?>" disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control" value="<?= clean($editTeacher['department']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Qualification</label>
                    <input type="text" name="qualification" class="form-control" value="<?= clean($editTeacher['qualification']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= clean($editTeacher['email']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="<?= clean($editTeacher['phone']) ?>">
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                <button type="submit" class="btn btn-primary">Update Teacher Profile</button>
                <a href="teachers.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Teachers Listing Table -->
<div class="card">
    <div class="card-title">
        <span>👨‍🏫 Faculty Members (<?= count($teachers) ?> Registered)</span>
    </div>

    <?php if (empty($teachers)): ?>
        <p style="color: #64748b; padding: 1.5rem 0; text-align: center;">No teachers registered yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Emp Code</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Qualification</th>
                        <th>Email / Contact</th>
                        <th>Allocations</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teachers as $t): ?>
                        <tr>
                            <td><strong><?= clean($t['employee_code']) ?></strong></td>
                            <td><?= clean($t['full_name']) ?></td>
                            <td><?= clean($t['department']) ?></td>
                            <td><?= clean($t['qualification']) ?></td>
                            <td>
                                <div><small><?= clean($t['email'] ?: '-') ?></small></div>
                                <div><small style="color: #64748b;"><?= clean($t['phone'] ?: '') ?></small></div>
                            </td>
                            <td>
                                <a href="allocations.php" class="badge badge-<?= $t['allocation_count'] > 0 ? 'success' : 'warning' ?>">
                                    <?= clean($t['allocation_count']) ?> Teaching Assignments
                                </a>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.35rem;">
                                    <a href="teachers.php?action=edit&id=<?= clean($t['id']) ?>" class="btn btn-secondary btn-sm">✏️ Edit</a>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="openResetModal('<?= clean($t['user_id']) ?>', '<?= clean($t['full_name']) ?>')">
                                        🔑 Pwd
                                    </button>
                                    <a href="teachers.php?action=delete&id=<?= clean($t['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="teacher <?= clean($t['full_name']) ?>">
                                        🗑️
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

<!-- Add New Teacher Section -->
<div class="card" id="add_teacher_section">
    <div class="card-title">
        <span>➕ Register New Faculty Member</span>
    </div>

    <form method="POST" action="teachers.php">
        <input type="hidden" name="post_action" value="add">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label class="form-label">Employee Code (Login Username)</label>
                <input type="text" name="employee_code" class="form-control" placeholder="e.g. T104 or teacher_john" required>
            </div>

            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Prof. John McCarthy" required>
            </div>

            <div class="form-group">
                <label class="form-label">Department</label>
                <input type="text" name="department" class="form-control" value="Computer Science &amp; Engineering" required>
            </div>

            <div class="form-group">
                <label class="form-label">Qualification</label>
                <input type="text" name="qualification" class="form-control" placeholder="e.g. Ph.D, M.Tech">
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="faculty@college.edu">
            </div>

            <div class="form-group">
                <label class="form-label">Initial Password</label>
                <input type="text" name="password" class="form-control" value="123456" required>
                <div class="form-hint">Default password is 123456.</div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top: 1rem;">Save Faculty Member</button>
    </form>
</div>

<!-- Modal for Password Reset -->
<div id="resetModal" style="display:none; position:fixed; z-index:999; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; max-width:420px; width:90%; padding:1.75rem; box-shadow:var(--shadow-lg);">
        <h3 style="margin-bottom:0.5rem;">Reset Teacher Password</h3>
        <p style="font-size:0.85rem; color:#64748b; margin-bottom:1.25rem;">
            Set a new password for <strong id="modalTeacherName"></strong>.
        </p>

        <form method="POST" action="teachers.php">
            <input type="hidden" name="post_action" value="reset_pwd">
            <input type="hidden" name="user_id" id="modalUserId" value="">

            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="text" name="new_password" class="form-control" value="123456" required>
            </div>

            <div style="display:flex; gap:0.5rem; margin-top:1.25rem;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Confirm Reset</button>
                <button type="button" class="btn btn-secondary" onclick="closeResetModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(userId, name) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalTeacherName').textContent = name;
    document.getElementById('resetModal').style.display = 'flex';
}
function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
