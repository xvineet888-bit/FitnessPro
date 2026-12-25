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

$user_id = (int)$_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

// --- 2. FETCH PRs ---
// Finds the MAX weight for each exercise and captures the date it occurred.
$sql = "SELECT w.exercise_name, w.weight AS max_weight, MIN(w.date_logged) AS date_logged
        FROM workouts w
        JOIN (SELECT exercise_name, MAX(weight) AS best FROM workouts
              WHERE user_id='$user_id' GROUP BY exercise_name) peaks
          ON peaks.exercise_name=w.exercise_name AND peaks.best=w.weight
        WHERE w.user_id='$user_id'
        GROUP BY w.exercise_name, w.weight
        ORDER BY max_weight DESC, w.exercise_name ASC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Personal Records | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #f1c40f; 
            --brand-glow: rgba(241,196,15, 0.4);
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
                radial-gradient(circle at 50% 0%, rgba(241,196,15, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(185,243,75, 0.03) 0%, transparent 50%);
            padding: 40px 20px;
            overflow-x: hidden;
        }

        .container { width: 100%; max-width: 1000px; margin: 0 auto; }

        /* --- HEADER (As requested) --- */
        .header { text-align: center; margin-bottom: 60px; }
        .header h1 { font-size: 2.5rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; margin: 0; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); font-size: 1rem; margin-top: 5px; font-weight: 500; }

        /* --- PR GRID --- */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .pr-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 35px 25px;
            text-align: center;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(20px);
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        }

        .pr-card:hover {
            transform: translateY(-8px);
            border-color: var(--brand);
            box-shadow: 0 20px 40px rgba(241,196,15, 0.15);
        }

        /* Decorative Background Icon */
        .icon-bg {
            position: absolute;
            top: -15px;
            right: -15px;
            font-size: 6rem;
            color: rgba(255,255,255, 0.02);
            transform: rotate(15deg);
            pointer-events: none;
            z-index: 0;
        }

        .trophy-icon {
            font-size: 2.2rem;
            color: var(--brand);
            margin-bottom: 20px;
            filter: drop-shadow(0 0 10px var(--brand-glow));
            z-index: 1;
            position: relative;
        }

        .ex-name { 
            font-size: 0.75rem; 
            font-weight: 800; 
            color: var(--text-dim); 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            margin-bottom: 5px;
            z-index: 1;
            position: relative;
        }

        .pr-weight { 
            font-family: 'JetBrains Mono', monospace;
            font-size: 3rem; 
            font-weight: 800; 
            color: white; 
            margin: 5px 0;
            z-index: 1;
            position: relative;
        }
        .pr-weight span { font-size: 1.1rem; color: var(--text-dim); font-weight: 500; }

        .pr-date { 
            font-size: 0.7rem; 
            color: var(--brand); 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            margin-top: 15px;
            display: block;
            z-index: 1;
            position: relative;
        }

        /* --- EMPTY STATE --- */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 80px 40px;
            background: rgba(255,255,255,0.02);
            border: 2px dashed var(--border);
            border-radius: 30px;
            color: var(--text-dim);
        }
        .empty-state h2 { color: white; margin-bottom: 10px; font-weight: 800; }

        .back-btn { 
            display: block; 
            text-align: center; 
            margin-top: 60px; 
            color: var(--text-dim); 
            text-decoration: none; 
            font-weight: 800; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            letter-spacing: 2px;
            transition: 0.3s;
        }
        .back-btn:hover { color: white; letter-spacing: 3px; }

        /* Animation for icons */
        @keyframes shine {
            0% { opacity: 0.5; }
            50% { opacity: 1; filter: drop-shadow(0 0 20px var(--brand)); }
            100% { opacity: 0.5; }
        }
        .pr-card:hover .trophy-icon {
            animation: shine 1.5s infinite;
        }

        /* Mobile Adjustments */
        @media (max-width: 600px) {
            .header h1 { font-size: 1.8rem; }
            .header p { font-size: 0.8rem; }
            .grid { grid-template-columns: 1fr; }
            .pr-weight { font-size: 2.5rem; }
            .pr-card { padding: 30px 20px; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-records"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1>Personal <span>Records</span></h1>
            <p>Archive of peak physical performance & all-time records.</p>
        </div>

        <div class="grid">
            <?php 
            if (mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)): 
            ?>
                <div class="pr-card">
                    <i class="fa-solid fa-dumbbell icon-bg"></i>
                    <div class="trophy-icon"><i class="fa-solid fa-trophy"></i></div>
                    <div class="ex-name"><?php echo htmlspecialchars($row['exercise_name']); ?></div>
                    <div class="pr-weight"><?php echo number_format($row['max_weight'], 1); ?> <span>KG</span></div>
                    <div class="pr-date">First achieved on <?php echo date('M d, Y', strtotime($row['date_logged'])); ?></div>
                </div>
            <?php 
                endwhile;
            } else {
                echo "<div class='empty-state'>
                        <i class='fa-solid fa-medal fa-3x' style='margin-bottom:20px; opacity:0.1;'></i>
                        <h2>No Records Yet</h2>
                        <p>Log workouts to start tracking your personal records.</p>
                      </div>";
            }
            ?>
        </div>

        
    </div>

</body>
</html>
