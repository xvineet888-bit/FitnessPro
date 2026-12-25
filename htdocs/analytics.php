<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

// --- 1. MUSCLE DISTRIBUTION LOGIC ---
// Calculates sets per muscle group by joining workouts with the exercise library
$range=(int)($_GET['days']??0);
if(!in_array($range,[7,30,90],true))$range=0;
$period=$range?' AND w.date_logged >= DATE_SUB(CURDATE(), INTERVAL '.($range-1).' DAY) AND w.date_logged < DATE_ADD(CURDATE(), INTERVAL 1 DAY)':'';
$sql_muscle = "SELECT COALESCE(el.muscle,'Other') muscle, COUNT(w.id) as set_count 
        FROM workouts w
        LEFT JOIN (SELECT name,MIN(muscle) muscle FROM exercise_library GROUP BY name) el ON w.exercise_name = el.name
        WHERE w.user_id = '$user_id' $period
        GROUP BY el.muscle";

$res_muscle = mysqli_query($conn, $sql_muscle);
$labels = []; $data = [];
while($row = mysqli_fetch_assoc($res_muscle)) {
    $labels[] = $row['muscle'];
    $data[] = (int)$row['set_count'];
}
$has_data = !empty($labels);
if (!$has_data) { $labels = ['No Data']; $data = [1]; }

// --- 2. SUMMARY STATS ---
$today = date('Y-m-d');
$vol_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(weight * reps) as total FROM workouts WHERE user_id='$user_id' AND date_logged='$today'"));
$today_vol = $vol_res['total'] ?? 0;

