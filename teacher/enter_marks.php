<?php
/**
 * Teacher Portal - Enter / Update Student Marks
 * Step-by-Step Cascading Flow: Class -> Subject -> Student -> Mark
 */

$pageTitle = "Enter Student Marks";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('teacher');

$currentUser = currentUser();
$teacherProfile = $currentUser['profile'];
$teacherId = (int)$teacherProfile['id'];

// Fetch classes allocated to this teacher
$classSql = "SELECT DISTINCT c.id, c.class_name, c.section 
             FROM classes c
             JOIN teacher_allocations ta ON c.id = ta.class_id
             WHERE ta.teacher_id = ?
             ORDER BY c.class_name ASC, c.section ASC";
$allocatedClasses = dbFetchAll($classSql, [$teacherId]);

$preClassId = isset($_GET['pre_class']) ? (int)$_GET['pre_class'] : 0;
$preSubjectId = isset($_GET['pre_sub']) ? (int)$_GET['pre_sub'] : 0;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classId = isset($_POST['class_id']) ? (int)$_POST['class_id'] : 0;
    $subjectId = isset($_POST['subject_id']) ? (int)$_POST['subject_id'] : 0;
    $studentId = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
    $marksObtained = isset($_POST['marks_obtained']) ? (float)$_POST['marks_obtained'] : -1;
    $remarks = clean($_POST['remarks'] ?? '');

    // Validation
    if ($classId <= 0 || $subjectId <= 0 || $studentId <= 0) {
        $error = "Please select Class, Subject, and Student.";
    } elseif ($marksObtained < 0) {
        $error = "Marks obtained must be a positive number.";
    } else {
        // Verify teacher is authorized to grade this class and subject
        $authCheck = dbFetchOne("SELECT id FROM teacher_allocations WHERE teacher_id = ? AND class_id = ? AND subject_id = ?",
                                [$teacherId, $classId, $subjectId]);

        if (!$authCheck) {
            $error = "Authorization error: You are not assigned to teach this subject for the selected class.";
        } else {
            // Check subject maximum marks
            $subject = dbFetchOne("SELECT max_marks, subject_name FROM subjects WHERE id = ?", [$subjectId]);
            if ($subject && $marksObtained > $subject['max_marks']) {
                $error = "Marks cannot exceed subject maximum marks (" . $subject['max_marks'] . ").";
            } else {
                // Upsert mark record
                $upsertSql = "INSERT INTO marks (student_id, subject_id, class_id, marks_obtained, entered_by_teacher_id, remarks)
                              VALUES (?, ?, ?, ?, ?, ?)
                              ON DUPLICATE KEY UPDATE 
                                  marks_obtained = VALUES(marks_obtained),
                                  entered_by_teacher_id = VALUES(entered_by_teacher_id),
                                  remarks = VALUES(remarks),
                                  updated_at = CURRENT_TIMESTAMP";

                dbExecute($upsertSql, [$studentId, $subjectId, $classId, $marksObtained, $teacherId, $remarks]);

                $student = dbFetchOne("SELECT s.roll_no, u.full_name FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?", [$studentId]);
                $studentName = $student ? $student['full_name'] . ' (' . $student['roll_no'] . ')' : 'Student';

                setFlash('success', "Mark of {$marksObtained} for {$studentName} in {$subject['subject_name']} saved successfully!");
                // Keep the class and subject selected for easy entry of the next student
                header("Location: enter_marks.php?pre_class={$classId}&pre_sub={$subjectId}");
                exit;
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Enter &amp; Update Student Marks</h1>
        <p class="page-subtitle">Select Class &rarr; Select Subject &rarr; Select Student &rarr; Record Marks</p>
    </div>
    <div>
        <a href="manage_marks.php" class="btn btn-secondary btn-sm">📋 View All Entered Marks</a>
    </div>
</div>

<div style="max-width: 680px; margin: 0 auto;">
    
    <!-- Step Indicator Banner -->
    <div class="card" style="padding: 1.25rem 2rem; margin-bottom: 1.5rem;">
        <div class="step-container" style="margin-bottom: 0;">
            <div class="step-item active">
                <div class="step-circle">1</div>
                <div class="step-title">Select Class</div>
            </div>
            <div style="flex: 1; height: 2px; background: #e2e8f0; margin: 0 0.5rem 1.2rem 0.5rem;"></div>
            <div class="step-item active">
                <div class="step-circle">2</div>
                <div class="step-title">Subject</div>
            </div>
            <div style="flex: 1; height: 2px; background: #e2e8f0; margin: 0 0.5rem 1.2rem 0.5rem;"></div>
            <div class="step-item active">
                <div class="step-circle">3</div>
                <div class="step-title">Student</div>
            </div>
            <div style="flex: 1; height: 2px; background: #e2e8f0; margin: 0 0.5rem 1.2rem 0.5rem;"></div>
            <div class="step-item active">
                <div class="step-circle">4</div>
                <div class="step-title">Enter Mark</div>
            </div>
        </div>
    </div>

    <!-- Mark Entry Form -->
    <div class="card">
        <div class="card-title">
            <span>📝 Mark Submission Form</span>
            <span style="font-size: 0.8rem; color: #64748b;">Logged in as: <?= clean($currentUser['name']) ?></span>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <span><?= clean($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="enter_marks.php" id="mark_entry_form">
            
            <!-- Step 1: Select Class -->
            <div class="form-group">
                <label class="form-label">Step 1: Select Class</label>
                <select name="class_id" id="entry_class_id" class="form-select" required>
                    <option value="">-- Choose Class --</option>
                    <?php foreach ($allocatedClasses as $c): ?>
                        <option value="<?= clean($c['id']) ?>" <?= ($preClassId == $c['id']) ? 'selected' : '' ?>>
                            <?= clean($c['class_name'] . ' - ' . $c['section']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-hint">Only classes where you have active teaching allocations are shown.</div>
            </div>

            <!-- Step 2: Select Subject -->
            <div class="form-group">
                <label class="form-label">Step 2: Select Subject</label>
                <select name="subject_id" id="entry_subject_id" class="form-select" required <?= empty($preClassId) ? 'disabled' : '' ?>>
                    <option value="">-- Select Class First --</option>
                    <?php
                    if ($preClassId > 0) {
                        $preSubSql = "SELECT s.id, s.subject_code, s.subject_name, s.max_marks 
                                      FROM subjects s
                                      JOIN teacher_allocations ta ON s.id = ta.subject_id
                                      WHERE ta.class_id = ? AND ta.teacher_id = ?";
                        $preSubs = dbFetchAll($preSubSql, [$preClassId, $teacherId]);
                        foreach ($preSubs as $ps) {
                            $sel = ($preSubjectId == $ps['id']) ? 'selected' : '';
                            echo "<option value=\"{$ps['id']}\" data-max=\"{$ps['max_marks']}\" {$sel}>{$ps['subject_code']} - {$ps['subject_name']} (Max: {$ps['max_marks']})</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <!-- Step 3: Select Student -->
            <div class="form-group">
                <label class="form-label">Step 3: Select Student</label>
                <select name="student_id" id="entry_student_id" class="form-select" required <?= empty($preSubjectId) ? 'disabled' : '' ?>>
                    <option value="">-- Select Subject First --</option>
                    <?php
                    if ($preClassId > 0 && $preSubjectId > 0) {
                        $preStus = dbFetchAll("SELECT s.id, s.roll_no, u.full_name AS name FROM students s JOIN users u ON s.user_id = u.id WHERE s.class_id = ? ORDER BY s.roll_no ASC", [$preClassId]);
                        foreach ($preStus as $pst) {
                            echo "<option value=\"{$pst['id']}\">[{$pst['roll_no']}] {$pst['name']}</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <!-- Existing Mark Alert Container (Filled dynamically by JavaScript) -->
            <div id="existing_mark_info" class="alert alert-warning" style="display: none;"></div>

            <!-- Step 4: Enter Marks -->
            <div class="form-group">
                <label class="form-label">Step 4: Marks Obtained</label>
                <input type="number" step="0.25" min="0" max="100" name="marks_obtained" id="entry_marks_obtained" class="form-control" placeholder="e.g. 85.50" required>
                <div class="form-hint" id="max_marks_hint">Maximum marks will be validated against the subject limit.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Feedback / Remarks (Optional)</label>
                <input type="text" name="remarks" id="entry_remarks" class="form-control" placeholder="e.g. Strong conceptual grasp, good lab performance">
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1.75rem;">
                <button type="submit" id="submit_mark_btn" class="btn btn-primary" style="flex: 1;">
                    💾 Save Mark Record
                </button>
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
            </div>

        </form>
    </div>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
