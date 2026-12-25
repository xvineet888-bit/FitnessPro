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
 * 2. FETCH TARGET ATHLETE DATA
 */
if (!isset($_GET['id'])) {
    header("Location: roster.php");
    exit();
}

$target_id = (int)$_GET['id'];
if(!fpAllowed($target_id)){http_response_code(404);exit('Member unavailable.');}

// Redirect to personal profile if viewing self
if ($target_id == $user_id) {
    header("Location: profile.php");
    exit();
}

// Get Athlete Identity
$sql_u = "SELECT username, profile_pic, goal, current_streak, age, height FROM users WHERE id='$target_id' AND is_banned=0";
$res_u = mysqli_query($conn, $sql_u);
$athlete = mysqli_fetch_assoc($res_u);

if (!$athlete) {
    die("<div style='background:#030712; color:white; height:100vh; display:flex; justify-content:center; align-items:center; font-family:sans-serif;'>
            <div style='text-align:center; padding: 30px; border: 1px solid rgba(255,255,255,0.1); border-radius: 20px; background: rgba(255,255,255,0.02);'>
                <h1 style='color:#ff4757; font-size: 1.5rem; letter-spacing:1px;'>PROFILE UNAVAILABLE</h1>
                <p style='color:#64748b; margin-bottom:20px;'>This member profile is unavailable or restricted.</p>
                <a href='roster.php' style='color:#00f0ff; text-decoration:none; font-weight:900; text-transform:uppercase; font-size:0.8rem;'>Return to Members</a>
            </div>
         </div>");
}

// Fetch only PUBLIC transformations (is_public = 1)
$gallery_res = mysqli_query($conn, "SELECT * FROM progress_photos WHERE user_id='$target_id' AND is_public=1 ORDER BY date_uploaded DESC");

// Fetch session count for performance metrics
$workout_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts WHERE user_id='$target_id'"))['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($athlete['username']); ?> | Profile</title>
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
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: var(--text-main); 
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 0% 100%, rgba(121,169,45, 0.03) 0%, transparent 40%);
            padding-bottom: 120px; 
        }

        .container { max-width: 900px; margin: 0 auto; padding: 20px; }

        .back-nav { 
            color: var(--text-dim); 
            text-decoration: none; 
            font-weight: 800; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            margin-bottom: 25px; 
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
        }
        .back-nav:hover { color: white; transform: translateX(-5px); }

        /* --- PROFILE HEADER --- */
        .profile-header {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 35px;
            padding: 45px;
            display: flex;
            gap: 40px;
            align-items: center;
            backdrop-filter: blur(25px);
            margin-bottom: 30px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
        }
        @media (max-width: 650px) { .profile-header { flex-direction: column; text-align: center; padding: 30px; } }

        .avatar-main { 
            width: 140px; 
            height: 140px; 
            border-radius: 40px; 
            border: 4px solid var(--brand); 
            object-fit: cover; 
            box-shadow: 0 0 30px var(--brand-glow);
            background: #000;
        }
        
        .athlete-details h1 { font-size: 2.2rem; font-weight: 900; margin-bottom: 5px; letter-spacing: -1px; }
        .athlete-status { color: var(--brand); font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2.5px; display: block; margin-bottom: 15px; }
        
        .streak-pill { 
            background: rgba(241,196,15, 0.1); 
            color: #f1c40f; 
            padding: 8px 20px; 
            border-radius: 50px; 
            font-size: 0.75rem; 
            font-weight: 900; 
            border: 1px solid rgba(241,196,15, 0.3); 
            display: inline-flex; 
            align-items: center; 
            gap: 8px;
        }

        /* --- STATS GRID --- */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 40px; }
        .stat-box { 
            background: rgba(255,255,255,0.02); 
            padding: 22px; 
            border-radius: 24px; 
            border: 1px solid var(--border); 
            text-align: center; 
            transition: 0.3s;
        }
        .stat-val { display: block; font-family: 'JetBrains Mono', monospace; font-size: 1.6rem; font-weight: 800; color: white; margin-bottom: 4px; }
        .stat-lbl { font-size: 0.6rem; color: var(--text-dim); text-transform: uppercase; font-weight: 800; letter-spacing: 1.5px; }

        /* --- VAULT SECTION --- */
        .section-label { 
            font-size: 0.9rem; 
            font-weight: 900; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            color: var(--text-dim); 
            margin-bottom: 25px; 
            display: flex; 
            align-items: center; 
            gap: 15px; 
        }
        .section-label::after { content: ""; flex: 1; height: 1px; background: var(--border); }

        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; }
        .gallery-card { 
            background: #000; 
            border-radius: 28px; 
            overflow: hidden; 
            border: 1px solid var(--border); 
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
            position: relative; 
        }
        .gallery-card:hover { border-color: var(--brand); transform: scale(1.03); }
        .gallery-img { width: 100%; height: 380px; object-fit: cover; opacity: 0.85; transition: 0.5s; }
        .gallery-card:hover .gallery-img { opacity: 1; }
        
        .gallery-overlay { 
            position: absolute; 
            bottom: 0; width: 100%; 
            padding: 25px; 
            background: linear-gradient(transparent, rgba(0,0,0,0.95)); 
        }
        .gallery-caption { font-weight: 800; font-size: 1rem; display: block; color: white; }
        .gallery-date { font-size: 0.65rem; color: var(--brand); font-weight: 800; text-transform: uppercase; }

        /* --- ACTION DOCK --- */
        .action-dock { 
            position: fixed; 
            bottom: 35px; 
            left: 50%; 
            transform: translateX(-50%); 
            width: 92%; 
            max-width: 500px; 
            z-index: 1000; 
        }
        .btn-sync { 
            width: 100%; 
            background: var(--brand); 
            color: #101210; 
            padding: 20px; 
            border-radius: 24px; 
            font-weight: 900; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            cursor: pointer; 
            box-shadow: 0 20px 40px rgba(185,243,75, 0.3); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            gap: 15px; 
            text-decoration: none; 
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .btn-sync:hover { transform: translateY(-8px); background: white; box-shadow: 0 25px 50px rgba(255,255,255,0.2); }
        body.fp-workspace.fp-view_athlete {padding-bottom:135px!important}
        .gallery-img + .gallery-overlay {overflow-wrap:anywhere;pointer-events:none}
        video.gallery-img {object-fit:contain;background:#080808}
        video.gallery-img + .gallery-overlay {position:static;background:#181818;padding:14px}
        @media(max-width:760px){
            body.fp-workspace.fp-view_athlete {padding-bottom:calc(165px + env(safe-area-inset-bottom))!important}
            .action-dock {bottom:calc(72px + env(safe-area-inset-bottom))}
            .action-dock .btn-sync {padding:14px;box-sizing:border-box;font-size:14px}
            .gallery-grid {grid-template-columns:minmax(0,1fr)}
            .stats-grid {grid-template-columns:repeat(auto-fit,minmax(min(125px,100%),1fr));gap:10px}
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-view_athlete"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

<div class="container">
    <a href="roster.php" class="back-nav"><i class="fa-solid fa-chevron-left"></i> Member Directory</a>

    <!-- PROFILE HEADER -->
    <header class="profile-header">
        <img src="avatar.php?file=<?php echo ($athlete['profile_pic'] && $athlete['profile_pic'] !== 'default.png' ? $athlete['profile_pic'] : 'default.png'); ?>" 
             class="avatar-main" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
        <div class="athlete-details">
            <span class="athlete-status"><?php echo htmlspecialchars($athlete['goal'] ?: 'General Fitness'); ?></span>
            <h1><?php echo htmlspecialchars($athlete['username']); ?></h1><?=fpMember($target_id)?>
            <div class="streak-pill">
                <i class="fa-solid fa-fire"></i> 
                <?php echo (int)$athlete['current_streak']; ?> DAY STREAK
            </div>
        </div>
    </header>

    <!-- CORE METRICS -->
    <div class="stats-grid">
        <div class="stat-box">
            <span class="stat-val"><?php echo $workout_count; ?></span>
            <span class="stat-lbl">Session Logs</span>
        </div>
        <div class="stat-box">
            <span class="stat-val"><?php echo ($athlete['age'] ?: '--'); ?></span>
            <span class="stat-lbl">Athlete Age</span>
        </div>
        <div class="stat-box">
            <span class="stat-val"><?php echo ($athlete['height'] ?: '--'); ?></span>
            <span class="stat-lbl">Height (cm)</span>
        </div>
    </div>

    <!-- PUBLIC TRANSFORMATION VAULT -->
    <div class="section-label"><i class="fa-solid fa-camera"></i> Public Progress Photos</div>

    <div class="gallery-grid">
        <?php if (mysqli_num_rows($gallery_res) > 0): ?>
            <?php while($photo = mysqli_fetch_assoc($gallery_res)): ?>
                <div class="gallery-card">
                    <?php if (in_array(strtolower(pathinfo($photo['image_path'], PATHINFO_EXTENSION)), ['webm','mov','mp4'], true)): ?>
                    <video controls playsinline preload="metadata" class="gallery-img" src="media.php?id=<?=(int)$photo['id']?>"></video>
                    <?php else: ?>
                    <img alt="Shared progress photo" loading="lazy" src="media.php?id=<?php echo (int)$photo['id']; ?>" class="gallery-img" onerror="this.onerror=null;this.replaceWith(document.createTextNode('Photo unavailable'))">
                    <?php endif; ?>
                    <div class="gallery-overlay">
                        <span class="gallery-date"><?php echo date('F d, Y', strtotime($photo['date_uploaded'])); ?></span>
                        <span class="gallery-caption"><?php echo htmlspecialchars($photo['caption']); ?></span>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: var(--text-dim);">
                <i class="fa-solid fa-eye-slash fa-3x" style="opacity:0.2; margin-bottom:15px;"></i>
                <p>No public progress photos yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- COMMUNICATION LINK -->
<div class="action-dock">
    <a href="nexus_sync.php?id=<?php echo $target_id; ?>" class="btn-sync">
        <i class="fa-solid fa-comment"></i> Message
    </a>
</div>

</body>
</html>
