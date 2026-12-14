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
$message = "";
$pr_broken = false;

// --- 2. ADD WORKOUT (MULTI-SET + RPE + PR DETECTION) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['exercise'])) {
    $exercise = mysqli_real_escape_string($conn, $_POST['exercise']);
    $date = $_POST['date'] ?? '';
    if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || !checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))) { http_response_code(400); exit('Invalid date.'); }
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    
    $weights = isset($_POST['weights']) ? $_POST['weights'] : [];
    $reps_array = isset($_POST['reps']) ? $_POST['reps'] : [];
    $rpes = isset($_POST['rpes']) ? $_POST['rpes'] : []; 

    if ($exercise && !empty($weights) && is_array($weights)) {
        // --- PR DETECTION INTELLIGENCE ---
        $prev_max_res = mysqli_query($conn, "SELECT MAX(weight) as max_w FROM workouts WHERE user_id='$user_id' AND exercise_name='$exercise'");
        $prev_max = mysqli_fetch_assoc($prev_max_res)['max_w'] ?? 0;

        $success = true;
        for ($i = 0; $i < count($weights); $i++) {
            $w = (float)$weights[$i];
            $r = isset($reps_array[$i]) ? (int)$reps_array[$i] : 0;
            $rpe = isset($rpes[$i]) ? (int)$rpes[$i] : 0;
            $set_num = $i + 1;

            if ($w > 0 && $r > 0) {
                // Trigger PR celebration if weight exceeds historical max
                if ($w > $prev_max) { $pr_broken = true; }

                $sql = "INSERT INTO workouts (user_id, exercise_name, sets, reps, weight, rpe, notes, date_logged) 
                        VALUES ('$user_id', '$exercise', '$set_num', '$r', '$w', '$rpe', '$notes', '$date')";
                if (!mysqli_query($conn, $sql)) { $success = false; }
            }
        }
        
        if ($success) {
            if ($pr_broken) { $_SESSION['neural_strike'] = $exercise; }
            $_SESSION['workout_msg'] = $pr_broken ? "NEW PERSONAL RECORD DETECTED! ⚡" : "Session logged! 🔥";
            header("Location: workout_journal.php");
            exit();
        } else {
            $message = "Error saving data.";
        }
    }
}

// --- 3. DELETE LOG ---
if (isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    mysqli_query($conn, "DELETE FROM workouts WHERE id='$id' AND user_id='$user_id'");
    header("Location: workout_journal.php");
    exit();
}

// --- 4. FETCH & GROUP HISTORY ---
$sql_fetch = "SELECT * FROM workouts WHERE user_id='$user_id' ORDER BY date_logged ASC, id ASC";
$result = mysqli_query($conn, $sql_fetch);

$chart_data = []; 
$grouped_history = []; 

while($row = mysqli_fetch_assoc($result)) {
    $ex_name = $row['exercise_name'];
    $date_raw = $row['date_logged'];
    $date_formatted = date('M d', strtotime($date_raw));
    $weight = (float)$row['weight'];
    
    if (!isset($chart_data[$ex_name])) { $chart_data[$ex_name] = []; }
    $chart_data[$ex_name][] = ['date' => $date_formatted, 'weight' => $weight];

    $group_key = $date_raw . '_' . $ex_name;
    if (!isset($grouped_history[$group_key])) {
        $grouped_history[$group_key] = [
            'date' => $date_formatted,
            'name' => $ex_name,
            'notes' => $row['notes'],
            'sets' => [],
            'total_vol' => 0
        ];
    }
    
    $grouped_history[$group_key]['sets'][] = [
        'id' => $row['id'],
        'set_num' => $row['sets'],
        'reps' => $row['reps'],
        'weight' => $row['weight'],
        'rpe' => $row['rpe']
    ];
    
    $grouped_history[$group_key]['total_vol'] += ($row['reps'] * $row['weight']);
}

$grouped_history = array_reverse($grouped_history);
$exercise_names = array_keys($chart_data);
sort($exercise_names);

