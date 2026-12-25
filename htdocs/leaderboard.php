<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

// 1. Fetch Top Streaks
$sql_streaks = "SELECT username, profile_pic, current_streak 
                FROM users 
                WHERE current_streak > 0 AND is_banned=0 AND ".fpVisible('users.id')."  
                ORDER BY current_streak DESC 
                LIMIT 5";
$res_streaks = mysqli_query($conn, $sql_streaks);

// 2. Fetch Most Active Users (SQL JOIN + GROUP BY)
$sql_active = "SELECT u.username, u.profile_pic, COUNT(w.id) as total_workouts 
               FROM users u 
               JOIN workouts w ON u.id = w.user_id 
               WHERE u.is_banned=0 AND ".fpVisible('u.id')." GROUP BY u.id 
               ORDER BY total_workouts DESC 
               LIMIT 5";
$res_active = mysqli_query($conn, $sql_active);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Leaderboard | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --bg: #101210; 
            --card: rgba(27,32,27, 0.8); 
            --border: rgba(255,255,255, 0.08); 
            --text-dim: #9ca89b;
            --streak-color: #e74c3c;
            --gold: #f1c40f;
            --silver: #e0e0e0;
            --bronze: #cd7f32;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(121,169,45, 0.05) 0%, transparent 50%);
            padding: 40px 20px;
            overflow-x: hidden;
        }

        .container { width: 100%; max-width: 1000px; margin: 0 auto; }
        
        /* --- HEADER --- */
        .header { text-align: center; margin-bottom: 60px; }
        .header h1 { font-size: 3rem; font-weight: 900; text-transform: uppercase; letter-spacing: -2px; margin: 0; }
        .header h1 span { color: #f1c40f; text-shadow: 0 0 20px rgba(241,196,15, 0.3); }
        .header p { color: var(--text-dim); font-size: 1.1rem; margin-top: 10px; font-weight: 500; }

        /* --- LEADERBOARD GRID --- */
        .grid-leaderboards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 35px;
        }
        @media (max-width: 850px) { .grid-leaderboards { grid-template-columns: 1fr; } }

        .lb-card {
            background: var(--card);
            border-radius: 32px;
            padding: 35px 25px;
            border: 1px solid var(--border);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
            backdrop-filter: blur(20px);
            position: relative;
            overflow: hidden;
        }

        .lb-title {
            font-size: 1.3rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        /* --- USER ROW --- */
        .user-row {
            display: flex;
            align-items: center;
            background: rgba(255,255,255,0.03);
            margin-bottom: 15px;
            padding: 15px 20px;
            border-radius: 20px;
            border: 1px solid transparent;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .user-row:hover { 
            transform: translateX(8px) scale(1.02); 
            background: rgba(255,255,255, 0.07);
            border-color: rgba(255,255,255, 0.15);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }

        /* Rank Numbers & Medals */
        .rank-num { 
            font-family: 'JetBrains Mono', monospace; 
            font-size: 1.2rem; 
            font-weight: 800; 
            width: 45px; 
            color: var(--text-dim); 
        }
        
        /* Special Colors for Top 3 */
        .user-row:nth-child(2) .rank-num { color: var(--gold); text-shadow: 0 0 10px var(--gold); }
        .user-row:nth-child(3) .rank-num { color: var(--silver); text-shadow: 0 0 10px var(--silver); }
        .user-row:nth-child(4) .rank-num { color: var(--bronze); text-shadow: 0 0 10px var(--bronze); }

        .profile-img {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border);
            margin-right: 15px;
            background: #000;
            transition: 0.3s;
        }
        .user-row:hover .profile-img { border-color: var(--brand); }

        .info { flex: 1; min-width: 0; }
        .username { 
            font-weight: 800; 
            font-size: 1.1rem; 
            display: block; 
            color: white; 
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-val { 
            font-size: 0.9rem; 
            font-weight: 800; 
            margin-top: 2px;
            display: block;
        }

        .fire-text { color: var(--streak-color); }
        .muscle-text { color: #3498db; }

        /* --- FOOTER BUTTON --- */
        .back-btn {
            display: block;
            text-align: center;
            margin-top: 50px;
            padding: 15px 35px;
            background: #394239;
            color: white;
            text-decoration: none;
            border-radius: 40px;
            font-weight: 900;
            transition: 0.3s;
            width: fit-content;
            margin-left: auto;
            margin-right: auto;
            border: 1px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .back-btn:hover { 
            background: var(--brand); 
            color: #151815; 
            transform: translateY(-3px);
            box-shadow: 0 10px 20px var(--brand-glow);
        }

        @media (max-width: 600px) {
            .header h1 { font-size: 2.2rem; }
            .lb-card { padding: 25px 15px; border-radius: 24px; }
            .user-row { padding: 12px 15px; }
            .profile-img { width: 45px; height: 45px; }
            .username { font-size: 1rem; }
            .stat-val { font-size: 0.8rem; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-leaderboard"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1><i class="fa-solid fa-trophy"></i> Community <span>Leaderboard</span></h1>
            <p>Top performers in the FitnessPro community.</p>
        </div>

        <div class="grid-leaderboards">
            
            <!-- LIST 1: STREAKS -->
            <div class="lb-card" style="border-top: 4px solid var(--streak-color);">
                <div class="lb-title" style="color: var(--streak-color);">
                    <i class="fa-solid fa-fire"></i> Longest Streaks
                </div>
                
                <?php 
                $rank = 1;
                if ($res_streaks && mysqli_num_rows($res_streaks) > 0) {
                    while($row = mysqli_fetch_assoc($res_streaks)): 
                        $pic = "avatar.php?file=" . ($row['profile_pic'] && $row['profile_pic'] !== 'default.png' ? $row['profile_pic'] : 'default.png');
                ?>
                    <div class="user-row">
                        <div class="rank-num">#<?php echo $rank++; ?></div>
                        <img src="<?php echo $pic; ?>" class="profile-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                        <div class="info">
                            <span class="username"><?php echo htmlspecialchars($row['username']); ?></span>
                            <span class="stat-val fire-text"><?php echo $row['current_streak']; ?> Longest Streaks</span>
                        </div>
                    </div>
                <?php 
                    endwhile; 
                } else {
                    echo "<p style='text-align:center; color:var(--text-dim); padding: 20px;'>No streaks yet.</p>";
                }
                ?>
            </div>

            <!-- LIST 2: MOST ACTIVE -->
            <div class="lb-card" style="border-top: 4px solid #3498db;">
                <div class="lb-title" style="color: #3498db;">
                    <i class="fa-solid fa-dumbbell"></i> Most Dedicated
                </div>

                <?php 
                $rank = 1;
                if ($res_active && mysqli_num_rows($res_active) > 0) {
                    while($row = mysqli_fetch_assoc($res_active)): 
                        $pic = "avatar.php?file=" . ($row['profile_pic'] && $row['profile_pic'] !== 'default.png' ? $row['profile_pic'] : 'default.png');
                ?>
                    <div class="user-row">
                        <div class="rank-num">#<?php echo $rank++; ?></div>
                        <img src="<?php echo $pic; ?>" class="profile-img" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                        <div class="info">
                            <span class="username"><?php echo htmlspecialchars($row['username']); ?></span>
                            <span class="stat-val muscle-text"><?php echo $row['total_workouts']; ?> Workouts Logged</span>
                        </div>
                    </div>
                <?php 
                    endwhile;
                } else {
                    echo "<p style='text-align:center; color:var(--text-dim); padding: 20px;'>No workouts logged yet.</p>";
                }
                ?>
            </div>

        </div>

        
    </div>

</body>
</html>
