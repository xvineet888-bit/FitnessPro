<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

// Diagnostic: Show errors if they happen
error_reporting(E_ALL);
ini_set('display_errors', '0');

if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');
$message = '';
if (isset($_GET['added'])) $message = 'Hydrated! +' . (int)$_GET['added'] . ' ml';
if (($_GET['msg'] ?? '') === 'removed') $message = 'Last entry removed.';
if (($_GET['msg'] ?? '') === 'empty') $message = 'No entries today.';

// --- 1. HANDLE ACTIONS (ADD / DELETE) ---

// ADD WATER
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['amt'])) {
    $amt = (int)$_POST['amt'];
    if ($amt > 0) {
        $sql = "INSERT INTO water_log (user_id, amount_ml, date_logged) VALUES ('$user_id', '$amt', '$today')";
        if (mysqli_query($conn, $sql)) {
            header("Location: water_log.php?added=$amt", true, 303);
            exit;
        }
    }
}

// DELETE SPECIFIC ENTRY
if (isset($_POST['delete'])) {
    $del_id = (int)$_POST['delete'];
    $sql_del = "DELETE FROM water_log WHERE id = '$del_id' AND user_id = '$user_id'";
    if (mysqli_query($conn, $sql_del)) {
        header("Location: water_log.php?msg=deleted");
        exit();
    }
}

// QUICK UNDO (Delete last entry for today)
if (isset($_POST['undo'])) {
    $sql_undo = "DELETE FROM water_log WHERE user_id = '$user_id' AND date_logged = '$today' ORDER BY id DESC LIMIT 1";
    if (mysqli_query($conn, $sql_undo)) {
        header('Location: water_log.php?msg=' . (mysqli_affected_rows($conn) ? 'removed' : 'empty'), true, 303);
        exit;
    }
}

if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') {
    $message = "Entry deleted.";
}

// --- 2. FETCH DATA FOR UI ---

// Today's Total
$sql_today = "SELECT SUM(amount_ml) as total FROM water_log WHERE user_id='$user_id' AND date_logged='$today'";
$res_today = mysqli_query($conn, $sql_today);
$row_today = mysqli_fetch_assoc($res_today);
$current_intake = $row_today['total'] ?? 0;

// Dynamic Goal Calculation
$sql_weight = "SELECT weight FROM weight_log WHERE user_id='$user_id' ORDER BY date_logged DESC, id DESC LIMIT 1";
$res_weight = mysqli_query($conn, $sql_weight);
$weight_row = mysqli_fetch_assoc($res_weight);
$weight = $weight_row ? $weight_row['weight'] : 70; 
$goal = round($weight * 35);
if ($goal < 1500) $goal = 2500; 

$percentage = min(100, ($current_intake / $goal) * 100);

// Weekly Chart Data (Aggregated by Date)
$sql_chart = "SELECT DATE(date_logged) AS day_key, SUM(amount_ml) AS daily_total
              FROM water_log WHERE user_id='$user_id'
              AND date_logged >= CURDATE() - INTERVAL 6 DAY
              AND date_logged < CURDATE() + INTERVAL 1 DAY
              GROUP BY DATE(date_logged)";
$res_chart = mysqli_query($conn, $sql_chart);
$totals = [];
while ($res_chart && ($row = mysqli_fetch_assoc($res_chart))) {
    $totals[$row['day_key']] = (float)$row['daily_total'];
}
$chart_labels = [];
$chart_data = [];
for ($offset = 6; $offset >= 0; --$offset) {
    $day = strtotime("-$offset days", strtotime('today'));
    $chart_labels[] = date('D', $day);
    $chart_data[] = $totals[date('Y-m-d', $day)] ?? 0;
}

