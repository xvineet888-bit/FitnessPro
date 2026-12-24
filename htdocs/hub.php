<?php
require_once __DIR__.'/config.php';
$me=fpMe();
if(!$me){header('Location: login.php');exit;}
$admin=$_SESSION['role']==='admin';
$tabs=['feed'=>'Achievements','following'=>'Following','mine'=>'Milestones','news'=>'Notifications','blocked'=>'Blocked members'];
if($admin)$tabs['queue']='Reports & feedback';
$tab=is_string($_GET['tab']??null)?$_GET['tab']:'feed';
if($tab==='privacy')$tab='blocked';
if(!isset($tabs[$tab]) && $tab!=='report')$tab='feed';
$private=(bool)(fpOne('SELECT hidden FROM fp_preferences WHERE uid=?',$me)['hidden']??0);
$badges=fpBadges($me);
function backHub($page,$msg=''){
    $_SESSION['hub_msg']=$msg;
    header('Location: hub.php?tab='.$page,true,303);exit;
}
if($mutation){
    $op=fpPost('op');$id=(int)fpPost('target');$body=fpPost('body');
    $_SESSION['hub_times']=array_values(array_filter($_SESSION['hub_times']??[],fn($t)=>$t>time()-60));
    if(count($_SESSION['hub_times'])>=35)backHub('feed','Please wait a minute before trying again.');
    $_SESSION['hub_times'][]=time();
    if($op==='read'){fpQ('UPDATE fp_notifications SET seen=1 WHERE uid=?',$me);backHub('news');}
    if($op==='share' && !$private && isset($badges[$body]) && $badges[$body][0]>=$badges[$body][1]){
        fpQ('INSERT IGNORE INTO fp_posts(uid,badge) VALUES(?,?)',$me,$body);backHub('feed','Achievement shared.');
    }
    if($op==='unblock'||$op==='unfollow'){
        fpQ('DELETE FROM fp_links WHERE actor=? AND target=? AND kind=?',$me,$id,substr($op,2));
        backHub($op==='unblock'?'blocked':'following');
    }
    if(in_array($op,['report','follow','block'],true) && $id!==$me && fpAllowed($id)){
        if($op==='report' && $body!=='' && strlen($body)<=4000){
            fpQ("INSERT INTO fp_tickets(uid,target,category,body) VALUES(?,?,'Report',?)",$me,$id,$body);
            backHub('feed','Report sent to the admin team.');
        }
        if($op==='block'){
            fpQ("INSERT IGNORE INTO fp_links(actor,target,kind) VALUES(?,?,'block')",$me,$id);
            fpQ("DELETE FROM fp_links WHERE kind='follow' AND ((actor=? AND target=?) OR (target=? AND actor=?))",$me,$id,$me,$id);
            backHub('blocked','Member blocked.');
        }
        if($op==='follow' && !$private){
            if(fpQ("INSERT IGNORE INTO fp_links(actor,target,kind) VALUES(?,?,'follow')",$me,$id)->affected_rows)fpNotice($id,'followed you');
            backHub('following');
        }
    }
    if($admin && $op==='close'){
        $ticket=fpOne('SELECT target FROM fp_tickets WHERE id=?',$id);
        if($ticket && fpQ('UPDATE fp_tickets SET closed=1 WHERE id=? AND closed=0',$id)->affected_rows)
            fpQ("INSERT INTO admin_activity_logs(admin_id,action_type,target_user_id,details) VALUES(?,'Ticket',?,?)",$me,$ticket['target']??$me,"Closed ticket #$id");
        backHub('queue');
    }
    if($op==='remove'||$op==='erase'){
        $table=$op==='remove'?'fp_posts':'fp_reactions';
        $item=fpOne("SELECT uid FROM $table WHERE id=?",$id);
        if($item && ($admin || (int)$item['uid']===$me)){
            fpQ("DELETE FROM $table WHERE id=?",$id);
            if($admin)fpQ("INSERT INTO admin_activity_logs(admin_id,action_type,target_user_id,details) VALUES(?,'Moderation',?,?)",$me,$item['uid'],"Removed $table #$id");
            backHub('feed');
        }
    }
    if(in_array($op,['like','unlike','comment'],true) && !$private){
        $post=fpOne('SELECT uid FROM fp_posts WHERE id=?',$id);
        if($post && fpAllowed($post['uid'])){
            if($op==='like' && fpQ('INSERT IGNORE INTO fp_reactions(post,uid,liked) VALUES(?,?,1)',$id,$me)->affected_rows)fpNotice($post['uid'],'liked your achievement',$id);
            if($op==='unlike')fpQ('DELETE FROM fp_reactions WHERE post=? AND uid=? AND liked=1',$id,$me);
            if($op==='comment' && $body!=='' && strlen($body)<=1200){
                fpQ('INSERT INTO fp_reactions(post,uid,body) VALUES(?,?,?)',$id,$me,$body);
                fpNotice($post['uid'],'commented on your achievement',$id);
            }
            backHub('feed#post-'.$id);
        }
    }
    backHub('feed','Action unavailable. Check the entry length or contact support.');
}
$visible='u.is_banned=0 AND '.fpVisible('u.id');
require __DIR__.'/community-layout.php';
clubStart($tab);
?><p role="status"><?=fpH($_SESSION['hub_msg']??'')?></p><?php unset($_SESSION['hub_msg']);?>
<?php if($tab==='blocked'):?>
<h2>Blocked members</h2><p>Blocking also stops direct messages. Unblocking restores access to previous conversations.</p>
<?php foreach(fpRows("SELECT u.id,u.username FROM users u JOIN fp_links l ON u.id=l.target WHERE l.actor=? AND l.kind='block'",$me) as $r):?>
<section><?=fpH($r['username'])?> <?=fpAction('unblock',$r['id'],'Unblock')?></section><?php endforeach;?>
<?php elseif($tab==='mine'):?>
<p><a href="skill_tree.php">View training levels →</a> · Earn milestones by logging workouts. Choose Share achievement to publish one.</p>
<?php foreach($badges as $title=>[$v,$goal]):?>
<section><h2><?=$title?></h2><progress max="<?=$goal?>" value="<?=min($v,$goal)?>"></progress> <?=(int)$v?> / <?=$goal?>
<?php if($v>=$goal):?> · Earned
<?php $shared=fpOne('SELECT id FROM fp_posts WHERE uid=? AND badge=?',$me,$title);
if($shared):echo fpAction('remove',$shared['id'],'Stop sharing','Remove this post and its comments?');
elseif(!$private):?><form method="post"><?=fpToken()?><input type="hidden" name="body" value="<?=$title?>"><button class="fp-chip" name="op" value="share">Share achievement</button></form><?php endif;endif;?></section><?php endforeach;?>
<?php elseif($tab==='report'): $id=(int)($_GET['id']??0);if(!fpAllowed($id))exit('Member unavailable.');?>
<section><h2>Report member #<?=$id?></h2><form method="post"><?=fpToken()?><input type="hidden" name="target" value="<?=$id?>"><textarea required name="body" maxlength="1000" placeholder="What happened? Include the post or comment number."></textarea><button class="fp-chip" name="op" value="report">Send report</button></form></section>
<?php elseif($tab==='queue' && $admin):?>

