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

// --- DATABASE SAFETY CHECK ---
function tableExists($conn, $table) {
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    return ($res && mysqli_num_rows($res) > 0);
}

/**
 * 2. MUSCLE GROUP MAPPING
 * Maps common exercises to specific body parts for intelligence calculation
 */
$muscle_map = [
    'chest' => ['Bench Press', 'Incline DB Press', 'Fly', 'Pushups', 'Chest Press', 'Flat Bench Press', 'Pec Deck Fly', 'Weighted Pushups'],
    'back' => ['Deadlift', 'Lat Pulldown', 'Cable Row', 'Barbell Row', 'Pullups', 'Face Pulls', 'Bent Over Row', 'Rack Pulls'],
    'legs' => ['Squat', 'Leg Press', 'Lunges', 'RDL', 'Goblet Squats', 'Leg Extension', 'Hamstring Curls', 'Back Squat', 'Calf Raise', 'Front Squat'],
    'shoulders' => ['Overhead Press', 'Lateral Raise', 'Shoulder Press', 'Front Raise', 'Military Press'],
    'arms' => ['Bicep Curls', 'Tricep Pushdowns', 'Skullcrushers', 'Hammer Curls', 'Barbell Curl', 'Rope Pushdown', 'Overhead Tricep Extension'],
    'core' => ['Plank', 'Crunches', 'Leg Raises', 'Hanging Leg Raises', 'Cable Crunches']
];

$recovery_data = [];

