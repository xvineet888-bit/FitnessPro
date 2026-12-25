<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = (int) $_SESSION['user_id'];
$msg = "";
$height_cm = 0;
$target_w = 0;
$operational_goal = "Maintain";

// Load the authenticated user's profile.
$stmt = mysqli_prepare($conn, "SELECT height, goal_weight, goal FROM users WHERE id = ?");
if (!$stmt) {
    error_log('Weight tracker profile prepare: ' . mysqli_error($conn));
    $msg = 'Unable to load profile data.';
} else {
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_bind_result($stmt, $height, $goal_weight, $goal);
        if (mysqli_stmt_fetch($stmt)) {
            $height_cm = (float) ($height ?? 0);
            $target_w = (float) ($goal_weight ?? 0);
            $operational_goal = $goal ?? 'Maintain';
        } else {
            $msg = 'Profile not found. Please sign out and sign in again.';
        }
    } else {
        error_log('Weight tracker profile execute: ' . mysqli_stmt_error($stmt));
        $msg = 'Unable to load profile data.';
    }
    mysqli_stmt_close($stmt);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $msg === '') {
    $w = filter_var($_POST['weight'] ?? '', FILTER_VALIDATE_FLOAT);
    $d = $_POST['date'] ?? '';
    $date = is_string($d) ? DateTimeImmutable::createFromFormat('!Y-m-d', $d) : false;
    if ($w === false || !is_finite($w) || $w <= 0 || !$date || $date->format('Y-m-d') !== $d) {
        $msg = 'Enter a valid weight and date.';
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO weight_log (user_id, weight, date_logged) VALUES (?, ?, ?)');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ids', $user_id, $w, $d);
            $ok = mysqli_stmt_execute($stmt);
            if (!$ok) error_log('Weight tracker insert: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            if ($ok) {
                header('Location: weight_log.php?success=1');
                exit();
            }
        } else {
            error_log('Weight tracker insert prepare: ' . mysqli_error($conn));
        }
        $msg = 'Unable to save weight.';
    }
}
if (isset($_GET['success']) && $msg === '') $msg = 'Weight Logged!';

// 3. FETCH HISTORY FOR ANALYTICS
$history = mysqli_query($conn, "SELECT * FROM weight_log WHERE user_id='$user_id' ORDER BY date_logged ASC, id ASC");
$chart_dates = []; 
$chart_weights = []; 
$latest_w = 0;
$start_w = 0;
$start_date = "";
$latest_date = "";

if (!$history) {
    error_log("Weight tracker history: " . mysqli_error($conn));
    if ($msg === "") $msg = "Unable to load weight history.";
}
if ($history) {
    while($row = mysqli_fetch_assoc($history)) {
        if($start_w == 0) { 
            $start_w = $row['weight']; 
            $start_date = $row['date_logged'];
        }
        $chart_dates[] = date('M d', strtotime($row['date_logged']));
        $chart_weights[] = (float)$row['weight'];
        $latest_w = (float)$row['weight'];
        $latest_date = $row['date_logged'];
    }
}

// 4. CALCULATIONS
$bmi = ($latest_w > 0 && $height_cm > 0) ? round($latest_w / (($height_cm/100)**2), 1) : 0;
$total_change = round($latest_w - $start_w, 2);
$forecast_msg = "Add more logs to see your trend...";
$days_remaining = "---";
$weekly_change = 0;

