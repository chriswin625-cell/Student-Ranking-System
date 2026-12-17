<?php
/**
 * Student Ranking System - Unified Login Portal
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $u = currentUser();
    if ($u['role'] === 'admin') header("Location: admin/dashboard.php");
    elseif ($u['role'] === 'teacher') header("Location: teacher/dashboard.php");
    elseif ($u['role'] === 'student') header("Location: student/dashboard.php");
    exit;
}

$error = '';
$flash = getFlash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? null;

    $loginResult = loginUser($username, $password, $role);

    if ($loginResult['success']) {
        setFlash('success', 'Welcome back, ' . htmlspecialchars($_SESSION['full_name']) . '!');
        if ($loginResult['role'] === 'admin') {
            header("Location: admin/dashboard.php");
        } elseif ($loginResult['role'] === 'teacher') {
            header("Location: teacher/dashboard.php");
        } elseif ($loginResult['role'] === 'student') {
            header("Location: student/dashboard.php");
        }
        exit;
    } else {
        $error = $loginResult['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Ranking System (DSA)</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-page {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 1.5rem;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        .login-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
            max-width: 480px;
            width: 100%;
            padding: 2.25rem;
        }
        .login-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }
        .login-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-main);
        }
        .login-subtitle {
            color: var(--text-muted);
            font-size: 0.88rem;
            margin-top: 0.35rem;
        }
        .role-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0.35rem;
            background: #f1f5f9;
            padding: 0.35rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
        }
        .role-tab-btn {
            border: none;
            background: transparent;
            padding: 0.55rem 0.25rem;
            border-radius: var(--radius-sm);
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }
        .role-tab-btn.active {
            background: #ffffff;
            color: var(--primary);
            box-shadow: var(--shadow-sm);
        }
        .demo-credentials-box {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: var(--radius-md);
            font-size: 0.8rem;
        }
        .demo-badge {
            cursor: pointer;
            display: inline-block;
            background: #e2e8f0;
            padding: 0.2rem 0.45rem;
            border-radius: 4px;
            margin: 0.15rem;
            font-family: monospace;
            font-weight: 600;
        }
        .demo-badge:hover {
            background: #cbd5e1;
        }
    </style>
</head>
<body class="login-page">

<div class="login-card">
    <div class="login-header">
        <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🎓</div>
        <h1 class="login-title">Student Ranking System</h1>
        <p class="login-subtitle">Data Structures &amp; Algorithms Laboratory Project</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= clean($flash['type']) ?>">
            <span><?= clean($flash['message']) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <span><?= clean($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Role Selection Tabs -->
    <div class="role-tabs">
        <button type="button" class="role-tab-btn active" onclick="selectRole('student', 'Roll Number (e.g. ST101)', '123456 (Default)')">Student</button>
        <button type="button" class="role-tab-btn" onclick="selectRole('teacher', 'Username (e.g. teacher_sarah)', 'Teacher Password')">Teacher</button>
        <button type="button" class="role-tab-btn" onclick="selectRole('admin', 'Username (admin)', 'Admin Password')">Admin</button>
    </div>

    <form method="POST" action="index.php" id="loginForm">
        <input type="hidden" name="role" id="selectedRole" value="student">

        <div class="form-group">
            <label class="form-label" id="usernameLabel">Student Roll Number</label>
            <input type="text" name="username" id="usernameInput" class="form-control" placeholder="e.g. ST101" required autofocus>
            <div class="form-hint" id="usernameHint">Use your registered Roll Number to log in.</div>
        </div>

        <div class="form-group">
            <label class="form-label">Password</label>
            <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Enter password" required>
            <div class="form-hint" id="passwordHint">Default student password is <strong>123456</strong>. You can change it anytime inside your dashboard.</div>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.75rem; font-size: 1rem;">
            Sign In to Dashboard
        </button>
    </form>

    <!-- Lab Testing Quick-fill Guide -->
    <div class="demo-credentials-box">
        <div style="font-weight: 700; margin-bottom: 0.4rem; color: #334155;">🔑 Quick Testing Credentials (Click to fill):</div>
        <div style="margin-bottom: 0.35rem;">
            <strong>Student:</strong>
            <span class="demo-badge" onclick="fillCreds('student', 'ST101', '123456')">ST101</span>
            <span class="demo-badge" onclick="fillCreds('student', 'ST104', '123456')">ST104</span>
            <span class="demo-badge" onclick="fillCreds('student', 'ST106', '123456')">ST106</span>
            <span style="color: #64748b;">(Pwd: 123456)</span>
        </div>
        <div style="margin-bottom: 0.35rem;">
            <strong>Teacher:</strong>
            <span class="demo-badge" onclick="fillCreds('teacher', 'teacher_sarah', '123456')">teacher_sarah</span>
            <span class="demo-badge" onclick="fillCreds('teacher', 'teacher_alan', '123456')">teacher_alan</span>
            <span style="color: #64748b;">(Pwd: 123456)</span>
        </div>
        <div>
            <strong>Admin:</strong>
            <span class="demo-badge" onclick="fillCreds('admin', 'admin', 'admin123')">admin / admin123</span>
        </div>
    </div>
</div>

<script>
function selectRole(role, userLabel, pwdHint) {
    document.querySelectorAll('.role-tab-btn').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
    document.getElementById('selectedRole').value = role;

    const uLabel = document.getElementById('usernameLabel');
    const uInput = document.getElementById('usernameInput');
    const uHint = document.getElementById('usernameHint');
    const pHint = document.getElementById('passwordHint');

    if (role === 'student') {
        uLabel.textContent = 'Student Roll Number';
        uInput.placeholder = 'e.g. ST101';
        uHint.textContent = 'Use your registered Roll Number to log in.';
        pHint.innerHTML = 'Default student password is <strong>123456</strong>. You can change it anytime inside your dashboard.';
    } else if (role === 'teacher') {
        uLabel.textContent = 'Teacher Username / ID';
        uInput.placeholder = 'e.g. teacher_sarah';
        uHint.textContent = 'Enter your teacher account username.';
        pHint.textContent = 'Default teacher password is 123456.';
    } else if (role === 'admin') {
        uLabel.textContent = 'Administrator Username';
        uInput.placeholder = 'admin';
        uHint.textContent = 'Enter system administrator username.';
        pHint.textContent = 'Default admin credentials: admin / admin123';
    }
}

function fillCreds(role, user, pass) {
    const tabs = document.querySelectorAll('.role-tab-btn');
    if (role === 'student') tabs[0].click();
    else if (role === 'teacher') tabs[1].click();
    else if (role === 'admin') tabs[2].click();

    document.getElementById('usernameInput').value = user;
    document.getElementById('passwordInput').value = pass;
}
</script>

</body>
</html>
