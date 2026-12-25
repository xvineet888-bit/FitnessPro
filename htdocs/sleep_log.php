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
$message = ($_GET['msg'] ?? '') === 'saved' ? 'Sleep log saved!' : '';

// --- 1. HANDLE DELETE ACTION ---
if (isset($_POST['delete'])) {
    $delete_id = (int)$_POST['delete'];
    $sql_del = "DELETE FROM sleep_log WHERE id = '$delete_id' AND user_id = '$user_id'";
    if (mysqli_query($conn, $sql_del)) {
        header("Location: sleep_log.php?msg=deleted");
        exit();
    }
}

if (isset($_GET['msg']) && $_GET['msg'] == 'deleted') {
    $message = "Entry removed successfully.";
}

// --- 2. HANDLE SAVE ACTION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['hours'])) {
    $hours = (float)$_POST['hours'];
    $quality = mysqli_real_escape_string($conn, $_POST['quality']);
    $date = mysqli_real_escape_string($conn, $_POST['date']);

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date || $date > date('Y-m-d') || $hours <= 0 || $hours > 24) {
        $message = 'Check the date and enter up to 24 hours.';
    } else {
        $sql = "INSERT INTO sleep_log (user_id, hours, quality, date_logged) VALUES ('$user_id', '$hours', '$quality', '$date')";
        if (mysqli_query($conn, $sql)) {
            header('Location: sleep_log.php?msg=saved', true, 303);
            exit;
        } else {
            $message = 'Could not save your sleep log.';
        }
    }
}

// --- 3. FETCH 7-DAY HISTORY FOR CHART (Aggregated by Date) ---
// We use SUM(hours) in case the user logs multiple naps/sleeps in one calendar day
$sql_chart = "SELECT DATE(date_logged) AS day_key, SUM(hours) AS daily_total
              FROM sleep_log WHERE user_id='$user_id'
              AND date_logged >= CURDATE() - INTERVAL 6 DAY
              AND date_logged < CURDATE() + INTERVAL 1 DAY
              GROUP BY DATE(date_logged)";
$res_chart = mysqli_query($conn, $sql_chart);
$totals = [];
while ($res_chart && ($row = mysqli_fetch_assoc($res_chart))) {
    $totals[$row['day_key']] = (float)$row['daily_total'];
}
$chart_dates = [];
$chart_hours = [];
for ($offset = 6; $offset >= 0; --$offset) {
    $day = strtotime("-$offset days", strtotime('today'));
    $chart_dates[] = date('D', $day);
    $chart_hours[] = $totals[date('Y-m-d', $day)] ?? null;
}

// --- 4. FETCH RECENT ENTRIES FOR MANAGEMENT TABLE ---
$sql_history = "SELECT * FROM sleep_log WHERE user_id='$user_id' ORDER BY date_logged DESC, id DESC LIMIT 10";
$res_history = mysqli_query($conn, $sql_history);

