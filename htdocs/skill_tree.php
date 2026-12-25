<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. ACCESS CONTROL & DATABASE SAFETY
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

function tableExists($conn, $table) {
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    return ($res && mysqli_num_rows($res) > 0);
}

/**
 * 2. CALCULATING YOUR REAL-LIFE STATS
 */

// A. POWER (How many different exercises you've mastered)
$power_count = 0;
if (tableExists($conn, 'workouts')) {
    $res = mysqli_query($conn, "SELECT COUNT(DISTINCT exercise_name) as total FROM workouts WHERE user_id = '$user_id'");
    if($res) $power_count = mysqli_fetch_assoc($res)['total'];
}
$power_lv = floor($power_count / 2); // Level up every 2 new exercises

// B. STAMINA (Total sets logged - your grinding capacity)
$stamina_count = 0;
if (tableExists($conn, 'workouts')) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts WHERE user_id = '$user_id'");
    if($res) $stamina_count = mysqli_fetch_assoc($res)['total'];
}
$stamina_lv = floor($stamina_count / 30); // Level up every 30 sets

// C. FUELING (Food and Water logs - your internal health)
$water = tableExists($conn, 'water_log') ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM water_log WHERE user_id = '$user_id'"))['total'] : 0;
$food = tableExists($conn, 'nutrition_log') ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM nutrition_log WHERE user_id = '$user_id'"))['total'] : 0;
$fuel_lv = floor(($water + $food) / 15); // Level up every 15 logs

// D. DISCIPLINE (Your current daily streak)
$res_user = mysqli_query($conn, "SELECT current_streak FROM users WHERE id = '$user_id'");
$streak = 0;
if($res_user && $row = mysqli_fetch_assoc($res_user)) {
    $streak = (int)$row['current_streak'];
}
$discipline_lv = floor($streak / 5); // Level up every 5 day streak

/**
 * 3. BEAST RANK EVALUATION
 */
$total_score = $power_lv + $stamina_lv + $fuel_lv + $discipline_lv;
$rank = "Gym Newbie";
$rank_color = "#94a3b8";

