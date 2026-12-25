<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. IDENTITY & ACCESS CONTROL
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

if (!isset($_GET['id'])) {
    header("Location: roster.php");
    exit();
}

$target_id = (int)$_GET['id'];
if(fpOne('SELECT hidden FROM fp_preferences WHERE uid=?',fpMe())['hidden']??0){http_response_code(403);exit('Messages are disabled for this restricted profile. Contact support for help.');}
if(!fpAllowed($target_id)){http_response_code(404);exit('Member unavailable.');}
if ($target_id == $user_id) { header("Location: dashboard.php"); exit(); }

/**
 * 2. AJAX ENDPOINTS (THE REAL-TIME ENGINE)
 */

// Private attachments live in MySQL, never in the public uploads folder.
function dmFail($reason,$code=400) {
    http_response_code($code);
    header('Content-Type: application/json');
    exit(json_encode(['error'=>$reason]));
}
function dmLimit(){
    $max=5*1024*1024;
    foreach (['upload_max_filesize','post_max_size'] as $setting) {
        $raw=trim(ini_get($setting));
        $bytes=(int)$raw * (['g'=>1073741824,'m'=>1048576,'k'=>1024][strtolower(substr($raw,-1))]??1);
        if ($bytes>0) $max=min($max,max(0,$bytes-($setting==='post_max_size'?16384:0)));
    }
    return $max;
}
function dmReady(){
    global $conn;
    return (bool)$conn->query('SELECT message_id,mime,payload FROM fp_chat_files LIMIT 0');
}
function dmCreate(){
    if(!dmReady())dmFail('Attachments unavailable. Run FIX-MESSENGER.cmd to check file storage.',503);
}
$me=fpMe();
$peer=$target_id;
$pair="((m.sender_id=$me AND m.receiver_id=$peer) OR (m.sender_id=$peer AND m.receiver_id=$me))";
$action=$_GET['action']??'';
if ($action==='file') {
    session_write_close();
    $id=(int)($_GET['mid']??0);
    $from=" FROM fp_chat_files f JOIN messages m ON m.id=f.message_id WHERE m.id=? AND $pair";
    $meta=dmReady()?fpOne("SELECT f.mime,OCTET_LENGTH(f.payload) AS bytes".$from,$id):null;
    if(!$meta){http_response_code(404);exit;}
    $size=(int)$meta['bytes'];
    $start=0;$end=$size-1;
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Accept-Ranges: bytes');
    if(isset($_SERVER['HTTP_RANGE'])){
        if(!preg_match('/^bytes=([0-9]*)-([0-9]*)$/D',$_SERVER['HTTP_RANGE'],$r) || ($r[1]==='' && $r[2]==='')){
            header("Content-Range: bytes */$size");http_response_code(416);exit;
        }
        if($r[1]==='') $start=max(0,$size-(int)$r[2]);
        else {
            $start=(int)$r[1];
            if($r[2]!=='') $end=min($end,(int)$r[2]);
        }
        if($start>$end){header("Content-Range: bytes */$size");http_response_code(416);exit;}
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    $length=$end-$start+1;
    header('Content-Type: '.$meta['mime']);
    header("Content-Length: $length");
    if($_SERVER['REQUEST_METHOD']!=='HEAD')
        echo fpOne("SELECT SUBSTRING(f.payload,?,?) AS part".$from,$start+1,$length,$id)['part']??'';
    exit;
}
function dmLabel($mime) {
    return str_starts_with($mime,'image/')?'Photo':(str_starts_with($mime,'audio/')?'Voice note':'Video');
}
function dmJson($data){
    header('Content-Type: application/json');header('Cache-Control: private, no-store');
    exit(json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE));
}
function dmSupport(){
    global $conn;
    $details=(bool)$conn->query('SELECT message_id,reply_id,sent_reaction,received_reaction,sent_star,received_star,edited,forwarded FROM fp_dm_details LIMIT 0');
    $typing=(bool)$conn->query('SELECT actor,peer,until_at FROM fp_dm_typing LIMIT 0');
    return [$details,$typing];
}
function dmSet($id,$key,$val){
    // Column names are selected exclusively by the server.
    fpQ("INSERT INTO fp_dm_details(message_id,$key) VALUES(?,?) ON DUPLICATE KEY UPDATE $key=VALUES($key)",$id,$val);
}
function dmSpace($uid,$extra){
    $used=fpOne('SELECT SUM(OCTET_LENGTH(f.payload)) AS bytes FROM fp_chat_files f JOIN messages m ON m.id=f.message_id WHERE m.sender_id=?',$uid);
    if((int)$used['bytes']+$extra>40*1024*1024)dmFail('Your 40 MB chat storage allowance is full.',409);
}
$reactionNames=['heart','laugh','thumb','fire','strong','wow','sad','clap'];
if($action==='people'){
    $q=fpPost('q');
    dmJson(fpRows("SELECT id,username FROM users WHERE id NOT IN ($me,$peer) AND is_banned=0 AND ".fpVisible('users.id')." AND LOCATE(?,username)>0 ORDER BY username LIMIT 30",$q));
}
[$details,$typing]=dmSupport();
if ($action==='fetch'){
    $before=max(0,(int)($_GET['before']??0));
    $cut=$before?" AND m.id<$before":'';
    $page=" WHERE $pair $cut ORDER BY m.id DESC LIMIT 51";

    $has=dmReady();
    $select=$has?'f.mime':'NULL AS mime';
    $join=$has?'LEFT JOIN fp_chat_files f ON f.message_id=m.id':'';
    $extra=$details?'d.reply_id,d.sent_reaction,d.received_reaction,d.sent_star,d.received_star,d.edited,d.forwarded,':'';
    $extras=$details?'LEFT JOIN fp_dm_details d ON d.message_id=m.id':'';
    try{
        $rows=fpRows("SELECT m.id,m.sender_id,m.message,m.created_at,m.is_read,$extra$select FROM messages m $extras $join$page");
    }catch(Throwable $e){
        $has=$details=false;
        try{
            $rows=fpRows("SELECT m.id,m.sender_id,m.message,m.created_at,m.is_read,NULL AS mime FROM messages m$page");
        }catch(Throwable $e){dmFail('Message history unavailable. MySQL code '.(int)$conn->errno,503);}
    }
    $messages=[];
    $more=count($rows)>50;
    foreach(array_reverse(array_slice($rows,0,50)) as $m){
        $m+=['reply_id'=>null,'edited'=>0,'forwarded'=>0,'sent_star'=>0,'received_star'=>0];
        $own=(int)$m['sender_id']===$me;
        $messages[]=['id'=>(string)$m['id'],'side'=>$own?'out':'in','text'=>$m['message'],
          'kind'=>!$m['mime']?'':(['Photo'=>'photo','Video'=>'video','Voice note'=>'voice'][dmLabel($m['mime'])]),
          'date'=>substr($m['created_at'],0,10),'time'=>substr($m['created_at'],11,5),
          'read'=>(bool)$m['is_read'],'reply'=>(string)$m['reply_id'],'edited'=>(bool)$m['edited'],
          'forwarded'=>(bool)$m['forwarded'],'star'=>(bool)$m[$own?'sent_star':'received_star'],
          'mine'=>$m[$own?'sent_reaction':'received_reaction']??'','other'=>$m[$own?'received_reaction':'sent_reaction']??''];
    }
    $status=['last_seen'=>null,'online'=>false,'typing'=>false];
    try{
        $status=fpOne('SELECT last_seen,last_seen>=NOW()-INTERVAL 3 MINUTE AS online FROM users WHERE id=?',$peer)+['typing'=>false];
        if($typing)$status['typing']=(bool)fpOne('SELECT 1 FROM fp_dm_typing WHERE actor=? AND peer=? AND until_at>NOW()',$peer,$me);
    }catch(Throwable $e){$typing=false;}
    $rev=hash('sha256',serialize($messages));
    dmJson(['more'=>$more,'details'=>$details,'files'=>$has,'presence'=>$typing,'rev'=>$rev,'messages'=>($_GET['rev']??'')===$rev?null:$messages,'typing'=>(bool)$status['typing'],'online'=>(bool)$status['online'],'last'=>$status['last_seen']]);
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['cmd'])){
    $op=fpPost('cmd');$id=(int)fpPost('mid');
    try{
        if($op==='typing'){
            if(!$typing)exit('success');
            if(fpPost('on')==='1')fpQ('INSERT INTO fp_dm_typing(actor,peer,until_at) VALUES(?,?,NOW()+INTERVAL 6 SECOND) ON DUPLICATE KEY UPDATE until_at=VALUES(until_at)',$me,$peer);
            else fpQ('DELETE FROM fp_dm_typing WHERE actor=? AND peer=?',$me,$peer);
            exit('success');
        }
        if($op==='seen'){
            $ids=array_slice(array_filter(array_map('intval',explode(',',fpPost('ids')))),0,100);
            if($ids)fpQ('UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0 AND id IN ('.implode(',',$ids).')',$peer,$me);
            exit('success');
        }
        if(!$details)dmFail('Reactions, stars and forwarding need the optional message details table.',503);
        $row=fpOne("SELECT m.sender_id,m.message FROM messages m WHERE m.id=? AND $pair",$id);
        if(!$row)dmFail('This message is no longer available.',404);
        $side=(int)$row['sender_id']===$me?'sent_':'received_';
        if($op==='react'){
            $val=fpPost('value');
            if($val!==''&&!in_array($val,$reactionNames,true))dmFail('Unknown reaction.');
            dmSet($id,$side.'reaction',$val);
        }elseif($op==='star'){
            dmSet($id,$side.'star',(int)(fpPost('value')==='1'));
        }elseif($op==='forward'){
            $to=(int)fpPost('to');
            if(!$to||$to===$me||$to===$peer||!fpAllowed($to))dmFail('Member unavailable.',404);
            if(!$conn->begin_transaction())throw new RuntimeException();
            $source=fpOne("SELECT m.message FROM messages m WHERE m.id=? AND $pair FOR UPDATE",$id);
            if(!$source||$source['message']!==($_POST['original']??null))throw new RuntimeException();
            $media=dmReady()?fpOne('SELECT OCTET_LENGTH(payload) AS bytes FROM fp_chat_files WHERE message_id=?',$id):null;
            if($media)dmSpace($me,(int)$media['bytes']);
            $new=fpQ('INSERT INTO messages(sender_id,receiver_id,message) VALUES(?,?,?)',$me,$to,$source['message'])->insert_id;
            dmSet($new,'forwarded',1);
            if($media&&fpQ('INSERT INTO fp_chat_files(message_id,mime,payload) SELECT ?,mime,payload FROM fp_chat_files WHERE message_id=?',$new,$id)->affected_rows!==1)throw new RuntimeException();
            if(!$conn->commit())throw new RuntimeException();
        }else dmFail('Unknown message action.');
        exit('success');
    }catch(Throwable $e){$conn->rollback();dmFail('Message changed or unavailable. Refresh and try again.',409);}
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['dm_action'])) {
    $id=filter_var($_POST['mid']??null,FILTER_VALIDATE_INT);
    $op=fpPost('dm_action');
    $original=$_POST['original']??null;
    if (!$id || $id<1 || !is_string($original) || !in_array($op,['edit','delete'],true))
        dmFail('Invalid message action.');
    try {
        $scope=' WHERE id=? AND sender_id=? AND receiver_id=? AND BINARY message=BINARY ?';
        if ($op==='delete') {
            if(!$conn->begin_transaction())throw new RuntimeException();
            if(!fpOne('SELECT id FROM messages'.$scope.' FOR UPDATE',$id,$me,$peer,$original))throw new RuntimeException();
            if(dmReady())fpQ('DELETE FROM fp_chat_files WHERE message_id=?',$id);
            if($details)fpQ('DELETE FROM fp_dm_details WHERE message_id=?',$id);
            $change=fpQ('DELETE FROM messages'.$scope,$id,$me,$peer,$original);
        } else {
            $row=fpOne('SELECT id FROM messages'.$scope,$id,$me,$peer,$original);
            if(!$row)dmFail('This message changed or is unavailable. Reopen it and try again.',409);
            $meta=dmReady()?fpOne('SELECT mime FROM fp_chat_files WHERE message_id=?',$id):null;
            $text=fpPost('message');
            if($meta){
                $label=dmLabel($meta['mime']);
                $text=$label.($text!==''?' · '.$text:'');
            }elseif($text===''){
                dmFail('Enter some text or choose Delete message.');
            }
            if($text===$original)exit('success');
            if(!$conn->begin_transaction())throw new RuntimeException();
            $change=fpQ('UPDATE messages SET message=?'.$scope,$text,$id,$me,$peer,$original);
        }
        if($change->affected_rows!==1)throw new RuntimeException();
        if($op==='edit' && $details)dmSet($id,'edited',1);
        if(!$conn->commit())throw new RuntimeException();
        exit('success');
    } catch(Throwable $e) {
        $conn->rollback();dmFail('Unable to update this message. Check the chat before retrying.',503);
    }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['ajax_send'])) {
    $text=fpPost('message');
    $file=$_FILES['attachment']??null;
    $mime='';
    try {
        if($file){
            if($file['error']!==UPLOAD_ERR_OK || !$file['size'] || $file['size']>dmLimit() || !is_uploaded_file($file['tmp_name']))
                dmFail('Upload failed. Try a smaller file.');
            if(!class_exists('finfo'))dmFail('PHP fileinfo is required for attachments.',503);
            $tmp=$file['tmp_name'];
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if(fpPost('voice')==='1'){
                $mime=match($mime){
                    'video/webm','audio/webm'=>'audio/webm',
                    'audio/ogg','application/ogg'=>'audio/ogg',
                    'video/mp4','audio/mp4','audio/x-m4a'=>'audio/mp4',
                    default=>''
                };
                if(!$mime)dmFail('Unsupported recording format. Try another browser.');
            }elseif(!in_array($mime,['image/jpeg','image/webp','image/png','video/mp4','video/webm'],true))
                dmFail('Choose a JPG, PNG, WebP, MP4 or WebM file.');
            $photo=str_starts_with($mime,'image/');
            if($photo){
                $info=@getimagesize($tmp);
                if(!$info || $info['mime']!==$mime || $info[0]*$info[1]>40000000)dmFail('Invalid or oversized photo.');
            }
            dmCreate();
            dmSpace($me,$file['size']);
            $text=dmLabel($mime).($text!==''?' · '.$text:'');
            $bytes=file_get_contents($tmp);
            if($bytes===false || strlen($bytes)!==$file['size'])dmFail('Could not read the file.');
        }
        if($text==='')dmFail('Write a message or attach a file.');
        if(!$conn->begin_transaction())throw new RuntimeException();
        $reply=(int)fpPost('reply');
        if($reply && !$details){$conn->rollback();dmFail('Cancel the reply to send plain text. Replies need message details storage.',503);}
        if($reply && !fpOne("SELECT m.id FROM messages m WHERE m.id=? AND $pair FOR UPDATE",$reply)){
            $conn->rollback();dmFail('Original message was removed. Cancel the reply and resend.',409);
        }
        $insert=fpQ('INSERT INTO messages(sender_id,receiver_id,message) VALUES (?,?,?)',$me,$peer,$text);
        $mid=$insert->insert_id;
        if($reply)dmSet($mid,'reply_id',$reply);

        if($file){
            $stmt=$conn->prepare('INSERT INTO fp_chat_files(message_id,mime,payload) VALUES(?,?,?)');
            $blob=null;
            if(!$stmt || !$stmt->bind_param('isb',$mid,$mime,$blob))throw new RuntimeException();
            for($i=0;$i<strlen($bytes);$i+=65536)
                if(!$stmt->send_long_data(2,substr($bytes,$i,65536)))throw new RuntimeException();
            if(!$stmt->execute())throw new RuntimeException();
        }
        if(!$conn->commit())throw new RuntimeException();
        exit('success');
    }catch(Throwable $e){
        try{$conn->rollback();}catch(Throwable $ignored){}
        dmFail('Could not confirm delivery. Check the conversation before retrying.',503);
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['remove_file'])) {
    $id=(int)$_POST['remove_file'];
    try {
        if(!$conn->begin_transaction())throw new RuntimeException();
        $del=fpQ('DELETE f FROM fp_chat_files f JOIN messages m ON m.id=f.message_id WHERE m.id=? AND m.sender_id=? AND m.receiver_id=?',$id,$me,$peer);
        if($del->affected_rows!==1)throw new RuntimeException();
        fpQ("UPDATE messages SET message='Attachment removed' WHERE id=? AND sender_id=? AND receiver_id=?",$id,$me,$peer);
        if(!$conn->commit())throw new RuntimeException();
        exit('success');
    }catch(Throwable $e){
        $conn->rollback();dmFail('Attachment could not be removed.',409);
    }
}
/**
 * 3. INITIAL DATA LOAD (FOR PAGE UI)
 */
