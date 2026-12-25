<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

// --- 1. SETUP DATE VARIABLES ---
$month = filter_var(ltrim(is_string($_GET['month'] ?? '') ? ($_GET['month'] ?? date('m')) : '', '0'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>12]]) ?: (int)date('m');
$year = filter_var($_GET['year'] ?? date('Y'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1900,'max_range'=>2100]]) ?: (int)date('Y');
$month = sprintf('%02d', $month);

$first_day_timestamp = mktime(0, 0, 0, $month, 1, $year);
$days_in_month = date('t', $first_day_timestamp);
$day_of_week_start = date('w', $first_day_timestamp); 
$month_name = date('F', $first_day_timestamp);

$prev_month = date('m', mktime(0, 0, 0, $month-1, 1, $year));
$prev_year = date('Y', mktime(0, 0, 0, $month-1, 1, $year));
$next_month = date('m', mktime(0, 0, 0, $month+1, 1, $year));
$next_year = date('Y', mktime(0, 0, 0, $month+1, 1, $year));

// --- 2. FETCH ACTIVE DAYS ---
$active_days = [];
$start_date = "$year-$month-01";
$end_date = "$year-$month-$days_in_month";

$sql = "SELECT DISTINCT date_logged FROM workouts 
        WHERE user_id='$user_id' 
        AND date_logged BETWEEN '$start_date' AND '$end_date'";

$stmt = mysqli_prepare($conn, "SELECT DISTINCT date_logged FROM workouts WHERE user_id=? AND date_logged BETWEEN ? AND ?");
mysqli_stmt_bind_param($stmt, 'iss', $user_id, $start_date, $end_date);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while($row = mysqli_fetch_assoc($result)) {
    $day_num = (int)date('d', strtotime($row['date_logged']));
    $active_days[] = $day_num;
}