$message = $_SESSION['workout_msg'] ?? "";
$strike_exercise = $_SESSION['neural_strike'] ?? "";
unset($_SESSION['workout_msg'], $_SESSION['neural_strike']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Workout Journal | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --brand: #f39c12;
            --brand-glow: rgba(243,156,18, 0.3);
            --bg: #101210;
            --card: rgba(27,32,27, 0.8);
            --border: rgba(255,255,255, 0.08);
            --text-dim: #a9b3a8;
            --danger: #ff4757;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', 'Segoe UI', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: radial-gradient(circle at 0% 0%, rgba(243,156,18, 0.05) 0%, transparent 50%),
                              radial-gradient(circle at 100% 100%, rgba(185,243,75, 0.05) 0%, transparent 50%);
            padding: 20px 15px 120px 15px; /* Bottom padding for the timer dock */
        }

        .container { max-width: 1000px; margin: 0 auto; }

        /* HEADER & NAVIGATION */
        .nav-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; padding: 0 5px; }
        .exit-btn { color: var(--text-dim); text-decoration: none; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; gap: 8px; }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-size: 2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); margin-top: 5px; font-size: 0.85rem; font-weight: 500; }

        /* TOAST */
        .toast { background: rgba(46,204,113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; padding: 12px; border-radius: 12px; text-align: center; margin-bottom: 20px; font-weight: bold; font-size: 0.9rem; }

        /* LOG PANEL */
        .log-panel { background: var(--card); backdrop-filter: blur(15px); border: 1px solid var(--border); border-radius: 24px; padding: 20px; margin-bottom: 35px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        @media (max-width: 480px) { .meta-grid { grid-template-columns: 1fr; } }
        
        .field-group { display: flex; flex-direction: column; gap: 6px; }
        .field-group label { font-size: 0.65rem; font-weight: 800; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-left: 5px; }

        input, select { background: rgba(0,0,0,0.3); border: 1px solid var(--border); padding: 12px 15px; border-radius: 12px; color: white; font-size: 16px; outline: none; transition: 0.3s; width: 100%; }
        input:focus, select:focus { border-color: var(--brand); background: rgba(0,0,0,0.5); }

        /* SET ROWS */
        .matrix-header { display: grid; grid-template-columns: 45px 1fr 1fr 1fr 40px; gap: 8px; margin-bottom: 10px; color: #929e91; font-size: 0.6rem; font-weight: 900; text-transform: uppercase; padding: 0 5px; }
        @media (max-width: 550px) { .matrix-header { display: none; } }

        .set-row { display: grid; grid-template-columns: 45px 1fr 1fr 1fr 40px; gap: 8px; align-items: center; margin-bottom: 12px; animation: fadeIn 0.3s ease-out; }

        @media (max-width: 550px) {
            .set-row { grid-template-columns: 40px 1fr 1fr; grid-template-areas: "badge input1 input2" "badge select1 remove"; background: rgba(255,255,255,0.02); padding: 12px; border-radius: 16px; border: 1px solid var(--border); }
            .set-badge { grid-area: badge; }
            .set-row input[name="weights[]"] { grid-area: input1; }
            .set-row input[name="reps[]"] { grid-area: input2; }
            .set-row select { grid-area: select1; }
            .btn-remove { grid-area: remove; }
        }

        .set-badge { width: 32px; height: 32px; background: rgba(243,156,18, 0.1); color: var(--brand); display: flex; align-items: center; justify-content: center; border-radius: 50%; font-weight: 900; font-size: 0.75rem; border: 1px solid var(--brand); margin: 0 auto; }
        .btn-remove { background: none; border: none; color: #929e91; cursor: pointer; font-size: 1rem; text-align: center; }

        .actions-row { display: flex; flex-direction: column; gap: 12px; margin-top: 20px; }
        @media (min-width: 600px) { .actions-row { flex-direction: row; } }
        .btn-sub { flex: 1; padding: 16px; border-radius: 14px; font-weight: 900; cursor: pointer; font-size: 0.9rem; text-transform: uppercase; border: none; transition: 0.3s; }
        .btn-add-set { background: rgba(255,255,255,0.05); color: white; border: 1px dashed var(--border); }
        .btn-log { background: var(--brand); color: #000; box-shadow: 0 10px 20px var(--brand-glow); }

        /* PERFORMANCE CHARTS */
        .chart-card { background: var(--card); border: 1px solid var(--border); border-radius: 24px; padding: 20px; margin-bottom: 35px; }
        .chart-header { display: flex; flex-direction: column; gap: 15px; margin-bottom: 20px; }
        @media (min-width: 500px) { .chart-header { flex-direction: row; justify-content: space-between; align-items: center; } }
        #exerciseSelect { width: auto; min-width: 150px; background: #151815; color: var(--brand); border-color: var(--brand); padding: 8px 12px; font-size: 0.8rem; }

        /* HISTORY FEED */
        .section-title { font-size: 1rem; font-weight: 900; margin-bottom: 20px; color: white; text-transform: uppercase; display: flex; align-items: center; gap: 10px; }
        .section-title::after { content: ""; flex: 1; height: 1px; background: var(--border); }
        .session-card { background: var(--card); border-radius: 24px; margin-bottom: 20px; border: 1px solid var(--border); overflow: hidden; }
        .session-head { padding: 15px 20px; background: rgba(255,255,255,0.02); display: flex; flex-direction: column; gap: 10px; }
        @media (min-width: 500px) { .session-head { flex-direction: row; justify-content: space-between; align-items: center; } }
        .vol-badge { background: var(--brand); color: #000; padding: 4px 10px; border-radius: 8px; font-weight: 900; font-size: 0.75rem; }
        .sets-matrix { width: 100%; border-collapse: collapse; }
        .sets-matrix th { text-align: left; padding: 10px 15px; font-size: 0.6rem; color: #929e91; text-transform: uppercase; font-weight: 900; border-bottom: 1px solid var(--border); }
        .sets-matrix td { padding: 12px 15px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 0.85rem; }
        .rpe-tag { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 0.65rem; font-weight: 900; color: white; }
        .rpe-high { background: #ef4444; }
        .rpe-mod { background: #3b82f6; }
        .rpe-low { background: #10b981; }

        /* --- REST TIMER DOCK --- */
        .timer-dock {
            position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%);
            background: rgba(21,24,21, 0.95); backdrop-filter: blur(20px);
            border: 1px solid var(--brand); border-radius: 20px; padding: 15px 20px;
            display: flex; align-items: center; gap: 15px; z-index: 1000;
            box-shadow: 0 0 30px rgba(243,156,18, 0.2);
            transition: 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .timer-val { font-family: 'JetBrains Mono', monospace; font-size: 1.6rem; font-weight: 800; color: var(--brand); min-width: 70px; text-align: center; }
        .timer-controls { display: flex; gap: 6px; }
        .t-btn { background: rgba(255,255,255,0.05); border: 1px solid var(--border); color: white; padding: 8px 10px; border-radius: 10px; font-size: 0.65rem; font-weight: 800; cursor: pointer; }
        .t-btn.active { background: var(--brand); color: #000; border-color: var(--brand); }

        /* --- NEW PERSONAL RECORD (PR BANNER) --- */
        #pr-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(243,156,18, 0.1); z-index: 9999;
            display: none; justify-content: center; align-items: center;
            backdrop-filter: blur(10px); animation: flash 0.5s infinite alternate;
        }
        .strike-card { background: #000; padding: 40px; border-radius: 30px; border: 4px solid var(--brand); text-align: center; box-shadow: 0 0 100px var(--brand); }
        .strike-card h2 { font-size: 2.5rem; font-weight: 900; margin-bottom: 10px; color: var(--brand); }
        @keyframes flash { from { background: rgba(243,156,18, 0); } to { background: rgba(243,156,18, 0.2); } }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
</head>
<body class="fp-cinema fp-workspace fp-workout_journal"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="dashboard.php">Home</a><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <!-- NEW PERSONAL RECORD CELEBRATION Overlay -->
    <div id="pr-overlay" onclick="this.style.display='none'">
        <div class="strike-card">
            <i class="fa-solid fa-bolt-lightning" style="font-size: 3rem; color: var(--brand); margin-bottom: 20px;"></i>
            <h2>NEW PERSONAL RECORD</h2>
            <p style="text-transform: uppercase; font-weight: 900; letter-spacing: 2px;">New Personal Best</p>
            <p style="color: var(--brand); font-size: 1.4rem; margin-top: 10px;"><?php echo $strike_exercise; ?></p>
            <p style="font-size: 0.7rem; margin-top: 30px; opacity: 0.5;">Tap to close</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-bar">
            <a href="dashboard.php" class="exit-btn"><i class="fa-solid fa-arrow-left"></i> Dashboard </a>
            <div style="font-weight: 900; font-size: 0.6rem; color: var(--brand); text-transform: uppercase; letter-spacing: 1px;">Workout Log</div>
        </div>

        <div class="header">
            <h1>Training <span>Journal</span></h1>
            <p>Log your workouts and review training history.</p>
        </div>

        <?php if($message): ?><div class="toast"><?php echo $message; ?></div><?php endif; ?>

        <!-- SESSION LOGGING PANEL -->
        <div class="log-panel">
            <form method="post">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="meta-grid">
                    <div class="field-group">
                        <label>Exercise</label>
                        <input type="text" name="exercise" placeholder="e.g. Bench Press" required list="exercise-list">
                        <datalist id="exercise-list">
                            <?php foreach($exercise_names as $name): ?>
                                <option value="<?php echo htmlspecialchars($name); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="field-group">
                        <label>Date</label>
                        <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="field-group" style="margin-bottom: 20px;">
                    <label>Workout Notes</label>
                    <input type="text" name="notes" placeholder="Personal records, technique or other notes...">
                </div>

                <div class="sets-manager">
                    <div class="matrix-header">
                        <div>Set</div>
                        <div>Weight</div>
                        <div>Reps</div>
                        <div>RPE</div>
                        <div></div>
                    </div>

                    <div id="sets-container">
                        <div class="set-row">
                            <div class="set-badge">1</div>
                            <input type="number" name="weights[]" step="0.5" placeholder="KG" required>
                            <input type="number" name="reps[]" placeholder="Reps" required>
                            <select name="rpes[]">
                                <option value="10">RPE 10</option><option value="9">RPE 9</option><option value="8" selected>RPE 8</option>
                                <option value="7">RPE 7</option><option value="6">RPE 6</option><option value="5">RPE 5</option>
                            </select>
                            <button type="button" class="btn-remove" onclick="removeSet(this)"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>
                </div>

                <div class="actions-row">
                    <button type="button" class="btn-sub btn-add-set" onclick="addSet()"><i class="fa-solid fa-plus"></i> Add Set</button>
                    <button type="submit" class="btn-sub btn-log">Save Workout</button>
                </div>
            </form>
        </div>

        <!-- PERFORMANCE CHARTS -->
        <?php if (!empty($chart_data)): ?>
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fa-solid fa-chart-line" style="color:var(--brand);"></i> Training Volume</h3>
                <select id="exerciseSelect" onchange="updateChart()">
                    <?php foreach($exercise_names as $name): ?>
                        <option value="<?php echo htmlspecialchars($name); ?>"><?php echo htmlspecialchars($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="height: 250px;">
                <canvas id="strengthChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- HISTORY FEED -->
        <h2 class="section-title"><i class="fa-solid fa-database"></i> Workout History</h2>
        <div class="history-feed">
            <?php if (count($grouped_history) > 0): ?>
                <?php foreach($grouped_history as $group): ?>
                <div class="session-card">
                    <div class="session-head">
                        <div class="session-info">
                            <span class="session-date"><?php echo $group['date']; ?></span>
                            <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                        </div>
                        <div class="vol-badge"><?php echo number_format($group['total_vol']); ?> KG VOL</div>
                    </div>
                    <div style="overflow-x:auto;">
                        <table class="sets-matrix">
                            <thead>
                                <tr><th>Set</th><th>Load</th><th>Reps</th><th>RPE</th><th style="text-align:right;"></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($group['sets'] as $set): 
                                    $rpe_class = ($set['rpe'] >= 9) ? 'rpe-high' : (($set['rpe'] >= 7) ? 'rpe-mod' : 'rpe-low');
                                ?>
                                <tr>
                                    <td style="font-weight:900; color:var(--brand);"><?php echo $set['set_num']; ?></td>
                                    <td style="font-weight:700; color:white;"><?php echo $set['weight']; ?>kg</td>
                                    <td><?php echo $set['reps']; ?></td>
                                    <td><span class="rpe-tag <?php echo $rpe_class; ?>">RPE <?php echo $set['rpe']; ?></span></td>
                                    <td style="text-align:right;"><form method="post" action="workout_journal.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$set['id']; ?>" style="color:#374151;" onclick="return confirm('Erase?');"><i class="fa-solid fa-trash-can"></i></button></form></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; color:#4b5563; padding:40px;">No workouts logged yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- TACTICAL TIMER DOCK -->
    <div class="timer-dock" id="timerDock">
        <div class="timer-val" id="timeDisplay">00:00</div>
        <div class="timer-controls">
            <button class="t-btn" onclick="startTimer(60)">60s</button>
            <button class="t-btn" onclick="startTimer(90)">90s</button>
            <button class="t-btn" onclick="startTimer(120)">120s</button>
            <button class="t-btn" style="color: var(--danger);" onclick="resetTimer()"><i class="fa-solid fa-stop"></i></button>
        </div>
    </div>

    <script>
        // Trigger Neural Strike Overlay
        <?php if($strike_exercise): ?>
        document.getElementById('pr-overlay').style.display = 'flex';
        setTimeout(() => { document.getElementById('pr-overlay').style.display = 'none'; }, 6000);
        <?php endif; ?>

        // Rest Timer Logic
        let timerInterval;
        function startTimer(seconds) {
            clearInterval(timerInterval);
            let time = seconds;
            const display = document.getElementById('timeDisplay');
            document.querySelectorAll('.t-btn').forEach(b => b.classList.remove('active'));
            event.target.classList.add('active');

            timerInterval = setInterval(() => {
                let m = Math.floor(time / 60);
                let s = time % 60;
                display.innerText = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                if (time <= 0) {
                    clearInterval(timerInterval);
                    display.innerText = "READY";
                    if (navigator.vibrate) navigator.vibrate([100, 50, 100]);
                }
                time--;
            }, 1000);
        }

        function resetTimer() {
            clearInterval(timerInterval);
            document.getElementById('timeDisplay').innerText = "00:00";
            document.querySelectorAll('.t-btn').forEach(b => b.classList.remove('active'));
        }

        function addSet() {
            const container = document.getElementById('sets-container');
            const rowCount = container.children.length + 1;
            const div = document.createElement('div');
            div.className = 'set-row';
            div.innerHTML = `
                <div class="set-badge">${rowCount}</div>
                <input type="number" name="weights[]" step="0.5" placeholder="KG" required>
                <input type="number" name="reps[]" placeholder="Reps" required>
                <select name="rpes[]">
                    <option value="10">RPE 10</option><option value="9">RPE 9</option><option value="8" selected>RPE 8</option>
                    <option value="7">RPE 7</option><option value="6">RPE 6</option><option value="5">RPE 5</option>
                </select>
                <button type="button" class="btn-remove" onclick="removeSet(this)"><i class="fa-solid fa-xmark"></i></button>
            `;
            container.appendChild(div);
            setTimeout(() => { div.scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 100);
        }

        function removeSet(btn) {
            const container = document.getElementById('sets-container');
            if (container.children.length > 1) {
                btn.parentElement.closest('.set-row').remove();
                Array.from(container.children).forEach((child, index) => {
                    child.querySelector('.set-badge').textContent = index + 1;
                });
            }
        }

        const allData = <?php echo json_encode($chart_data); ?>;
        let strengthChart;

        function renderChart(exerciseName) {
            const ctx = document.getElementById('strengthChart').getContext('2d');
            const dataPoints = allData[exerciseName] || [];
            if(strengthChart) strengthChart.destroy();

            strengthChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: dataPoints.map(d => d.date),
                    datasets: [{
                        label: 'Max Load',
                        data: dataPoints.map(d => d.weight),
                        borderColor: '#f39c12',
                        backgroundColor: 'rgba(243, 156, 18, 0.05)',
                        borderWidth: 3,
                        tension: 0.4,
                        fill: true,
                        pointRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: '#6b7280', font: { size: 10 } }, grid: { display: false } },
                        y: { ticks: { color: '#6b7280', font: { size: 10 } }, grid: { color: 'rgba(255,255,255,0.03)' } }
                    }
                }
            });
        }

        function updateChart() { renderChart(document.getElementById('exerciseSelect').value); }
        window.onload = function() { 
            const keys = Object.keys(allData); 
            if(keys.length > 0) renderChart(keys[0]); 
        };
    </script>
</body>
</html>