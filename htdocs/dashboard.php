<?php
/**
 * INDESTRUCTIBLE DASHBOARD V4
 * Integrated Skill Tree & Tactical Cyan UI
 */
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. DIAGNOSTICS & ACCESS CONTROL
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

// --- HELPER: TABLE EXISTENCE CHECK (Prevents 500 Errors) ---
function tableExists($conn, $table) {
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    return (mysqli_num_rows($res) > 0);
}

// --- FETCH SYSTEM SETTINGS ---
$sys = [];
if (tableExists($conn, 'system_settings')) {
    $settings_query = mysqli_query($conn, "SELECT * FROM system_settings");
    while($s = mysqli_fetch_assoc($settings_query)) {
        $sys[$s['setting_name']] = $s['setting_value'];
    }
}
$broadcast = $sys['broadcast_msg'] ?? '';
$is_maintenance = $sys['maintenance_mode'] ?? '0';

// --- FETCH USER PROFILE DATA ---
$sql_user = "SELECT * FROM users WHERE id='$user_id'";
$res_user = mysqli_query($conn, $sql_user);
$user_data = mysqli_fetch_assoc($res_user);

$username = htmlspecialchars($user_data['username'] ?? 'Athlete');
$role = $user_data['role'] ?? 'user';
$streak_val = (int)($user_data['current_streak'] ?? 0);

// --- NEURAL EXPERIENCE (XP) ENGINE (Guarded) ---
$set_count = 0; $water_count = 0; $food_count = 0;
if (tableExists($conn, 'workouts')) {
    $set_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts WHERE user_id='$user_id'");
    $set_count = mysqli_fetch_assoc($set_count_res)['total'];
}
if (tableExists($conn, 'water_log')) {
    $water_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM water_log WHERE user_id='$user_id'");
    $water_count = mysqli_fetch_assoc($water_count_res)['total'];
}
if (tableExists($conn, 'nutrition_log')) {
    $food_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM nutrition_log WHERE user_id='$user_id'");
    $food_count = mysqli_fetch_assoc($food_count_res)['total'];
}

$total_xp = ($set_count * 15) + ($water_count * 10) + ($food_count * 10) + ($streak_val * 100);
$level = floor($total_xp / 1000) + 1;
$next_level_xp = $level * 1000;
$current_level_base = ($level - 1) * 1000;
$xp_progress = (($total_xp - $current_level_base) / 1000) * 100;

$rank_titles = [1 => "Initiate", 5 => "Disciplined", 10 => "Warrior", 20 => "Elite", 50 => "Master", 100 => "Legend"];
$current_rank = "Initiate";
foreach($rank_titles as $lv => $title) { if($level >= $lv) $current_rank = $title; }

// --- AUTOMATIC BADGE LOGIC ---
$badges = [];
if ($streak_val >= 7) $badges[] = ['icon' => 'fa-fire', 'label' => 'Consistency King', 'color' => '#f39c12'];
if ($set_count >= 100) $badges[] = ['icon' => 'fa-dumbbell', 'label' => 'Volume Pro', 'color' => '#00f0ff'];
if ($food_count >= 50) $badges[] = ['icon' => 'fa-utensils', 'label' => 'Macro Expert', 'color' => '#2ecc71'];
if ($role === 'admin') $badges[] = ['icon' => 'fa-shield-halved', 'label' => 'Root Access', 'color' => '#ff4757'];

// --- PERFORMANCE RADAR LOGIC (Guarded) ---
$v_power = 0; $v_volume = 0; $v_discipline = min(100, $streak_val * 10); $v_fuel = 0; $v_hydration = 0;

if (tableExists($conn, 'workouts')) {
    $pr_count_res = mysqli_query($conn, "SELECT DISTINCT exercise_name FROM workouts WHERE user_id='$user_id'");
    $pr_count = mysqli_num_rows($pr_count_res);
    $v_power = min(100, $pr_count * 5); 
    
    $vol_7d_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts WHERE user_id='$user_id' AND date_logged > DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $vol_7d = mysqli_fetch_assoc($vol_7d_res)['total'];
    $v_volume = min(100, $vol_7d * 4);
}

