<?php
require_once 'config.php';

// Log activity before destroying session
if (isLoggedIn()) {
    logActivity($_SESSION['user_id'], 'user_logout', 'User logged out');
}

// Destroy session
session_destroy();
session_unset();

// Clear session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to homepage
header('Location: index.php?logged_out=1');
exit();
?>