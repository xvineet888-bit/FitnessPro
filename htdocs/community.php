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
$is_admin = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

/**
 * 2. MODERATION LOGIC (ADMIN ONLY)
 */
if ($is_admin && isset($_POST['remove_post'])) {
    $post_id = (int)$_POST['remove_post'];
    // Revert is_public to 0 to remove from community but keep in user's vault
    $sql_mod = "UPDATE progress_photos SET is_public = 0 WHERE id = '$post_id'";
    if (mysqli_query($conn, $sql_mod)) {
        header("Location: community.php?msg=removed");
        exit();
    }
}

/**
 * 3. DATABASE FETCHING
 */
// Ensure we fetch the 'experience' column alongside user and photo data
$sql_community = "SELECT p.*, u.username, u.profile_pic, u.current_streak 
                  FROM progress_photos p 
                  JOIN users u ON p.user_id = u.id 
                  WHERE p.is_public = 1 
                  ORDER BY p.date_uploaded DESC";
$community_res = mysqli_query($conn, $sql_community);

$db_error = mysqli_error($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Athlete Community | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --danger: #ff4757; 
            --bg: #101210; 
            --card: rgba(27,32,27, 0.8); 
            --border: rgba(255,255,255, 0.1); 
            --text-main: #f8fafc;
            --text-dim: #a9b3a8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background-color: var(--bg); 
            color: var(--text-main); 
            min-height: 100vh;
            background-image: radial-gradient(circle at top right, rgba(185,243,75, 0.05), transparent);
            padding-bottom: 50px;
        }

        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }

        /* HEADER & NAVIGATION */
        .nav-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            background: rgba(21,24,21, 0.9); 
            backdrop-filter: blur(10px);
            padding: 15px 25px;
            border-radius: 20px;
            border: 1px solid var(--border);
            margin-bottom: 30px;
        }
        .nav-link { color: var(--brand); text-decoration: none; font-weight: bold; font-size: 0.9rem; }
        
        .page-header { text-align: center; margin: 40px 0; }
        .page-header h1 { font-size: 2.8rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .page-header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .page-header p { color: #a9b3a8; margin-top: 10px; font-weight: 600; }

        /* COMMUNITY GRID */
        .community-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }

        .post-card {
            background: var(--card);
            border-radius: 28px;
            overflow: hidden;
            border: 1px solid var(--border);
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(15px);
            position: relative;
            display: flex;
            flex-direction: column;
        }
        .post-card:hover { transform: translateY(-8px); border-color: var(--brand); box-shadow: 0 15px 40px rgba(185,243,75, 0.15); }

        /* AUTHOR IDENTITY */
        .post-author { padding: 18px 22px; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid var(--border); background: rgba(255,255,255,0.02); }
        .author-avatar { width: 45px; height: 45px; border-radius: 14px; border: 2px solid var(--brand); object-fit: cover; background: #000; }
        .author-name { font-weight: 800; font-size: 1rem; display: block; color: white; }
        .author-streak { font-size: 0.7rem; color: #f1c40f; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }

        /* MEDIA SECTION */
        .post-img-container { position: relative; width: 100%; height: 420px; cursor: pointer; background: #000; overflow: hidden; }
        .post-img { width: 100%; height: 100%; object-fit: cover; transition: 0.6s; }
        .post-card:hover .post-img { filter: brightness(1.1); transform: scale(1.05); }

        /* CAPTION & JOURNEY SECTION */
        .post-body { padding: 22px; flex-grow: 1; }
        .post-caption { font-size: 1.1rem; font-weight: 800; color: white; margin-bottom: 12px; letter-spacing: -0.5px; }
        
        .experience-label { font-size: 0.65rem; font-weight: 900; color: var(--brand); text-transform: uppercase; letter-spacing: 2px; margin-bottom: 8px; display: block; }
        .experience-text { 
            background: rgba(0,0,0,0.3); 
            border: 1px solid var(--border); 
            padding: 15px; 
            border-radius: 16px; 
            font-size: 0.9rem; 
            color: #cbd5e1; 
            line-height: 1.6; 
            font-style: italic;
            position: relative;
        }
        .experience-text::before { content: "\f10d"; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute; top: -10px; left: 15px; background: var(--card); padding: 0 5px; color: var(--brand); font-size: 0.8rem; font-style: normal; }

        .post-footer { display: flex; justify-content: space-between; padding: 0 22px 22px 22px; font-family: 'JetBrains Mono', monospace; font-size: 0.65rem; color: #929e91; font-weight: 700; text-transform: uppercase; }

        /* MODAL */
        #wallModal {
            display: none; position: fixed; z-index: 9999; inset: 0;
            background: rgba(0,0,0,0.95); backdrop-filter: blur(25px);
            justify-content: center; align-items: center; padding: 30px;
        }
        .modal-content { max-width: 95%; max-height: 90vh; border-radius: 15px; border: 2px solid var(--brand); box-shadow: 0 0 50px var(--brand); }
        .close-wall { position: absolute; top: 30px; right: 40px; font-size: 2.5rem; color: white; cursor: pointer; transition: 0.3s; }
        .close-wall:hover { color: var(--brand); transform: rotate(90deg); }

        /* ADMIN REMOVE */
        .admin-remove-btn {
            position: absolute; top: 85px; right: 15px; background: rgba(255,71,87, 0.9);
            color: white; width: 36px; height: 36px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            text-decoration: none; z-index: 10; opacity: 0; transition: 0.3s; border: 1px solid rgba(255,255,255,0.2);
        }
        .post-card:hover .admin-remove-btn { opacity: 1; }
        .admin-remove-btn:hover { background: var(--danger); transform: scale(1.1); box-shadow: 0 0 15px var(--danger); }

        .empty-wall { grid-column: 1/-1; text-align: center; padding: 100px; color: #394239; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
</head>
<body class="fp-cinema fp-workspace fp-community"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="dashboard.php">Home</a><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

<div class="container">
    <nav class="nav-header">
        <a href="dashboard.php" class="nav-link"><i class="fa-solid fa-arrow-left"></i> DASHBOARD</a>
        <a href="gallery.php" class="nav-link" style="color:white; font-weight:900;">MY PROGRESS PHOTOS</a>
    </nav>

    <div class="page-header">
        <h1>Athlete <span>Community</span></h1>
        <p>Share progress with the FitnessPro community.</p>
    </div>

    <?php if($db_error): ?>
        <div style="background:rgba(255,0,0,0.1); border:1px solid red; padding:20px; border-radius:15px; text-align:center; color:red; margin-bottom:30px;">
            <strong>Error:</strong> <?php echo $db_error; ?><br>
            <small>Run: ALTER TABLE progress_photos ADD COLUMN experience TEXT; in phpMyAdmin</small>
        </div>
    <?php endif; ?>

    <div class="community-grid">
        <?php if($community_res && mysqli_num_rows($community_res) > 0): ?>
            <?php while($post = mysqli_fetch_assoc($community_res)): 
                $img_url = "media.php?id=" . (int)$post['id'];
                $avatar_path = ($post['profile_pic'] && $post['profile_pic'] !== 'default.png') ? "avatar.php?file=" . $post['profile_pic'] : 'https://cdn-icons-png.flaticon.com/512/149/149071.png';
            ?>
            <div class="post-card">
                <!-- Poster Header -->
                <div class="post-author">
                    <img src="<?php echo $avatar_path; ?>" class="author-avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                    <div class="author-details">
                        <span class="author-name"><?php echo htmlspecialchars($post['username']); ?></span>
                        <span class="author-streak"><i class="fa-solid fa-fire"></i> <?php echo (int)$post['current_streak']; ?> DAY STREAK</span>
                    </div>
                </div>

                <!-- Admin Tool -->
                <?php if($is_admin): ?>
                    <form method="post" action="community.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="remove_post" value="<?php echo (int)$post['id']; ?>" 
                       class="admin-remove-btn" 
                       onclick="return confirm('Remove this transformation from the community wall?');">
                        <i class="fa-solid fa-eye-slash"></i>
                    </button></form>
                <?php endif; ?>

                <!-- Transformation Image -->
                <div class="post-img-container" onclick="openWall('<?php echo $img_url; ?>')">
                    <img src="<?php echo $img_url; ?>" class="post-img" onerror="this.src='https://via.placeholder.com/400x500?text=Athlete+Media'">
                </div>

                <!-- Post Body (Journey/Experience) -->
                <div class="post-body">
                    <div class="post-caption"><?php echo htmlspecialchars($post['caption']); ?></div>
                    
                    <?php if(!empty($post['experience'])): ?>
                        <span class="experience-label">Fitness Journey</span>
                        <div class="experience-text">
                            <?php echo nl2br(htmlspecialchars($post['experience'])); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="post-footer">
                    <span>Performance Log</span>
                    <span><?php echo date('M d, Y', strtotime($post['date_uploaded'])); ?></span>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-wall">
                <i class="fa-solid fa-people-group fa-4x" style="margin-bottom:20px; opacity:0.1;"></i>
                <h2>No Community Posts Yet</h2>
                <p>Share a progress photo to inspire others.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- FULL SCREEN MODAL -->
<div id="wallModal" onclick="closeWall()">
    <span class="close-wall">&times;</span>
    <img class="modal-content" id="wallFullImg">
</div>

<script>
    function openWall(src) {
        document.getElementById('wallFullImg').src = src;
        document.getElementById('wallModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeWall() {
        document.getElementById('wallModal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === "Escape") closeWall();
    });
</script>

</body>
</html>