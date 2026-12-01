<?php
require_once __DIR__ . "/security_session.php";
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) { http_response_code(403); exit; }
if (ini_get('session.use_cookies')) { $c = session_get_cookie_params(); setcookie(session_name(), '', time()-3600, $c['path'], $c['domain'], $c['secure'], $c['httponly']); }
session_unset();
session_destroy();

// Change this from 'login.php' to 'index.php'
header("Location: index.php"); 
exit();
?>