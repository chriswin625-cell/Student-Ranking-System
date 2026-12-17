<?php
/**
 * Administrator Portal - Manage Students & Credentials
 * Add, Edit, Reset Password, Delete Students
 */

$pageTitle = "Manage Students";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');

$classes = dbFetchAll("SELECT id, class_name, section FROM classes ORDER BY class_name ASC, section ASC");

$error = '';
$action = $_GET['action'] ?? '';
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ============================================================================
// POST ACTION HANDLERS
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['post_action'] ?? '';

    // 1. ADD NEW STUDENT
    if ($postAction === 'add') {
        $name = clean($_POST['name'] ?? '');
        $rollNo = clean($_POST['roll_no'] ?? '');
        $classId = (int)($_POST['class_id'] ?? 0);
        $email = clean($_POST['email'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $gender = clean($_POST['gender'] ?? 'Not Specified');
        $guardian = clean($_POST['guardian_name'] ?? '');

        if (empty($name) || empty($rollNo) || $classId <= 0) {
            $error = "Name, Roll Number, and Class are required.";
        } else {
            // Check uniqueness of Roll Number / Username
            $existing = dbFetchOne("SELECT id FROM users WHERE username = ?", [$rollNo]);
            if ($existing) {
                $error = "A user with Roll Number / Username '{$rollNo}' already exists.";
            } else {
                // Default password is '123456' as requested!
                $defaultPassword = '123456';
                
                // Insert into users
                $userId = dbExecute(
                    "INSERT INTO users (username, password, role, full_name, email, phone) VALUES (?, ?, 'student', ?, ?, ?)",
                    [$rollNo, $defaultPassword, $name, $email, $phone]
                );

                // Insert into students
                dbExecute(
                    "INSERT INTO students (user_id, roll_no, class_id, gender, guardian_name) VALUES (?, ?, ?, ?, ?)",
                    [$userId, $rollNo, $classId, $gender, $guardian]
                );

                setFlash('success', "Student {$name} ({$rollNo}) added successfully! Default login password set to 123456.");
                header("Location: students.php");
                exit;
            }
        }
    }

    // 2. EDIT STUDENT DETAILS
    elseif ($postAction === 'edit') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $userId = (int)($_POST['user_id'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $classId = (int)($_POST['class_id'] ?? 0);
        $email = clean($_POST['email'] ?? '');
        $phone = clean($_POST['phone'] ?? '');
        $gender = clean($_POST['gender'] ?? 'Not Specified');
        $guardian = clean($_POST['guardian_name'] ?? '');

        if (empty($name) || $classId <= 0) {
            $error = "Student Name and Class are required.";
        } else {
            dbExecute("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?", [$name, $email, $phone, $userId]);
            dbExecute("UPDATE students SET class_id = ?, gender = ?, guardian_name = ? WHERE id = ?", [$classId, $gender, $guardian, $studentId]);

            setFlash('success', "Student details for {$name} updated successfully.");
            header("Location: students.php");
            exit;
        }
    }

    // 3. RESET PASSWORD
    elseif ($postAction === 'reset_pwd') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $newPassword = clean($_POST['new_password'] ?? '123456');

        if (empty($newPassword)) {
            $newPassword = '123456';
        }

        dbExecute("UPDATE users SET password = ? WHERE id = ?", [$newPassword, $userId]);
        setFlash('success', "Password successfully reset to '{$newPassword}' for the selected student.");
        header("Location: students.php");
        exit;
    }
}

// 4. DELETE STUDENT
if ($action === 'delete' && $editId > 0) {
    $stu = dbFetchOne("SELECT user_id, roll_no FROM students WHERE id = ?", [$editId]);
    if ($stu) {
        // Deleting the user cascades to students and marks
        dbExecute("DELETE FROM users WHERE id = ?", [$stu['user_id']]);
        setFlash('success', "Student account {$stu['roll_no']} and associated marks deleted successfully.");
    }
    header("Location: students.php");
    exit;
}

// Fetch single student for edit mode
$editStudent = null;
if ($action === 'edit' && $editId > 0) {
    $editStudent = dbFetchOne("SELECT s.*, u.full_name, u.email, u.phone 
                              FROM students s 
                              JOIN users u ON s.user_id = u.id 
                              WHERE s.id = ?", [$editId]);
}

// Fetch all students for listing
$filterClass = isset($_GET['filter_class']) ? (int)$_GET['filter_class'] : 0;
$search = clean($_GET['search'] ?? '');

$listSql = "SELECT s.id, s.roll_no, s.gender, s.guardian_name, s.user_id,
                   u.full_name, u.email, u.phone, u.created_at,
                   c.id AS class_id, c.class_name, c.section,
                   COUNT(m.id) AS marks_count
            FROM students s
            JOIN users u ON s.user_id = u.id
            JOIN classes c ON s.class_id = c.id
            LEFT JOIN marks m ON s.id = m.student_id
            WHERE 1=1";
$params = [];

if ($filterClass > 0) {
    $listSql .= " AND s.class_id = ?";
    $params[] = $filterClass;
}
if (!empty($search)) {
    $listSql .= " AND (s.roll_no LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$listSql .= " GROUP BY s.id ORDER BY c.class_name ASC, s.roll_no ASC";
$students = dbFetchAll($listSql, $params);

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Manage Students</h1>
        <p class="page-subtitle">Add students, assign classes, modify personal details, and reset passwords.</p>
    </div>
    <div>
        <a href="#add_student_section" class="btn btn-primary btn-sm">➕ Add New Student</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <span><?= clean($error) ?></span>
    </div>
<?php endif; ?>

<!-- Edit Student Card (Shows only in edit mode) -->
<?php if ($editStudent): ?>
    <div class="card" style="border: 2px solid var(--primary); margin-bottom: 2rem;">
        <div class="card-title">
            <span>✏️ Edit Student Details: <?= clean($editStudent['full_name']) ?> (<?= clean($editStudent['roll_no']) ?>)</span>
            <a href="students.php" class="btn btn-secondary btn-sm">Close Edit</a>
        </div>

        <form method="POST" action="students.php">
            <input type="hidden" name="post_action" value="edit">
            <input type="hidden" name="student_id" value="<?= clean($editStudent['id']) ?>">
            <input type="hidden" name="user_id" value="<?= clean($editStudent['user_id']) ?>">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?= clean($editStudent['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Roll Number (Read-only)</label>
                    <input type="text" class="form-control" value="<?= clean($editStudent['roll_no']) ?>" disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">Class &amp; Section</label>
                    <select name="class_id" class="form-select" required>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= clean($c['id']) ?>" <?= $editStudent['class_id'] == $c['id'] ? 'selected' : '' ?>>
                                <?= clean($c['class_name'] . ' - ' . $c['section']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?= clean($editStudent['email']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= clean($editStudent['phone']) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Guardian Name</label>
                    <input type="text" name="guardian_name" class="form-control" value="<?= clean($editStudent['guardian_name']) ?>">
                </div>
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1rem;">
                <button type="submit" class="btn btn-primary">Update Student Details</button>
                <a href="students.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Filter & Search Bar -->
<div class="card" style="padding: 1rem 1.5rem; margin-bottom: 1.5rem;">
    <form method="GET" action="students.php" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 200px;">
            <label class="form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;">Filter by Class</label>
            <select name="filter_class" class="form-select" onchange="this.form.submit()">
                <option value="0">All Classes</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= clean($c['id']) ?>" <?= ($filterClass == $c['id']) ? 'selected' : '' ?>>
                        <?= clean($c['class_name'] . ' - ' . $c['section']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex: 2; min-width: 240px;">
            <label class="form-label" style="font-size: 0.8rem; margin-bottom: 0.2rem;">Search by Name or Roll No</label>
            <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= clean($search) ?>">
        </div>

        <button type="submit" class="btn btn-primary btn-sm" style="margin-bottom: 2px;">Search</button>
        <?php if ($filterClass > 0 || !empty($search)): ?>
            <a href="students.php" class="btn btn-secondary btn-sm" style="margin-bottom: 2px;">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Students Listing Table -->
<div class="card">
    <div class="card-title">
        <span>🎓 Registered Students (<?= count($students) ?> Total)</span>
        <span style="font-size: 0.8rem; color: #64748b;">Default login password: <strong>123456</strong></span>
    </div>

    <?php if (empty($students)): ?>
        <p style="color: #64748b; padding: 1.5rem 0; text-align: center;">No students found matching your criteria.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Roll No</th>
                        <th>Student Name</th>
                        <th>Class &amp; Section</th>
                        <th>Email / Contact</th>
                        <th>Guardian</th>
                        <th>Marks Entries</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $st): ?>
                        <tr>
                            <td><strong><?= clean($st['roll_no']) ?></strong></td>
                            <td><?= clean($st['full_name']) ?></td>
                            <td><span class="badge badge-primary"><?= clean($st['class_name'] . ' - ' . $st['section']) ?></span></td>
                            <td>
                                <div><small><?= clean($st['email'] ?: '-') ?></small></div>
                                <div><small style="color: #64748b;"><?= clean($st['phone'] ?: '') ?></small></div>
                            </td>
                            <td><small><?= clean($st['guardian_name'] ?: '-') ?></small></td>
                            <td>
                                <span class="badge badge-<?= $st['marks_count'] > 0 ? 'success' : 'neutral' ?>">
                                    <?= clean($st['marks_count']) ?> Subjects
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.35rem; flex-wrap: wrap;">
                                    <a href="students.php?action=edit&id=<?= clean($st['id']) ?>" class="btn btn-secondary btn-sm" title="Edit Student">✏️ Edit</a>
                                    
                                    <!-- Reset Password Trigger -->
                                    <button type="button" class="btn btn-secondary btn-sm" onclick="openResetModal('<?= clean($st['user_id']) ?>', '<?= clean($st['full_name']) ?>', '<?= clean($st['roll_no']) ?>')" title="Reset Password">
                                        🔑 Reset Pwd
                                    </button>

                                    <a href="students.php?action=delete&id=<?= clean($st['id']) ?>" class="btn btn-danger btn-sm btn-confirm-delete" data-item="student <?= clean($st['full_name']) ?> and all marks" title="Delete Student">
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

<!-- Add New Student Section -->
<div class="card" id="add_student_section">
    <div class="card-title">
        <span>➕ Add New Student</span>
    </div>

    <form method="POST" action="students.php">
        <input type="hidden" name="post_action" value="add">

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label class="form-label">Roll Number (Unique Username)</label>
                <input type="text" name="roll_no" class="form-control" placeholder="e.g. ST109" required>
                <div class="form-hint">Used as login identifier.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Rahul Gupta" required>
            </div>

            <div class="form-group">
                <label class="form-label">Class &amp; Section</label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Choose Class --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= clean($c['id']) ?>">
                            <?= clean($c['class_name'] . ' - ' . $c['section']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="student@example.edu">
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="10-digit number">
            </div>

            <div class="form-group">
                <label class="form-label">Guardian Name</label>
                <input type="text" name="guardian_name" class="form-control" placeholder="Parent / Guardian">
            </div>
        </div>

        <div style="background: #f1f5f9; padding: 0.85rem; border-radius: 8px; margin: 1rem 0; font-size: 0.85rem; color: #334155;">
            ℹ️ <strong>Default Password Note:</strong> New student accounts will automatically have their default password set to <strong>123456</strong>. Students can log in and change it later from their dashboard.
        </div>

        <button type="submit" class="btn btn-primary">Save Student Account</button>
    </form>
</div>

<!-- Modal for Password Reset -->
<div id="resetModal" style="display:none; position:fixed; z-index:999; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; max-width:420px; width:90%; padding:1.75rem; box-shadow:var(--shadow-lg);">
        <h3 style="margin-bottom:0.5rem;" id="modalTitle">Reset Student Password</h3>
        <p style="font-size:0.85rem; color:#64748b; margin-bottom:1.25rem;">
            Set a new password for <strong id="modalStudentName"></strong> (<span id="modalRollNo"></span>).
        </p>

        <form method="POST" action="students.php">
            <input type="hidden" name="post_action" value="reset_pwd">
            <input type="hidden" name="user_id" id="modalUserId" value="">

            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="text" name="new_password" class="form-control" value="123456" required>
                <div class="form-hint">Default is <strong>123456</strong>. You can change it to any string.</div>
            </div>

            <div style="display:flex; gap:0.5rem; margin-top:1.25rem;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Confirm Reset</button>
                <button type="button" class="btn btn-secondary" onclick="closeResetModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openResetModal(userId, name, rollNo) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalStudentName').textContent = name;
    document.getElementById('modalRollNo').textContent = rollNo;
    const modal = document.getElementById('resetModal');
    modal.style.display = 'flex';
}

function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
