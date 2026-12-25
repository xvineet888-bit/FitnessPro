<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. ACCESS CONTROL
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

/**
 * 2. FETCH ACTIVE CONVERSATIONS
 * Identifies unique contacts by finding the latest message signal
 * in both directions and joining with user identity data.
 */
$sql_convs = "SELECT 
                u.id as contact_id, 
                u.username, 
                u.profile_pic, 
                u.last_seen,
                m.message,
                (SELECT COUNT(*) FROM messages ut WHERE ut.sender_id=u.id AND ut.receiver_id='$user_id' AND ut.is_read=0) AS unread_count, 
                m.created_at, 
                m.is_read, 
                m.sender_id
              FROM users u
              INNER JOIN (
                  SELECT MAX(id) as max_id, 
                  CASE WHEN sender_id = '$user_id' THEN receiver_id ELSE sender_id END as contact_person
                  FROM messages
                  WHERE sender_id = '$user_id' OR receiver_id = '$user_id'
                  GROUP BY contact_person
              ) as last_msg ON u.id = last_msg.contact_person
              INNER JOIN messages m ON m.id = last_msg.max_id
              WHERE NOT EXISTS (SELECT 1 FROM fp_preferences WHERE uid='$user_id' AND hidden=1) AND u.is_banned=0 AND ".fpVisible('u.id')." ORDER BY m.created_at DESC,m.id DESC";

$conversations = mysqli_query($conn, $sql_convs);

/**
 * HELPER: Determine if contact node is currently active
 */
