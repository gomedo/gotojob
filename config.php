<?php
/**
 * NZQRI Job Portal - Configuration File
 * Database: gotoa957_nzqri_jobs
 * User: gotoa957_goalsadi
 */

// Error reporting (set to 0 in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// DATABASE CONFIGURATION
// ============================================
$host = 'localhost';
$dbname = 'gotoa957_gotoausjobs';
$username = 'gotoa957_goalsadi';
$password = 'mypassword'; // ⚠️ CHANGE THIS!

// ============================================
// SITE CONFIGURATION
// ============================================
define('SITE_URL', 'https://jobs.gotoaus.com');
define('SITE_NAME', 'NZQRI Job Portal');
define('ADMIN_EMAIL', 'admin@nzqri.co.nz');

// ============================================
// UPLOAD CONFIGURATION - YOUR SERVER STRUCTURE
// ============================================
define('UPLOAD_BASE_DIR', __DIR__ . '/uploads/');
define('RESUME_DIR', __DIR__ . '/uploads/resumes/');
define('PROFILE_IMAGE_DIR', __DIR__ . '/uploads/profile_images/');
define('DOCUMENTS_DIR', __DIR__ . '/uploads/documents/');

// Web-accessible paths
define('UPLOAD_BASE_URL', '/uploads/');
define('RESUME_URL', '/uploads/resumes/');
define('PROFILE_IMAGE_URL', '/uploads/profile_images/');
define('DOCUMENTS_URL', '/uploads/documents/');

// Create upload directories if they don't exist
$upload_dirs = [UPLOAD_BASE_DIR, RESUME_DIR, PROFILE_IMAGE_DIR, DOCUMENTS_DIR];
foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ============================================
// SECURITY CONFIGURATION
// ============================================
define('SESSION_TIMEOUT', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
$allowed_file_types = ['pdf', 'doc', 'docx'];
$allowed_image_types = ['jpg', 'jpeg', 'png', 'gif'];

// ============================================
// APPLICATION SETTINGS
// ============================================
define('JOBS_PER_PAGE', 10);

// Job types
$job_types = [
    'full_time' => 'Full Time',
    'part_time' => 'Part Time',
    'contract' => 'Contract',
    'internship' => 'Internship',
    'remote' => 'Remote',
    'hybrid' => 'Hybrid'
];

// Application statuses
$application_statuses = [
    'pending' => 'Pending Review',
    'shortlisted' => 'Shortlisted',
    'interview' => 'Interview Scheduled',
    'rejected' => 'Rejected',
    'hired' => 'Hired'
];

// User roles
$user_roles = [
    'user' => 'Job Seeker',
    'employer' => 'Employer',
    'admin' => 'Administrator'
];

// ============================================
// DATABASE CONNECTION
// ============================================
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    die("Database connection failed. Please check your configuration. Error: " . $e->getMessage());
}

// ============================================
// SESSION MANAGEMENT
// ============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => SESSION_TIMEOUT,
        'cookie_secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

// ============================================
// SECURITY FUNCTIONS
// ============================================

/**
 * Generate CSRF Token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF Token
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize Input
 */
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate Email
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// ============================================
// AUTHENTICATION FUNCTIONS
// ============================================

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 */
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Require user to be logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Require user to be admin
 */
function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Redirect helper
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

// ============================================
// FORMATTING FUNCTIONS
// ============================================

/**
 * Format date for display
 */
function formatDate($date) {
    if (!$date) return 'N/A';
    return date('F j, Y', strtotime($date));
}

/**
 * Format datetime for display
 */
function formatDateTime($datetime) {
    if (!$datetime) return 'N/A';
    return date('F j, Y g:i A', strtotime($datetime));
}

/**
 * Time ago helper
 */
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31104000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31104000) . ' years ago';
}

/**
 * Format salary range
 */
function formatSalary($min, $max) {
    if (!$min && !$max) return 'Negotiable';
    if (!$max) return '$' . number_format($min) . '+';
    if (!$min) return 'Up to $' . number_format($max);
    return '$' . number_format($min) . ' - $' . number_format($max);
}

// ============================================
// FILE UPLOAD FUNCTIONS
// ============================================

/**
 * Upload file with proper directory structure
 */
function uploadFile($file, $type = 'document') {
    global $allowed_file_types, $allowed_image_types;
    
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid file upload.');
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload error occurred.');
    }
    
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        throw new RuntimeException('File size exceeds limit (5MB).');
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Determine upload directory and allowed types
    switch ($type) {
        case 'resume':
            $upload_dir = RESUME_DIR;
            $allowed_types = $allowed_file_types;
            break;
        case 'profile_image':
            $upload_dir = PROFILE_IMAGE_DIR;
            $allowed_types = $allowed_image_types;
            break;
        case 'document':
            $upload_dir = DOCUMENTS_DIR;
            $allowed_types = $allowed_file_types;
            break;
        default:
            $upload_dir = UPLOAD_BASE_DIR;
            $allowed_types = array_merge($allowed_file_types, $allowed_image_types);
    }
    
    if (!in_array($ext, $allowed_types)) {
        throw new RuntimeException('Invalid file type. Allowed: ' . implode(', ', $allowed_types));
    }
    
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $upload_dir . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }
    
    return $filename;
}

// ============================================
// DATABASE HELPER FUNCTIONS
// ============================================

/**
 * Get categories from database
 */
function getCategories() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order, name");
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error fetching categories: " . $e->getMessage());
        return [];
    }
}

/**
 * Log activity
 */
function logActivity($user_id, $action, $details = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $user_id,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (Exception $e) {
        error_log("Activity log error: " . $e->getMessage());
    }
}

// ============================================
// TIMEZONE
// ============================================
date_default_timezone_set('Pacific/Auckland'); // New Zealand timezone

?>