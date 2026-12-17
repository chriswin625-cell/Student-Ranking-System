<?php
/**
 * Common Application Header & Navigation Bar
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

$user = currentUser();
$flash = getFlash();
$currentScript = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' - ' : '' ?>Student Ranking System (DSA)</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<header class="navbar">
    <div class="nav-container">
        <a href="<?= $user ? ($user['role'] === 'admin' ? '../admin/dashboard.php' : ($user['role'] === 'teacher' ? '../teacher/dashboard.php' : '../student/dashboard.php')) : '../index.php' ?>" class="nav-brand">
            <span>🎓 Student Ranking System</span>
            <span class="brand-badge">C++ DSA</span>
        </a>

        <?php if ($user): ?>
            <ul class="nav-menu">
                <?php if ($user['role'] === 'student'): ?>
                    <li><a href="../student/dashboard.php" class="nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="../student/change_password.php" class="nav-link <?= $currentScript === 'change_password.php' ? 'active' : '' ?>">Change Password</a></li>
                <?php elseif ($user['role'] === 'teacher'): ?>
                    <li><a href="../teacher/dashboard.php" class="nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">Overview</a></li>
                    <li><a href="../teacher/enter_marks.php" class="nav-link <?= $currentScript === 'enter_marks.php' ? 'active' : '' ?>">Enter Marks</a></li>
                    <li><a href="../teacher/manage_marks.php" class="nav-link <?= $currentScript === 'manage_marks.php' ? 'active' : '' ?>">Manage Marks</a></li>
                <?php elseif ($user['role'] === 'admin'): ?>
                    <li><a href="../admin/dashboard.php" class="nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a></li>
                    <li><a href="../admin/students.php" class="nav-link <?= $currentScript === 'students.php' ? 'active' : '' ?>">Students</a></li>
                    <li><a href="../admin/teachers.php" class="nav-link <?= $currentScript === 'teachers.php' ? 'active' : '' ?>">Teachers</a></li>
                    <li><a href="../admin/classes.php" class="nav-link <?= $currentScript === 'classes.php' ? 'active' : '' ?>">Classes</a></li>
                    <li><a href="../admin/subjects.php" class="nav-link <?= $currentScript === 'subjects.php' ? 'active' : '' ?>">Subjects</a></li>
                    <li><a href="../admin/allocations.php" class="nav-link <?= $currentScript === 'allocations.php' ? 'active' : '' ?>">Allocations</a></li>
                    <li><a href="../admin/leaderboards.php" class="nav-link <?= $currentScript === 'leaderboards.php' ? 'active' : '' ?>">Leaderboard</a></li>
                <?php endif; ?>

                <li class="user-pill">
                    <span class="role-tag role-<?= clean($user['role']) ?>"><?= clean($user['role']) ?></span>
                    <strong><?= clean($user['name']) ?></strong>
                </li>
                <li><a href="../logout.php" class="btn btn-secondary btn-sm">Logout</a></li>
            </ul>
        <?php endif; ?>
    </div>
</header>

<main class="main-wrapper">

<?php if ($flash): ?>
    <div class="alert alert-<?= clean($flash['type']) ?>">
        <span><?= clean($flash['message']) ?></span>
    </div>
<?php endif; ?>