// Calculate total sets for the dashboard
$total_sets = array_sum($data);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Workout Analytics | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --success: #2ecc71;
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
                radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.04) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(121,169,45, 0.04) 0%, transparent 50%);
            padding: 20px;
        }

        .container { width: 100%; max-width: 1000px; margin: 0 auto; }

        /* --- HEADER --- */
        .header { text-align: center; margin-bottom: 40px; padding: 20px 0; }
        .header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; margin: 0; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); font-size: 0.95rem; margin-top: 5px; font-weight: 500; }

        /* --- ANALYTICS LAYOUT --- */
        .analytics-grid {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 25px;
        }
        @media (max-width: 900px) { .analytics-grid { grid-template-columns: 1fr; } }

        .card { 
            background: var(--card); 
            border-radius: 28px; 
            padding: 35px; 
            border: 1px solid var(--border); 
            box-shadow: 0 20px 40px rgba(0,0,0,0.4); 
            backdrop-filter: blur(20px);
        }

        .section-label { 
            display: flex; 
            align-items: center; 
            gap: 12px;
            margin-bottom: 25px; 
            color: var(--text-dim); 
            text-transform: uppercase; 
            font-size: 0.75rem; 
            font-weight: 800; 
            letter-spacing: 2px; 
        }
        .section-label i { color: var(--brand); filter: drop-shadow(0 0 5px var(--brand)); }

        /* --- MUSCLE CHART --- */
        .chart-box { position: relative; height: 320px; display: flex; align-items: center; justify-content: center; margin-bottom: 30px; }
        .chart-center {
            position: absolute; text-align: center; pointer-events: none;
        }
        .chart-center span { display: block; font-family: 'JetBrains Mono', monospace; font-size: 2.5rem; font-weight: 900; color: white; line-height: 1; }
        .chart-center label { font-size: 0.6rem; color: var(--text-dim); font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }

        .legend-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }

        .legend-item {
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255, 0.02);
            padding: 8px 12px;
            border-radius: 12px;
            border: 1px solid transparent;
            transition: 0.3s;
        }
        .legend-item:hover { border-color: var(--border); background: rgba(255,255,255,0.04); }
        .dot { width: 8px; height: 8px; border-radius: 50%; }

        /* --- SUMMARY STATS --- */
        .stats-col { display: flex; flex-direction: column; gap: 20px; }
        .stat-pill {
            background: rgba(255,255,255,0.02);
            border: 1px solid var(--border);
            padding: 25px;
            border-radius: 24px;
            position: relative;
            overflow: hidden;
            transition: 0.3s ease;
        }
        .stat-pill:hover { transform: translateX(5px); border-color: var(--brand); }
        .stat-pill::before { content: ""; position: absolute; left: 0; top: 25%; height: 50%; width: 3px; background: var(--brand); border-radius: 0 4px 4px 0; box-shadow: 0 0 10px var(--brand); }
        
        .stat-v { font-family: 'JetBrains Mono', monospace; font-size: 1.8rem; font-weight: 800; color: white; display: block; }
        .stat-l { font-size: 0.65rem; color: var(--text-dim); font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px; }

        .back-btn { 
            display: block; text-align: center; margin-top: 40px; color: var(--text-dim); text-decoration: none; 
            font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 2px; transition: 0.3s;
        }
        .back-btn:hover { color: white; letter-spacing: 3px; }

        .empty-msg { text-align: center; color: var(--text-dim); padding: 40px 0; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=2"><script defer src="fp-ui.js?v=2"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-analytics"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <header class="header">
            <h1>Workout <span>Analytics</span></h1>
            <p>Track training volume and muscle group distribution</p>
        </header>
<div class="fp-chart-tools"><form class="fp-actions" method="get"><label>Muscle chart <select class="fp-chip" name="days" onchange="this.form.submit()"><?php foreach([0=>'All time',7=>'Last 7 days',30=>'Last 30 days',90=>'Last 90 days'] as $k=>$label):?><option value="<?=$k?>" <?=$range===$k?'selected':''?>><?=$label?></option><?php endforeach;?></select></label></form><a href="calendar.php" class="fp-chip">Activity calendar</a></div>

        <div class="analytics-grid">
            
            <!-- MAIN MODULE: MUSCLE DISTRIBUTION -->
            <div class="card">
                <div class="section-label">
                    <i class="fa-solid fa-microchip"></i> 
                    <span>Muscle Group Allocation</span>
                </div>
                
                <?php if ($has_data && $total_sets > 0): ?>
                <div class="chart-box">
                    <canvas id="muscleChart"></canvas>
                    <div class="chart-center">
                        <span><?php echo $total_sets; ?></span>
                        <label>Total Sets</label>
                    </div>
                </div>

                <div class="legend-grid">
                    <?php 
                    $colors = ['#00f0ff', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#2ecc71'];
                    foreach($labels as $index => $label): 
                        if($label == 'No Data') continue;
                        $c = $colors[$index % count($colors)];
                    ?>
                    <div class="legend-item">
                        <div class="dot" style="background:<?php echo $c; ?>; box-shadow: 0 0 8px <?php echo $c; ?>;"></div>
                        <div style="flex:1;">
                            <span style="display:block; font-weight:700; color:white;"><?php echo fpH($label); ?></span>
                            <span style="font-family:'JetBrains Mono'; font-size:0.65rem; color:var(--text-dim);"><?php echo $data[$index]; ?> sets</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <div class="empty-msg">
                        <i class="fa-solid fa-database fa-3x" style="margin-bottom:15px; opacity:0.1;"></i>
                        <p>No workouts logged yet.<br>Initialize your first log in the Workout Journal to unlock data.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SIDE MODULE: PERFORMANCE METRICS -->
            <div class="stats-col">
                <div class="stat-pill">
                    <span class="stat-l">Daily Training Volume</span>
                    <span class="stat-v"><?php echo number_format($today_vol); ?> <small style="font-size:0.8rem; color:var(--text-dim); font-weight:400;">KG</small></span>
                </div>

                <div class="stat-pill" style="background: rgba(241, 196, 15, 0.03); border-color: rgba(241, 196, 15, 0.2);">
                    <span class="stat-l" style="color: #f1c40f;">Top Muscle Group</span>
                    <?php 
                        $max_v = max($data);
                        $max_i = array_search($max_v, $data);
                        $primary = ($has_data) ? $labels[$max_i] : "N/A";
                    ?>
                    <span class="stat-v" style="font-size: 1.4rem; color:white;"><?php echo strtoupper($primary); ?></span>
                </div>

                <div class="card" style="padding:25px; border-style:dashed; background:rgba(255,255,255,0.01);">
                    <span class="stat-l"><i class="fa-solid fa-brain" style="color:var(--brand);"></i> Training Insight</span>
                    <p style="font-size:0.75rem; color:var(--text-dim); line-height:1.6; margin-top:10px;">
                        Data indicates high recruitment in the <strong><?php echo $primary; ?></strong> region. To ensure peak physical symmetry, balance your next session with opposing movement patterns.
                    </p>
                </div>
            </div>

        </div>

        
    </div>

    <script>
        <?php if ($has_data && $total_sets > 0): ?>
        const ctx = document.getElementById('muscleChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($data); ?>,
                    backgroundColor: ['#00f0ff', '#3498db', '#9b59b6', '#f1c40f', '#e67e22', '#e74c3c', '#2ecc71'],
                    borderWidth: 0,
                    hoverOffset: 20,
                    weight: 0.5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '84%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#111827',
                        titleFont: { size: 14, weight: 'bold' },
                        bodyFont: { size: 12 },
                        padding: 12,
                        displayColors: true,
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1
                    }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>
