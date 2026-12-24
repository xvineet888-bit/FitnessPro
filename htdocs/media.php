<?php
require_once __DIR__.'/config.php';
if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; }
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit; }
$stmt = mysqli_prepare($conn, 'SELECT user_id, image_path, is_public FROM progress_photos WHERE id=?');
mysqli_stmt_bind_param($stmt, 'i', $id); mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$row || ($_SESSION['role']!=='admin' && !fpAllowed($row['user_id'])) || (!(int)$row['is_public'] && (int)$row['user_id'] !== (int)$_SESSION['user_id'] && $_SESSION['role'] !== 'admin')) { http_response_code(404); exit; }
$name = basename($row['image_path']);
$types = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','mp4'=>'video/mp4','webm'=>'video/webm','mov'=>'video/quicktime'];
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$file = __DIR__.'/uploads/'.$name;
if (!isset($types[$ext]) || !is_file($file) || is_link($file)) { http_response_code(404); exit; }
session_write_close();
// Low-resolution copies are generated in memory after the same visibility check.
if(isset($_GET['preview']) && in_array($ext,['jpg','jpeg','png','webp'],true) && function_exists('imagewebp') && function_exists('imagecreatefromstring')){
    $info=@getimagesize($file);
    $budget=(int)ini_get('memory_limit');
    if($info && max($info[0],$info[1])>800 && $info[0]*$info[1]<=6000000 && filesize($file)<=5242880 &&
       ($budget===-1 || (str_ends_with(strtoupper(ini_get('memory_limit')),'M') && $budget>=96))){
        $orientation=1;
        if(in_array($ext,['jpg','jpeg'],true)){
            $orientation=function_exists('exif_read_data')?(@exif_read_data($file)['Orientation']??1):0;
        }
        if((int)$orientation===1){
            try{
                $source=@imagecreatefromstring(file_get_contents($file));
                if($source){
                    $scale=800/max($info[0],$info[1]);
                    $w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
                    $thumb=imagecreatetruecolor($w,$h);
                    imagealphablending($thumb,false);imagesavealpha($thumb,true);
                    imagecopyresampled($thumb,$source,0,0,0,0,$w,$h,$info[0],$info[1]);
                    ob_start();$ok=@imagewebp($thumb,null,80);$bytes=ob_get_clean();
                    if($ok && strlen($bytes)>32 && strlen($bytes)<filesize($file)){
                        header('Content-Type: image/webp');header('Cache-Control: private, no-store');
                        header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($bytes));
                        echo $bytes;exit;
                    }
                }
            }catch(Throwable $e){/* Serve original if this codec is unavailable. */}
        }
    }
}
header('Content-Type: '.$types[$ext]); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
header('Content-Length: '.filesize($file)); readfile($file);

