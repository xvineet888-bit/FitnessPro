<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. ACCESS CONTROL & INITIALIZATION
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

// Identify Admin status for moderation features
$pg=max(1,min(100000,(int)($_GET['pg']??1)));
$single=max(0,(int)($_GET['post']??0));
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

/**
 * 2. MODERATION LOGIC (ADMIN ONLY)
 */
if ($is_admin && isset($_POST['remove_post'])) {
    $post_id = (int)$_POST['remove_post'];
    // Revert is_public to 0 to remove from community but keep in user's vault
    $sql_mod = "UPDATE progress_photos SET is_public = 0 WHERE id = '$post_id'";
    if (mysqli_query($conn, $sql_mod)) {
        header("Location: community.php?pg=$pg&msg=removed");
        exit();
    }
}

// Shared media and achievements have separate IDs and separate reactions.
$mediaReady=(bool)$conn->query('SELECT id,photo_id,uid,liked,body,posted FROM fp_media_reactions LIMIT 0');
if(!$mediaReady){
    // Match the existing primary key types, including unsigned IDs, on both hosts.
    $photoType=($conn->query("SHOW COLUMNS FROM progress_photos WHERE Field='id'") ?: null)?->fetch_assoc()['Type']??'';
    $userType=($conn->query("SHOW COLUMNS FROM users WHERE Field='id'") ?: null)?->fetch_assoc()['Type']??'';
    $integer='/^(?:tinyint|smallint|mediumint|int|bigint)(?:\(\d+\))?(?: unsigned)?$/iD';
    if(preg_match($integer,$photoType)&&preg_match($integer,$userType)){
        $mediaReady=(bool)$conn->query("CREATE TABLE IF NOT EXISTS fp_media_reactions (
            id BIGINT AUTO_INCREMENT PRIMARY KEY, photo_id $photoType NOT NULL, uid $userType NOT NULL,
            liked TINYINT DEFAULT NULL, body VARCHAR(300) DEFAULT NULL, posted DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY one_like(photo_id,uid,liked), KEY by_author(uid), KEY thread(photo_id,id),
            FOREIGN KEY(photo_id) REFERENCES progress_photos(id) ON DELETE CASCADE,
            FOREIGN KEY(uid) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
$restricted=(bool)(fpOne('SELECT hidden FROM fp_preferences WHERE uid=?',$user_id)['hidden']??0);
$canSee='u.is_banned=0 AND '.fpVisible('u.id');
function mediaReturn($id,$note=''){
    $_SESSION['media_note']=$note;
    global $pg,$single;
    $dest='community.php?pg='.$pg.($single && $id?'&post='.(int)$id:'');
    header('Location: '.$dest.($note?'#notice':'#actions-'.(int)$id),true,303);exit;
}
if($mutation && isset($_POST['media_action'])){
    $pid=(int)fpPost('photo_id');$action=fpPost('media_action');
    if(!$mediaReady)mediaReturn($pid,'Reactions are unavailable. Please contact the site owner.');
    if($restricted && $action!=='remove')mediaReturn($pid,'This account cannot post reactions.');
    $times=array_values(array_filter($_SESSION['media_times']??[],fn($t)=>$t>time()-60));
    if(count($times)>=35)mediaReturn($pid,'Please wait a minute and try again.');
    $times[]=time();$_SESSION['media_times']=$times;
    try{
        if(!$conn->begin_transaction())throw new RuntimeException();
        $media=fpOne("SELECT p.id FROM progress_photos p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.is_public=1 AND $canSee FOR UPDATE",$pid);
        if(!$media){$conn->rollback();mediaReturn(0,'This post is no longer available.');}
        if($action==='like'){
            fpQ('INSERT INTO fp_media_reactions(photo_id,uid,liked) VALUES(?,?,1) ON DUPLICATE KEY UPDATE liked=1',$pid,$user_id);
        }elseif($action==='unlike'){
            fpQ('DELETE FROM fp_media_reactions WHERE photo_id=? AND uid=? AND liked=1',$pid,$user_id);
        }elseif($action==='comment'){
            $body=fpPost('body');
            if($body===''||!preg_match('/\A.{1,300}\z/us',$body)){$conn->rollback();mediaReturn($pid,'Enter a comment of 1–300 characters.');}
            fpQ('INSERT INTO fp_media_reactions(photo_id,uid,body) VALUES(?,?,?)',$pid,$user_id,$body);
        }elseif($action==='remove'){
            $cid=(int)fpPost('comment_id');
            $removed=fpQ('DELETE FROM fp_media_reactions WHERE id=? AND photo_id=? AND liked IS NULL AND (uid=? OR ?=1)',$cid,$pid,$user_id,(int)$is_admin);
            if(!$removed->affected_rows)throw new RuntimeException();
        }else throw new RuntimeException();
        if(!$conn->commit())throw new RuntimeException();
        mediaReturn($pid);
    }catch(Throwable $e){
        $conn->rollback();mediaReturn($pid,'Could not save your change. Refresh and try again.');
    }
}
$mediaNote=$_SESSION['media_note']??'';unset($_SESSION['media_note']);
$totals=[];$threads=[];
$offset=($pg-1)*12;
$subset=$single?" AND p.id=$single":'';
$limit=$single?'1':"13 OFFSET $offset";
$posts=fpRows("SELECT p.id,p.user_id,p.image_path,p.caption,p.date_uploaded,p.experience,u.username,u.profile_pic
 FROM progress_photos p JOIN users u ON p.user_id=u.id
 WHERE p.is_public=1 AND $canSee $subset ORDER BY p.date_uploaded DESC,p.id DESC LIMIT $limit");
$more=count($posts)>12;
if($more)array_pop($posts);
if($mediaReady && $posts){
    $ids=implode(',',array_map('intval',array_column($posts,'id')));
    $ownerVisible=fpVisible('author_u.id');
    $joins=" FROM fp_media_reactions r JOIN users u ON u.id=r.uid JOIN progress_photos p ON p.id=r.photo_id
             JOIN users author_u ON author_u.id=p.user_id WHERE p.is_public=1 AND author_u.is_banned=0 AND $ownerVisible AND $canSee AND r.photo_id IN ($ids)";
    foreach(fpRows("SELECT r.photo_id,COUNT(r.liked) likes,MAX(CASE WHEN r.uid=? AND r.liked=1 THEN 1 ELSE 0 END) mine,COUNT(r.body) replies $joins GROUP BY r.photo_id",$user_id) as $summary)$totals[$summary['photo_id']]=$summary;
    if($single)foreach(fpRows("SELECT r.id,r.photo_id,r.uid,r.body,r.posted,u.username,u.profile_pic $joins AND r.liked IS NULL ORDER BY r.id DESC") as $reply)$threads[$reply['photo_id']][]=$reply;
}

require __DIR__.'/community-layout.php';
clubStart('photos');
?><style>
.club .fp-room .club-post>.media-social{padding:16px 0 0;border-top:1px solid #343934;margin-top:14px;scroll-margin-top:24px}
.media-social form{margin:0}
.media-actions,.media-compose,.media-comment{display:flex;align-items:center;gap:10px}
.media-actions{flex-wrap:wrap}
.club .media-actions .fp-chip{gap:7px;min-height:42px}
.media-actions svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.9;stroke-linejoin:round}
.club .media-actions button[aria-pressed=true]{color:#ffabb6;background:#43232c;border-color:#774052}
.media-actions button[aria-pressed=true] svg{fill:currentColor}
.club .fp-room .media-compose input[name=body]{min-width:0;margin:0;font:15px system-ui;scroll-margin:110px}
.club .media-social .media-compose{margin-top:14px}
.club .media-compose button{background:#c5f467;color:#121610;height:48px}
.media-comment{align-items:flex-start;margin-top:17px;font-size:14px}
.media-comment>.club-face{width:32px;height:32px}
.media-comment>div{flex:1;min-width:0;white-space:pre-wrap}
.media-comment a{font-weight:700}
.media-comment button{padding:4px 0;background:none;color:#f5a5a5;border:0;cursor:pointer}
.media-social details{margin-top:14px}
@media(max-width:450px){.club .media-actions .fp-chip{font-size:13px;padding:8px}.media-actions{gap:6px}}
.club .club-grid{display:flex;flex-direction:column;gap:22px}
.club .club-side{order:2;width:100%;display:block}
.club .club-side .club-tools{display:flex;align-items:center;gap:10px 24px;flex-wrap:wrap;padding:16px 20px}
.club .club-tools h2,.club .club-tools a{margin:0;padding:0;border:0}
.club .club-tools a{color:#c6ccbF}
.club .club-tools a:hover{color:var(--lime)}
.photo-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}
.club .fp-room .photo-grid .club-post{min-width:0;padding:0;margin:0;overflow:hidden;border-radius:14px;display:flex;flex-direction:column}
.photo-grid .club-row{padding:12px}
.photo-grid .club-face{width:34px;height:34px}
.photo-grid .club-user{font-size:14px}
.club .fp-room .photo-grid .photo-preview{display:block;position:relative;overflow:hidden;aspect-ratio:4/3;width:100%;background:#090909}
.photo-grid .photo-preview :is(video,img){display:block;width:100%;height:100%;object-fit:cover;pointer-events:none}
.photo-preview span{position:absolute;bottom:10px;left:10px;color:white;background:#101010cf;font-size:12px;padding:4px 10px;border-radius:14px}
.photo-grid h3{margin:10px 12px;font-size:14px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.club .fp-room .photo-grid .club-post>.media-social{margin-top:auto;padding:6px}
.photo-grid .media-actions{gap:4px;display:grid;grid-template-columns:1fr 1.25fr}
.club .photo-grid .media-actions .fp-chip{width:100%;padding:5px 2px;background:transparent;border:0;font-size:13px;gap:5px;white-space:nowrap}
.club .photo-grid .media-actions .fp-chip:hover{background:#293024;color:var(--lime)}
.club .photo-grid .media-actions button[aria-pressed=true]{color:#ffabb6}
.photo-pages{display:flex;justify-content:center;align-items:center;gap:22px;margin-top:24px}
.single-post{max-width:740px;margin:auto}
.single-post .media-compose input{scroll-margin-top:120px}
@media(min-width:1120px){.photo-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}}
@media(max-width:850px){.photo-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
@media(max-width:580px){
.photo-grid .club-row{padding:9px}
.photo-grid .club-user{font-size:12px;gap:6px}
.photo-grid .club-face{width:26px;height:26px}
.photo-grid .club-user small{font-size:10px}
.photo-grid h3{font-size:12px;margin:8px}
.photo-grid .media-actions svg{display:none}
.club .photo-grid .media-actions .fp-chip{font-size:11px;padding:0;min-height:36px}
.club .fp-room .photo-grid .club-post>.media-social{padding:2px}
.club .fp-room .photo-grid .photo-preview{aspect-ratio:1}
}
@media(max-width:355px){.photo-grid{grid-template-columns:1fr}}
</style>
<?php if($mediaNote):?><p id="notice" role="alert"><?=fpH($mediaNote)?></p><?php endif;
if(!$mediaReady && $is_admin)echo '<p role="alert">Could not initialize fp_media_reactions. Check CREATE privileges and the users and progress_photos table engines.</p>';
if($single):?><p><a href="?pg=<?=$pg?>#tile-<?=$single?>">← Back to photos</a></p><?php endif;?>
<?php if(!$posts):?>
<div class="club-blank"><?php if($single||$pg>1):?><h3>Post or page unavailable</h3><a href="community.php">Show recent photos</a><?php else:?><h3>No shared posts yet</h3><a href="gallery.php">Open my gallery →</a><?php endif;?></div>
<?php else:?>
<div id="photos" class="<?=$single?'single-post':'photo-grid'?>">
<?php foreach($posts as $post):
$pid=(int)$post['id'];
$details='?pg='.$pg.'&amp;post='.$pid;
$url='media.php?id='.(int)$post['id'];
$video=in_array(strtolower(pathinfo($post['image_path'],PATHINFO_EXTENSION)),['mp4','webm','mov'],true);
?>
<section class="club-post" id="tile-<?=$pid?>"><div class="club-row">
<a class="club-user" href="view_athlete.php?id=<?=(int)$post['user_id']?>"><?=clubAvatar($post)?><span><?=fpH($post['username'])?><small><?=fpH(date('M j, Y',strtotime($post['date_uploaded'])))?></small></span></a>
<?php if($is_admin && $single):?><form method="post"><?=fpToken()?><button class="fp-chip" name="remove_post" value="<?=(int)$post['id']?>" data-ask="Remove this post from the community? The original stays in the member’s gallery.">Hide post</button></form><?php endif;?></div>
<?php if(!$single):?>
<a class="photo-preview" href="<?=$details?>#tile-<?=$pid?>" aria-label="View full post by <?=fpH($post['username'])?>">
<?php if($video):?><video muted playsinline preload="metadata" src="<?=$url?>#t=0.1"></video><span>▶ Video</span>
<?php else:?><img loading="lazy" decoding="async" alt="<?=fpH($post['caption']?:'Progress photo')?>" src="<?=$url?>&amp;preview=1"><?php endif;?></a>
<?php elseif($video):?><video preload="metadata" controls playsinline src="<?=$url?>"></video>
<?php else:?><button class="club-zoom" type="button" aria-label="Enlarge photo"><img loading="lazy" alt="<?=fpH($post['caption']?:'Progress photo')?>" src="<?=$url?>"></button><?php endif;?>
<h3><?=fpH($post['caption'])?></h3>
<?php if($single && !empty($post['experience'])):?><p><?=nl2br(fpH($post['experience']))?></p><?php endif;?><?php $pid=(int)$post['id'];$summary=$totals[$pid]??['likes'=>0,'replies'=>0,'mine'=>0];$mine=(bool)$summary['mine']; ?>
<div class="media-social" id="actions-<?=$pid?>">
<?php if($mediaReady):?>
<div class="media-actions">
<form method="post"><?=fpToken()?><input type="hidden" name="photo_id" value="<?=$pid?>">
<button class="fp-chip" name="media_action" value="<?=$mine?'unlike':'like'?>" aria-pressed="<?=$mine?'true':'false'?>" <?=$restricted?'disabled':''?>>
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21 3.8 13C-2 6 6 0 12 6c6-6 14 0 8.2 7Z"/></svg>
<?=$mine?'Unlike':'Like'?> · <?=(int)$summary['likes']?></button></form>
<a class="fp-chip" href="<?=$single?'':$details?>#reply-<?=$pid?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11a9 9 0 0 1-13 8l-5 2 1.5-5A9 9 0 1 1 21 11Z"/></svg>Comment · <?=(int)$summary['replies']?></a>
</div>
<?php if($single):?><?php if(!$restricted):?>
<form method="post" class="media-compose"><?=fpToken()?><input type="hidden" name="photo_id" value="<?=$pid?>">
<input id="reply-<?=$pid?>" name="body" aria-label="Add a comment" placeholder="Add a comment…" maxlength="300" required autocomplete="off">
<button class="fp-chip" name="media_action" value="comment">Post</button></form>
<?php else:?><p id="reply-<?=$pid?>">Reactions are disabled for this restricted account.</p><?php endif;?>
<?php $comments=$threads[$pid]??[];foreach($comments as $i=>$c):?>
<?php if($i===3):?><details><summary>Show <?=count($comments)-3?> older comments</summary><?php endif;?>
<article class="media-comment"><?=clubAvatar($c)?><div><a href="view_athlete.php?id=<?=(int)$c['uid']?>"><?=fpH($c['username'])?></a> <small><?=fpH(date('M j, g:i a',strtotime($c['posted'])))?></small><div><?=fpH($c['body'])?></div></div>
<?php if($is_admin||(int)$c['uid']===$user_id):?>
<form method="post" data-ask="Remove this comment?"><?=fpToken()?><input type="hidden" name="photo_id" value="<?=$pid?>"><input type="hidden" name="comment_id" value="<?=(int)$c['id']?>"><button name="media_action" value="remove">Remove</button></form>
<?php endif;?></article>
<?php endforeach;if(count($comments)>3):?></details><?php endif;?>
<?php endif;?><?php else:?><p>Likes and comments are temporarily unavailable.</p><?php endif;?>
</div></section>

<?php endforeach;?></div>
<?php if(!$single && ($pg>1||$more)):?>
<nav class="photo-pages" aria-label="Photo pages">
<?php if($pg>1):?><a href="?pg=<?=$pg-1?>#photos">← Newer</a><?php endif;?>
<span>Page <?=$pg?></span>
<?php if($more):?><a href="?pg=<?=$pg+1?>#photos">Older →</a><?php endif;?></nav>
<?php endif;endif;?>
<dialog id="club-lightbox" aria-label="Progress photo"><form method="dialog"><button class="fp-chip">Close</button></form><img alt=""></dialog>
<script>
const lightbox=document.querySelector('#club-lightbox');
document.querySelectorAll('.club-zoom').forEach(button=>button.onclick=()=>{
const image=lightbox.querySelector('img');
image.src=button.firstElementChild.src;image.alt=button.firstElementChild.alt;lightbox.showModal();
});
lightbox.onclick=e=>{if(e.target===lightbox)lightbox.close()};
</script>
<?php clubEnd();?>