if (tableExists($conn, 'nutrition_log')) {
    $fuel_7d_res = mysqli_query($conn, "SELECT COUNT(DISTINCT date_logged) as days FROM nutrition_log WHERE user_id='$user_id' AND date_logged > DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $fuel_7d = mysqli_fetch_assoc($fuel_7d_res)['days'];
    $v_fuel = ($fuel_7d / 7) * 100;
}

if (tableExists($conn, 'water_log')) {
    $hydro_7d_res = mysqli_query($conn, "SELECT COUNT(DISTINCT date_logged) as days FROM water_log WHERE user_id='$user_id' AND date_logged > DATE_SUB(NOW(), INTERVAL 7 DAY)");
    $hydro_7d = mysqli_fetch_assoc($hydro_7d_res)['days'];
    $v_hydration = ($hydro_7d / 7) * 100;
}

// --- GLOBAL OPERATION (Guarded) ---
$global_op = null; $op_percent = 0;
if (tableExists($conn, 'community_goals')) {
    $goal_res = mysqli_query($conn, "SELECT * FROM community_goals WHERE status='active' LIMIT 1");
    if ($goal_res && mysqli_num_rows($goal_res) > 0) {
        $global_op = mysqli_fetch_assoc($goal_res);
        $total_weight_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(weight * reps) as grand_total FROM workouts"));
        $grand_total = $total_weight_res['grand_total'] ?? 0;
        $op_percent = ($global_op['target_value'] > 0) ? min(100, ($grand_total / $global_op['target_value']) * 100) : 0;
    }
}

// --- DAILY MISSION INTELLIGENCE (Guarded) ---
$has_workout = tableExists($conn, 'workouts') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM workouts WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;
$has_water = tableExists($conn, 'water_log') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM water_log WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;
$has_nutrition = tableExists($conn, 'nutrition_log') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM nutrition_log WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;
$has_weight = tableExists($conn, 'weight_log') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM weight_log WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;

$mission_count = ($has_workout ? 1 : 0) + ($has_water ? 1 : 0) + ($has_nutrition ? 1 : 0) + ($has_weight ? 1 : 0);
$sync_percent = ($mission_count / 4) * 100;

// --- COMMUNICATIONS ---
$unread_count = 0;
if (tableExists($conn, 'messages')) {
    $unread_res = mysqli_query($conn, "SELECT COUNT(*) as unread FROM messages WHERE receiver_id = '$user_id' AND is_read = 0");
    $unread_count = mysqli_fetch_assoc($unread_res)['unread'] ?? 0;
}
$pic_path = "uploads/" . ($user_data['profile_pic'] ? $user_data['profile_pic'] : 'default.png');

// --- MAINTENANCE GUARD ---
if ($is_maintenance == '1' && $role !== 'admin') {
    die("<!DOCTYPE html><html><body style='background:#030712;color:white;text-align:center;padding:100px;font-family:sans-serif;'><h1>🛠️ Maintenance in Progress</h1><p>The site is temporarily available to administrators only.</p></body></html>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Dashboard | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { 
            --brand: #00f0ff; 
            --brand-glow: rgba(0, 240, 255, 0.4);
            --danger: #ff4757; 
            --success: #2ecc71;
            --bg: #030712; 
            --card: rgba(17, 24, 39, 0.85); 
            --border: rgba(255, 255, 255, 0.1);
            --text-dim: #94a3b8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        
        body {
            background: var(--bg);
            color: white;
            min-height: 100vh;
            background-image: radial-gradient(circle at 50% 0%, rgba(0, 240, 255, 0.05) 0%, transparent 50%),
                              radial-gradient(circle at 0% 100%, rgba(112, 0, 255, 0.03) 0%, transparent 40%);
            overflow-x: hidden;
            padding-bottom: 60px;
        }

        /* --- NAVIGATION --- */
        .broadcast-banner { 
            width: 100%; background: linear-gradient(to right, #f39c12, #e67e22); 
            color: #0f172a; padding: 12px; text-align: center; font-weight: 900; 
            font-size: 0.8rem; position: sticky; top: 0; z-index: 1001; 
            text-transform: uppercase; letter-spacing: 1px;
        }

        .navbar {
            background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(15px);
            border-bottom: 1px solid var(--border); position: sticky;
            top: 0; z-index: 1000; width: 100%; padding: 12px 0;
        }
        .nav-inner { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.5rem; font-weight: 900; letter-spacing: -1.5px; text-decoration: none; color: white; }
        .logo span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }

        .nav-right { display: flex; align-items: center; gap: 15px; }
        .icon-link { 
            position: relative; color: var(--text-dim); width: 40px; height: 40px; 
            background: rgba(255,255,255,0.03); border: 1px solid var(--border);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            text-decoration: none; transition: 0.3s;
        }
        .icon-link:hover { color: var(--brand); border-color: var(--brand); transform: translateY(-2px); }
        .badge { 
            position: absolute; top: -5px; right: -5px; background: var(--danger); 
            color: white; font-size: 0.6rem; width: 18px; height: 18px; 
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-weight: 900; border: 2px solid var(--bg);
        }

        .user-pill {
            display: flex; align-items: center; gap: 10px; background: rgba(255,255,255,0.05);
            padding: 5px 15px 5px 5px; border-radius: 30px; border: 1px solid var(--border);
            text-decoration: none; color: white; font-size: 0.85rem; font-weight: 700;
        }
        .avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid var(--brand); }

        /* --- MAIN LAYOUT --- */
        .container { width: 100%; max-width: 1200px; margin: 30px auto; padding: 0 20px; }

        /* --- QUOTE SYSTEM --- */
        .quote-container { 
            text-align: center; 
            margin-bottom: 40px; 
            min-height: 100px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            overflow: hidden; 
        }
        #quote-text { 
            font-style: italic; color: var(--brand); font-weight: 600; font-size: 1.1rem; 
            display: block; transition: 0.6s cubic-bezier(0.23, 1, 0.32, 1);
            max-width: 85%;
            line-height: 1.5;
        }
        .quote-out { transform: translateY(-40px); opacity: 0; }
        .quote-in { transform: translateY(40px); opacity: 0; }

        /* --- PERFORMANCE HUB (Centered) --- */
        .performance-hub { 
            display: grid; 
            grid-template-columns: 1fr 380px; 
            gap: 25px; 
            margin-bottom: 40px; 
            width: 100%;
        }
        @media (max-width: 1000px) { 
            .performance-hub { grid-template-columns: 1fr; }
        }

        .glass-card { 
            background: var(--card); border: 1px solid var(--border); border-radius: 32px; 
            padding: 30px; backdrop-filter: blur(25px); box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            width: 100%;
        }
        
        .rank-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 25px; }
        .rank-info span { color: var(--brand); font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 2px; }
        .rank-info h2 { font-size: 2rem; font-weight: 900; margin-top: 5px; letter-spacing: -1px; }
        .level-badge { 
            background: var(--brand); color: #000; padding: 10px 20px; border-radius: 15px; 
            font-family: 'JetBrains Mono'; font-weight: 900; font-size: 1.2rem;
            box-shadow: 0 0 25px var(--brand-glow);
        }

        .xp-bar-bg { width: 100%; height: 10px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden; margin-bottom: 12px; }
        .xp-bar-fill { height: 100%; background: linear-gradient(90deg, var(--brand), #7000ff); width: <?php echo $xp_progress; ?>%; transition: 1.5s cubic-bezier(0.16, 1, 0.3, 1); }
        .xp-labels { display: flex; justify-content: space-between; font-size: 0.65rem; font-weight: 800; color: var(--text-dim); text-transform: uppercase; }

        .trophy-row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 25px; }
        .badge-pill { 
            background: rgba(255,255,255,0.03); border: 1px solid var(--border); padding: 8px 14px; 
            border-radius: 14px; display: flex; align-items: center; gap: 8px;
            font-size: 0.65rem; font-weight: 800; text-transform: uppercase; color: white;
            transition: 0.3s;
        }

        .radar-card { display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .radar-title { font-size: 0.65rem; font-weight: 900; letter-spacing: 2px; text-transform: uppercase; color: var(--brand); margin-bottom: 20px; }

        /* --- TACTICAL PROTOCOL HUB (MISSION HUB) --- */
        .mission-panel { margin-bottom: 50px; width: 100%; }
        .tactical-sync-card { 
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.4) 0%, rgba(3, 7, 18, 0.8) 100%);
            border: 1px solid var(--border); border-radius: 40px; padding: 40px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.5); width: 100%;
        }
        
        .sync-visual-track { width: 100%; height: 6px; background: rgba(255,255,255,0.03); border-radius: 10px; margin-bottom: 40px; position: relative; }
        .sync-visual-fill { height: 100%; background: linear-gradient(90deg, #7000ff, var(--brand)); width: <?php echo $sync_percent; ?>%; transition: 1.5s; box-shadow: 0 0 25px var(--brand-glow); position: relative; }
        .sync-visual-fill::after { content: ""; position: absolute; right: 0; top: -4px; width: 4px; height: 14px; background: #fff; box-shadow: 0 0 20px #fff; border-radius: 4px; }

        .mission-header-alt { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .mission-status-text { font-size: 0.7rem; font-weight: 900; text-transform: uppercase; letter-spacing: 4px; color: var(--text-dim); }
        .mission-status-text span { color: var(--brand); text-shadow: 0 0 10px var(--brand-glow); }

        .tactical-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; width: 100%; }
        
        .module-node { 
            background: rgba(255,255,255,0.02); 
            border: 1px solid var(--border); 
            padding: 25px 15px; border-radius: 28px; text-align: center; 
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
        }
        .module-node i { font-size: 1.8rem; margin-bottom: 12px; display: block; color: white; transition: 0.4s; }
        .module-node span { font-size: 0.65rem; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; color: var(--text-dim); }

        .module-node:hover {
            background: rgba(0, 240, 255, 0.05); 
            border-color: #fff;
            transform: translateY(-8px) scale(1.05);
            box-shadow: 0 0 30px var(--brand-glow);
        }

        .module-node.active { 
            background: rgba(0, 240, 255, 0.05); 
            border-color: var(--brand); 
            box-shadow: 0 0 25px var(--brand-glow);
        }
        .module-node.active i { color: var(--brand); filter: drop-shadow(0 0 10px var(--brand-glow)); transform: scale(1.1); }
        .module-node.active span { color: white; }
        
        @keyframes module-pulse { 0% { box-shadow: 0 0 0 0 var(--brand-glow); } 70% { box-shadow: 0 0 0 10px rgba(0, 240, 255, 0); } 100% { box-shadow: 0 0 0 0 rgba(0, 240, 255, 0); } }
        .module-node.active { animation: module-pulse 2s infinite; }

        /* --- TOOL GRIDS --- */
        .section-title { 
            font-size: 0.8rem; font-weight: 900; text-transform: uppercase; letter-spacing: 3px; 
            color: var(--text-dim); margin: 60px 0 25px 0; display: flex; align-items: center; gap: 15px; 
        }
        .section-title::after { content: ""; flex: 1; height: 1px; background: var(--border); }

        .card-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px; width: 100%; }
        .tool-card {
            background: var(--card); border: 1px solid var(--border); border-radius: 28px;
            padding: 30px 20px; text-decoration: none; color: white;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            height: 180px; width: 100%;
        }
        .tool-card:hover { transform: translateY(-8px); border-color: var(--brand); box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
        .tool-icon { font-size: 3rem; margin-bottom: 12px; }
        .tool-title { font-size: 1.1rem; font-weight: 900; }
        .tool-desc { font-size: 0.75rem; color: var(--text-dim); }

        /* --- LOGOUT BUTTON --- */
        .logout-container { text-align: center; margin-top: 80px; }
        .logout-btn { 
            background: rgba(255, 71, 87, 0.1); 
            color: var(--danger); 
            padding: 15px 50px; 
            text-decoration: none; 
            border-radius: 40px; 
            font-weight: 900; 
            text-transform: uppercase; 
            transition: 0.3s; 
            font-size: 0.8rem; 
            border: 1px solid rgba(255, 71, 87, 0.2); 
        }
        .logout-btn:hover {
            background: var(--danger);
            color: white;
            box-shadow: 0 0 25px rgba(255, 71, 87, 0.5);
            transform: scale(1.1);
            border-color: var(--danger);
        }

        @media (max-width: 600px) {
            .container { padding: 0 15px; }
            .card-grid, .tactical-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .tool-card { height: 150px; border-radius: 24px; }
            .rank-info h2 { font-size: 1.5rem; }
            #quote-text { font-size: 0.95rem; }
            .tactical-sync-card { padding: 25px; border-radius: 30px; }
        }
    </style>
</head>
<body>

    <?php if($broadcast): ?><div class="broadcast-banner"><i class="fa-solid fa-bullhorn fa-shake"></i> <?php echo htmlspecialchars($broadcast); ?></div><?php endif; ?>

    <nav class="navbar">
        <div class="nav-inner">
            <a href="dashboard.php" class="logo">FIT<span>PRO</span></a>
            <div class="nav-right">
                <?php if ($role === 'admin'): ?><a href="admin.php" class="icon-link" title="Admin Control"><i class="fa-solid fa-shield-halved"></i></a><?php endif; ?>
                <a href="inbox.php" class="icon-link" title="Messages"><i class="fa-solid fa-comments"></i><?php if($unread_count > 0): ?><span class="badge"><?php echo $unread_count; ?></span><?php endif; ?></a>
                <a href="profile.php" class="user-pill"><img src="<?php echo $pic_path; ?>" class="avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'"><span><?php echo $username; ?></span></a>
                <a href="settings.php" class="icon-link"><i class="fa-solid fa-gear"></i></a>
            </div>
        </div>
    </nav>

    <main class="container">
        
        <div class="quote-container">
            <span id="quote-text">Loading your daily motivation...</span>
        </div>

        <!-- PERFORMANCE HUB -->
        <div class="performance-hub">
            <section class="glass-card">
                <div class="rank-header">
                    <div class="rank-info"><span><?php echo $current_rank; ?> Rank</span><h2>Athlete Profile</h2></div>
                    <div class="level-badge">LVL <?php echo $level; ?></div>
                </div>
                <div class="xp-bar-bg"><div class="xp-bar-fill"></div></div>
                <div class="xp-labels"><span><?php echo number_format($total_xp); ?> XP</span><span>NEXT: <?php echo number_format($next_level_xp); ?></span></div>
                <div class="trophy-row">
                    <?php foreach($badges as $b): ?><div class="badge-pill" style="border-color: <?php echo $b['color']; ?>44;"><i class="fa-solid <?php echo $b['icon']; ?>" style="color: <?php echo $b['color']; ?>;"></i> <?php echo $b['label']; ?></div><?php endforeach; ?>
                    <div class="badge-pill" style="color: #f1c40f; border-color: rgba(241, 196, 15, 0.2);"><i class="fa-solid fa-fire"></i> <?php echo $streak_val; ?> STREAK</div>
                </div>
            </section>
            <section class="glass-card radar-card"><span class="radar-title">Fitness Overview</span><div style="height:220px; width:100%; position:relative;"><canvas id="performanceRadar"></canvas></div></section>
        </div>

        <!-- TACTICAL PROTOCOL SYNC (MISSION HUB) -->
        <section class="mission-panel">
            <div class="tactical-sync-card">
                <div class="mission-header-alt">
                    <div class="mission-status-text">Daily Activity: <span><?php echo ($sync_percent == 100) ? 'FULLY SYNCHRONIZED' : (($sync_percent > 0) ? 'SYNCHRONIZING...' : 'OFFLINE'); ?></span></div>
                    <div style="font-family:'JetBrains Mono'; font-weight:900; color:var(--brand);"><?php echo round($sync_percent); ?>%</div>
                </div>
                <div class="sync-visual-track"><div class="sync-visual-fill"></div></div>
                <div class="tactical-grid">
                    <div class="module-node <?php echo $has_workout ? 'active' : ''; ?>" onclick="window.location.href='workout_journal.php'"><i class="fa-solid fa-dumbbell"></i><span>Training</span></div>
                    <div class="module-node <?php echo $has_water ? 'active' : ''; ?>" onclick="window.location.href='water_log.php'"><i class="fa-solid fa-droplet"></i><span>Hydration</span></div>
                    <div class="module-node <?php echo $has_nutrition ? 'active' : ''; ?>" onclick="window.location.href='nutrition_log.php'"><i class="fa-solid fa-utensils"></i><span>Nutrition</span></div>
                    <div class="module-node <?php echo $has_weight ? 'active' : ''; ?>" onclick="window.location.href='weight_log.php'"><i class="fa-solid fa-scale-balanced"></i><span>Weight Tracker</span></div>
                </div>
            </div>
        </section>

        <!-- TOOLS GRID -->
        <div class="section-title">Community network</div>
        <div class="card-grid">
            <a href="skill_tree.php" class="tool-card card-social">
                <div class="tool-icon">🌳</div><div class="tool-title">Achievements</div><div class="tool-desc">Achievement Progress</div>
            </a>
            <a href="roster.php" class="tool-card card-social"><div class="tool-icon">📡</div><div class="tool-title">Members</div></a>
            <a href="inbox.php" class="tool-card card-social"><div class="tool-icon">📬</div><div class="tool-title">Inbox</div></a>
            <a href="community.php" class="tool-card card-social"><div class="tool-icon">🌎</div><div class="tool-title">Community</div></a>
            <a href="leaderboard.php" class="tool-card card-social"><div class="tool-icon">🏆</div><div class="tool-title">Leaderboard</div></a>
        </div>

        <div class="section-title">Fitness Guides</div>
        <div class="card-grid">
            <a href="exercises.php" class="tool-card"><div class="tool-icon">📚</div><div class="tool-title">Exercises</div></a>
            <a href="muscle_gain.php" class="tool-card"><div class="tool-icon">💪</div><div class="tool-title">Muscle Gain</div></a>
            <a href="weight_loss.php" class="tool-card"><div class="tool-icon">🔥</div><div class="tool-title">Fat Loss</div></a>
            <a href="weight_gain.php" class="tool-card"><div class="tool-icon">🥑</div><div class="tool-title">Weight Gain</div></a>
            <a href="maintain.php" class="tool-card"><div class="tool-icon">⚖️</div><div class="tool-title">Maintenance</div></a>
        </div>

        <div class="section-title">Fitness Tools</div>
        <div class="card-grid">
            <a href="workout_journal.php" class="tool-card card-ops"><div class="tool-icon">📓</div><div class="tool-title">Workout Log</div></a>
            <a href="nutrition_log.php" class="tool-card card-ops"><div class="tool-icon">🍎</div><div class="tool-title">Nutrition</div></a>
            <a href="analytics.php" class="tool-card card-ops"><div class="tool-icon">📊</div><div class="tool-title">Analytics</div></a>
            <a href="records.php" class="tool-card card-ops"><div class="tool-icon">🥇</div><div class="tool-title">Records</div></a>
            <a href="recovery.php" class="tool-card card-ops"><div class="tool-icon">🧠</div><div class="tool-title">Recovery</div></a>
            <a href="supplements.php" class="tool-card card-ops"><div class="tool-icon">💊</div><div class="tool-title">Supplements</div></a>
            <a href="calendar.php" class="tool-card card-ops"><div class="tool-icon">📅</div><div class="tool-title">Calendar</div></a>
            <a href="weight_log.php" class="tool-card card-ops"><div class="tool-icon">📉</div><div class="tool-title">Weight Tracker</div></a>
            <a href="water_log.php" class="tool-card card-ops"><div class="tool-icon">💧</div><div class="tool-title">Water Tracker</div></a>
            <a href="sleep_log.php" class="tool-card card-ops"><div class="tool-icon">😴</div><div class="tool-title">Sleep Tracker</div></a>
            <a href="bmi.php" class="tool-card card-ops"><div class="tool-icon">📏</div><div class="tool-title">BMI</div></a>
            <a href="calorie_calculator.php" class="tool-card card-ops"><div class="tool-icon">⚡</div><div class="tool-title">TDEE</div></a>
            <a href="onerepmax.php" class="tool-card card-ops"><div class="tool-icon">🏋️</div><div class="tool-title">1RM</div></a>
            <a href="gallery.php" class="tool-card card-ops"><div class="tool-icon">📸</div><div class="tool-title">Progress Photos</div></a>
        </div>

        <div class="logout-container"><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" class="logout-btn"> Log Out </button></form></div>
    </main>

    <script>
        // --- 1. RADAR CHART ---
        const ctxRadar = document.getElementById('performanceRadar').getContext('2d');
        new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: ['POWER', 'VOLUME', 'DISCIPLINE', 'FUEL', 'HYDRO'],
                datasets: [{
                    label: 'Efficiency',
                    data: [<?php echo "$v_power, $v_volume, $v_discipline, $v_fuel, $v_hydration"; ?>],
                    backgroundColor: 'rgba(0, 240, 255, 0.15)',
                    borderColor: '#00f0ff',
                    pointBackgroundColor: '#00f0ff',
                    pointBorderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: { color: 'rgba(255,255,255,0.05)' },
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        pointLabels: { color: '#94a3b8', font: { size: 10, weight: 'bold', family: 'JetBrains Mono' } },
                        ticks: { display: false },
                        suggestedMin: 0, suggestedMax: 100
                    }
                },
                plugins: { legend: { display: false } }
            }
        });

        // --- 2. QUOTE ENGINE (3s Rotation) ---
        const quotes = ["Success is not an act, but a habit.", "Consistency beats intensity every time.", "Your only competition is yourself.", "Discipline equals freedom.", "Excellence is a choice.", "Progress over perfection.", "Train like an athlete, eat like a nutritionist.", "The mission is simple: Outwork your excuses."];
        const textEl = document.getElementById('quote-text');
        let index = 0;
        function updateQuote() {
            textEl.classList.add('quote-out');
            setTimeout(() => {
                index = (index + 1) % quotes.length;
                textEl.innerText = `"${quotes[index]}"`;
                textEl.classList.remove('quote-out');
                textEl.classList.add('quote-in');
                void textEl.offsetWidth;
                textEl.classList.remove('quote-in');
            }, 600);
        }
        setInterval(updateQuote, 3000); 
        textEl.innerText = `"${quotes[0]}"`;
    </script>
</body>
</html>