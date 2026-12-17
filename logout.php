<?php
/**
 * Logout script
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

logoutUser();
setFlash('info', 'You have been logged out successfully.');
header("Location: index.php");
exit;
