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
$message = "";
$pr_broken = false;

// Save all sets together. A failed set should never produce a success message.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['exercise'])) {
    $exercise = is_string($_POST['exercise']) ? trim($_POST['exercise']) : '';
    $notes = is_string($_POST['notes'] ?? null) ? trim($_POST['notes']) : '';
    $date = $_POST['date'] ?? '';
    $weights = $_POST['weights'] ?? [];
    $reps = $_POST['reps'] ?? [];
    $rpes = $_POST['rpes'] ?? [];
    $valid = $exercise !== '' && is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
        && checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))
        && is_array($weights) && is_array($reps) && is_array($rpes)
        && count($weights)>0 && count($weights)<=300 && count($weights)===count($reps) && count($weights)===count($rpes);
    if ($valid) {
        for ($i=0; $i<count($weights); $i++) {
            if (!is_numeric($weights[$i] ?? null) || !is_finite((float)$weights[$i]) || $weights[$i]<=0 ||
                !filter_var($reps[$i] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ||
                !filter_var($rpes[$i] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>10]])) {
                $valid=false;
                break;
            }
        }
    }
    if (!$valid) {
        $message='Check the date and exercise. Each set needs a positive weight and rep count, with RPE from 5 to 10.';
    } else {
        try {
            if (!mysqli_begin_transaction($conn)) throw new RuntimeException();
            $best=mysqli_prepare($conn,'SELECT MAX(weight) FROM workouts WHERE user_id=? AND exercise_name=?');
            if (!$best || !mysqli_stmt_bind_param($best,'is',$user_id,$exercise) || !mysqli_stmt_execute($best)
                || !mysqli_stmt_bind_result($best,$prev_max) || !mysqli_stmt_fetch($best)) throw new RuntimeException();
            mysqli_stmt_close($best);
            $insert=mysqli_prepare($conn,'INSERT INTO workouts (user_id,exercise_name,sets,reps,weight,rpe,notes,date_logged) VALUES (?,?,?,?,?,?,?,?)');
            if (!$insert || !mysqli_stmt_bind_param($insert,'isiidiss',$user_id,$exercise,$num,$r,$w,$rpe,$notes,$date)) throw new RuntimeException();
            $peak=0;
            foreach ($weights as $i=>$load) {
                $num=$i+1;
                $w=(float)$load;
                $r=(int)$reps[$i];
                $rpe=(int)$rpes[$i];
                $peak=max($peak,$w);
                if (!mysqli_stmt_execute($insert)) throw new RuntimeException();
            }
            if (!mysqli_commit($conn)) throw new RuntimeException();
            if ($peak>(float)$prev_max) {
                $_SESSION['neural_strike']=$exercise;
                $_SESSION['fp_peak']=$peak.' kg'.($prev_max===null?' · First recorded lift':' · +'.round($peak-$prev_max,3).' kg');
            }
            $_SESSION['workout_msg']=count($weights).' set'.(count($weights)===1?'':'s').' saved.';
            header('Location: workout_journal.php',true,303);
            exit;
        } catch (Throwable $error) {
            mysqli_rollback($conn);
            $message='Could not save the workout. Check your history before retrying.';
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
    $date_formatted = date('M d, Y', strtotime($date_raw));
    $weight = (float)$row['weight'];
    
    $chart_data[$ex_name] = true;

    $group_key = $date_raw . '_' . $ex_name;
    if (!isset($grouped_history[$group_key])) {
        $grouped_history[$group_key] = [
            'date' => $date_formatted,
            'day' => $date_raw,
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

$message = $_SESSION['workout_msg'] ?? $message;
$peak_label = $_SESSION['fp_peak'] ?? '';
unset($_SESSION['fp_peak']);
$strike_exercise = $_SESSION['neural_strike'] ?? "";
unset($_SESSION['workout_msg'], $_SESSION['neural_strike']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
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
<style>
body.fp-workout_journal{padding-bottom:calc(165px + env(safe-area-inset-bottom))!important}
.wj-tools{border:1px solid #394036;background:#191c18;padding:16px;border-radius:14px;margin-bottom:18px;overflow-wrap:anywhere}
.wj-tools summary{cursor:pointer;color:#c5f467;font-weight:700}
.wj-tools p,.wj-tools small,.wj-reference{color:#c3cabb;font-size:14px;line-height:1.6;margin:10px 0}
.wj-line{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:10px 0}
.wj-line input,.wj-line select{flex:1 1 145px;min-width:0;max-width:100%}
.wj-btn,.wj-tools button{padding:10px 13px;border:1px solid #526044;background:#232820;color:#c5f467;border-radius:9px;cursor:pointer;font-weight:650;overflow-wrap:anywhere}
.wj-btn:hover,.wj-tools button:hover{background:#c5f467;color:#101210}
.wj-line b{margin-right:auto}
.wj-routine{border-top:1px solid #394036;margin-top:14px;padding-top:5px}
.wj-reference{border-left:3px solid #c5f467;padding-left:14px;margin-bottom:18px}
.wj-reference button{margin-top:8px}
.wj-reference strong{color:white}
#timerDock{max-width:calc(100% - 16px);width:max-content;bottom:calc(10px + env(safe-area-inset-bottom));padding:10px 14px;gap:10px;box-shadow:0 6px 26px #0008}
#timerDock .timer-controls{flex-wrap:wrap;justify-content:center}
#timerDock .t-btn{min-height:36px;font-size:12px;padding:6px 9px}
#timerDock .t-btn:disabled{opacity:.45;cursor:default}
#timerDock .timer-val{font-size:20px}
#timerDock .t-btn:hover{border-color:#c5f467}
#timerDock .t-btn.active{background:#c5f467;color:#101210}
.fp-workout_journal .chart-header select{max-width:100%;min-width:0}
.fp-workout_journal .chart-header{flex-wrap:wrap}
.fp-workout_journal .set-row>*{min-width:0}
#pr-overlay{z-index:2000}
@media(max-width:520px){#timerDock{flex-direction:column;gap:4px;padding:8px}#timerDock .t-btn{padding:6px 7px}.fp-workout_journal .log-panel{padding:15px}.wj-line>input,.wj-line>select{flex-basis:100%}}
</style>
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-workout_journal"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <!-- NEW PERSONAL RECORD CELEBRATION Overlay -->
    <div id="pr-overlay" onclick="this.style.display='none'">
        <div class="strike-card">
            <i class="fa-solid fa-bolt-lightning" style="font-size: 3rem; color: var(--brand); margin-bottom: 20px;"></i>
            <h2>NEW PERSONAL RECORD</h2>
            <p style="text-transform: uppercase; font-weight: 900; letter-spacing: 2px;">New Personal Best</p>
            <p style="color: var(--brand); font-size: 1.4rem; margin-top: 10px;"><?php echo htmlspecialchars($strike_exercise, ENT_QUOTES, 'UTF-8'); ?></p><p><?= htmlspecialchars($peak_label, ENT_QUOTES, 'UTF-8'); ?></p>
            <p style="font-size: 0.7rem; margin-top: 30px; opacity: 0.5;">Tap to close</p>
        </div>
    </div>

    <div class="container">
        <div class="nav-bar">
            
            <div style="font-weight: 900; font-size: 0.6rem; color: var(--brand); text-transform: uppercase; letter-spacing: 1px;">Workout Log</div>
        </div>

        <div class="header">
            <h1>Training <span>Journal</span></h1>
            <p>Log your workouts and review training history.</p>
        </div>

        <?php if($message): ?><div class="toast"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <section class="wj-tools">
    <details id="wj-templates">
        <summary>Workout templates</summary>
        <p>Choose a training day and save its exercises as a template on this device. Load one exercise at a time to review its sets before logging.</p>
        <div class="wj-line">
            <select id="wj-day" aria-label="Training day"></select>
            <input id="wj-name" maxlength="48" placeholder="Template name, e.g. Push" aria-label="Template name">
            <button type="button" id="wj-save">Save template</button>
        </div>
        <h3>Starter routines</h3><p>Choose a move to load three blank sets. Enter your own weights and reps before saving.</p>
<?php foreach(['Push'=>['Bench Press','Overhead Press','Rope Pushdown'],'Pull'=>['Lat Pulldown','Barbell Row','Hammer Curls'],'Legs'=>['Back Squat','RDL','Calf Raise'],'Upper'=>['DB Bench Press','Cable Row','Lateral Raise'],'Lower'=>['Front Squat','Leg Curl','Lunges']] as $split=>$moves):?>
<details><summary><?=$split?></summary><div class="fp-actions"><?php foreach($moves as $move):?><button class="fp-chip" type="button" data-move="<?=$move?>"><?=$move?></button><?php endforeach;?></div></details>
<?php endforeach;?><h3>Saved on this device</h3><div id="wj-library"></div>
        <small id="wj-status" role="status"></small>
    </details>
</section>

        <div class="log-panel">
            <form method="post" id="wj-form">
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

                <div id="wj-previous" class="wj-reference" hidden>
                    <strong id="wj-last"></strong><div id="wj-sets"></div>
                    <button type="button" class="wj-btn" id="wj-use">Use these sets</button>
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
                            <input type="number" name="weights[]" step="any" min="0.001" placeholder="KG" required>
                            <input type="number" name="reps[]" min="1" placeholder="Reps" required>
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
                <h3><i class="fa-solid fa-chart-line" style="color:var(--brand);"></i> Training progress</h3>
                <select id="wj-metric" aria-label="Progress metric" onchange="updateChart()"><option value="volume">Volume (kg × reps)</option><option value="load">Top set (kg)</option></select>
                <select id="exerciseSelect" aria-label="Chart exercise" onchange="updateChart()">
                    <?php foreach($exercise_names as $name): ?>
                        <option value="<?php echo htmlspecialchars($name); ?>"><?php echo htmlspecialchars($name); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fp-actions"><label>From <input id="fp-from" type="date" onchange="updateChart()"></label><label>To <input id="fp-to" type="date" onchange="updateChart()"></label><button type="button" class="fp-chip" onclick="document.getElementById('fp-from').value=document.getElementById('fp-to').value='';updateChart()">All dates</button><small id="fp-dates" role="status"></small></div><div style="height: 250px;">
                <canvas id="strengthChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- HISTORY FEED -->
        <h2 class="section-title"><i class="fa-solid fa-database"></i> Workout History</h2>
        <div class="history-feed">
            <?php if (count($grouped_history) > 0): ?>
                <?php foreach(array_values($grouped_history) as $idx=>$group): ?>
                <div class="session-card">
                    <div class="session-head">
                        <div class="session-info">
                            <span class="session-date"><?php echo $group['date']; ?></span>
                            <h3><?php echo htmlspecialchars($group['name']); ?></h3>
                        </div>
                        <button class="wj-btn" type="button" data-repeat="<?= $idx ?>">Repeat sets</button>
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
                                    <td style="text-align:right;"><form method="post" action="workout_journal.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$set['id']; ?>" style="color:#374151;" data-ask="Erase?"><i class="fa-solid fa-trash-can"></i></button></form></td>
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
            <button class="t-btn" data-rest="60" onclick="startTimer(60)">60s</button>
            <button class="t-btn" data-rest="90" onclick="startTimer(90)">90s</button>
            <button class="t-btn" data-rest="120" onclick="startTimer(120)">120s</button>
            <button class="t-btn" id="wj-extend">+15s</button>
            <button class="t-btn" id="wj-pause">Pause</button>
            <button class="t-btn" aria-label="Reset timer" style="color: var(--danger);" onclick="resetTimer()"><i class="fa-solid fa-stop"></i></button>
        </div>
    </div>

    <script>
        // Trigger Neural Strike Overlay
        <?php if($strike_exercise): ?>
        document.getElementById('pr-overlay').style.display = 'flex';
        setTimeout(() => { document.getElementById('pr-overlay').style.display = 'none'; }, 6000);
        <?php endif; ?>

        const byId = id => document.getElementById(id);
const journal = byId('wj-form');
const exercise = journal.elements.namedItem('exercise');
const when = journal.elements.namedItem('date');
const rows = byId('sets-container');
const prototypeRow = rows.firstElementChild.cloneNode(true);
const historyGroups = <?= json_encode(array_values($grouped_history),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const storageKey = 'fp-journal:' + location.pathname + ':<?= (int)$user_id ?>:';
function readLocal(store,key,fallback) {
    try{return JSON.parse(window[store].getItem(storageKey+key)) ?? fallback;}catch{return fallback;}
}
function writeLocal(store,key,value) {
    try{window[store].setItem(storageKey+key,JSON.stringify(value));return true;}catch{return false;}
}
const normal = name => name.trim().toLowerCase().replace(/\s+/g,' ');
function renumber() {
    Array.from(rows.children).forEach((el,i)=>{
        el.querySelector('.set-badge').textContent=i+1;
        ['Weight in kg','Reps','RPE','Remove'].forEach((label,j)=>el.querySelectorAll('input,select,button')[j].setAttribute('aria-label',label+' · Set '+(i+1)));
    });
}
function addSet(prefill) {
    if(rows.children.length>=300)return;
    const row=prototypeRow.cloneNode(true);
    if(prefill){
        row.querySelector('[name="weights[]"]').value=prefill.weight;
        row.querySelector('[name="reps[]"]').value=prefill.reps;
        row.querySelector('select').value=Number(prefill.rpe)||8;
    }
    rows.append(row);
    if(!prefill){renumber();row.querySelector('input').focus();}
}
function removeSet(btn) {
    if(rows.children.length>1){btn.closest('.set-row').remove();renumber();}
}
renumber();
document.querySelectorAll('[data-move]').forEach(b=>b.onclick=()=>loadSets({name:b.dataset.move,sets:Array.from({length:3},()=>({weight:'',reps:'',rpe:8}))}));
async function loadSets(group) {
    if(!group || !Array.isArray(group.sets) || !group.sets.length || group.sets.length>300)return fpAlert('Choose a workout with 1–300 sets.');
    if((journal.elements.namedItem('notes').value || Array.from(rows.querySelectorAll('input')).some(x=>x.value)) &&
        !await fpConfirm('Replace the unsaved sets and notes in the form?'))return;
    exercise.value=group.name;
    journal.elements.namedItem('notes').value='';
    rows.replaceChildren();
    group.sets.forEach(set=>addSet(set));
    renumber();compareWorkout();
    journal.scrollIntoView({block:'start'});
}
function compareWorkout(){
    const info=byId('wj-previous');
    const key=normal(exercise.value);
    const groups=historyGroups.filter(g=>normal(g.name)===key && g.day<=when.value);
    const last=groups[0];
    info.hidden=!last;
    if(!last)return;
    const peak=groups.reduce((max,g)=>g.sets.reduce((best,s)=>Math.max(best,Number(s.weight)),max),0);
    byId('wj-last').textContent='Last logged · '+last.date+'  /  Best through this date '+peak+' kg';
    byId('wj-sets').textContent=last.sets.map(s=>Number(s.weight)+' kg × '+s.reps).join('  ·  ');
    byId('wj-use').onclick=()=>loadSets(last);
}
exercise.addEventListener('input',compareWorkout);
when.addEventListener('change',compareWorkout);
compareWorkout();
document.querySelectorAll('[data-repeat]').forEach(btn=>btn.onclick=()=>loadSets(historyGroups[Number(btn.dataset.repeat)]));
const days=[...new Set(historyGroups.map(g=>g.day))];
const daySelect=byId('wj-day');
for(const day of days)daySelect.add(new Option(day,day));
if(!days.length){
    daySelect.add(new Option('No saved workouts',''));
    byId('wj-save').disabled=true;
    byId('wj-status').textContent='Log a workout to create your first template.';
}
function templates(){
    const list=readLocal('localStorage','templates',[]);
    return Array.isArray(list)?list.filter(t=>t && typeof t.name==='string' && Array.isArray(t.moves)):[];
}
function saveLibrary(list){
    const ok=writeLocal('localStorage','templates',list);
    byId('wj-status').textContent=ok?'Templates updated.':'Browser storage is unavailable or full.';
    if(ok)renderLibrary();
    return ok;
}
byId('wj-save').onclick=async()=>{
    const name=byId('wj-name').value.trim();
    if(!name){byId('wj-status').textContent='Enter a template name.';return;}
    const list=templates();
    const existing=list.findIndex(t=>normal(t.name)===normal(name));
    if(existing!==-1){
        if(!await fpConfirm('Replace the existing template with this name?'))return;
        list.splice(existing,1);
    }
    const moves=historyGroups.filter(g=>g.day===daySelect.value).reverse().map(g=>({
        name:g.name,sets:g.sets.map(({weight,reps,rpe})=>({weight,reps,rpe}))
    }));
    if(moves.length && saveLibrary([{name,moves},...list]))byId('wj-name').value='';
};
function renderLibrary(){
    const panel=byId('wj-library');
    panel.replaceChildren();
    const list=templates();
    list.forEach((t,i)=>{
        const box=document.createElement('div');box.className='wj-routine';
        const title=document.createElement('div');title.className='wj-line';
        const label=document.createElement('b');label.textContent=t.name;
        const remove=document.createElement('button');remove.type='button';remove.textContent='Remove';
        remove.onclick=async()=>{if(await fpConfirm('Remove this template? Your workouts will stay.'))saveLibrary(list.filter((_,n)=>n!==i));};
        title.append(label,remove);
        const line=document.createElement('div');line.className='wj-line';
        t.moves.forEach(move=>{
            const button=document.createElement('button');button.type='button';
            button.textContent=move.name+' · '+move.sets.length+' sets';
            button.onclick=()=>loadSets(move);line.append(button);
        });
        box.append(title,line);panel.append(box);
    });
}
renderLibrary();
window.addEventListener('storage',renderLibrary);

// Absolute deadlines keep the original dock accurate after a page reload or backgrounding.
let timer=readLocal('sessionStorage','rest',null), interval;
const pause=byId('wj-pause'),display=byId('timeDisplay');
function keepTimer(){writeLocal('sessionStorage','rest',timer);}
function tick(){
    const remaining=timer?(timer.end?Math.max(0,Math.ceil((timer.end-Date.now())/1000)):timer.left):0;
    if(timer && !remaining){
        timer=null;keepTimer();clearInterval(interval);
        display.textContent='Ready';
        if(navigator.vibrate)navigator.vibrate([100,50,100]);
    }else{
        display.textContent=[Math.floor(remaining/60),remaining%60].map(n=>String(n).padStart(2,'0')).join(':');
    }
    pause.disabled=!timer;
    pause.textContent=timer && !timer.end?'Resume':'Pause';
    document.querySelectorAll('[data-rest]').forEach(b=>b.classList.toggle('active',Number(b.dataset.rest)===timer?.duration));
}
function runTimer(){
    clearInterval(interval);keepTimer();tick();
    if(timer?.end)interval=setInterval(tick,250);
}
function startTimer(seconds){timer={duration:seconds,end:Date.now()+seconds*1000};runTimer();}
function resetTimer(){timer=null;runTimer();}
pause.onclick=()=>{
    if(!timer)return;
    if(timer.end){timer.left=Math.max(0,Math.ceil((timer.end-Date.now())/1000));timer.end=0;}
    else timer.end=Date.now()+timer.left*1000;
    runTimer();
};
byId('wj-extend').onclick=()=>{
    if(!timer)return startTimer(15);
    if(timer.end)timer.end=Math.max(Date.now(),timer.end)+15000;
    else timer.left+=15;
    runTimer();
};
window.addEventListener('pageshow',event=>{if(event.persisted){timer=readLocal('sessionStorage','rest',null);runTimer();}});
runTimer();

let strengthChart;
function updateChart(){
    if(!byId('exerciseSelect') || typeof Chart!=='function')return;
    const chosen=byId('exerciseSelect').value;
    const volume=byId('wj-metric').value==='volume';
    const a=byId('fp-from').value,b=byId('fp-to').value;
    const points=historyGroups.filter(g=>g.name===chosen&&(!a||g.day.slice(0,10)>=a)&&(!b||g.day.slice(0,10)<=b)).reverse();
    byId('fp-dates').textContent=a&&b&&a>b?'Start date must be before end date.':points.length?'':'No sets in range.';
    if(strengthChart)strengthChart.destroy();
    strengthChart=new Chart(byId('strengthChart'),{
        type:'line',
        data:{labels:points.map(g=>g.date),datasets:[{
            label:volume?'Volume (kg × reps)':'Top set (kg)',
            data:points.map(g=>volume?Number(g.total_vol):g.sets.reduce((v,s)=>Math.max(v,Number(s.weight)),0)),
            borderColor:'#c5f467',backgroundColor:'rgba(197,244,103,.08)',fill:true,tension:.2
        }]},
        options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}}}
    });
}
updateChart();
</script>
</body>
</html>
