<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. SECURITY & ACCESS CONTROL
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

/**
 * 2. SEARCH & FILTER LOGIC
 */
$search = mysqli_real_escape_string($conn, $_GET['search'] ?? '');
$goal_filter = mysqli_real_escape_string($conn, $_GET['goal'] ?? '');

$query = "SELECT id, username, profile_pic, goal, current_streak, last_seen 
          FROM users 
          WHERE is_banned = 0 AND id != '$user_id'";
$query.=' AND '.fpVisible('users.id'); 

if (!empty($search)) {
    $query .= " AND username LIKE '%$search%'";
}
if (!empty($goal_filter)) {
    $query .= " AND goal = '$goal_filter'";
}

// Order by active status first, then by the highest streak
$query .= " ORDER BY last_seen DESC, current_streak DESC";
$result = mysqli_query($conn, $query);

/**
 * HELPER: Determine if athlete is currently active (within last 3 mins)
 */
function isOnline($last_seen) {
    return (strtotime($last_seen) > strtotime("-3 minutes"));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Member Directory | FitnessPro</title>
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
            --success: #2ed573;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: var(--text-main); 
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 0% 100%, rgba(121,169,45, 0.03) 0%, transparent 40%);
            padding-bottom: 50px;
        }

        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }

        /* --- TACTICAL HEADER --- */
        .page-header { text-align: center; margin: 40px 0; }
        .page-header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1px; margin: 0; }
        .page-header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .page-header p { color: var(--text-dim); font-size: 0.9rem; margin-top: 5px; font-weight: 500; text-transform: uppercase; letter-spacing: 2px; }

        /* --- SEARCH & FILTERS --- */
        .controls {
            background: var(--card);
            padding: 20px;
            border-radius: 24px;
            border: 1px solid var(--border);
            display: flex;
            gap: 12px;
            margin-bottom: 40px;
            backdrop-filter: blur(20px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }
        
        .search-input { 
            flex: 1; 
            background: rgba(0,0,0,0.3); 
            border: 1px solid var(--border); 
            border-radius: 14px; 
            padding: 12px 20px; 
            color: white; 
            outline: none; 
            transition: 0.3s;
            font-size: 16px; /* Prevents mobile zoom */
        }
        .search-input:focus { border-color: var(--brand); box-shadow: 0 0 15px var(--brand-glow); }
        
        .filter-select { 
            background: rgba(0,0,0,0.4); 
            border: 1px solid var(--border); 
            border-radius: 14px; 
            padding: 0 15px; 
            color: white; 
            cursor: pointer; 
            outline: none;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .btn-search { 
            background: var(--brand); 
            color: #000; 
            border: none; 
            border-radius: 14px; 
            padding: 0 25px; 
            font-weight: 900; 
            text-transform: uppercase; 
            cursor: pointer; 
            transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            letter-spacing: 1px;
            font-size: 0.85rem;
        }
        .btn-search:hover { transform: translateY(-2px); filter: brightness(1.1); box-shadow: 0 5px 15px var(--brand-glow); }

        /* --- ROSTER GRID --- */
        .roster-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 20px;
        }

        .athlete-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 25px 20px;
            text-align: center;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(20px);
        }
        /* KEEPING HOVER EFFECTS */
        .athlete-card:hover { 
            transform: translateY(-10px); 
            border-color: var(--brand); 
            box-shadow: 0 15px 35px rgba(185,243,75, 0.2); 
            background: rgba(255,255,255,0.03);
        }

        /* Subtle Live Signal Indicator */
        .online-signal { 
            position: absolute; 
            top: 15px; 
            right: 15px; 
            display: flex; 
            align-items: center; 
            gap: 5px; 
            font-size: 0.55rem; 
            font-weight: 900; 
            color: var(--success); 
            text-transform: uppercase; 
            letter-spacing: 1px;
            background: rgba(46,213,115, 0.08);
            padding: 3px 8px;
            border-radius: 20px;
            border: 1px solid rgba(46,213,115, 0.2);
        }
        .dot { 
            width: 6px; 
            height: 6px; 
            background: var(--success); 
            border-radius: 50%; 
            box-shadow: 0 0 8px var(--success); 
            animation: pulse-signal 2s infinite; 
        }
        @keyframes pulse-signal { 0% { opacity: 1; transform: scale(1); } 50% { opacity: 0.4; transform: scale(1.3); } 100% { opacity: 1; transform: scale(1); } }

        .avatar-wrap { 
            position: relative; 
            width: 80px; /* Reduced from 110px for a cleaner look */
            height: 80px; 
            margin: 0 auto 15px auto; 
        }
        .avatar { 
            width: 100%; 
            height: 100%; 
            border-radius: 24px; 
            object-fit: cover; 
            border: 2px solid var(--border); 
            transition: 0.4s;
            background: #000;
        }
        .athlete-card:hover .avatar { border-color: var(--brand); transform: scale(1.05) rotate(3deg); }

        .athlete-name { 
            font-size: 1.1rem; 
            font-weight: 800; 
            color: white; 
            margin-bottom: 3px; 
            letter-spacing: -0.3px; 
            display: block;
        }
        .athlete-goal { 
            font-size: 0.65rem; 
            color: var(--text-dim); 
            text-transform: uppercase; 
            font-weight: 700; 
            letter-spacing: 1px; 
            margin-bottom: 20px; 
            display: block; 
        }
        
        .stat-line { display: flex; justify-content: center; gap: 10px; margin-bottom: 25px; }
        .stat-item { 
            background: rgba(255,255,255,0.02); 
            padding: 8px 12px; 
            border-radius: 12px; 
            border: 1px solid var(--border); 
            flex: 1;
        }
        .stat-val { 
            display: block; 
            font-family: 'JetBrains Mono', monospace; 
            font-weight: 800; 
            color: var(--brand); 
            font-size: 0.95rem; 
            line-height: 1;
            margin-bottom: 2px;
        }
        .stat-lbl { font-size: 0.5rem; color: var(--text-dim); font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }

        .btn-intel { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            background: rgba(255,255,255,0.05); 
            color: white; 
            text-decoration: none; 
            padding: 12px; 
            border-radius: 14px; 
            font-weight: 800; 
            font-size: 0.75rem; 
            transition: 0.3s; 
            border: 1px solid var(--border); 
            width: 100%; 
            justify-content: center;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-intel:hover { background: white; color: var(--bg); border-color: white; }

        .empty-state { grid-column: 1/-1; text-align: center; padding: 80px 20px; color: var(--text-dim); }
        
        .nav-back { 
            color: var(--text-dim); 
            text-decoration: none; 
            font-weight: 800; 
            font-size: 0.75rem; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            margin-bottom: 20px; 
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }
        .nav-back:hover { color: white; transform: translateX(-5px); }

        @media (max-width: 650px) {
            .controls { flex-direction: column; }
            .btn-search { padding: 12px; }
            .roster-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .athlete-card { padding: 20px 12px; }
            .avatar-wrap { width: 65px; height: 65px; border-radius: 18px; }
            .athlete-name { font-size: 0.95rem; }
            .athlete-goal { font-size: 0.55rem; }
            .stat-val { font-size: 0.85rem; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-roster"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

<div class="container">
    

    <div class="page-header">
        <h1>Member <span>Directory</span></h1>
        <p>Find members in the FitnessPro community</p>
    </div>

    <!-- CLEANER SEARCH & FILTERS -->
    <form class="controls" method="GET">
        <input type="text" name="search" class="search-input" placeholder="Search callsign..." value="<?php echo htmlspecialchars($search); ?>">
        
        <select name="goal" class="filter-select">
            <option value="">Goal</option>
            <option value="Muscle Gain" <?php echo $goal_filter == 'Muscle Gain' ? 'selected' : ''; ?>>Muscle Gain</option>
            <option value="Weight Loss" <?php echo $goal_filter == 'Weight Loss' ? 'selected' : ''; ?>>Weight Loss</option>
            <option value="Maintain" <?php echo $goal_filter == 'Maintain' ? 'selected' : ''; ?>>Maintenance</option>
        </select>

        <button type="submit" class="btn-search">Search</button>
    </form>

    <div class="roster-grid">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while($athlete = mysqli_fetch_assoc($result)): 
                $pic_file = ($athlete['profile_pic'] && $athlete['profile_pic'] !== 'default.png') ? $athlete['profile_pic'] : 'default.png';
                $pic = "avatar.php?file=" . $pic_file;
                $online = isOnline($athlete['last_seen']);
            ?>
            <div class="athlete-card">
                <?php if ($online): ?>
                    <div class="online-signal"><div class="dot"></div> LIVE</div>
                <?php endif; ?>

                <div class="avatar-wrap">
                    <img src="<?php echo $pic; ?>" class="avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
                </div>

                <span class="athlete-name"><?php echo htmlspecialchars($athlete['username']); ?></span>
                <span class="athlete-goal"><?php echo htmlspecialchars($athlete['goal'] ?: 'Training'); ?></span>

                <div class="stat-line">
                    <div class="stat-item">
                        <span class="stat-val"><?php echo (int)$athlete['current_streak']; ?></span>
                        <span class="stat-lbl">Streak</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-val"><i class="fa-solid fa-bolt"></i></span>
                        <span class="stat-lbl">Reliable</span>
                    </div>
                </div>

                <a href="view_athlete.php?id=<?php echo $athlete['id']; ?>" class="btn-intel">
                    View Profile
                </a>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-solid fa-satellite-dish fa-4x" style="opacity:0.1; margin-bottom:15px;"></i>
                <h2>No Members Found</h2>
                <p>Try changing your search filters.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body> 
</html>