$days=fpRows('SELECT DATE(date_logged) d,COUNT(*) n FROM workouts WHERE user_id=? AND date_logged>=DATE_SUB(CURDATE(),INTERVAL 90 DAY) GROUP BY DATE(date_logged)',fpMe());
$counts=array_column($days,'n','d');
$consistency = round((count($active_days) / $days_in_month) * 100);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Calendar | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #2ecc71; 
            --brand-glow: rgba(46,204,113, 0.4);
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
                radial-gradient(circle at 50% 0%, rgba(46,204,113, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(185,243,75, 0.04) 0%, transparent 50%);
            padding: 40px 20px;
            display: flex;
            justify-content: center;
        }

        .container { width: 100%; max-width: 800px; }

        /* --- HEADER --- */
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; margin: 0; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); font-size: 0.95rem; margin-top: 5px; font-weight: 500; }

        /* --- CALENDAR CARD --- */
        .card { 
            background: var(--card); 
            border-radius: 32px; 
            padding: 35px; 
            border: 1px solid var(--border); 
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); 
            backdrop-filter: blur(20px);
        }

        /* --- NAVIGATION CONTROLS --- */
        .controls { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 30px; 
            padding: 0 5px;
        }
        
        .btn-nav { 
            color: white; 
            text-decoration: none; 
            font-size: 1.1rem; 
            width: 45px;
            height: 45px;
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--border);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        }
        .btn-nav:hover { background: var(--brand); color: #000; transform: scale(1.1); box-shadow: 0 0 15px var(--brand-glow); }

        .month-label { font-size: 1.4rem; font-weight: 800; letter-spacing: -0.5px; text-transform: uppercase; }

        /* --- CALENDAR GRID --- */
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 12px;
        }

        .day-name { 
            text-align: center; 
            color: var(--text-dim); 
            font-weight: 800; 
            font-size: 0.65rem; 
            text-transform: uppercase; 
            letter-spacing: 1.5px;
            padding-bottom: 15px; 
        }

        .day-cell {
            aspect-ratio: 1/1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: rgba(255,255,255,0.02);
            border: 1px solid rgba(255,255,255,0.03);
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            font-size: 0.9rem;
            color: #879486;
            transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: default;
        }

        .day-cell:hover { background: rgba(255,255,255,0.06); border-color: var(--border); }

        /* ACTIVE DAY STYLE */
        .active-day {
            background: var(--brand);
            color: #151815;
            box-shadow: 0 0 20px var(--brand-glow);
            border: 1px solid var(--brand);
            font-weight: 900;
        }

        .day-today { border: 2px solid var(--brand); color: white; }
        .empty-cell { background: transparent; border: none; }

        /* --- STATS FOOTER --- */
        .stats-bar {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .stat-pill {
            background: rgba(255,255,255,0.03);
            padding: 25px;
            border-radius: 20px;
            border: 1px solid var(--border);
            text-align: left;
            position: relative;
            overflow: hidden;
        }
        .stat-pill::before { content: ""; position: absolute; left: 0; top: 25%; height: 50%; width: 3px; background: var(--brand); border-radius: 0 4px 4px 0; box-shadow: 0 0 10px var(--brand); }

        .stat-num { font-family: 'JetBrains Mono', monospace; font-size: 2.2rem; font-weight: 900; color: white; display: block; line-height: 1; margin-bottom: 5px; }
        .stat-label { font-size: 0.65rem; color: var(--text-dim); font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; }

        .back-btn { 
            display: block; 
            text-align: center; 
            margin-top: 50px; 
            color: var(--text-dim); 
            text-decoration: none; 
            font-weight: 800; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            letter-spacing: 2px;
            transition: 0.3s;
        }
        .back-btn:hover { color: white; letter-spacing: 3px; }

        @media (max-width: 500px) {
            .calendar-grid { gap: 6px; }
            .day-cell { border-radius: 8px; font-size: 0.75rem; }
            .stat-num { font-size: 1.6rem; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=2"><script defer src="fp-ui.js?v=2"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-calendar"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1>Activity <span>Calendar</span></h1>
            <p>Review your activity and daily consistency</p>
        </div>

        <div class="card">
            <!-- Navigation -->
            <div class="controls">
                <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="btn-nav"><i class="fa-solid fa-chevron-left"></i></a>
                <span class="month-label"><?php echo $month_name . " " . $year; ?></span>
                <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="btn-nav"><i class="fa-solid fa-chevron-right"></i></a>
            </div>

            <!-- Grid -->
            <div class="calendar-grid">
                <?php 
                $dows = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
                foreach($dows as $d) echo "<div class='day-name'>$d</div>";
                ?>

                <!-- Empty Cells -->
                <?php for($i = 0; $i < $day_of_week_start; $i++): ?>
                    <div class="day-cell empty-cell"></div>
                <?php endfor; ?>

                <!-- Days -->
                <?php for($day = 1; $day <= $days_in_month; $day++): 
                    $is_active = in_array($day, $active_days);
                    $is_today = ($day == (int)date('d') && $month == date('m') && $year == date('Y'));
                    
                    $class = $is_active ? 'active-day' : '';
                    if ($is_today) $class .= ' day-today';
                    
                    $content = $day;
                ?>
                    <div class="day-cell <?php echo $class; ?>">
                        <?php echo $content; ?>
                    </div>
                <?php endfor; ?>
            </div>

            <!-- Statistics Summary -->
            <div class="stats-bar">
                <div class="stat-pill">
                    <span class="stat-label">Monthly Consistency</span>
                    <span class="stat-num" style="color:var(--brand);"><?php echo $consistency; ?>%</span>
                </div>
                <div class="stat-pill">
                    <span class="stat-label">Active Days</span>
                    <span class="stat-num"><?php echo count($active_days); ?></span>
                </div>
            </div>
        </div>

        
    <details class="fp-heat"><summary>Training intensity · last 13 weeks</summary><p>Brighter squares mean more sets. The last square is today.</p><div><?php for($i=90;$i>=0;$i--):
$d=date('Y-m-d',strtotime("-$i days"));$n=(int)($counts[$d]??0);?>
<button type="button" title="<?=$d?> · <?=$n?> sets" aria-label="<?=$d?> · <?=$n?> sets" style="background:<?=$n?($n>=12?'#c5f467':($n>=6?'#8eae4e':'#536836')):'#343434'?>"></button><?php endfor;?></div><output aria-live="polite">Select a square to see the date and sets</output></details>
</div>

</body>
</html>
