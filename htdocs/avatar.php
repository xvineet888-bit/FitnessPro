<?php
require_once __DIR__ . '/security_session.php';
if (empty($_SESSION['user_id'])) { http_response_code(403); exit; }
session_write_close();
$name = (string)($_GET['file'] ?? 'default.png');
if (!preg_match('/\Auser_[0-9]+(?:_[a-f0-9]{16})?\.(?:jpe?g|png|gif)\z/i', $name)) $name = 'default.png';
$path = __DIR__ . '/uploads/' . $name;
$info = is_file($path) ? @getimagesize($path) : false;
if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
    $path = __DIR__ . '/uploads/default.png';
    $info = is_file($path) ? @getimagesize($path) : false;
}
if (!$info) { http_response_code(404); exit; }
header('Content-Type: ' . $info['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;