if ($total_score >= 5)  { $rank = "Consistent Grinder"; $rank_color = "#2ecc71"; }
if ($total_score >= 15) { $rank = "Local Legend"; $rank_color = "#f1c40f"; }
if ($total_score >= 30) { $rank = "Elite Athlete"; $rank_color = "#00f0ff"; }
if ($total_score >= 50) { $rank = "ABSOLUTE BEAST"; $rank_color = "#ff4757"; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Achievements | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800;900&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --bg: #101210; 
            --card: rgba(27,32,27, 0.9); 
            --border: rgba(255,255,255, 0.1); 
            --locked: #202520;
            --text-dim: #9ca89b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 20% 20%, rgba(185,243,75, 0.05) 0%, transparent 40%),
                radial-gradient(circle at 80% 80%, rgba(155,89,182, 0.05) 0%, transparent 40%);
            padding-bottom: 50px;
            overflow-x: hidden;
        }

        .container { width: 100%; max-width: 900px; margin: 0 auto; padding: 20px; }

        /* --- HEADER --- */
        .header { text-align: center; margin-bottom: 60px; position: relative; z-index: 10; }
        .header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1px; line-height: 1; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        
        .rank-badge {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 25px;
            border-radius: 50px;
            background: rgba(0,0,0,0.5);
            border: 2px solid <?php echo $rank_color; ?>;
            color: <?php echo $rank_color; ?>;
            font-weight: 900;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 0 0 20px <?php echo $rank_color; ?>44;
        }

        /* --- THE TREE VISUALIZER --- */
        .tree-container {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 40px;
            padding: 20px 0;
        }

        /* SVG Lines Background */
        .tree-svg {
            position: absolute;
            top: 0; left: 0;
            width: 100%; height: 100%;
            z-index: 1;
            pointer-events: none;
        }

        /* Central Hub */
        .hub {
            width: 100px; height: 100px;
            background: var(--brand);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; color: #000;
            box-shadow: 0 0 40px var(--brand-glow);
            z-index: 5;
            position: relative;
            border: 5px solid rgba(255,255,255,0.2);
            transition: 0.5s;
        }
        .hub:hover { transform: scale(1.1); box-shadow: 0 0 60px var(--brand-glow); }

        .branches-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            width: 100%;
            z-index: 5;
        }

        /* --- SKILL NODES --- */
        .skill-column { display: flex; flex-direction: column; gap: 20px; }
        
        .column-title {
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 3px;
            color: var(--text-dim);
            margin-bottom: 10px;
            text-align: center;
        }

        .node {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            position: relative;
        }

        .node-icon {
            width: 50px; height: 50px;
            background: var(--locked);
            border-radius: 15px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: var(--text-dim);
            transition: 0.4s;
        }

        .node-info h3 { font-size: 0.9rem; font-weight: 800; color: #a9b3a8; text-transform: uppercase; margin-bottom: 2px; }
        .node-info p { font-size: 0.65rem; color: #879486; font-weight: 600; }

        .lvl-badge {
            position: absolute;
            top: -10px; right: -10px;
            background: var(--locked);
            color: #9ca89b;
            font-family: 'JetBrains Mono';
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 0.7rem;
            font-weight: 800;
            border: 2px solid var(--bg);
        }

        /* Active Unlocked States */
        .node.active { border-color: var(--brand); background: rgba(185,243,75, 0.03); }
        .node.active .node-icon { background: var(--brand); color: #000; box-shadow: 0 0 15px var(--brand-glow); }
        .node.active .node-info h3 { color: white; }
        .node.active .node-info p { color: #a9b3a8; }
        .node.active .lvl-badge { background: var(--brand); color: #000; border-color: var(--brand); }

        .node:hover { transform: translateY(-5px) scale(1.02); border-color: var(--brand); }

        /* --- FOOTER BUTTON --- */
        .exit-btn {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            width: fit-content; margin: 40px auto;
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--border);
            color: #9ca89b;
            padding: 15px 35px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 800;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 2px;
            transition: 0.3s;
        }
        .exit-btn:hover { background: white; color: black; transform: scale(1.05); }

        @media (max-width: 700px) {
            .branches-grid { grid-template-columns: 1fr; }
            .header h1 { font-size: 1.8rem; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-skill_tree"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        
        <div class="header">
            <h1>Fitness <span>Achievements</span></h1><a class="fp-chip" href="hub.php?tab=mine">My milestones &amp; sharing</a>
            <div class="rank-badge"><?php echo $rank; ?></div>
        </div>

        <div class="tree-container">
            <!-- Central Hub -->
            <div class="hub">
                <i class="fa-solid fa-bolt"></i>
            </div>

            <div class="branches-grid">
                
                <!-- LEFT SIDE: PHYSICAL -->
                <div class="skill-column">
                    <div class="column-title">Training Achievements</div>

                    <!-- POWER NODE -->
                    <div class="node <?php echo ($power_lv >= 1) ? 'active' : ''; ?>">
                        <div class="node-icon"><i class="fa-solid fa-dumbbell"></i></div>
                        <div class="node-info">
                            <h3>Strength</h3>
                            <p>Level up by trying new exercises.</p>
                        </div>
                        <div class="lvl-pill lvl-badge">Lv <?php echo $power_lv; ?></div>
                    </div>

                    <!-- STAMINA NODE -->
                    <div class="node <?php echo ($stamina_lv >= 1) ? 'active' : ''; ?>">
                        <div class="node-icon"><i class="fa-solid fa-heart-pulse"></i></div>
                        <div class="node-info">
                            <h3>Endurance</h3>
                            <p>Level up by logging more total sets.</p>
                        </div>
                        <div class="lvl-pill lvl-badge">Lv <?php echo $stamina_lv; ?></div>
                    </div>
                </div>

                <!-- RIGHT SIDE: DISCIPLINE -->
                <div class="skill-column">
                    <div class="column-title">Healthy Habits</div>

                    <!-- FUELING NODE -->
                    <div class="node <?php echo ($fuel_lv >= 1) ? 'active' : ''; ?>">
                        <div class="node-icon"><i class="fa-solid fa-apple-whole"></i></div>
                        <div class="node-info">
                            <h3>Nutrition & Hydration</h3>
                            <p>Level up by logging food and water.</p>
                        </div>
                        <div class="lvl-pill lvl-badge">Lv <?php echo $fuel_lv; ?></div>
                    </div>

                    <!-- DISCIPLINE NODE -->
                    <div class="node <?php echo ($discipline_lv >= 1) ? 'active' : ''; ?>">
                        <div class="node-icon"><i class="fa-solid fa-calendar-check"></i></div>
                        <div class="node-info">
                            <h3>Habit</h3>
                            <p>Level up by keeping a daily streak.</p>
                        </div>
                        <div class="lvl-pill lvl-badge">Lv <?php echo $discipline_lv; ?></div>
                    </div>
                </div>

            </div>
        </div>

        
    </div>

</body>
</html>
