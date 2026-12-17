<?php
/**
 * ============================================================================
 * Database Configuration & Helper Utilities
 * Student Ranking & Performance Analysis System (DSA Project)
 * ============================================================================
 */

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// XAMPP Default Database Credentials
if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'student_ranking_db');
if (!defined('DB_PORT')) define('DB_PORT', 3306);

// Establish MySQLi Connection
if (!function_exists('getDbConnection')) {
    function getDbConnection() {
        static $conn = null;
        if ($conn === null) {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            if ($conn->connect_error) {
                die("<div style='font-family:sans-serif;padding:20px;margin:20px;background:#ffebee;color:#c62828;border-radius:8px;'>"
                    . "<h3>Database Connection Error</h3>"
                    . "<p>Could not connect to MySQL server. Please make sure MySQL is running in XAMPP.</p>"
                    . "<p><strong>Details:</strong> " . htmlspecialchars($conn->connect_error) . "</p>"
                    . "</div>");
            }
            $conn->set_charset("utf8mb4");
        }
        return $conn;
    }
}

// Execute query and return mysqli_result
if (!function_exists('dbQuery')) {
    function dbQuery($sql, $params = [], $types = "") {
        $conn = getDbConnection();
        if (empty($params)) {
            $result = $conn->query($sql);
            if ($result === false) {
                die("Query failed: " . $conn->error . " | SQL: " . $sql);
            }
            return $result;
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Prepare failed: " . $conn->error . " | SQL: " . $sql);
        }

        if (empty($types)) {
            // Auto-detect parameter types
            $types = "";
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= "i";
                } elseif (is_float($param) || is_double($param)) {
                    $types .= "d";
                } else {
                    $types .= "s";
                }
            }
        }

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        return $result;
    }
}

// Fetch single associative array row
if (!function_exists('dbFetchOne')) {
    function dbFetchOne($sql, $params = [], $types = "") {
        $res = dbQuery($sql, $params, $types);
        if ($res && $res->num_rows > 0) {
            return $res->fetch_assoc();
        }
        return null;
    }
}

// Fetch all rows as an array of associative arrays
if (!function_exists('dbFetchAll')) {
    function dbFetchAll($sql, $params = [], $types = "") {
        $res = dbQuery($sql, $params, $types);
        $rows = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
}

// Execute insert/update/delete and return affected rows or insert id
if (!function_exists('dbExecute')) {
    function dbExecute($sql, $params = [], $types = "") {
        $conn = getDbConnection();
        if (empty($params)) {
            $conn->query($sql);
            return $conn->insert_id ? $conn->insert_id : $conn->affected_rows;
        }

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Prepare failed: " . $conn->error . " | SQL: " . $sql);
        }

        if (empty($types)) {
            $types = "";
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= "i";
                } elseif (is_float($param) || is_double($param)) {
                    $types .= "d";
                } else {
                    $types .= "s";
                }
            }
        }

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $lastId = $stmt->insert_id;
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $lastId ? $lastId : $affected;
    }
}

// Helper to sanitize strings for HTML output
if (!function_exists('clean')) {
    function clean($str) {
        return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
    }
}

// Flash notification helpers
if (!function_exists('setFlash')) {
    function setFlash($type, $message) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('getFlash')) {
    function getFlash() {
        if (isset($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}

// Base URL helper
if (!function_exists('baseUrl')) {
    function baseUrl($path = '') {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        $parts = explode('/', trim($scriptDir, '/'));
        $base = '';
        if (!empty($parts[0])) {
            $base = '/' . $parts[0];
        }
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