if (tableExists($conn, 'workouts')) {
    foreach ($muscle_map as $muscle => $exercises) {
        // Convert exercise list to SQL string
        $ex_list = "'" . implode("','", $exercises) . "'";
        
        // REFINED QUERY: Removed 'body_part' to prevent SQL errors
        $sql = "SELECT date_logged FROM workouts 
                WHERE user_id = '$user_id' 
                AND exercise_name IN ($ex_list)
                ORDER BY date_logged DESC LIMIT 1";
        
        $res = mysqli_query($conn, $sql);
        
        // SAFETY CHECK: Only process if query was successful
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $last_workout = strtotime($row['date_logged']);
            $hours_since = (time() - $last_workout) / 3600;
            
            if ($hours_since < 24) {
                $status = 'critical'; $percent = 30; $color = '#ff4757';
            } elseif ($hours_since < 48) {
                $status = 'repair'; $percent = 70; $color = '#f1c40f';
            } else {
                $status = 'ready'; $percent = 100; $color = '#2ecc71';
            }
            $recovery_data[$muscle] = ['percent' => $percent, 'status' => $status, 'color' => $color, 'hours' => round($hours_since)];
        } else {
            // Default if never trained or query failed
            $recovery_data[$muscle] = ['percent' => 100, 'status' => 'ready', 'color' => '#2ecc71', 'hours' => 999];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Recovery | FitnessPro</title>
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
            --danger: #ff4757;
            --warning: #f1c40f;
            --success: #2ecc71;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 50%);
            padding-bottom: 60px;
        }

        .container { width: 100%; max-width: 1000px; margin: 0 auto; padding: 20px; }

        /* --- HEADER --- */
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); text-transform: uppercase; letter-spacing: 2px; font-size: 0.75rem; margin-top: 5px; }

        /* --- MAIN LAYOUT --- */
        .recovery-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            align-items: center;
        }

        @media (max-width: 800px) {
            .recovery-grid { grid-template-columns: 1fr; }
        }

        /* --- TACTICAL BODY MAP --- */
        .body-map-container {
            position: relative;
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--border);
            border-radius: 40px;
            padding: 40px;
            display: flex;
            justify-content: center;
            backdrop-filter: blur(20px);
        }

        .body-svg {
            height: 500px;
            width: auto;
            filter: drop-shadow(0 0 10px rgba(0,0,0,0.5));
        }

        /* Body Part Styling */
        .muscle-part { 
            fill: #202520; 
            stroke: var(--border); 
            stroke-width: 0.5; 
            transition: 1s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Pulse Animation for Critical Parts */
        @keyframes muscle-pulse {
            0% { filter: brightness(1) drop-shadow(0 0 2px var(--danger)); }
            50% { filter: brightness(1.5) drop-shadow(0 0 15px var(--danger)); }
            100% { filter: brightness(1) drop-shadow(0 0 2px var(--danger)); }
        }
        .status-critical { animation: muscle-pulse 2s infinite; }

        /* --- STATUS LIST --- */
        .status-panel {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .muscle-card {
            background: var(--card);
            border: 1px solid var(--border);
            padding: 20px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            transition: 0.3s;
        }
        .muscle-card:hover { transform: translateX(10px); border-color: var(--brand); }

        .progress-ring {
            width: 50px; height: 50px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-family: 'JetBrains Mono'; font-size: 0.75rem; font-weight: 800;
            border: 4px solid #202520;
            position: relative;
        }

        .muscle-info { flex: 1; }
        .muscle-info h3 { font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
        .muscle-info p { font-size: 0.7rem; color: var(--text-dim); font-weight: 600; }

        .status-label { 
            font-size: 0.6rem; 
            padding: 4px 10px; 
            border-radius: 50px; 
            font-weight: 900; 
            text-transform: uppercase;
        }

        /* --- RECOMMENDATIONS --- */
        .command-center {
            grid-column: 1 / -1;
            background: linear-gradient(90deg, rgba(185,243,75, 0.05), transparent);
            border: 1px solid var(--border);
            padding: 30px;
            border-radius: 30px;
            margin-top: 20px;
        }
        .command-title { 
            font-size: 0.8rem; font-weight: 900; color: var(--brand); 
            text-transform: uppercase; letter-spacing: 3px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }

        .advice-box {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        .advice-item { border-left: 3px solid var(--brand); padding-left: 15px; }
        .advice-item h4 { font-size: 0.85rem; margin-bottom: 5px; }
        .advice-item p { font-size: 0.75rem; color: var(--text-dim); }

        .back-btn {
            display: block; width: fit-content; margin: 40px auto; 
            color: var(--text-dim); text-decoration: none; font-weight: 800; 
            text-transform: uppercase; font-size: 0.7rem; letter-spacing: 2px;
            padding: 10px 25px; border: 1px solid var(--border); border-radius: 40px;
            transition: 0.3s;
        }
        .back-btn:hover { border-color: var(--brand); color: var(--brand); }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-recovery"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        
        <div class="header">
            <h1>Recovery <span>Tracker</span></h1>
            <p>Monitor muscle recovery and daily habits</p>
        </div>

        <div class="recovery-grid">
            
            <!-- BODY MAP VISUALIZER -->
            <div class="body-map-container">
                <svg class="body-svg" viewBox="0 0 200 500" xmlns="http://www.w3.org/2000/svg">
                    <!-- Head -->
                    <circle cx="100" cy="40" r="25" class="muscle-part" />
                    <!-- Chest -->
                    <path d="M70 70 L130 70 L135 140 L65 140 Z" class="muscle-part" style="fill: <?php echo $recovery_data['chest']['color'] ?? '#1e293b'; ?>;" />
                    <!-- Shoulders (L/R) -->
                    <circle cx="60" cy="85" r="12" class="muscle-part" style="fill: <?php echo $recovery_data['shoulders']['color'] ?? '#1e293b'; ?>;" />
                    <circle cx="140" cy="85" r="12" class="muscle-part" style="fill: <?php echo $recovery_data['shoulders']['color'] ?? '#1e293b'; ?>;" />
                    <!-- Arms (L/R) -->
                    <rect x="45" y="100" width="15" height="100" rx="7" class="muscle-part" style="fill: <?php echo $recovery_data['arms']['color'] ?? '#1e293b'; ?>;" />
                    <rect x="140" y="100" width="15" height="100" rx="7" class="muscle-part" style="fill: <?php echo $recovery_data['arms']['color'] ?? '#1e293b'; ?>;" />
                    <!-- Abs / Core -->
                    <rect x="75" y="145" width="50" height="70" rx="5" class="muscle-part" style="fill: <?php echo $recovery_data['core']['color'] ?? '#1e293b'; ?>;" />
                    <!-- Legs (L/R) -->
                    <path d="M70 220 L95 220 L90 450 L65 450 Z" class="muscle-part" style="fill: <?php echo $recovery_data['legs']['color'] ?? '#1e293b'; ?>;" />
                    <path d="M105 220 L130 220 L135 450 L110 450 Z" class="muscle-part" style="fill: <?php echo $recovery_data['legs']['color'] ?? '#1e293b'; ?>;" />
                </svg>
            </div>

            <!-- STATUS LIST -->
            <div class="status-panel">
                <?php foreach($recovery_data as $muscle => $data): ?>
                <div class="muscle-card">
                    <div class="progress-ring" style="border-color: <?php echo $data['color']; ?>; color: <?php echo $data['color']; ?>;">
                        <?php echo $data['percent']; ?>%
                    </div>
                    <div class="muscle-info">
                        <h3><?php echo ucfirst($muscle); ?></h3>
                        <p>Last Activity: <?php echo ($data['hours'] > 500) ? 'None Detected' : $data['hours'].'h ago'; ?></p>
                    </div>
                    <span class="status-label" style="background: <?php echo $data['color']; ?>22; color: <?php echo $data['color']; ?>;">
                        <?php echo $data['status']; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- COMMAND CENTER -->
            <div class="command-center">
                <div class="command-title"><i class="fa-solid fa-tower-broadcast"></i> Recovery Recommendations</div>
                <div class="advice-box">
                    <div class="advice-item">
                        <h4>Hydration</h4>
                        <p>Fluid levels direct recovery speed. Aim for 4L today.</p>
                    </div>
                    <div class="advice-item">
                        <h4>Protein Synthesis</h4>
                        <p>Ensure 20g+ protein every 3-4 hours for tissue repair.</p>
                    </div>
                    <div class="advice-item">
                        <h4>Sleep</h4>
                        <p>Deep sleep is where the CNS resets. Prioritize 8 hours.</p>
                    </div>
                    <?php if($recovery_data['legs']['status'] == 'ready'): ?>
                    <div class="advice-item" style="border-color: var(--success);">
                        <h4>Training Readiness</h4>
                        <p>Lower body systems are green. Prime for heavy load.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        
    </div>

</body>
</html>
