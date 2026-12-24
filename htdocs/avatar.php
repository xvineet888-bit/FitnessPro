<?php
require_once __DIR__ . '/config.php';
if (empty($_SESSION['user_id'])) { http_response_code(403); exit; }
session_write_close();
$name = (string)($_GET['file'] ?? 'default.png');
if (!preg_match('/\Auser_[0-9]+(?:_[a-f0-9]{16})?\.(?:jpe?g|png|gif)\z/i', $name)) $name = 'default.png';
if($name!=='default.png'){
    $owner=fpOne('SELECT id FROM users WHERE profile_pic=?',$name);
    if(!$owner || ($_SESSION['role']!=='admin' && !fpAllowed($owner['id']))) $name='default.png';
}
$path = __DIR__ . '/uploads/' . $name;
$info = is_file($path) ? @getimagesize($path) : false;
if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
    $path = __DIR__ . '/uploads/default.png';
    $info = is_file($path) ? @getimagesize($path) : false;
}
if (!$info) {
    header('Content-Type: image/svg+xml');
    header('Cache-Control: private, no-store');
    echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#252922"/><g fill="#c5f467"><circle cx="32" cy="21" r="12"/><path d="M10 58a22 21 0 0 1 44 0Z"/></g></svg>';
    exit;
}
header('Content-Type: ' . $info['mime']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
exit;

