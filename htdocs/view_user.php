<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. SECURITY: ADMINS ONLY
 */
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$admin_id = $_SESSION['user_id'];
$res_admin = mysqli_query($conn, "SELECT role FROM users WHERE id='$admin_id'");
$admin_data = mysqli_fetch_assoc($res_admin);

if (!$admin_data || $admin_data['role'] !== 'admin') { 
    header("Location: dashboard.php"); 
    exit(); 
}

/**
 * 2. FETCH TARGET USER DATA
 */
if (!isset($_GET['id'])) { 
    header("Location: admin.php"); 
    exit(); 
}

$target_id = (int)$_GET['id'];

// Get User Profile
$sql_u = "SELECT * FROM users WHERE id='$target_id'";
$user = mysqli_fetch_assoc(mysqli_query($conn, $sql_u));
if (!$user) { 
    die("Target athlete not found in database."); 
}

// Fetch Gallery from 'progress_photos' table
$gallery_res = mysqli_query($conn, "SELECT * FROM progress_photos WHERE user_id='$target_id' ORDER BY id DESC");
$media_items = []; // Store for JS navigation

// Get Recent Stats
$workout_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts WHERE user_id='$target_id'"))['total'];
$meal_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM nutrition_log WHERE user_id='$target_id'"))['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inspecting: <?php echo htmlspecialchars($user['username']); ?> | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --brand: #b9f34b; --bg: #101210; --card: #1b201b; --border: rgba(255,255,255, 0.1); }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        
        body { background: var(--bg); color: white; padding: 40px; }
        .container { max-width: 1000px; margin: 0 auto; }
        
        /* Profile Header */
        .profile-header { display: flex; align-items: center; gap: 30px; background: var(--card); padding: 30px; border-radius: 24px; border: 1px solid var(--border); margin-bottom: 30px; }
        .profile-pic { width: 100px; height: 100px; border-radius: 50%; border: 3px solid var(--brand); object-fit: cover; }
        .stat-pill { background: rgba(185,243,75,0.1); color: var(--brand); padding: 5px 15px; border-radius: 30px; font-size: 0.75rem; font-weight: bold; }

        .section-title { font-size: 1.1rem; text-transform: uppercase; letter-spacing: 1px; color: var(--brand); margin: 40px 0 20px 0; border-bottom: 1px solid var(--border); padding-bottom: 10px; display: flex; align-items: center; gap: 10px; }
        
        /* THE VAULT (Gallery) */
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; }
        .gallery-item { 
            position: relative; border-radius: 15px; overflow: hidden; border: 1px solid var(--border); 
            height: 220px; background: #000; cursor: pointer; transition: 0.3s;
        }
        .gallery-item video, .gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s cubic-bezier(0.4, 0, 0.2, 1); }
        .gallery-item:hover img { transform: scale(1.1); filter: brightness(1.2); }
        
        .img-overlay { 
            position: absolute; inset: 0; background: linear-gradient(transparent, rgba(0,0,0,0.8)); 
            display: flex; flex-direction: column; justify-content: flex-end; padding: 12px; opacity: 0; transition: 0.3s;
        }
        .gallery-item:hover .img-overlay { opacity: 1; }
        .img-date { font-size: 0.65rem; color: var(--brand); font-weight: bold; }

        /* Stats Grid */
        .grid-info { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        @media (max-width: 600px) { .grid-info { grid-template-columns: 1fr; } }
        .info-box { background: var(--card); padding: 20px; border-radius: 15px; border: 1px solid var(--border); }
        .info-lbl { font-size: 0.65rem; color: #9ca89b; text-transform: uppercase; font-weight: bold; margin-bottom: 5px; }
        .info-val { font-size: 1.1rem; font-weight: 800; color: white; }

        /* FULL SCREEN IMAGE MODAL */
        #imgModal {
            display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.95); backdrop-filter: blur(10px); justify-content: center; align-items: center;
            flex-direction: column;
        }
        .modal-content { max-width: 90%; max-height: 80vh; border-radius: 10px; border: 2px solid var(--brand); box-shadow: 0 0 30px var(--brand); transition: 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .close-modal { position: absolute; top: 30px; right: 40px; color: #fff; font-size: 40px; font-weight: bold; cursor: pointer; transition: 0.3s; z-index: 10001; }
        .close-modal:hover { color: var(--brand); transform: scale(1.2); }
        #modalCaption { margin-top: 20px; color: #fff; font-size: 1.1rem; font-weight: bold; text-align: center; max-width: 80%; }

        /* Navigation Arrows */
        .nav-arrow {
            position: absolute; top: 50%; transform: translateY(-50%);
            background: rgba(255,255,255,0.05); color: white; border: 1px solid var(--border);
            width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: 0.3s; z-index: 10001; font-size: 1.5rem;
        }
        .nav-arrow:hover { background: var(--brand); color: #000; border-color: var(--brand); box-shadow: 0 0 20px var(--brand); }
        .arrow-left { left: 30px; }
        .arrow-right { right: 30px; }

        .back-btn { text-decoration: none; color: #9ca89b; font-weight: bold; display: inline-block; margin-bottom: 20px; transition: 0.3s; font-size: 0.9rem; }
        .back-btn:hover { color: white; }

        @media (max-width: 768px) {
            .nav-arrow { width: 45px; height: 45px; font-size: 1.2rem; }
            .arrow-left { left: 10px; }
            .arrow-right { right: 10px; }
        }
        #modalCaption{overflow-wrap:anywhere;max-height:12vh;overflow:auto}
        @media(max-width:600px){
          .profile-header{flex-direction:column;align-items:flex-start;overflow-wrap:anywhere;padding:16px}
          #imgModal .modal-content{max-height:60dvh}
          #imgModal .nav-arrow{top:12%;width:40px;height:40px}
          #imgModal .close-modal{top:0;right:10px}
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-view_user"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <a href="admin.php" class="back-btn"><i class="fa-solid fa-arrow-left"></i> RETURN TO MEMBERS</a>

        <div class="profile-header">
            <img src="avatar.php?file=<?php echo ($user['profile_pic'] && $user['profile_pic'] !== 'default.png') ? $user['profile_pic'] : 'default.png'; ?>" 
                 class="profile-pic" 
                 onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
            <div>
                <h1 style="font-size: 1.8rem; margin-bottom: 5px;"><?php echo htmlspecialchars($user['username']); ?></h1>
                <p style="color:#64748b; margin-bottom: 15px; font-size: 0.9rem;"><?php echo htmlspecialchars($user['email']); ?></p>
                <div style="display:flex; gap:10px;">
                    <span class="stat-pill"><?php echo strtoupper($user['role']); ?></span>
                    <span class="stat-pill" style="border-color: #f1c40f; color: #f1c40f;"><i class="fa-solid fa-fire"></i> <?php echo (int)$user['current_streak']; ?> DAY STREAK</span>
                </div>
            </div>
        </div>

        <div class="grid-info">
            <div class="info-box">
                <div class="info-lbl">Daily Calorie Target</div>
                <div class="info-val"><?php echo (int)$user['target_calories']; ?> kcal</div>
            </div>
            <div class="info-box">
                <div class="info-lbl">Training Volume</div>
                <div class="info-val"><?php echo $workout_count; ?> Recorded Sets</div>
            </div>
            <div class="info-box">
                <div class="info-lbl">Nutrition Logs</div>
                <div class="info-val"><?php echo $meal_count; ?> Logged Items</div>
            </div>
        </div>

        <!-- THE VAULT: Click any image to open -->
        <div class="section-title"><i class="fa-solid fa-camera"></i> Progress Photos</div>
        <div class="gallery-grid">
            <?php 
            $idx = 0;
            if (mysqli_num_rows($gallery_res) > 0): ?>
                <?php while($img = mysqli_fetch_assoc($gallery_res)): 
                    $full_path = "media.php?id=" . (int)$img['id'];
                    $caption = !empty($img['caption']) ? htmlspecialchars($img['caption']) : "Physique Update";
                    $date = date('M d, Y', strtotime($img['date_uploaded'] ?? $img['date_logged']));
                    
                    // Add to JS array for navigation
                    $video = in_array(strtolower(pathinfo($img['image_path'], PATHINFO_EXTENSION)), ['webm','mov','mp4'], true);
                    $media_items[] = ['src' => $full_path, 'video' => $video, 'caption' => html_entity_decode($caption, ENT_QUOTES, 'UTF-8') . " - " . $date];
                ?>
                    <div class="gallery-item" role="button" tabindex="0" aria-label="Open <?= $video ? 'video' : 'photo' ?>" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click()}" onclick="openImage(<?php echo $idx++; ?>)">
                        <?php if ($video): ?>
                        <video muted playsinline preload="metadata" src="<?= $full_path ?>"></video>
                        <span style="position:absolute;top:10px;left:10px;background:#111e;color:#c5f467;padding:6px;border-radius:6px;pointer-events:none">▶ Video</span>
                        <?php else: ?>
                        <img loading="lazy" alt="Progress photo" src="<?php echo $full_path; ?>" onerror="this.onerror=null;this.replaceWith(document.createTextNode('Photo unavailable'))">
                        <?php endif; ?>
                        <div class="img-overlay">
                            <span class="img-date"><?php echo $date; ?></span>
                            <span style="font-weight:bold; font-size:0.8rem;"><?php echo $caption; ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 60px; color: #222; border: 2px dashed #222; border-radius: 20px;">
                    <i class="fa-solid fa-images fa-3x" style="margin-bottom:15px;"></i>
                    <p style="font-weight:bold; color:#444;">No progress media found for this user.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="section-title"><i class="fa-solid fa-dna"></i> Fitness Profile</div>
        <div class="grid-info">
            <div class="info-box">
                <div class="info-lbl">Personal Details</div>
                <div class="info-val"><?php echo (int)$user['age'] ?: '--'; ?> Yrs / <?php echo ucfirst($user['gender'] ?: '--'); ?></div>
            </div>
            <div class="info-box">
                <div class="info-lbl">Height</div>
                <div class="info-val"><?php echo (float)$user['height'] ?: '--'; ?> cm</div>
            </div>
            <div class="info-box">
                <div class="info-lbl">Fitness Goal</div>
                <div class="info-val" style="color:var(--brand);"><?php echo htmlspecialchars($user['goal'] ?: 'Not Defined'); ?></div>
            </div>
        </div>
    </div>

    <!-- FULL SCREEN MODAL CONTAINER -->
    <div id="imgModal">
        <span class="close-modal" onclick="closeImage()">&times;</span>
        
        <!-- Navigation arrows -->
        <div class="nav-arrow arrow-left" onclick="changeImage(-1)"><i class="fa-solid fa-chevron-left"></i></div>
        <div class="nav-arrow arrow-right" onclick="changeImage(1)"><i class="fa-solid fa-chevron-right"></i></div>

        <img class="modal-content" id="expandedImg" alt="Progress photo">
        <video class="modal-content" id="expandedVideo" controls playsinline hidden></video>
        <div id="modalCaption"></div>
    </div>

    <script>
        const mediaItems = <?php echo json_encode($media_items); ?>;
        let currentIdx = 0;

        function openImage(index) {
            currentIdx = index;
            updateModal();
            document.getElementById("imgModal").style.display = "flex";
            document.body.style.overflow = "hidden"; // Prevent background scroll
        }

        function changeImage(step) {
            if (mediaItems.length === 0) return;
            currentIdx += step;

            // Looping logic
            if (currentIdx >= mediaItems.length) currentIdx = 0;
            if (currentIdx < 0) currentIdx = mediaItems.length - 1;

            updateModal();
        }

        function updateModal() {
            const item = mediaItems[currentIdx];
            const modalImg = document.getElementById("expandedImg");
            const captionText = document.getElementById("modalCaption");
            
            const video = document.getElementById('expandedVideo');
            video.pause();
            modalImg.hidden = item.video;
            video.hidden = !item.video;
            if (item.video) video.src = item.src;
            else modalImg.src = item.src;
            captionText.innerText = item.caption;
        }

        function closeImage() {
            document.getElementById('expandedVideo').pause();
            document.getElementById("imgModal").style.display = "none";
            document.body.style.overflow = "auto";
        }

        // Close on 'Esc' and Nav on Arrows
        document.addEventListener('keydown', function(event) {
            if (document.getElementById("imgModal").style.display === "flex") {
                if (event.key === "Escape") closeImage();
                if (event.key === "ArrowRight") changeImage(1);
                if (event.key === "ArrowLeft") changeImage(-1);
            }
        });

        // Close modal when clicking outside the image
        window.onclick = function(event) {
            const modal = document.getElementById("imgModal");
            if (event.target === modal) {
                closeImage();
            }
        };
    </script>

</body>
</html>