// Latest Stats
$latest_sql = "SELECT quality, hours FROM sleep_log WHERE user_id='$user_id' ORDER BY date_logged DESC, id DESC LIMIT 1";
$latest_res = mysqli_query($conn, $latest_sql);
$latest_data = mysqli_fetch_assoc($latest_res);
$current_hours = $latest_data['hours'] ?? 0;
$recovery_score = ($current_hours > 0) ? min(100, round(($current_hours / 8) * 100)) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sleep Tracker | FitnessPro</title>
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
        }

        h1 { font-size: 2rem; margin: 0 0 5px 0; color: #9b59b6; text-transform: uppercase; letter-spacing: 1px; }
        .subtitle { color: #a9b3a8; font-size: 0.9rem; margin-bottom: 30px; }

        /* --- STATS GRID --- */
        .stats-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .stat-item { background: rgba(155,89,182, 0.1); padding: 20px; border-radius: 20px; border-left: 4px solid #9b59b6; text-align: center; }
        .stat-val { font-size: 2rem; font-weight: 800; display: block; }
        .stat-lbl { font-size: 0.7rem; color: #a9b3a8; text-transform: uppercase; font-weight: bold; }

        /* --- LOG FORM --- */
        .log-form { display: grid; grid-template-columns: 1.5fr 1.5fr 1fr auto; gap: 15px; align-items: end; background: rgba(0,0,0,0.2); padding: 20px; border-radius: 20px; }
        @media (max-width: 700px) { .log-form { grid-template-columns: 1fr; } }

        label { display: block; font-size: 0.75rem; color: #bdc3c7; margin-bottom: 6px; font-weight: 600; }
        input, select { width: 100%; padding: 12px; background: #202520; border: 1px solid #394239; border-radius: 12px; color: white; outline: none; }
        input:focus { border-color: #9b59b6; }

        .btn-save { padding: 12px 25px; background: #9b59b6; color: white; border: none; border-radius: 12px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-save:hover { background: white; color: #9b59b6; }

        /* --- HISTORY TABLE --- */
        .history-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .history-table th { text-align: left; font-size: 0.75rem; color: #9ca89b; text-transform: uppercase; padding: 12px; border-bottom: 1px solid #394239; }
        .history-table td { padding: 15px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 0.95rem; }
        .quality-badge { padding: 3px 10px; border-radius: 10px; font-size: 0.75rem; font-weight: bold; }
        .Excellent { background: rgba(46,204,113, 0.2); color: #2ecc71; }
        .Good { background: rgba(52,152,219, 0.2); color: #3498db; }
        .Fair { background: rgba(241,196,15, 0.2); color: #f1c40f; }
        .Poor { background: rgba(231,76,60, 0.2); color: #e74c3c; }

        .btn-del { color: #e74c3c; cursor: pointer; transition: 0.2s; opacity: 0.6; }
        .btn-del:hover { opacity: 1; transform: scale(1.2); }

        .chart-container { height: 220px; }
        .back-link { display: block; text-align: center; margin-top: 30px; color: #9ca89b; text-decoration: none; }
        .back-link:hover { color: white; }

        .msg-toast { position: fixed; top: 20px; background: #2ecc71; color: white; padding: 12px 25px; border-radius: 30px; font-weight: bold; z-index: 1000; display: <?php echo $message ? 'block' : 'none'; ?>; animation: slideDown 3s forwards; }
        @keyframes slideDown { 0%, 100% { transform: translateY(-100px); opacity: 0; } 10%, 90% { transform: translateY(0); opacity: 1; } }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-sleep_log"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <?php if($message): ?><div class="msg-toast"><?php echo $message; ?></div><?php endif; ?>

    <div class="container">
        <div class="glass-card">
            <h1><i class="fa-solid fa-bed"></i> Sleep Log</h1>
            <p class="subtitle">Track your sleep and recovery.</p>

            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-lbl">Latest Log</span>
                    <span class="stat-val"><?php echo $current_hours; ?>h</span>
                </div>
                <div class="stat-item" style="border-left-color: #f1c40f;">
                    <span class="stat-lbl">Recovery Score</span>
                    <span class="stat-val" style="color:#f1c40f;"><?php echo $recovery_score; ?>%</span>
                </div>
            </div>

            <form method="POST" class="log-form">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div>
                    <label>Hours</label>
                    <input type="number" name="hours" min="0.5" max="24" step="0.5" placeholder="7.5" required>
                </div>
                <div>
                    <label>Date</label>
                    <input type="date" name="date" max="<?=date('Y-m-d')?>" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div>
                    <label>Quality</label>
                    <select name="quality">
                        <option value="Excellent">Excellent</option>
                        <option value="Good" selected>Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Poor">Poor</option>
                    </select>
                </div>
                <button type="submit" class="btn-save">Save Log</button>
            </form>
        </div>

        <div class="glass-card">
            <span class="stat-lbl" style="margin-bottom:15px; display:block;">Weekly Sleep Trend</span>
            <div class="chart-container">
                <canvas id="sleepChart"></canvas>
            </div>
        </div>

        <div class="glass-card">
            <span class="stat-lbl" style="margin-bottom:15px; display:block;">Sleep History</span>
            <div style="overflow-x:auto;">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Hours</th>
                            <th>Quality</th>
                            <th style="text-align:right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($res_history)): ?>
                        <tr>
                            <td style="color:#bdc3c7;"><?php echo date('M d', strtotime($row['date_logged'])); ?></td>
                            <td style="font-weight:bold;"><?php echo $row['hours']; ?>h</td>
                            <td><span class="quality-badge <?php echo $row['quality']; ?>"><?php echo $row['quality']; ?></span></td>
                            <td style="text-align:right;">
                                <form method="post" action="sleep_log.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$row['id']; ?>" class="btn-del" data-ask="Delete this record?">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button></form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        
    </div>

    <script>
        const ctx = document.getElementById('sleepChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(155, 89, 182, 0.6)');
        gradient.addColorStop(1, 'rgba(155, 89, 182, 0.1)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_dates); ?>,
                datasets: [{
                    label: 'Total Hours',
                    data: <?php echo json_encode($chart_hours); ?>,
                    borderColor: '#9b59b6',
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 5,
                    pointBackgroundColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { color: '#64748b' } },
                    x: { grid: { display: false }, ticks: { color: '#64748b' } }
                }
            }
        });
    </script>
</body>
</html>