<?php $tickets=fpRows('SELECT * FROM fp_tickets WHERE closed=0 ORDER BY id LIMIT 100');if(!$tickets)echo '<div class="club-blank"><strong>✓</strong><h3>All caught up</h3><p>New reports, bug submissions and feedback will appear here.</p></div>';
foreach($tickets as $r):?><section><strong>#<?=$r['id']?> · <?=fpH($r['category'])?></strong> · <?=fpH($r['posted'])?><p>From #<?=$r['uid']?> <?=fpH($r['email'])?> <?php if($r['target']):?> · Member #<?=$r['target']?><?php endif;?></p><p><?=nl2br(fpH($r['body']))?></p><?=fpAction('close',$r['id'],'Resolve','Close ticket?')?></section><?php endforeach;?>
<?php elseif($tab==='news'):?>
<?=fpAction('read',0,'Mark all read')?><div id="fp-notices">
<?php $list=fpRows("SELECT n.*,u.username FROM fp_notifications n JOIN users u ON u.id=n.actor WHERE n.uid=? AND $visible ORDER BY n.id DESC LIMIT 80",$me);
if(!$list)echo '<p>No notifications yet.</p>';foreach($list as $r):?>
<section><?=$r['seen']?'':'● '?><a href="<?=$r['post']?'?tab=feed&amp;post='.$r['post']:'view_athlete.php?id='.$r['actor']?>"><?=fpH($r['username'].' '.$r['event_name'])?></a> · <?=fpH($r['posted'])?></section><?php endforeach;?></div>
<?php else:
$filter='';
if($tab==='following'){
    $filter=" AND EXISTS (SELECT 1 FROM fp_links l WHERE l.actor=$me AND l.target=p.uid AND l.kind='follow')";
    $friends=fpRows("SELECT u.id,u.username,u.current_streak,u.profile_pic FROM fp_links l JOIN users u ON u.id=l.target WHERE l.actor=? AND l.kind='follow' AND $visible ORDER BY u.username",$me);
    ?>
    <div class="club-title"><h2>Following <small><?=count($friends)?></small></h2><a href="roster.php">Find members ↗</a></div>
    <div class="club-list">
    <?php foreach($friends as $r):?>
    <div class="club-row"><a class="club-user" href="view_athlete.php?id=<?=(int)$r['id']?>"><?=clubAvatar($r)?><span><?=fpH($r['username'])?><small><?=$r['current_streak']>0?(int)$r['current_streak'].' day streak':'View profile'?></small></span></a>
    <?php if(!$private):?><a class="club-dm" href="nexus_sync.php?id=<?=(int)$r['id']?>">Message</a><?php endif;?>
    <?=fpAction('unfollow',$r['id'],'Unfollow','Unfollow this member?')?></div>
    <?php endforeach;?></div><h2>Recent achievements</h2>
    <?php
}
if(isset($_GET['post']))$filter.=' AND p.id='.(int)$_GET['post'];
if($private)echo '<p>This profile is restricted. Contact support for help.</p>';
$page=max(0,min(100000,(int)($_GET['page']??0)));
$posts=fpRows("SELECT p.*,u.username,u.profile_pic FROM fp_posts p JOIN users u ON u.id=p.uid WHERE $visible $filter ORDER BY p.id DESC LIMIT 15 OFFSET ".($page*15));
if(!$posts && $tab==='following')echo '<div class="club-blank"><h3>'.($friends?'No new achievements yet':'Find your training partners').'</h3><p>When someone you follow shares an achievement, you’ll see it here.</p><a href="roster.php">Browse members →</a></div>';
elseif(!$posts)echo '<p>No achievements shared yet.</p>';
foreach($posts as $p):$id=(int)$p['id'];
$l=fpOne("SELECT COUNT(*) n,MAX(r.uid=?) mine FROM fp_reactions r JOIN users u ON u.id=r.uid WHERE r.post=? AND r.liked=1 AND $visible",$me,$id);?>
<section id="post-<?=$id?>"><small>#<?=$id?> · <?=fpH($p['posted'])?></small>
<a class="club-user" href="view_athlete.php?id=<?=(int)$p['uid']?>"><?=clubAvatar($p)?><span><?=fpH($p['username'])?><small>Shared an achievement</small></span></a><h2 class="club-win"><?=fpH($p['badge'])?></h2>
<?php if($p['uid']!=$me):?><details><summary>Member options</summary><?=fpMember($p['uid'])?></details><?php endif;
if($admin||$p['uid']==$me)echo fpAction('remove',$id,'Remove post','Remove this achievement post?');
echo $private?$l['n'].' likes':fpAction($l['mine']?'unlike':'like',$id,($l['mine']?'Unlike':'Like').' · '.$l['n']);
foreach(fpRows("SELECT r.*,u.username FROM fp_reactions r JOIN users u ON u.id=r.uid WHERE r.post=? AND r.liked IS NULL AND $visible ORDER BY r.id DESC LIMIT 40",$id) as $c):?>
<div><small>#<?=$c['id']?></small> <a href="view_athlete.php?id=<?=$c['uid']?>"><?=fpH($c['username'])?></a> · <?=fpH($c['body'])?> <?=($admin||$c['uid']==$me)?fpAction('erase',$c['id'],'Remove','Remove this comment?'):''?></div><?php endforeach;?>
<?php if(!$private):?><form method="post"><?=fpToken()?><input type="hidden" name="target" value="<?=$id?>"><input name="body" required maxlength="300" aria-label="Comment" placeholder="Add a comment"><button class="fp-chip" name="op" value="comment">Comment</button></form><?php endif;?></section>
<?php endforeach;if(count($posts)===15):?><a href="?tab=<?=$tab?>&amp;page=<?=$page+1?>">Older posts →</a><?php endif;endif;?>
<?php clubEnd();?>
