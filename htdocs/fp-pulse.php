<?php
require_once __DIR__.'/config.php';
header('Cache-Control: private, no-store');
header('Content-Type: application/json');
$uid=fpMe();
if(!$uid){http_response_code(401);exit('{}');}
session_write_close();
$visible='u.is_banned=0 AND '.fpVisible('u.id');
$news=fpOne("SELECT COUNT(*) n FROM fp_notifications n JOIN users u ON u.id=n.actor WHERE n.uid=? AND n.seen=0 AND $visible",$uid);
$dm=fpOne("SELECT COUNT(*) n FROM messages m JOIN users u ON u.id=m.sender_id WHERE m.receiver_id=? AND m.is_read=0 AND $visible AND NOT EXISTS (SELECT 1 FROM fp_preferences WHERE uid=? AND hidden=1)",$uid,$uid);
$result=['news'=>(int)$news['n'],'dm'=>(int)$dm['n']];
if(isset($_GET['list']))$result['list']=fpRows("SELECT n.id,n.seen,n.actor,n.post,n.event_name,n.posted,u.username FROM fp_notifications n JOIN users u ON u.id=n.actor WHERE n.uid=? AND $visible ORDER BY n.id DESC LIMIT 80",$uid);
echo json_encode($result,JSON_INVALID_UTF8_SUBSTITUTE);
