<?php
/**
 * config.php - ULTRA REAL-TIME SYNC
 * Updates last_seen on every single page load using PHP's clock.
 */

// A. PREVENT PHP 8.1+ FROM CRASHING
mysqli_report(MYSQLI_REPORT_OFF);

$private = dirname(__DIR__) . '/fitnesspro-secrets.php';

if (!is_file($private)) {
    $private = __DIR__ . '/fitnesspro-secrets.php';
}
if (!is_file($private)) { http_response_code(503); exit('Service configuration required.'); }
$secrets = require $private;
$servername = $secrets['host'];
$db_username = $secrets['username'];
$db_password = $secrets['password'];
$dbname = $secrets['database'];

$conn = @mysqli_connect($servername, $db_username, $db_password, $dbname);

if (!$conn) {
    die("Database Connection Failed.");
}

mysqli_set_charset($conn, "utf8mb4");

// --- B. TIMEZONE LOCK ---
// This ensures PHP and MySQL are perfectly aligned to India Standard Time.
date_default_timezone_set('Asia/Kolkata');
mysqli_query($conn, "SET time_zone = '+05:30'");

// C. SAFE SESSION START
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . "/security_session.php";
}

if(!defined('FP_CORE'))define('FP_CORE',true);require_once __DIR__.'/fp-core.php';
if (isset($_GET['delete']) || isset($_GET['consume']) || isset($_GET['remove_post'])) { http_response_code(405); exit('Use POST.'); }
$mutation = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($mutation) {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit('Invalid security token. Reload the page.'); }
}
if(!$conn->query("SELECT 1 FROM fp_preferences LIMIT 0")){
    http_response_code(503);exit('FitnessPro upgrade pending. Import install.sql into the selected database.');
}
// --- D. REAL-TIME HEARTBEAT ---
// Updates the database with the exact current time every time a page is loaded.
if (isset($_SESSION['user_id'])) {
    $uid_heartbeat = (int)$_SESSION['user_id'];
    $check = mysqli_query($conn, "SELECT role, is_banned,password FROM users WHERE id=$uid_heartbeat");
    $account = $check ? mysqli_fetch_assoc($check) : null;
    if (!$account || (int)$account['is_banned'] === 1) {
        $_SESSION = []; session_destroy(); http_response_code(403); exit('Session no longer authorized.');
    }
    if(!hash_equals(hash('sha256',$account['password']),$_SESSION['fp_version']??'')){
        $_SESSION=[];session_destroy();header('Location: login.php',true,303);exit;
    }
    $_SESSION['role'] = $account['role'];
    $exact_now = date('Y-m-d H:i:s'); 
    mysqli_query($conn, "UPDATE users SET last_seen = '$exact_now' WHERE id = '$uid_heartbeat'");
}

error_reporting(E_ALL);
ini_set('display_errors', '0');
$gemini_api_key = $secrets['gemini_key'] ?? '';
?>