function isLive($last_seen) {
    return (strtotime($last_seen) > strtotime("-3 minutes"));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inbox | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --bg: #101210; 
            --card: rgba(27,32,27, 0.85); 
            --border: rgba(255,255,255, 0.08); 
            --text-main: #f8fafc;
            --text-dim: #9ca89b;
            --unread: #ff4757;
            --success: #2ed573;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: var(--text-main); 
            min-height: 100vh;
            background-image: radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 50%);
            padding: 20px;
        }

        .container { max-width: 800px; margin: 0 auto; padding-top: 20px; }

        /* --- HEADER --- */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding: 0 10px;
        }
        .page-header h1 { font-size: 2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .page-header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        
        .back-hub { color: var(--text-dim); text-decoration: none; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; transition: 0.3s; }
        .back-hub:hover { color: white; transform: translateX(-5px); }

        /* --- CONVERSATION FEED --- */
        .conv-list { display: flex; flex-direction: column; gap: 15px; }

        .conv-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            text-decoration: none;
            color: inherit;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }
        .conv-card:hover { 
            transform: translateX(10px); 
            border-color: var(--brand); 
            background: rgba(255,255,255, 0.03);
            box-shadow: 0 15px 30px rgba(0,0,0,0.3);
        }

        /* Unread Signal Strip */
        .unread-indicator {
            position: absolute;
            left: 0; top: 0; height: 100%; width: 4px;
            background: var(--unread);
            box-shadow: 0 0 15px var(--unread);
        }

        .avatar-wrap { position: relative; flex-shrink: 0; }
        .avatar { width: 60px; height: 60px; border-radius: 18px; object-fit: cover; border: 2px solid var(--border); transition: 0.3s; background: #000; }
        .conv-card:hover .avatar { border-color: var(--brand); transform: scale(1.05); }
        
        /* Node Status Dot */
        .live-dot { position: absolute; bottom: -2px; right: -2px; width: 14px; height: 14px; background: var(--success); border-radius: 50%; border: 3px solid #101210; box-shadow: 0 0 10px var(--success); }

        .conv-info { flex: 1; min-width: 0; }
        .conv-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
        .contact-name { font-weight: 800; font-size: 1.05rem; color: white; letter-spacing: -0.3px; }
        .msg-time { font-family: 'JetBrains Mono', monospace; font-size: 0.65rem; color: var(--text-dim); font-weight: 700; }

        .msg-preview { 
            font-size: 0.85rem; 
            color: var(--text-dim); 
            white-space: nowrap; 
            overflow: hidden; 
            text-overflow: ellipsis; 
            display: block;
        }
        .unread-text { color: white; font-weight: 700; }

        .out-signal { color: var(--brand); font-size: 0.7rem; margin-right: 5px; opacity: 0.8; }

        /* --- EMPTY STATE --- */
        .empty-inbox {
            text-align: center;
            padding: 120px 20px;
            color: var(--text-dim);
        }
        .empty-inbox i { opacity: 0.1; margin-bottom: 25px; }
        .btn-discovery {
            display: inline-block;
            margin-top: 30px;
            padding: 14px 35px;
            background: var(--brand);
            color: #101210;
            text-decoration: none;
            border-radius: 16px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .btn-discovery:hover { background: white; transform: translateY(-5px); box-shadow: 0 10px 20px var(--brand-glow); }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><style>
body.fp-inbox>.container{max-width:800px!important}
.fp-inbox .page-header{margin-bottom:18px;padding:0;flex-wrap:wrap;gap:10px}
.fp-inbox .page-header h1{text-transform:none;font-size:32px}
.fp-inbox .new-chat,.fp-inbox .count{background:#c5f467;color:#131512;border-radius:20px;padding:10px 15px;text-decoration:none;font-weight:700;font-size:14px}
.fp-inbox .count{font-size:12px;min-width:25px;padding:4px;text-align:center}
#filter{width:100%;color:white;background:#191b19;border:1px solid #333632;border-radius:15px;padding:13px 16px;font-size:16px}
#filters{display:flex;gap:6px;flex-wrap:wrap;padding:14px 0}
#filters button,.pin{color:#c7cec1;background:#252824;border:none;padding:9px 14px;border-radius:20px;font-size:13px;cursor:pointer}
#filters button[aria-pressed=true],.pin[aria-pressed=true]{color:#c5f467;background:#324122}
.fp-inbox .conv-list{gap:8px}.chat-line{display:flex;align-items:center;gap:4px;border:1px solid #30342e;background:#191b19;border-radius:17px;padding-right:10px}
.chat-line .conv-card{flex:1;min-width:0;border:none;padding:12px 10px 12px 16px;gap:14px;border-radius:16px;background:transparent}
.chat-line:hover{border-color:#78944c}.chat-line .conv-card:hover{transform:none}
.chat-line .contact-name{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}.chat-line .msg-time{white-space:nowrap}
.chat-line .conv-top{gap:8px}.chat-line .avatar{display:block;border-radius:50%;height:48px;width:48px}
.chat-line[hidden],.chat-line .count[hidden]{display:none}.pin{padding:8px;line-height:0}.pin svg{width:18px;height:18px}
#nothing,#inbox-status{color:#b3bcaf;text-align:center;margin:14px 0;font-size:14px}
@media(max-width:520px){.chat-line .conv-card{padding:11px 6px;gap:8px}.chat-line .contact-name{font-size:14px}.chat-line .avatar{height:39px;width:39px}.chat-line{padding-right:5px}.chat-line .msg-preview{font-size:12px}}
</style>
<link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-inbox"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

<div class="container">
    <header class="page-header">
        <h1>Messages</h1>
        <a class="new-chat" href="roster.php">＋ New chat</a>
    </header>
    <input type="search" id="filter" aria-label="Search conversations" placeholder="Search names and latest messages">
    <div id="filters"><button data-mode="all">All</button><button data-mode="unread">Unread</button><button data-mode="pinned">Pinned</button><button data-mode="archive">Archived</button></div>
    <p id="nothing" hidden>No conversations match this filter.</p>
    <p id="inbox-status" role="status"></p>
    <div class="conv-list">
        <?php if ($conversations && mysqli_num_rows($conversations) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($conversations)): 
                $is_unread = ((int)$row['unread_count']>0);
                $is_active = isLive($row['last_seen']);
                $pic = "avatar.php?file=" . ($row['profile_pic'] && $row['profile_pic'] !== 'default.png' ? $row['profile_pic'] : 'default.png');
                $is_mine = ($row['sender_id'] == $user_id);
            ?>
                <div class="chat-line" data-id="<?=(int)$row['contact_id']?>" data-count="<?=(int)$row['unread_count']?>">
                <a href="nexus_sync.php?id=<?=(int)$row['contact_id']?>" class="conv-card">
                    <div class="avatar-wrap">
                        <img src="<?=fpH($pic)?>" class="avatar" alt="">
                        <?php if($is_active): ?>
                            <div class="live-dot"></div>
                        <?php endif; ?>
                    </div>

                    <div class="conv-info">
                        <div class="conv-top">
                            <span class="contact-name"><?php echo htmlspecialchars($row['username']); ?></span>
                            <span class="msg-time">
                                <?php 
                                    $time = strtotime($row['created_at']);
                                    if(date('Y-m-d', $time) == date('Y-m-d')) {
                                        echo date('H:i', $time);
                                    } else {
                                        echo date('M d', $time);
                                    }
                                ?>
                            </span>
                        </div>
                        <span class="msg-preview <?php echo $is_unread ? 'unread-text' : ''; ?>">
                            <?php if($is_mine): ?>
                                <span class="out-signal"><?=$row['is_read']?'✓✓':'✓'?> You</span> 
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['message']); ?>
                        </span>
                    </div>
                    <?php if($is_unread):?><span class="count"><?=(int)$row['unread_count']?></span><?php endif;?>
                </a>
                <button class="pin" data-kind="pin" aria-label="Pin"><svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none"><path d="M6 3h12l-2 3v5l3 4H5l3-4V6zM12 15v7"/></svg></button>
                <button class="pin" data-kind="archive" aria-label="Archive"><svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" fill="none"><path d="M3 4h18v4H3zM5 8v12h14V8M9 12h6"/></svg></button>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-inbox">
                <i class="fa-solid fa-satellite-dish fa-5x"></i>
                <h2>No Messages Yet</h2>
                <p>Find a member to start a conversation.</p>
                <a href="roster.php" class="btn-discovery">Browse Members</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(()=>{
 const list=document.querySelector('.conv-list'),q=document.getElementById('filter'),status=document.getElementById('inbox-status');
 const key='fp-inbox:'+location.pathname+':<?=fpMe()?>';
 let prefs={pin:[],archive:[]},mode='all',loading=false,last=list.innerHTML;
 try{const st=JSON.parse(localStorage.getItem(key));if(Array.isArray(st?.pin)&&Array.isArray(st?.archive))prefs=st}catch{}
 function apply(){
    let visible=0;
    document.querySelectorAll('#filters button').forEach(b=>b.setAttribute('aria-pressed',String(mode===b.dataset.mode)));
    for(const line of list.querySelectorAll('.chat-line')){
        const id=line.dataset.id,pinned=prefs.pin.includes(id),archived=prefs.archive.includes(id);
        line.style.order=pinned?'-1':'0';
        line.hidden=archived!==(mode==='archive')||mode==='unread'&&line.dataset.count==='0'||mode==='pinned'&&!pinned||!line.textContent.toLowerCase().includes(q.value.trim().toLowerCase());
        if(!line.hidden)visible++;
        for(const b of line.querySelectorAll('button')){
           const active=b.dataset.kind==='pin'?pinned:archived;
           b.setAttribute('aria-pressed',String(active));b.title=(active?'Un':'')+b.dataset.kind+' chat on this device';
           b.setAttribute('aria-label',b.title+' · '+line.querySelector('.contact-name').textContent)
        }
    }
    document.getElementById('nothing').hidden=!!visible||!!list.querySelector('.empty-inbox');
 }
 list.onclick=e=>{
    const b=e.target.closest('button[data-kind]');if(!b)return;
    const id=b.closest('.chat-line').dataset.id,arr=prefs[b.dataset.kind],index=arr.indexOf(id);
    if(index<0)arr.push(id);else arr.splice(index,1);
    try{localStorage.setItem(key,JSON.stringify(prefs))}catch{status.textContent='Changes only apply to this visit.'}
    apply()
 };
 document.querySelectorAll('#filters button').forEach(b=>b.onclick=()=>{mode=b.dataset.mode;apply()});
 q.oninput=apply;apply();
 async function update(){
    if(document.hidden||loading||list.contains(document.activeElement))return;
    loading=true;
    try{
      const res=await fetch('inbox.php',{cache:'no-store'});
      if(res.redirected||!res.ok)throw Error();
      const frag=new DOMParser().parseFromString(await res.text(),'text/html').querySelector('.conv-list');
      if(!frag)throw Error();
      if(frag.innerHTML!==last&&!list.contains(document.activeElement)){last=frag.innerHTML;list.replaceChildren(...Array.from(frag.children));apply()}
      status.textContent=''
    }catch{status.textContent='Inbox unavailable. Check your sign-in or connection.'}
    finally{loading=false}
 }
 setInterval(update,12000);window.addEventListener('pageshow',e=>{if(e.persisted)update()});
})();
</script>
</body>
</html>