if ($start_w > 0 && $latest_w > 0 && $start_date != $latest_date) {
    $days_passed = (strtotime($latest_date) - strtotime($start_date)) / 86400;
    if ($days_passed > 0) {
        $daily_rate = ($latest_w - $start_w) / $days_passed;
        $weekly_change = round($daily_rate * 7, 2);
        
        if ($target_w > 0) {
            $weight_to_go = $target_w - $latest_w;
            // Case: Losing weight
            if (abs($weight_to_go) < 0.5) {
                $forecast_msg = 'Goal reached! Amazing work!';
            } elseif ($daily_rate < 0 && $weight_to_go < 0) {
                $days_remaining = ceil($weight_to_go / $daily_rate);
                $forecast_msg = "You should reach your goal in about $days_remaining days.";
            } 
            // Case: Gaining weight
            elseif ($daily_rate > 0 && $weight_to_go > 0) {
                $days_remaining = ceil($weight_to_go / $daily_rate);
                $forecast_msg = "You should reach your goal in about $days_remaining days.";
            }
            // Case: Wrong direction
            elseif (($daily_rate > 0 && $target_w < $latest_w) || ($daily_rate < 0 && $target_w > $latest_w)) {
                $forecast_msg = "Weight is moving away from your goal. Check your diet!";
            }
            else {
                $forecast_msg = "Weight is stable. More data is needed for an estimate.";
            }
        } else {
            $forecast_msg = "Set a goal weight in your profile to see your ETA.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Weight Tracker | FitnessPro</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { --brand: #9b59b6; --brand-glow: rgba(155,89,182, 0.3); --bg: #101210; --card: rgba(27,32,27, 0.8); --border: rgba(255,255,255, 0.08); }
        * { box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        
        body { 
            margin: 0; 
            background: var(--bg); 
            color: white; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            padding: 20px; 
            min-height: 100vh; 
            background-image: radial-gradient(circle at 50% 0%, var(--brand-glow) 0%, transparent 70%); 
        }
        
        .container { width: 100%; max-width: 800px; }
        
        .glass-card { 
            background: var(--card); 
            border: 1px solid var(--border); 
            border-radius: 24px; 
            padding: 25px; 
            backdrop-filter: blur(15px); 
            margin-bottom: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
        }
        
        h1 { font-size: 1.6rem; font-weight: 800; margin: 0 0 20px 0; display: flex; align-items: center; gap: 12px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 25px; }
        .stat-item { background: rgba(255,255,255, 0.03); padding: 15px; border-radius: 18px; border: 1px solid var(--border); text-align: center; }
        .stat-val { font-size: 1.4rem; font-weight: 800; display: block; color: white; margin-bottom: 2px; }
        .stat-lbl { font-size: 0.65rem; color: #9ca89b; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; }

        /* FORECAST BOX */
        .forecast-box { 
            background: linear-gradient(90deg, rgba(155,89,182, 0.1), transparent); 
            border-radius: 18px; 
            padding: 15px; 
            border-left: 4px solid var(--brand); 
            margin-bottom: 25px; 
            display: flex; 
            align-items: center; 
            gap: 15px; 
        }
        .forecast-icon { color: var(--brand); font-size: 1.2rem; }
        .forecast-info h3 { margin: 0; font-size: 0.7rem; text-transform: uppercase; color: #a9b3a8; }
        .forecast-info p { margin: 2px 0 0 0; font-weight: 600; font-size: 0.95rem; color: #f8fafc; }

        form { display: flex; flex-direction: column; gap: 12px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        
        input { 
            background: rgba(0,0,0,0.4); 
            border: 1px solid var(--border); 
            padding: 14px; 
            border-radius: 12px; 
            color: white; 
            outline: none; 
            font-size: 16px; /* Prevents auto-zoom on iOS */
        }
        input:focus { border-color: var(--brand); }
        
        button { 
            background: var(--brand); 
            color: white; 
            border: none; 
            padding: 16px; 
            border-radius: 14px; 
            font-weight: 800; 
            cursor: pointer; 
            text-transform: uppercase; 
            font-size: 0.9rem;
            transition: 0.2s;
        }
        button:active { transform: scale(0.98); }
        
        .chart-container { height: 280px; width: 100%; }
        
        .back-link { 
            display: block; 
            text-align: center; 
            margin: 20px 0 40px; 
            color: #9ca89b; 
            text-decoration: none; 
            font-weight: 700; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
        }

        @media (max-width: 600px) {
            .stats-grid { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            h1 { font-size: 1.4rem; }
            .stat-val { font-size: 1.8rem; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-weight_log"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>
    <div class="container">
        
        <div class="glass-card">
            <h1><i class="fa-solid fa-weight-scale" style="color:var(--brand)"></i> Weight Tracker</h1>
            
            <?php if ($msg): ?>
                <div style="text-align:center; padding:10px; border-radius:10px; margin-bottom:15px; font-weight:bold; background:rgba(46, 204, 113, 0.1); color:#2ecc71; border: 1px solid #2ecc71;">
                    <?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <div class="forecast-box">
                <i class="fa-solid fa-lightbulb forecast-icon"></i>
                <div class="forecast-info">
                    <h3>Goal Progress</h3>
                    <p><?php echo $forecast_msg; ?></p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-lbl">Weight</span>
                    <span class="stat-val"><?php echo $latest_w; ?> <small style="font-size: 0.8rem;">kg</small></span>
                </div>
                <div class="stat-item">
                    <span class="stat-lbl">BMI</span>
                    <span class="stat-val"><?php echo $bmi ?: '—'; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-lbl">Avg. change / week</span>
                    <span class="stat-val" style="color:<?php echo $weekly_change <= 0 ? '#2ecc71':'#ff4757'; ?>">
                        <?php echo ($weekly_change > 0 ? '+' : '') . $weekly_change; ?> <small style="font-size:0.6rem">kg</small>
                    </span>
                </div>
            </div>

            <form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-row">
                    <input type="number" name="weight" step="0.1" placeholder="Weight (kg)" required>
                    <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button type="submit">Log Weight</button>
            </form>
        </div>

        <div class="glass-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <span style="font-size:0.7rem; font-weight:800; color:var(--text-dim); text-transform:uppercase;">Weight Trend</span>
                <span style="font-size:0.7rem; color:var(--brand); font-weight:700;">Target: <?php echo $target_w; ?>kg</span>
            </div>
            <div class="chart-container">
                <?php if (empty($chart_weights)): ?>
                    <div style="height:100%; display:flex; justify-content:center; align-items:center; opacity:0.3; text-align:center;">
                        <p>No logs found. Enter your weight above to see the graph.</p>
                    </div>
                <?php else: ?>
                    <canvas id="wChart"></canvas>
                <?php endif; ?>
            </div>
        </div>

        
    </div>

    <script>
        <?php if (!empty($chart_weights)): ?>
        const ctx = document.getElementById('wChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(155, 89, 182, 0.3)');
        gradient.addColorStop(1, 'rgba(155, 89, 182, 0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_dates); ?>,
                datasets: [{ 
                    label: 'Weight', 
                    data: <?php echo json_encode($chart_weights); ?>, 
                    borderColor: '#9b59b6', 
                    borderWidth: 3,
                    tension: 0.3, 
                    fill: true, 
                    backgroundColor: gradient,
                    pointBackgroundColor: '#9b59b6',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: { 
                responsive: true,
                maintainAspectRatio: false, 
                plugins: { 
                    legend: { display: false } 
                }, 
                scales: { 
                    y: { 
                        grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 10 } }
                    }
                } 
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
