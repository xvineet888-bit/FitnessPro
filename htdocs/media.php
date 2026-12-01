<?php
require_once __DIR__.'/config.php';
if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; }
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit; }
$stmt = mysqli_prepare($conn, 'SELECT user_id, image_path, is_public FROM progress_photos WHERE id=?');
mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$row || (!(int)$row['is_public'] && (int)$row['user_id'] !== (int)$_SESSION['user_id'] && $_SESSION['role'] !== 'admin')) { http_response_code(404); exit; }
$name = basename($row['image_path']);
$types = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','mp4'=>'video/mp4','webm'=>'video/webm','mov'=>'video/quicktime'];
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$file = __DIR__.'/uploads/'.$name;
if (!isset($types[$ext]) || !is_file($file) || is_link($file)) { http_response_code(404); exit; }
header('Content-Type: '.$types[$ext]); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
header('Content-Length: '.filesize($file)); session_write_close(); readfile($file);
