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
              ORDER BY m.created_at DESC";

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
</head>
<body class="fp-cinema fp-workspace fp-inbox"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="dashboard.php">Home</a><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

<div class="container">
    <header class="page-header">
        <h1> <span>Inbox</span></h1>
        <a href="dashboard.php" class="back-hub"><i class="fa-solid fa-chevron-left"></i> Dashboard</a>
    </header>

    <div class="conv-list">
        <?php if ($conversations && mysqli_num_rows($conversations) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($conversations)): 
                $is_unread = ($row['is_read'] == 0 && $row['sender_id'] != $user_id);
                $is_active = isLive($row['last_seen']);
                $pic = "avatar.php?file=" . ($row['profile_pic'] && $row['profile_pic'] !== 'default.png' ? $row['profile_pic'] : 'default.png');
                $is_mine = ($row['sender_id'] == $user_id);
            ?>
                <!-- LINKED TO NEXUS_SYNC.PHP TO BYPASS 403 FILTERS -->
                <a href="nexus_sync.php?id=<?php echo $row['contact_id']; ?>" class="conv-card">
                    <?php if($is_unread): ?>
                        <div class="unread-indicator"></div>
                    <?php endif; ?>

                    <div class="avatar-wrap">
                        <img src="<?php echo $pic; ?>" class="avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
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
                                <i class="fa-solid fa-share out-signal"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row['message']); ?>
                        </span>
                    </div>
                </a>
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

</body>
</html>