$target = mysqli_fetch_assoc(mysqli_query($conn, "SELECT username, profile_pic, last_seen FROM users WHERE id = '$target_id' AND is_banned = 0"));
if (!$target) { die("Conversation unavailable."); }

function isLive($ts) { return (strtotime($ts) > strtotime("-3 minutes")); }
?>

<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,interactive-widget=resizes-content">
<title><?=fpH($target['username'])?> · FitnessPro messages</title>
<style>
*{box-sizing:border-box}body{margin:0;color-scheme:dark;background:#0e0f0f;color:#f6f7f2;font:15px/1.45 system-ui,sans-serif;--lime:#c5f467;--line:#30332e;--dim:#b2b7ab}
button,input,textarea{font:inherit;color:inherit}button,a{touch-action:manipulation;cursor:pointer;color:inherit;text-decoration:none}button{border:0;background:none}button:disabled{opacity:.45;cursor:wait}button:hover,.ico:hover{background:#394131;color:var(--lime)}:focus-visible{outline:2px solid var(--lime);outline-offset:2px}
[hidden]{display:none!important}
#room{height:100vh;height:100dvh;max-width:960px;margin:auto;display:flex;flex-direction:column;background:#141515;border-inline:1px solid #262824}
header,.bar,.dock,.tools,.actions,.meta,.preview{display:flex;align-items:center;gap:8px}
header,.bar,.dock,.preview{padding:12px clamp(10px,2vw,22px);background:#191b19;border-bottom:1px solid var(--line)}
header{gap:12px}header img{width:44px;height:44px;border-radius:50%;object-fit:cover}header a.name{min-width:0;flex:1}header b,#presence,.clip{display:block;white-space:nowrap;text-overflow:ellipsis;overflow:hidden}header b{font-size:17px}#presence,small{color:var(--dim);font-size:12px}
.ico{flex:none;display:inline-grid;place-items:center;width:40px;height:40px;border-radius:50%;font-size:20px}
svg{height:21px;width:21px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linejoin:round;stroke-linecap:round;pointer-events:none}
#stream{overflow-anchor:none;flex:1;min-height:0;overflow:auto;padding:14px clamp(12px,3.5vw,38px);background:radial-gradient(ellipse at 6% 0%,#1c2419,transparent 47%),#121313;scrollbar-width:thin;overscroll-behavior:contain}
.day{width:max-content;margin:14px auto 20px;padding:5px 14px;color:#c6caba;background:#252824;border-radius:24px;font-size:12px;font-weight:600}
.bubble{position:relative;width:fit-content;max-width:min(78%,540px);padding:9px 13px 5px;border-radius:18px 18px 18px 5px;margin:5px 0;background:#272927;overflow-wrap:anywhere}
.out{background:var(--lime);color:#151a10;margin-left:auto;border-radius:18px 18px 5px 18px}
.body{white-space:pre-wrap}.meta{font-size:11px;gap:5px;justify-content:flex-end;opacity:.8;line-height:1.2}
.more{letter-spacing:1px;padding:5px 6px;margin-right:-6px;font-size:14px;line-height:1.2;border-radius:8px}
.react{background:#131713;color:white;padding:3px 7px;border-radius:20px;font-size:15px}
.mark{outline:2px solid #ffbf69;outline-offset:2px}
.quote{display:block;background:#0002;border-left:3px solid currentColor;width:100%;text-align:left;padding:6px 10px;font-size:13px;border-radius:6px;margin:3px 0 7px;max-width:100%}.quote b{display:block}
.media{display:block;width:min(56vw,330px);height:clamp(155px,33vh,345px);object-fit:contain;background:#101110;border-radius:12px;margin:3px 0 6px}audio{display:block;max-width:100%;width:min(56vw,310px);margin:5px 0}
.dock{border-top:1px solid var(--line);gap:6px;padding-bottom:calc(12px + env(safe-area-inset-bottom))}
input,textarea{background:#101210;border:1px solid #393d35;border-radius:14px;min-width:0;padding:10px 14px;font-size:16px;resize:none}
.dock textarea{flex:1;max-height:114px;line-height:22px;border-radius:20px}.primary,#send{background:var(--lime);color:#11180c;font-weight:700}
#send:hover,.primary:hover{background:#dbffa3;color:#111}#mic.active{background:#ff736c;color:#171817}
.bar input{flex:1}.bar span,.preview span{flex:1;min-width:0;font-size:13px}
.preview img,.preview video{height:58px;max-width:100px;object-fit:contain}.preview audio{width:min(49vw,240px)}
#reply{border-left:4px solid var(--lime)}#notice{background:#302e21;color:#ffdf92;text-align:center;font-size:13px;padding:7px}
#latest{align-self:center;position:relative;margin:-48px auto 10px;z-index:2;background:#363c31;border:1px solid #697759;border-radius:30px;padding:8px 16px;box-shadow:0 2px 10px #0006}
dialog{color:#f3f5ee;width:min(450px,94vw);max-height:85dvh;background:#1b1d1b;border:1px solid #3c4037;border-radius:22px;padding:18px;overflow:auto}
dialog::backdrop{background:#000b;backdrop-filter:blur(5px)}
h2{font-size:20px;margin:0;flex:1}dialog p{color:#c1c7b9;max-height:120px;overflow:auto;overflow-wrap:anywhere}
dialog input,dialog textarea{width:100%;margin:8px 0}.actions{flex-wrap:wrap;margin-top:12px}.actions button,.row,.actions a{border-radius:11px;padding:10px 14px;background:#292e28;text-align:left;overflow-wrap:anywhere}.actions button:hover,.row:hover,.actions a:hover{background:#41493b;color:var(--lime)}.actions .primary{background:var(--lime)}.actions .danger{color:#ffaaa4;background:#402324}
.row{display:block;width:100%;margin:6px 0}.row small{display:block}.row img{width:54px;height:46px;object-fit:cover;float:left;margin-right:10px;border-radius:6px}.row{display:flow-root}
.emoji{display:flex;flex-wrap:wrap;margin:10px 0;gap:3px}.emoji button{font-size:22px;padding:5px;flex:1;border-radius:10px}.chosen{background:#515d39}
#lightbox{width:min(900px,95vw);padding:10px}#lightbox img{width:100%;max-height:71dvh;object-fit:contain}
#empty{text-align:center;margin:16vh auto;color:var(--dim)}
@media(max-width:540px){header{gap:5px;padding:9px 6px}header img{width:38px;height:38px}.ico{width:36px;height:38px}.dock{gap:2px;padding-inline:5px}.dock textarea{padding:8px 10px}.bubble{max-width:84%}.bar{padding:7px;gap:3px}.bar input{padding:8px}}
</style><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-finish-chat"><main id="room" data-peer="<?=$peer?>" data-me="<?=$me?>" data-limit="<?=dmLimit()?>" data-token="<?=fpH($_SESSION['csrf_token'])?>">
<header><a class="ico" href="inbox.php" aria-label="Inbox" data-icon="back"></a>
<img alt="" src="avatar.php?file=<?=rawurlencode($target['profile_pic']?:'default.png')?>">
<a class="name" href="view_athlete.php?id=<?=$peer?>"><b id="person"><?=fpH($target['username'])?></b><span id="presence">Connecting…</span></a>
<button class="ico" id="find" aria-label="Search messages" data-icon="search"></button>
<button class="ico" id="library" aria-label="Shared media" data-icon="media"></button>
<button class="ico" id="options" aria-label="Chat options">•••</button></header>
<div class="bar" id="search" hidden><input id="query" type="search" placeholder="Search messages" aria-label="Search messages"><small id="matches"></small><button class="ico" id="prev" aria-label="Previous result">↑</button><button class="ico" id="next" aria-label="Next result">↓</button><button id="closeSearch" class="ico" aria-label="Close search">×</button></div>
<div id="notice" role="status" hidden></div>
<div id="stream" aria-label="Conversation"><button hidden type="button" id="older" style="display:block;margin:6px auto 12px;padding:8px 14px;color:#c5f467;background:#242721;border-radius:20px">Load older messages</button><div id="empty">Loading messages…</div></div>
<button id="latest" hidden>↓ Latest</button>
<div class="preview" id="reply" hidden><span class="clip"></span><button id="noReply" class="ico" aria-label="Cancel reply">×</button></div>
<div class="preview" id="preview" hidden><div></div><span class="clip"></span><button class="ico" id="discard" aria-label="Discard attachment">×</button></div>
<div class="preview" id="rec" hidden><span id="clock" role="status"></span><button id="abort">Discard</button><button id="stop">Stop &amp; review</button></div>
<form class="dock" id="compose">
<input hidden type="file" id="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm">
<button type="button" class="ico" id="attach" data-icon="attach" aria-label="Attach photo or video"></button>
<button type="button" class="ico" id="emoji" aria-label="Emoji" data-icon="smile"></button>
<textarea id="draft" rows="1" aria-label="Message" placeholder="Message…" maxlength="4000"></textarea>
<button type="button" id="mic" class="ico" data-icon="mic" aria-label="Record a voice note"></button>
<button id="send" class="ico" aria-label="Send message" data-icon="send"></button></form>
</main>
<dialog id="sheet"><div class="tools"><h2 id="heading"></h2><button class="ico" id="close" aria-label="Close">×</button></div><div id="content"></div></dialog>
<dialog id="lightbox"><button class="ico" aria-label="Close photo" id="shut">×</button><img alt="Shared photo" id="large"></dialog>
<script>
(()=>{
'use strict';
const $=id=>document.getElementById(id),cfg=$('room').dataset,endpoint='nexus_sync.php?id='+cfg.peer,person=$('person').textContent,stream=$('stream'),draft=$('draft'),sheet=$('sheet'),content=$('content'),limit=+cfg.limit;
const icons={back:'M20 12H4m7-7-7 7 7 7',search:'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0Zm-2 5 6 6',media:'M3 4h18v16H3zM4 17l5-5 4 4 3-3 5 5M15 8h.2',attach:'M21 11 12 20a6 6 0 0 1-8.5-8.5L13 2a4 4 0 0 1 5.7 5.7l-9.5 9.5a2 2 0 0 1-2.8-2.8L15 5.8',send:'M3 3l18 9-18 9 4-9zM7 12h14',mic:'M9 5a3 3 0 0 1 6 0v6a3 3 0 0 1-6 0zM5 10v1a7 7 0 0 0 14 0v-1M12 18v4m-4 0h8',smile:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM8 14q4 5 8 0M9 9h.1M15 9h.1'};
for(const b of document.querySelectorAll('[data-icon]')){
 b.title=b.getAttribute('aria-label');b.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+icons[b.dataset.icon]+'"/></svg>';
}
const reactions={heart:'❤️',laugh:'😂',thumb:'👍',fire:'🔥',strong:'💪',wow:'😮',sad:'😢',clap:'👏'};
const node=(tag,cls='',text='')=>{const n=document.createElement(tag);n.className=cls;n.textContent=text;return n};
const button=(text,fn,cls='')=>{const b=node('button',cls,text);b.type='button';b.onclick=fn;return b};
const data=o=>{const d=new FormData();for(const [k,v] of Object.entries(o))d.append(k,v);d.append('csrf_token',cfg.token);return d};
const msgUrl=m=>endpoint+'&action=file&mid='+encodeURIComponent(m.id);
const sender=m=>m.side==='out'?'You':person;
const brief=m=>m.text.slice(0,140);
let chats=[],byId=new Map(),boxes=new Map(),rev='',quoted=null,busy=false,rerun=false,sending=false,recording=false,selected=null,url='',working=false;
function notice(s){$('notice').textContent=s;$('notice').hidden=!s}
function panel(title,...children){$('heading').textContent=title;content.replaceChildren(...children);if(!sheet.open)sheet.showModal()}
$('close').onclick=()=>sheet.close();$('shut').onclick=()=>$('lightbox').close();
function row(...buttons){const n=node('div','actions');n.append(...buttons);return n}
function error(e){panel('Could not complete action',node('p','',e.message||'Please retry.'))}
async function api(o,action='',json=false){
 const r=await fetch(endpoint+action,{method:'POST',body:data(o),cache:'no-store'});
 if(r.redirected)throw Error('Please sign in again.');
 const t=await r.text();if(r.ok&&t.trim()==='success')return true;
 let obj;try{obj=JSON.parse(t)}catch{}
 if(json&&r.ok&&Array.isArray(obj))return obj;
 throw Error(obj?.error||'Check your connection and chat before retrying.');
}
async function run(o,done){
 if(working)return;working=true;
 try{await api(o);const target=String(o.mid||o.remove_file||0);if(chats.length>50&&Number(target)<Number(chats.at(-50).id))refreshAt=target;sheet.close();if(done)done();sync()}catch(e){error(e)}finally{working=false}
}
function atEnd(){return stream.scrollHeight-stream.clientHeight-stream.scrollTop<85}
function bottom(){stream.scrollTop=stream.scrollHeight;$('latest').hidden=true;checkRead()}
$('latest').onclick=bottom;
let reading=false;
async function checkRead(){
 if(document.hidden||!document.hasFocus()||reading||sheet.open||$('lightbox').open)return;
 const bounds=stream.getBoundingClientRect();
 const ids=chats.filter(m=>{if(m.side!=='in'||m.read)return false;const r=boxes.get(m.id)?.getBoundingClientRect();return r&&Math.min(bounds.bottom,r.bottom)-Math.max(bounds.top,r.top)>Math.min(22,r.height/2)}).slice(0,100).map(m=>m.id);
 if(!ids.length)return;reading=true;
 try{await api({cmd:'seen',ids:ids.join(',')});for(const id of ids)if(byId.has(id))byId.get(id).read=true}catch{}finally{reading=false}
}
let scrollTimer;
let more=false,historyTask=null,epoch=0,refreshAt=0,historyCheck=0;
function showOlder(){ $('older').hidden=!more&&!firstShown }
async function pageBefore(id){
 const res=await fetch(endpoint+'&action=fetch&before='+encodeURIComponent(id),{cache:'no-store'});
 if(!res.ok||res.redirected)throw Error('History unavailable');
 const data=await res.json();
 if(!Array.isArray(data.messages))throw Error('History unavailable');
 return data;
}
function previousPage(background=false){
 if(historyTask)return historyTask;
 if(!more||!chats.length)return Promise.resolve(false);
 const before=chats[0].id,version=epoch;
 $('older').disabled=true;
 historyTask=(async()=>{
  try{
   const d=await pageBefore(before);
   if(version!==epoch||chats[0]?.id!==before)return false;
   const older=d.messages.filter(m=>!byId.has(m.id));
   more=!!d.more&&older.length>0;
   if(!older.length){showOlder();return false}
   const anchor=boxes.get(chats[firstShown]?.id),top=anchor?.getBoundingClientRect().top;
   firstShown=background?firstShown+older.length:0;render([...older,...chats],true);
   if(anchor)stream.scrollTop+=anchor.getBoundingClientRect().top-top;
   checkRead();return true
  }catch{notice('Could not load older messages. Try again.');return false}
  finally{historyTask=null;$('older').disabled=false}
 })();
 return historyTask
}
async function scanHistory(){
 while(more&&!document.hidden){if(!await previousPage(true))break}
 return !more;
}
let firstShown=0;
function earlier(start=Math.max(0,firstShown-50)){
 if(!firstShown||start>=firstShown)return;
 const anchor=boxes.get(chats[firstShown].id),top=anchor.getBoundingClientRect().top;
 firstShown=start;render(chats,true);
 stream.scrollTop+=anchor.getBoundingClientRect().top-top;
 checkRead()
}
$('older').onclick=()=>firstShown?earlier():previousPage();
stream.onscroll=()=>{if(stream.scrollTop<35&&stream.scrollHeight>stream.clientHeight)firstShown?earlier():previousPage();$('latest').hidden=atEnd();clearTimeout(scrollTimer);scrollTimer=setTimeout(checkRead,300)};
async function reveal(id){
 while(!byId.has(id)&&more){if(!await previousPage(true))break}
 if(byId.has(id))jump(id);else notice('Original message unavailable.')
}
function jump(id){if(!boxes.has(id)){const i=chats.findIndex(m=>m.id===id);if(i>=0)earlier(Math.max(0,i-10))}const n=boxes.get(id);if(!n)return;sheet.close();n.scrollIntoView({block:'center'});n.classList.add('mark');setTimeout(()=>n.classList.remove('mark'),1400)}
function bubble(m){
 const box=node('article','bubble '+m.side);box.dataset.id=m.id;
 if(m.forwarded)box.append(node('div','meta','↗ Forwarded'));
 if(m.reply){const q=byId.get(m.reply),b=button('',()=>reveal(m.reply),'quote');b.disabled=!q&&!more;b.append(node('b','',q?sender(q):more?'View earlier message':'Original message unavailable'),node('span','clip',q?brief(q):''));box.append(b)}
 if(m.kind){
   const media=node(({photo:'img',video:'video',voice:'audio'})[m.kind],m.kind==='voice'?'':'media');
   if(m.kind==='photo'){
     const open=button('',()=>{$('large').src=msgUrl(m);$('lightbox').showModal()});open.style.padding='0';media.alt='Open photo';media.loading='lazy';open.append(media);box.append(open)
   }else{media.controls=true;media.preload='none';media.playsInline=true;box.append(media)}
   media.onerror=()=>media.replaceWith(node('span','','Media unavailable'));media.src=msgUrl(m)
 }
 const text=node('div','body',m.text);box.append(text);
 const meta=node('div','meta');
 const actionMenu=button('•••',()=>options(byId.get(m.id)),'more');actionMenu.setAttribute('aria-label','Message options');
 const reacts=button('',()=>options(byId.get(m.id)),'react');
 meta.append(reacts,node('span','stamp'),actionMenu);box.append(meta);
 let start=null;
 box.addEventListener('touchstart',e=>{start=e.touches.length===1&&!e.target.closest('button,video,audio')?e.touches[0]:null},{passive:true});
 box.addEventListener('touchend',e=>{const t=e.changedTouches[0];if(start&&t.clientX-start.clientX>70&&Math.abs(t.clientY-start.clientY)<28)reply(m.id);start=null},{passive:true});
 text.ondblclick=()=>react(byId.get(m.id),'heart');
 text.oncontextmenu=e=>{e.preventDefault();options(byId.get(m.id))};
 return box;
}
function render(list,expanding=false){
 if(!expanding){
  const first=chats[firstShown]?.id;
  firstShown=!first?Math.max(0,list.length-50):firstShown?Math.max(0,list.findIndex(m=>m.id===first)):0;
 }
 showOlder();

 const stick=!chats.length||atEnd(),oldMap=byId;
 chats=list;byId=new Map(list.map(m=>[m.id,m]));
 $('empty').hidden=!!list.length;$('empty').textContent='Say hello to '+person+' 👋';
 for(const [id,b] of boxes)if(!byId.has(id)){b.remove();boxes.delete(id)}
 stream.querySelectorAll('.day').forEach(n=>n.remove());
 let date='',prev=$('empty');
 for(const m of list.slice(firstShown)){
   let b=boxes.get(m.id),old=oldMap.get(m.id);
   if(!b||old.kind!==m.kind||oldMap.get(m.reply)?.text!==byId.get(m.reply)?.text){
      if(b)b.remove();b=bubble(m);boxes.set(m.id,b);
   }
   if(prev.nextElementSibling!==b)prev.after(b);
   if(m.date!==date){date=m.date;const d=new Date(date+'T12:00:00');b.before(node('div','day',d.toLocaleDateString(undefined,{day:'numeric',month:'short',year:'numeric'})))}
   prev=b;
   b.querySelector('.body').textContent=m.text;
   const r=b.querySelector('.react');r.hidden=!m.mine&&!m.other;
   r.textContent=(reactions[m.mine]||'')+(reactions[m.other]||'');
   r.title=[m.mine?'You '+reactions[m.mine]:'',m.other?person+' '+reactions[m.other]:''].filter(Boolean).join(' · ');
   b.querySelector('.stamp').textContent=(m.star?'★ ':'')+(m.edited?'Edited · ':'')+m.time+(m.side==='out'?(m.read?' · ✓✓ Read':' · ✓ Sent'):'');
 }
 if(quoted)showReply();
 if(stick&&!expanding)bottom();else $('latest').hidden=atEnd();
 if(!$('search').hidden)search(false);
}
function shortLastSeen(value,now=Date.now()){
 const match=/^(\d{4}-\d{2}-\d{2})[ T]([01]\d|2[0-3]):([0-5]\d)/.exec(value||'');
 if(!match||match[1].startsWith('0000'))return 'Offline';
 const [,day,hour,minute]=match;
 const dt=new Date(day+'T00:00:00Z');
 if(!Number.isFinite(dt.getTime())||dt.toISOString().slice(0,10)!==day)return 'Offline';
 const dateInIndia=new Intl.DateTimeFormat('sv-SE',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'});
 const when=day===dateInIndia.format(now)?'today':day===dateInIndia.format(now-86400000)?'yesterday':dt.toLocaleDateString('en-GB',{day:'numeric',month:'short',timeZone:'UTC'});
 return 'Last seen '+when+' at '+(Number(hour)%12||12)+':'+minute+(Number(hour)<12?' AM':' PM');
}
async function sync(){
 if(document.hidden)return;
 if(busy){rerun=true;return}busy=true;
 try{
  const res=await fetch(endpoint+'&action=fetch&rev='+rev,{cache:'no-store'});
  if(res.redirected||[401,403,404].includes(res.status)){
    if(sheet.open)sheet.close();
    if($('lightbox').open)$('lightbox').close();
    if(recording)stop(true);
    epoch++;more=false;clear();render([]);rev='';$('empty').textContent='Conversation unavailable.';draft.value='';
    notice('Check your sign-in or return to the inbox.');$('presence').textContent='Unavailable';return
  }
  const d=await res.json();if(!d.rev){if(!rev)$('empty').textContent='Could not load the conversation.';notice(d.error||'Could not load messages.');return}
  $('presence').textContent=d.typing?'Typing…':d.online?'Online':shortLastSeen(d.last);
  $('presence').style.color=d.online||d.typing?'var(--lime)':'';
  const unavailable=[];
  if(d.details===false)unavailable.push('replies and reactions');
  if(d.files===false)unavailable.push('attachments');
  notice(unavailable.length?'Text chat available. Offline features: '+unavailable.join(', '):'');
  if(d.messages){
    let list=d.messages;
    if(d.more&&list.length&&chats.length){
      // Bridge long offline gaps before splicing the newest page into loaded history.
      let cursor=list[0].id,remaining=d.more;
      while(remaining&&Number(cursor)>Number(chats.at(-1).id)){
        const part=await pageBefore(cursor);
        if(!part.messages.length){remaining=false;break}
        list=part.messages.concat(list);cursor=list[0].id;remaining=part.more
      }
      const prior=chats.filter(m=>Number(m.id)<Number(cursor));
      if(prior.length&&remaining)list=prior.concat(list);else more=!!remaining;
    }else more=!!d.more;
    render(list);rev=d.rev
  }
  // Recheck the older page currently on screen so edits and removals reach both people.
  if(!refreshAt&&chats.length>50&&!atEnd()&&Date.now()-historyCheck>10000){
    historyCheck=Date.now();
    const top=stream.getBoundingClientRect().top;
    const i=chats.findIndex(m=>boxes.get(m.id)?.getBoundingClientRect().bottom>top);
    if(i>=0&&i<chats.length-50){
      const high=Number(chats[i+49].id),snapshot=epoch;
      const patch=await pageBefore(high+1);
      if(snapshot===epoch&&Array.isArray(patch.messages)){
        const low=patch.more&&patch.messages.length?Number(patch.messages[0].id):0;
        const slice=chats.filter(m=>Number(m.id)>=low&&Number(m.id)<=high);
        if(JSON.stringify(slice)!==JSON.stringify(patch.messages)){
          render([...chats.filter(m=>Number(m.id)<low),...patch.messages,...chats.filter(m=>Number(m.id)>high)],true)
        }
      }
    }
  }
  if(refreshAt&&chats.length){
    const target=refreshAt;refreshAt=0;
    const patch=await pageBefore(Number(target)+1);
    const fresh=patch.messages.find(m=>m.id===target);
    render(chats.flatMap(m=>m.id!==target?[m]:fresh?[fresh]:[]))
  }
  checkRead()
 }catch(e){if(!rev)$('empty').textContent='Connection interrupted. Retrying…';notice('Chat unavailable. Retrying…');$('presence').textContent='Reconnecting…'}
 finally{busy=false;if(rerun){rerun=false;sync()}}
}
function showReply(){
 const m=byId.get(quoted);
 $('reply').hidden=!m;
 if(!m){quoted=null;return}
 $('reply').querySelector('span').textContent='Reply to '+sender(m)+' · '+brief(m);
}
function reply(id){if(sending)return;sheet.close();quoted=id;showReply();draft.focus()}
$('noReply').onclick=()=>reply(null);
function react(m,k){if(m)run({cmd:'react',mid:m.id,value:m.mine===k?'':k})}
function edit(m){
 const area=node('textarea');area.rows=4;area.maxLength=4000;area.setAttribute('aria-label','Message text');
 area.value=m.kind?m.text.split(' · ').slice(1).join(' · '):m.text;
 const msg=node('p','',m.kind?'Clear the caption to keep only the file.':'Changes appear for both people.');
 const save=button('Save changes',()=>{
   if(!m.kind&&!area.value.trim()){msg.textContent='Enter text or use Delete message.';return}
   run({dm_action:'edit',mid:m.id,original:m.text,message:area.value.trim()})
 },'primary');
 panel(m.kind?'Edit caption':'Edit message',msg,area,row(button('Cancel',()=>sheet.close()),save));area.focus()
}
function remove(m,whole){
 panel(whole?'Delete for both people?':'Remove attachment and caption?',node('p','','This cannot be undone. Copies already saved or forwarded will remain.'),
 row(button('Cancel',()=>sheet.close()),button(whole?'Delete for both':'Remove for both',()=>run(whole?{dm_action:'delete',mid:m.id,original:m.text}:{remove_file:m.id}),'danger')))
}
async function forward(m){
 const q=node('input'),results=node('div');q.placeholder='Find a member';q.type='search';q.setAttribute('aria-label',q.placeholder);
 panel('Forward message',q,results);q.focus();let seq=0,t;
 async function load(){
   const current=++seq;
   try{
    const users=await api({q:q.value},'&action=people',true);
    if(seq!==current)return;
    results.replaceChildren();
    if(!users.length)results.append(node('p','','No other members found.'));
    for(const u of users)results.append(button(u.username,()=>{
     panel('Forward to '+u.username+'?',node('p','',brief(m)),node('p','',m.kind?'A separate copy of the attachment and caption will be sent.':'This sends a separate copy of the text.'),
      row(button('Cancel',()=>sheet.close()),button('Forward',()=>run({cmd:'forward',mid:m.id,to:u.id,original:m.text},()=>panel('Forwarded',node('p','','Sent to '+u.username))),'primary')))
    },'row'))
   }catch{results.textContent='Could not load members.'}
 }
 q.oninput=()=>{clearTimeout(t);t=setTimeout(load,250)};load()
}
function options(m){
 if(!m)return;
 const bar=node('div','emoji');
 for(const [k,v] of Object.entries(reactions)){
    const b=button(v,()=>react(m,k),m.mine===k?'chosen':'');b.title=m.mine===k?'Remove reaction':k;bar.append(b)
 }
 const actions=row(button('Reply',()=>reply(m.id),'primary'),button('Forward',()=>forward(m)),
  button(m.star?'Unstar':'Star',()=>run({cmd:'star',mid:m.id,value:m.star?'0':'1'})),
  button('Copy text',async()=>{try{await navigator.clipboard.writeText(m.text);sheet.close()}catch{panel('Select and copy',node('p','',m.text))}}));
 if(m.side==='out'){
    actions.append(button(m.kind?'Edit caption':'Edit message',()=>edit(m)));
    if(m.kind)actions.append(button('Remove attachment',()=>remove(m,false)));
    actions.append(button('Delete message',()=>remove(m,true),'danger'));
 }
 panel('Message options',node('p','',brief(m)),bar,actions);
 if(m.other)content.append(node('p','',person+' reacted '+reactions[m.other]));
}
async function browse(star){
 if(more){panel('Shared history',node('p','','Loading earlier messages…'));await scanHistory();if(!sheet.open)return}
 const results=node('div');
 for(const m of chats.slice().reverse().filter(m=>star?m.star:m.kind)){
   const b=button('',()=>jump(m.id),'row');
   if(m.kind==='photo'){const img=node('img');img.loading='lazy';img.alt='';img.src=msgUrl(m);b.append(img)}
   b.append(node('small','',sender(m)+' · '+m.date),node('span','clip',brief(m)));results.append(b)
 }
 if(!results.children.length)results.append(node('p','',star?'Star messages using the ••• menu.':'Photos, videos and voice notes will appear here.'));
 panel(star?'Starred messages':'Shared media',results)
}
$('library').onclick=()=>browse(false);
$('options').onclick=()=>{
 const profile=node('a','','View profile');profile.href='view_athlete.php?id='+cfg.peer;
 const report=node('a','','Report member');report.href='hub.php?tab=report&id='+cfg.peer;
 panel('Chat options',row(button('Starred messages',()=>browse(true)),button('Shared media',()=>browse(false)),profile,report),
 node('p','','Swipe right on a message to reply. Double-click text to react with a heart. Stars are private.'))
};
let hits=[],pos=0;
function search(go=true){
 const q=$('query').value.trim().toLowerCase(),old=hits[pos];
 hits=q?chats.filter(m=>m.text.toLowerCase().includes(q)).map(m=>m.id):[];
 pos=go||!hits.includes(old)?hits.length-1:hits.indexOf(old);match(go)
}
function match(go){$('matches').textContent=hits.length?(pos+1)+' / '+hits.length:'0';if(go&&hits.length)jump(hits[pos])}
$('find').onclick=()=>{$('search').hidden=false;$('query').focus();search();if(more){$('matches').textContent='Loading…';scanHistory().then(()=>{if(!$('search').hidden)search()})}};
$('closeSearch').onclick=()=>{$('search').hidden=true;$('query').value=''};
$('query').oninput=()=>search();
$('prev').onclick=()=>{if(hits.length){pos=(pos+hits.length-1)%hits.length;match(true)}};
$('next').onclick=()=>{if(hits.length){pos=(pos+1)%hits.length;match(true)}};
$('emoji').onclick=()=>{
 const box=node('div','emoji');
 for(const e of [...Object.values(reactions),'🏋️','🥇','🙌','👀','😅','🥳','😎','🤝','✅','🎉','🚀','🏃','😆','😍','😤','🙏','🐥']){
   box.append(button(e,()=>{sheet.close();draft.setRangeText(e,draft.selectionStart,draft.selectionEnd,'end');draft.focus();draft.oninput()}))
 }panel('Emoji',box)
};
let lastTyping=0,typingTimer;
function typing(on){
 clearTimeout(typingTimer);
 if(on)typingTimer=setTimeout(()=>typing(false),3500);
 if(on?Date.now()-lastTyping<2300:!lastTyping)return;
 lastTyping=on?Date.now():0;api({cmd:'typing',on:on?'1':'0'}).catch(()=>{})
}
function resize(){draft.style.height='auto';draft.style.height=Math.min(114,draft.scrollHeight+2)+'px'}
draft.oninput=()=>{resize();typing(!!draft.value.trim())};
draft.onblur=()=>typing(false);
draft.onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing&&matchMedia('(pointer:fine)').matches){e.preventDefault();$('compose').requestSubmit()}};
const file=$('file'),hint='JPG, PNG, WebP, MP4 or WebM up to '+(limit/1048576).toFixed(2)+' MB';
$('attach').title=hint;$('attach').onclick=()=>file.click();
function clear(){
 if(url)URL.revokeObjectURL(url);
 url='';selected=null;file.value='';$('preview').hidden=true;$('preview').firstElementChild.replaceChildren();
 draft.placeholder='Message…';$('mic').disabled=sending
}
function select(f,voice=false){
 if(!f)return;
 if(!f.size||f.size>limit||(!voice&&!['image/jpeg','image/png','image/webp','video/mp4','video/webm'].includes(f.type))){
   panel('Choose another file',node('p','',hint));return
 }
 clear();url=URL.createObjectURL(f);selected={f,voice};
 const media=node(voice?'audio':f.type.startsWith('image/')?'img':'video');
 media.src=url;media.controls=true;media.playsInline=true;media.alt='Preview';
 $('preview').firstElementChild.append(media);$('preview').hidden=false;
 $('preview').querySelector('span').textContent=(voice?'Voice note':f.name)+' · '+(f.size/1048576).toFixed(2)+' MB';
 draft.placeholder='Add a caption…';$('mic').disabled=true
}
file.onchange=()=>select(file.files[0]);$('discard').onclick=clear;
let recorder,device,timer,drop=false;
function lock(){
 for(const k of ['attach','discard','send','noReply'])$(k).disabled=sending||recording;
 $('mic').disabled=sending||!!selected||recording;
 $('send').title=sending?'Sending…':'Send message';
}
function release(){clearInterval(timer);device?.getTracks().forEach(t=>t.stop());device=null;recording=false;$('rec').hidden=true;lock()}
function stop(discard){
 drop=discard;
 if(recorder?.state==='recording')recorder.stop();else release()
}
$('abort').onclick=()=>stop(true);$('stop').onclick=()=>stop(false);
$('mic').onclick=async()=>{
 if(sending||recording||selected)return;
 if(!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder){panel('Recording unavailable',node('p','','Use a browser with microphone support on localhost or HTTPS.'));return}
 recording=true;drop=false;lock();
 try{
  device=await navigator.mediaDevices.getUserMedia({audio:true});
  if(document.hidden||!recording){release();return}
  const type=['audio/webm;codecs=opus','audio/mp4','audio/ogg;codecs=opus'].find(t=>MediaRecorder.isTypeSupported(t));
  if(!type)throw Error();
  recorder=new MediaRecorder(device,{mimeType:type,audioBitsPerSecond:48000});
  const parts=[],start=Date.now();let bytes=0;
  recorder.ondataavailable=e=>{parts.push(e.data);bytes+=e.data.size;if(bytes>limit&&recorder.state==='recording')stop(false)};
  recorder.onerror=()=>{drop=true;release();panel('Recording failed')};
  recorder.onstop=()=>{
    release();if(drop)return;
    const ext=type.includes('mp4')?'m4a':type.includes('ogg')?'ogg':'webm';
    select(new File(parts,'voice.'+ext,{type:type.split(';')[0]}),true)
  };
  recorder.start(500);$('rec').hidden=false;$('clock').textContent='● Recording 0s';
  timer=setInterval(()=>{const sec=Math.floor((Date.now()-start)/1000);$('clock').textContent='● Recording '+sec+'s / 90s';if(sec>=90)stop(false)},250)
 }catch{release();panel('Microphone unavailable',node('p','','Check microphone permissions and browser support.'))}
};
$('compose').onsubmit=async e=>{
 e.preventDefault();const original=draft.value;
 if(sending||recording||(!original.trim()&&!selected))return;
 const o={ajax_send:'1',message:original.trim(),reply:quoted||''};
 if(selected){o.attachment=selected.f;if(selected.voice)o.voice='1'}
 sending=true;typing(false);lock();$('send').textContent='…';
 try{
   await api(o);
   if(original===draft.value){draft.value='';resize()}
   clear();quoted=null;showReply();await sync();bottom()
 }catch(e){error(e)}
 finally{sending=false;lock();$('send').innerHTML='<svg viewBox="0 0 24 24"><path d="'+icons.send+'"/></svg>'}
};
document.addEventListener('visibilitychange',()=>{
 if(document.hidden){typing(false);if(recording)stop(false)}else sync()
});
window.addEventListener('focus',()=>{checkRead();sync()});
window.addEventListener('pagehide',()=>{if(recording)stop(true);if(url)clear()});
sheet.onclose=()=>{content.replaceChildren();checkRead()};
if(window.visualViewport){
 const vv=window.visualViewport;
 function fitChat(){
  if(vv.scale!==1)return;
  const pinned=atEnd();
  $('room').style.height=Math.round(vv.height)+'px';
  if(pinned)bottom()
 }
 vv.addEventListener('resize',fitChat);fitChat()
}
sync();setInterval(sync,3000);
})();

</script></body></html>
