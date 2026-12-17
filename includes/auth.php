<?php
/**
 * ============================================================================
 * Authentication & Access Control Middleware
 * Roles: admin, teacher, student
 * ============================================================================
 */

require_once __DIR__ . '/../config/db.php';

// Check if user is logged in
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

// Get current logged-in user array
if (!function_exists('currentUser')) {
    function currentUser() {
        if (!isLoggedIn()) {
            return null;
        }
        return [
            'id'       => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role'     => $_SESSION['role'],
            'name'     => $_SESSION['full_name'],
            'email'    => $_SESSION['email'] ?? '',
            'profile'  => $_SESSION['profile'] ?? []
        ];
    }
}

// Enforce specific role or redirect
if (!function_exists('requireRole')) {
    function requireRole($allowedRoles) {
        if (!isLoggedIn()) {
            setFlash('danger', 'Please login to access this page.');
            header("Location: ../index.php");
            exit;
        }

        $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
        if (!in_array($_SESSION['role'], $roles)) {
            setFlash('danger', 'Unauthorized access! You do not have permission for this section.');
            // Redirect to appropriate dashboard
            switch ($_SESSION['role']) {
                case 'admin':
                    header("Location: ../admin/dashboard.php");
                    break;
                case 'teacher':
                    header("Location: ../teacher/dashboard.php");
                    break;
                case 'student':
                    header("Location: ../student/dashboard.php");
                    break;
                default:
                    header("Location: ../index.php");
            }
            exit;
        }
    }
}

// Verify login credentials
if (!function_exists('loginUser')) {
    function loginUser($username, $password, $role = null) {
        $username = trim($username);
        $password = trim($password);

        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Please enter both username and password.'];
        }

        $sql = "SELECT * FROM users WHERE username = ?";
        $params = [$username];

        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }

        $user = dbFetchOne($sql, $params);

        if (!$user) {
            return ['success' => false, 'message' => 'Invalid username or credentials.'];
        }

        // Support both plaintext and password_hash
        $passwordValid = false;
        if ($user['password'] === $password) {
            $passwordValid = true;
        } elseif (password_verify($password, $user['password'])) {
            $passwordValid = true;
        }

        if (!$passwordValid) {
            return ['success' => false, 'message' => 'Incorrect password entered.'];
        }

        // Set session details
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];

        // Load role specific profile
        if ($user['role'] === 'student') {
            $student = dbFetchOne("SELECT s.*, c.class_name, c.section FROM students s 
                                   JOIN classes c ON s.class_id = c.id 
                                   WHERE s.user_id = ?", [$user['id']]);
            $_SESSION['profile'] = $student;
        } elseif ($user['role'] === 'teacher') {
            $teacher = dbFetchOne("SELECT * FROM teachers WHERE user_id = ?", [$user['id']]);
            $_SESSION['profile'] = $teacher;
        }

        return ['success' => true, 'role' => $user['role']];
    }
}

// Logout
if (!function_exists('logoutUser')) {
    function logoutUser() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
