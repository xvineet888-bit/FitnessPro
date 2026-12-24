<?php
if (!defined('FP_CORE')) {http_response_code(404);exit;}
function fpQ($sql,...$args){
    global $conn;
    $s=$conn->prepare($sql);
    if(!$s || ($args && !$s->bind_param(str_repeat('s',count($args)),...$args)) || !$s->execute())throw new RuntimeException('Database operation failed.');
    return $s;
}
function fpRows($sql,...$args){return fpQ($sql,...$args)->get_result()->fetch_all(MYSQLI_ASSOC);}
function fpOne($sql,...$args){return fpRows($sql,...$args)[0]??null;}
function fpH($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function fpMe(){return (int)($_SESSION['user_id']??0);}
function fpToken(){return '<input type="hidden" name="csrf_token" value="'.fpH($_SESSION['csrf_token']).'">';}
function fpPost($key){return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function fpVisible($column,$private=true){
    $me=fpMe();
    $test="NOT EXISTS (SELECT 1 FROM fp_links bl WHERE bl.kind='block' AND ((bl.actor=$me AND bl.target=$column) OR (bl.target=$me AND bl.actor=$column)))";
    if ($private)$test.=" AND NOT EXISTS (SELECT 1 FROM fp_preferences pr WHERE pr.uid=$column AND pr.hidden=1)";
    return "($column=$me OR ($test))";
}
function fpAllowed($id,$privacy=true){
    return fpOne('SELECT u.id FROM users u WHERE u.id=? AND u.is_banned=0 AND '.fpVisible('u.id',$privacy),$id);
}
function fpLink($id,$kind){
    return fpOne('SELECT actor FROM fp_links WHERE actor=? AND target=? AND kind=?',fpMe(),$id,$kind);
}
function fpAction($op,$id,$title,$confirm=''){
    return '<form method="post" action="hub.php" class="fp-inline">'.fpToken().'<input type="hidden" name="target" value="'.(int)$id.'"><button class="fp-chip" name="op" value="'.fpH($op).'"'.($confirm?' data-ask="'.fpH($confirm).'"':'').'>'.fpH($title).'</button></form>';
}
function fpMember($id){
    $id=(int)$id;
    if(!$id || $id===fpMe())return '';
    $f=fpLink($id,'follow');
    $hidden=fpOne('SELECT hidden FROM fp_preferences WHERE uid=?',fpMe())['hidden']??0;
    return '<div class="fp-actions">'.($hidden&&!$f?'':fpAction($f?'unfollow':'follow',$id,$f?'Unfollow':'Follow')).'<a class="fp-chip" href="hub.php?tab=report&amp;id='.$id.'">Report</a>'.fpAction('block',$id,'Block','Block this member and remove mutual follows?').'</div>';
}
function fpBadges($uid){
    $r=fpOne('SELECT COUNT(*) n, COUNT(DISTINCT exercise_name) exercises, COUNT(DISTINCT DATE(date_logged)) days FROM workouts WHERE user_id=?',$uid);
    return ['First workout'=>[$r['n'],1],'Five exercises'=>[$r['exercises'],5],'Ten training days'=>[$r['days'],10],'100 sets'=>[$r['n'],100],'30 training days'=>[$r['days'],30],'500 sets'=>[$r['n'],500]];
}
function fpNotice($uid,$event,$post=null){
    if((int)$uid!==fpMe())fpQ('INSERT INTO fp_notifications(uid,actor,event_name,post) VALUES(?,?,?,?)',$uid,fpMe(),$event,$post);
}
function fpCleanup($id){
    foreach(['fp_preferences','fp_posts','fp_reactions','fp_notifications','fp_tickets'] as $t)fpQ("DELETE FROM $t WHERE uid=?",$id);
    fpQ('DELETE FROM fp_notifications WHERE actor=?',$id);
    fpQ('DELETE FROM fp_links WHERE actor=? OR target=?',$id,$id);
    // Messenger cleanup for databases without cascading references.
    foreach(['fp_chat_files','fp_dm_media_v2','fp_dm_details','fp_dm_typing'] as $chatTable){
        $check=$GLOBALS['conn']->query("SELECT 1 FROM `$chatTable` LIMIT 0");
        if(!$check){
            if($GLOBALS['conn']->errno===1146)continue;
            throw new RuntimeException('Could not verify chat cleanup.');
        }
        if($chatTable==='fp_dm_typing')fpQ('DELETE FROM fp_dm_typing WHERE actor=? OR peer=?',$id,$id);
        else fpQ("DELETE c FROM `$chatTable` c JOIN messages m ON m.id=c.message_id WHERE m.sender_id=? OR m.receiver_id=?",$id,$id);
    }
    fpQ('DELETE FROM messages WHERE sender_id=? OR receiver_id=?',$id,$id);
    foreach(['supplements','global_chat'] as $t){
        $found=$GLOBALS['conn']->query("SHOW TABLES LIKE '$t'");
        if(!$found)throw new RuntimeException('Could not check tables.');
        if($found->num_rows)fpQ("DELETE FROM $t WHERE user_id=?",$id);
    }
}
function fpIssueCode($uid,$hours=720){
    $code=bin2hex(random_bytes(24));
    $acct=fpOne('SELECT password FROM users WHERE id=?',$uid);
    if(!$acct)throw new RuntimeException('Unknown account');
    fpQ('INSERT INTO fp_preferences(uid,recovery,expires,secret_version) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE recovery=VALUES(recovery),expires=VALUES(expires),secret_version=VALUES(secret_version)',$uid,hash('sha256',$code),date('Y-m-d H:i:s',time()+3600*$hours),hash('sha256',$acct['password']));
    return $code;
}