// Recent Logs List
$sql_recent = "SELECT * FROM water_log WHERE user_id='$user_id' ORDER BY id DESC LIMIT 8";
$res_recent = mysqli_query($conn, $sql_recent);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Tracker | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { margin: 0; background: #151815; color: white; display: flex; justify-content: center; padding: 40px 20px; min-height: 100vh; }
        .container { width: 100%; max-width: 800px; }

        .glass-card {
            background: rgba(255,255,255, 0.03);
            border: 1px solid rgba(255,255,255, 0.1);
            border-radius: 30px;
            padding: 30px;
            backdrop-filter: blur(15px);
            margin-bottom: 25px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.4);
            text-align: center;
        }

        h1 { font-size: 1.8rem; margin: 0; color: #3498db; text-transform: uppercase; letter-spacing: 1px; }
        .subtitle { color: #a9b3a8; font-size: 0.85rem; margin-bottom: 25px; }

        /* --- BOTTLE ANIMATION --- */
        .bottle-wrapper { display: flex; flex-direction: column; align-items: center; margin-bottom: 20px; }
        .bottle-container {
            width: 100px;
            height: 180px;
            background: rgba(255,255,255, 0.05);
            border: 3px solid rgba(255,255,255, 0.2);
            border-radius: 0 0 25px 25px;
            position: relative;
            overflow: hidden;
            box-shadow: inset 0 0 15px rgba(0,0,0,0.2);
        }
        .water-fill {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            background: #3498db;
            height: <?php echo $percentage; ?>%;
            transition: height 1.2s ease-in-out;
        }
        .water-fill::before {
            content: "";
            position: absolute;
            top: -10px;
            left: 0;
            width: 200%;
            height: 15px;
            background: url('data:image/svg+xml;utf8,<svg viewBox="0 0 100 20" xmlns="http://www.w3.org/2000/svg"><path d="M0 10 Q 25 0 50 10 T 100 10 V 20 H 0 Z" fill="%233498db"/></svg>');
            background-size: 50% 100%;
            animation: wave 3s linear infinite;
        }
        @keyframes wave { 0% { transform: translateX(0); } 100% { transform: translateX(-50%); } }

        .current-val { font-size: 3rem; font-weight: 800; display: block; line-height: 1; margin-top: 15px; }
        .goal-val { color: #9ca89b; font-size: 0.9rem; font-weight: bold; }

        /* --- BUTTONS --- */
        .controls { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
        .btn-water {
            background: rgba(52,152,219, 0.1);
            border: 1px solid #3498db;
            color: white;
            padding: 12px;
            border-radius: 15px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-water:hover { background: #3498db; transform: translateY(-2px); }
        
        .btn-undo {
            background: none;
            border: 1px dashed #e74c3c;
            color: #e74c3c;
            padding: 8px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 0.8rem;
            margin-top: 15px;
            transition: 0.3s;
        }
        .btn-undo:hover { background: #e74c3c; color: white; }

        /* --- HISTORY TABLE --- */
        .history-table { width: 100%; border-collapse: collapse; margin-top: 10px; text-align: left; }
        .history-table th { font-size: 0.7rem; color: #9ca89b; text-transform: uppercase; padding: 10px; border-bottom: 1px solid #394239; }
        .history-table td { padding: 12px 10px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.9rem; }
        .btn-del { color: #e74c3c; cursor: pointer; transition: 0.2s; opacity: 0.6; }
        .btn-del:hover { opacity: 1; transform: scale(1.1); }

        .chart-container { height: 200px; margin-top: 10px; }
        .back-link { display: block; text-align: center; margin-top: 30px; color: #9ca89b; text-decoration: none; font-size: 0.9rem; }
        .back-link:hover { color: white; }

        /* TOAST */
        .msg-toast {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: #2ecc71;
            color: white;
            padding: 10px 25px;
            border-radius: 30px;
            font-weight: bold;
            z-index: 1000;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
            animation: slideDown 3s forwards;
            display: <?php echo $message ? 'block' : 'none'; ?>;
        }
        @keyframes slideDown { 0%, 100% { top: -60px; opacity: 0; } 10%, 90% { top: 20px; opacity: 1; } }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-water_log"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="msg-toast"><?php echo $message; ?></div>

    <div class="container">
        <!-- TOP SECTION: ANIMATION & INPUT -->
        <div class="glass-card">
            <h1><i class="fa-solid fa-droplet"></i> Hydration</h1>
            <p class="subtitle">Track your daily water intake.</p>

            <div class="bottle-wrapper">
                <div class="bottle-container">
                    <div class="water-fill"></div>
                </div>
                <span class="current-val"><?php echo $current_intake; ?>ml</span>
                <span class="goal-val">of <?php echo $goal; ?>ml Target</span>
            </div>

            <form method="POST" class="controls">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" name="amt" value="250" class="btn-water">
                    <i class="fa-solid fa-glass-water"></i> +250ml
                </button>
                <button type="submit" name="amt" value="500" class="btn-water">
                    <i class="fa-solid fa-bottle-water"></i> +500ml
                </button>
            </form>

            <form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" name="undo" class="btn-undo">
                    <i class="fa-solid fa-rotate-left"></i> Undo Last Entry
                </button>
            </form>
        </div>

        <!-- MIDDLE SECTION: WEEKLY CHART -->
        <div class="glass-card">
            <h3 style="margin-top:0; font-size:1rem; color:#94a3b8; text-align:left;">
                <i class="fa-solid fa-chart-simple"></i> 7-Day Hydration Trend
            </h3>
            <div class="chart-container">
                <canvas id="waterChart"></canvas>
            </div>
        </div>

        <!-- BOTTOM SECTION: RECENT LOGS -->
        <div class="glass-card">
            <h3 style="margin-top:0; font-size:1rem; color:#94a3b8; text-align:left;">
                <i class="fa-solid fa-clock-rotate-left"></i> Recent Activity
            </h3>
            <div style="overflow-x:auto;">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Time / Date</th>
                            <th>Amount</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($res_recent)): ?>
                        <tr>
                            <td style="color:#bdc3c7;">
                                <?php 
                                    $d = strtotime($row['date_logged']);
                                    echo (date('Y-m-d') == $row['date_logged']) ? "Today" : date('M d', $d);
                                ?>
                            </td>
                            <td style="font-weight:bold; color:#3498db;"><?php echo $row['amount_ml']; ?> ml</td>
                            <td style="text-align:right;">
                                <form method="post" action="water_log.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$row['id']; ?>" class="btn-del" data-ask="Delete this record?">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button></form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if(mysqli_num_rows($res_recent) == 0): ?>
                        <tr><td colspan="3" style="text-align:center; color:#64748b;">No logs found yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        
    </div>

    <script>
        const ctx = document.getElementById('waterChart').getContext('2d');
        
        const gradient = ctx.createLinearGradient(0, 0, 0, 200);
        gradient.addColorStop(0, 'rgba(52, 152, 219, 0.8)');
        gradient.addColorStop(1, 'rgba(52, 152, 219, 0.1)');

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Total ml',
                    data: <?php echo json_encode($chart_data); ?>,
                    backgroundColor: gradient,
                    borderColor: '#3498db',
                    borderWidth: 1,
                    borderRadius: 8,
                    barThickness: 25
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { color: '#64748b', stepSize: 500 }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b' }
                    }
                }
            }
        });
    </script>
</body>
</html>
