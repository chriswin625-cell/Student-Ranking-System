<?php
/**
 * Change Password Portal for Students
 * Allows changing from default password (123456)
 */

$pageTitle = "Change Password";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$currentUser = currentUser();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = "All password fields are required.";
    } elseif (strlen($newPassword) < 6) {
        $error = "New password must be at least 6 characters long.";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "New password and Confirm password do not match.";
    } else {
        // Verify current password
        $userRow = dbFetchOne("SELECT password FROM users WHERE id = ?", [$currentUser['id']]);
        $isValid = false;

        if ($userRow['password'] === $currentPassword || password_verify($currentPassword, $userRow['password'])) {
            $isValid = true;
        }

        if (!$isValid) {
            $error = "Incorrect current password. (Default is 123456 unless changed previously).";
        } else {
            // Update password
            dbExecute("UPDATE users SET password = ? WHERE id = ?", [$newPassword, $currentUser['id']]);
            setFlash('success', 'Your password has been changed successfully!');
            header("Location: dashboard.php");
            exit;
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div style="max-width: 540px; margin: 2rem auto;">
    <div class="card">
        <div class="card-title">
            <span>🔒 Change Account Password</span>
        </div>

        <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 1.5rem;">
            Your default password was set to <strong>123456</strong> when your student account was created. You can change it to a personal password below.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <span><?= clean($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="change_password.php" id="change_pwd_form">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control" placeholder="Enter current password (e.g. 123456)" required>
            </div>

            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Minimum 6 characters" required>
            </div>

            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-type new password" required>
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Update Password</button>
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
