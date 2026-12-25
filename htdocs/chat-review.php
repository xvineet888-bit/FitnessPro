<?php
require_once __DIR__.'/security_session.php';
require_once __DIR__.'/config.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
function crStop($code=403){http_response_code($code);exit('Review unavailable. Return to the admin panel and reopen the review.');}
if(!fpMe() || strtolower($_SESSION['role']??'')!=='admin')crStop();
set_exception_handler(function($e){crStop(503);});
function crLog($a,$b,$why,$event){
    $s=fpQ('INSERT INTO admin_activity_logs (admin_id,action_type,target_user_id,details) VALUES (?,?,?,?)',fpMe(),'chat_review',$a,"$event | #$a and #$b | $why");
    if($s->affected_rows!==1)crStop(503);
}
$reasons=['Abuse report','Safety concern','Support investigation'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    $a=(int)fpPost('a');$b=(int)fpPost('b');$why=fpPost('reason');
    if($a<1||$b<=$a||!in_array($why,$reasons,true)||!fpOne('SELECT id FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) LIMIT 1',$a,$b,$b,$a))crStop();
    crLog($a,$b,$why,'Opened');
    $key=bin2hex(random_bytes(16));
    $_SESSION['chat_review']=[$key,fpMe(),$a,$b,$why,time()+600];
    header("Location: chat-review.php?r=$key",true,303);exit;
}
if(!in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true))crStop(405);
$key=$_GET['r']??'';
if($key!==''||isset($_GET['mid'])||isset($_GET['before'])){
    [$token,$admin,$a,$b,$why,$until]=$_SESSION['chat_review']??array_fill(0,6,null);
    if($admin!==fpMe()||!is_string($key)||!hash_equals($token,$key)||time()>=$until)crStop();
    $pair="((m.sender_id=$a AND m.receiver_id=$b) OR (m.sender_id=$b AND m.receiver_id=$a))";
    if(isset($_GET['mid'])){
        $id=(int)$_GET['mid'];
        crLog($a,$b,$why,"Media #$id");
        session_write_close();
        $from=" FROM fp_chat_files f JOIN messages m ON m.id=f.message_id WHERE m.id=? AND $pair";
        $meta=fpOne("SELECT f.mime,OCTET_LENGTH(f.payload) AS bytes".$from,$id);
        if(!in_array($meta['mime']??'',['image/jpeg','image/webp','image/png','video/mp4','video/webm','audio/ogg','audio/webm','audio/mp4'],true))crStop(404);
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
    $before=max(0,(int)($_GET['before']??0));
    crLog($a,$b,$why,$before?"History before #$before":"Latest messages");
    $cut=$before?" AND m.id<$before":'';
    $rows=fpRows("SELECT m.id,m.message,m.created_at,u.username,f.mime,d.edited FROM messages m JOIN users u ON u.id=m.sender_id LEFT JOIN fp_chat_files f ON f.message_id=m.id LEFT JOIN fp_dm_details d ON d.message_id=m.id WHERE $pair $cut ORDER BY m.id DESC LIMIT 51");
    $more=count($rows)>50;
    $rows=array_reverse(array_slice($rows,0,50));
    $names=array_column(fpRows('SELECT username FROM users WHERE id IN (?,?)',$a,$b),'username');
}else{
    unset($_SESSION['chat_review']);
    $q=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,120):'';
    $page=max(0,min(1000000,(int)($_GET['page']??0)));
    $offset=30*$page;
    $threads=fpRows("SELECT t.*,x.username first_name,y.username second_name FROM (SELECT LEAST(sender_id,receiver_id) a,GREATEST(sender_id,receiver_id) b,MAX(id) latest FROM messages WHERE sender_id<>receiver_id GROUP BY LEAST(sender_id,receiver_id),GREATEST(sender_id,receiver_id)) t JOIN users x ON x.id=t.a JOIN users y ON y.id=t.b WHERE LOCATE(?,x.username)>0 OR LOCATE(?,y.username)>0 ORDER BY latest DESC LIMIT 31 OFFSET $offset",$q,$q);
}
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Chat review · FitnessPro</title>
<style>
*{box-sizing:border-box}body{margin:0 auto;padding:24px 16px;max-width:920px;background:#101110;color:#fafafa;font:16px/1.5 system-ui}a,b{color:#c5f467}a{text-decoration:none}a:hover{text-decoration:underline}small,p{color:#bbc0b6}h1{font-size:clamp(26px,5vw,44px);margin:18px 0 4px;line-height:1.15;letter-spacing:-.04em}form,nav{display:flex;align-items:center;gap:10px;flex-wrap:wrap}form,article{background:#191b19;border:1px solid #343634;border-radius:14px;padding:16px;margin:12px 0}strong,input{flex:1 1 200px;min-width:0}select,input,button{background:#242824;color:white;border:1px solid #464a46;border-radius:8px;font:inherit;padding:10px;max-width:100%}button{background:#c5f467;color:#101110;font-weight:700;cursor:pointer}button:hover{background:#e2ffac}article,form,h1{overflow-wrap:anywhere}article div{white-space:pre-wrap;margin:8px 0}img,video,audio{display:block;max-width:100%;max-height:42vh;margin:10px 0}#history{overflow:auto;height:62dvh;overflow-anchor:none;padding-right:6px}#older{width:100%;background:#272927;color:#c5f467}

body{background:radial-gradient(ellipse at 50% -200px,#26302166,transparent 40rem),#101110;color:#f3f5f0;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif}nav{padding:0 0 18px;border-bottom:1px solid #303530}h1{font-size:clamp(30px,4vw,46px);font-weight:800;letter-spacing:-.045em}article,form{border-radius:16px;border-color:#303530;background:#191b19}input,select,button{border-radius:10px}button:focus-visible,a:focus-visible,input:focus-visible,select:focus-visible{outline:2px solid #c5f467;outline-offset:3px}@media(max-width:600px){body{padding-inline:12px}form{gap:8px}form button{min-height:44px}}
</style><body>
<nav><a href="admin.php">← Admin panel</a> · Chat review</nav>
<?php if($key===''): ?>
<h1>Conversations</h1><p>Read-only moderation. Each review is logged. Choose a reason to open a conversation.</p>
<form method="get"><input type="search" name="q" placeholder="Search either username" aria-label="Username" value="<?=fpH($q)?>"><button>Search</button></form>
<?php if(!$threads)echo '<p>No conversations found.</p>';foreach(array_slice($threads,0,30) as $t): ?>
<form method="post"><?=fpToken()?><strong><?=fpH($t['first_name'])?> ↔ <?=fpH($t['second_name'])?></strong>
<input type="hidden" name="a" value="<?=(int)$t['a']?>"><input type="hidden" name="b" value="<?=(int)$t['b']?>">
<select required name="reason" aria-label="Review reason"><option value="">Select reason</option><?php foreach($reasons as $reason): ?><option><?=$reason?></option><?php endforeach?></select><button>Review</button></form>
<?php endforeach;foreach([-1=>'Previous',1=>'Next'] as $step=>$label): if($step<0?$page>0:count($threads)>30): ?>
<a href="?q=<?=rawurlencode($q)?>&amp;page=<?=$page+$step?>"><?=$label?></a>
<?php endif;endforeach;else: ?>
<h1><?=fpH(implode(' ↔ ',$names))?></h1>
<p>Read only · <?=fpH($why)?> · Review expires at <?=date('H:i',$until)?> IST · <a href="chat-review.php">Close review</a></p>
<section id="history" tabindex="0" aria-label="Messages">
<?php if($more): ?><button id="older" data-before="<?=(int)$rows[0]['id']?>">Load older messages</button><?php endif;
foreach($rows as $m): ?>
<article><b><?=fpH($m['username'])?></b> <small><?=fpH($m['created_at'])?> <?=$m['edited']?' · edited':''?></small><div><?=fpH($m['message'])?></div>
<?php if($m['mime']): ?><button data-kind="<?=fpH(explode('/',$m['mime'])[0])?>" data-mid="<?=(int)$m['id']?>">View <?=fpH(explode('/',$m['mime'])[0])?></button><?php endif?></article>
<?php endforeach?></section>
<script>
const box=document.querySelector('#history');
setTimeout(()=>{box.replaceChildren();location.replace('chat-review.php')},<?=max(0,$until-time())*1000?>);
box.scrollTop=box.scrollHeight;
let loading=false;
async function older(){
 const btn=document.querySelector('#older');
 if(!btn||loading)return;
 loading=true;
 try{
 const res=await fetch(location.pathname+location.search+'&before='+btn.dataset.before,{cache:'no-store'});
 const page=new DOMParser().parseFromString(await res.text(),'text/html').querySelector('#history');
 if(!res.ok||!page)throw Error();
 const h=box.scrollHeight,y=box.scrollTop;
 btn.replaceWith(...Array.from(page.children));
 box.scrollTop=y+box.scrollHeight-h;
 }catch{btn.textContent='Review unavailable. Reopen from the admin panel.'}
 finally{loading=false}
}
box.onscroll=()=>{if(box.scrollTop<35)older()};
box.onclick=e=>{
 const b=e.target;
 if(b.id==='older')return older();
 if(!b.dataset.mid)return;
 const tag={image:'img',audio:'audio',video:'video'}[b.dataset.kind];
 if(!tag)return;
 const el=document.createElement(tag);el.controls=true;el.alt='Chat attachment';
 el.src=location.pathname+location.search+'&mid='+b.dataset.mid;b.replaceWith(el);
};
</script><?php endif?></body></html>
