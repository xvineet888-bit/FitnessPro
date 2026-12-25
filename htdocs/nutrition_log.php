<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// --- 1. RETRIEVE REDIRECT MESSAGE ---
$message = $_SESSION['nutri_msg'] ?? "";
unset($_SESSION['nutri_msg']);

// --- 2. FETCH DYNAMIC GOALS ---
$sql_goals = "SELECT target_calories, target_protein, target_carbs, target_fats FROM users WHERE id='$user_id'";
$res_goals = mysqli_query($conn, $sql_goals);
$user_goals = mysqli_fetch_assoc($res_goals);

$goal_cals = $user_goals['target_calories'] ?: 2000;
$goal_protein = $user_goals['target_protein'] ?: 150;
$goal_carbs = $user_goals['target_carbs'] ?: 250;
$goal_fats = $user_goals['target_fats'] ?: 70;

$user_id = (int)$user_id;
$yesterday = date('Y-m-d', strtotime('yesterday'));
function fpDone($msg) {
    $_SESSION['nutri_msg'] = $msg;
    header('Location: nutrition_log.php', true, 303);
    exit;
}
function fpJson($value) {
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // config.php verifies the session CSRF token before any action.
    if (isset($_POST['copy_day'])) {
        if (($_POST['copy_day'] ?? '') !== $today || ($_SESSION['fp_copied'] ?? '') === $today) fpDone('Already copied or date changed. Refresh your log.');
        $cols = 'user_id,food_name,quantity,unit,calories,protein,carbs,fats,fiber,sugar,sodium,potassium,meal_type';
        $st = mysqli_prepare($conn,"INSERT INTO nutrition_log ($cols,date_logged) SELECT $cols,? FROM nutrition_log WHERE user_id=? AND date_logged=?");
        if (!$st || !mysqli_stmt_bind_param($st,'sis',$today,$user_id,$yesterday) || !mysqli_stmt_execute($st)) fpDone('Could not copy meals.');
        $count = mysqli_stmt_affected_rows($st);
        if ($count > 0) $_SESSION['fp_copied']=$today;
        fpDone($count ? "Copied $count meals into today." : 'No meals logged yesterday.');
    }
    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        $st = mysqli_prepare($conn,'DELETE FROM nutrition_log WHERE id=? AND user_id=? AND date_logged=?');
        $ok = $st && mysqli_stmt_bind_param($st,'iis',$id,$user_id,$today) && mysqli_stmt_execute($st);
        fpDone($ok && mysqli_stmt_affected_rows($st) === 1 ? 'Meal deleted.' : 'Meal could not be deleted.');
    }
    if (isset($_POST['save_food'])) {
        $food = is_string($_POST['food'] ?? null) ? trim($_POST['food']) : '';
        $type = $_POST['type'] ?? '';
        $unit = $_POST['unit'] ?? '';
        $id = filter_var($_POST['edit_id'] ?? '0', FILTER_VALIDATE_INT);
        if ($id === false || $id < 0 || !$food || strlen($food)>240 || !in_array($type,['Breakfast','Lunch','Dinner','Snack'],true)
            || !in_array($unit,['g','ml','unit'],true)) fpDone('Check the food name, meal and unit.');
        $numbers = [];
        foreach (['quantity','calories','protein','carbs','fats','fiber','sugar','sodium','potassium'] as $field) {
            $v = $_POST[$field] ?? '';
            if (!is_numeric($v) || !is_finite((float)$v) || $v < 0 || $v > 10000000) fpDone('Check the nutrient values.');
            $numbers[] = (float)$v;
        }
        [$qty,$cal,$p,$c,$f,$fib,$sug,$sod,$pot] = $numbers;
        if ($qty < 0.01 || $qty > 100000) fpDone('Check the portion size.');
        $set = 'food_name=?,quantity=?,unit=?,calories=?,protein=?,carbs=?,fats=?,fiber=?,sugar=?,sodium=?,potassium=?,meal_type=?';
        $sql = $id ? "UPDATE nutrition_log SET $set WHERE user_id=? AND date_logged=? AND id=?" :
            "INSERT INTO nutrition_log SET $set,user_id=?,date_logged=?";
        $st = mysqli_prepare($conn,$sql);
        $args = [$food,$qty,$unit,$cal,$p,$c,$f,$fib,$sug,$sod,$pot,$type,$user_id,$today];
        if ($id) $args[]=$id;
        if (!$st || !mysqli_stmt_bind_param($st,'sds'.str_repeat('d',8).'sis'.($id?'i':''),...$args) || !mysqli_stmt_execute($st)) fpDone('Could not save the meal. Check the values and try again.');
        if ($id && !mysqli_stmt_affected_rows($st)) fpDone('No changes saved. The entry was unchanged or unavailable.');
        fpDone($id ? 'Meal updated.' : 'Meal saved.');
    }
}
// --- 5. FETCH TODAY'S TOTALS ---
$sql_fetch = "SELECT * FROM nutrition_log WHERE user_id='$user_id' AND date_logged='$today'";
$result_today = mysqli_query($conn, $sql_fetch);

$total_cals = 0; $total_protein = 0; $total_carbs = 0; $total_fats = 0;
$total_fiber = 0; $total_sugar = 0; $total_sodium = 0; $total_potassium = 0;
$logs = [];
while($row = mysqli_fetch_assoc($result_today)) {
    $total_cals += $row['calories'];
    $total_protein += $row['protein'];
    $total_carbs += $row['carbs'];
    $total_fats += $row['fats'];
    $total_fiber += ($row['fiber'] ?? 0);
    $total_sugar += ($row['sugar'] ?? 0);
    $total_sodium += ($row['sodium'] ?? 0);
    $total_potassium += ($row['potassium'] ?? 0);
    $logs[] = $row;
}

// --- SMART BUFFER LOGIC ---
$rem_cals = $goal_cals - $total_cals;
$rem_prot = $goal_protein - $total_protein;
$rem_carb = $goal_carbs - $total_carbs;
$rem_fat = $goal_fats - $total_fats;

$pct_cals = ($goal_cals > 0) ? min(100, ($total_cals / $goal_cals) * 100) : 0;
$pct_prot = ($goal_protein > 0) ? min(100, ($total_protein / $goal_protein) * 100) : 0;
$pct_carb = ($goal_carbs > 0) ? min(100, ($total_carbs / $goal_carbs) * 100) : 0;
$pct_fats = ($goal_fats > 0) ? min(100, ($total_fats / $goal_fats) * 100) : 0;

$week = [];
for ($i=6; $i>=0; $i--) $week[date('Y-m-d',strtotime("-$i days"))] = null;
$first = array_key_first($week);
$history = mysqli_query($conn,"SELECT date_logged,COUNT(*) meals,SUM(calories) kcal,SUM(protein) protein,SUM(carbs) carbs,SUM(fats) fats FROM nutrition_log WHERE user_id=$user_id AND date_logged BETWEEN '$first' AND '$today' GROUP BY date_logged");
if ($history) while ($day = mysqli_fetch_assoc($history)) $week[$day['date_logged']] = $day;
$recent = [];
$rows = mysqli_query($conn,"SELECT id,food_name,quantity,unit,calories,protein,carbs,fats,fiber,sugar,sodium,potassium,meal_type FROM nutrition_log WHERE user_id=$user_id ORDER BY date_logged DESC,id DESC LIMIT 80");
if ($rows) while ($item=mysqli_fetch_assoc($rows)) {
    $key = strtolower(trim($item['food_name']));
    if (!isset($recent[$key])) $recent[$key]=$item;
    if (count($recent)>=12) break;
}
$nonce = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES,'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Nutrition Tracker | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.3);
            --bg: #101210; 
            --card: rgba(27,32,27, 0.85); 
            --border: rgba(255,255,255, 0.08); 
            --text-dim: #9ca89b;
            --prot: #ff4757; 
            --carb: #3498db; 
            --fat: #f1c40f; 
            --danger: #ff4757;
            --success: #2ecc71;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', 'Segoe UI', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 50%),
                              radial-gradient(circle at 100% 100%, rgba(121,169,45, 0.05) 0%, transparent 50%);
            padding: 40px 20px;
        }

        .container { width: 100%; max-width: 1000px; margin: 0 auto; }

        /* HEADER */
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 2.5rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); margin-top: 5px; font-weight: 500; }

        /* NAV BAR */
        .nav-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding: 0 10px; }
        .exit-btn { color: var(--text-dim); text-decoration: none; font-weight: 700; font-size: 0.9rem; transition: 0.3s; display: flex; align-items: center; gap: 8px; }
        .exit-btn:hover { color: var(--danger); }
        .nav-label { font-weight: 900; font-size: 0.7rem; color: var(--brand); text-transform: uppercase; letter-spacing: 2px; }

        /* SUCCESS MESSAGE */
        .toast { background: rgba(46,204,113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; padding: 15px; border-radius: 12px; text-align: center; margin-bottom: 30px; font-weight: bold; animation: slideDown 0.5s ease-out; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }

        /* --- NEURAL FUEL BUFFER (SMART FEATURE) --- */
        .buffer-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
            text-align: center;
            backdrop-filter: blur(20px);
        }
        .buffer-title { font-size: 0.75rem; font-weight: 800; text-transform: uppercase; letter-spacing: 2.5px; color: var(--text-dim); margin-bottom: 20px; }
        
        .buffer-main { display: flex; flex-direction: column; align-items: center; gap: 5px; margin-bottom: 30px; }
        .buffer-val { font-size: 4rem; font-weight: 900; line-height: 1; letter-spacing: -2px; }
        .buffer-label { font-size: 0.7rem; font-weight: 800; color: var(--text-dim); text-transform: uppercase; }
        
        .buffer-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; border-top: 1px solid var(--border); padding-top: 25px; }
        .b-node { display: flex; flex-direction: column; gap: 4px; }
        .b-val { font-size: 1.2rem; font-weight: 800; font-family: 'JetBrains Mono', monospace; }
        .b-lbl { font-size: 0.6rem; color: var(--text-dim); text-transform: uppercase; font-weight: 700; }

        .status-overload { color: var(--danger) !important; text-shadow: 0 0 20px rgba(255,71,87, 0.4); }
        .status-sync { color: var(--brand); text-shadow: 0 0 20px var(--brand-glow); }

        /* ANALYTICS ROW */
        .analytics-row { display: grid; grid-template-columns: 250px 1fr 220px; gap: 20px; margin-bottom: 25px; }
        @media (max-width: 850px) { .analytics-row { grid-template-columns: 1fr; } }

        .glass-card { background: var(--card); backdrop-filter: blur(15px); border: 1px solid var(--border); border-radius: 24px; padding: 25px; position: relative; box-shadow: 0 15px 35px rgba(0,0,0,0.3); }
        .chart-label { font-size: 0.65rem; color: var(--text-dim); text-transform: uppercase; font-weight: 900; letter-spacing: 1.5px; margin-bottom: 20px; display: block; text-align: center; }

        /* Macro Target Dashboard */
        .macro-dash { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 30px; }
        @media (max-width: 600px) { .macro-dash { grid-template-columns: 1fr; } }
        
        .macro-target-card { background: var(--card); padding: 20px; border-radius: 20px; border: 1px solid var(--border); border-bottom: 4px solid transparent; transition: 0.3s; }
        .macro-target-card:hover { transform: translateY(-5px); }
        .mt-prot { border-bottom-color: var(--prot); }
        .mt-carb { border-bottom-color: var(--carb); }
        .mt-fat { border-bottom-color: var(--fat); }
        
        .mt-val { font-size: 1.5rem; font-weight: 900; display: block; margin: 8px 0; color: white; }
        .mt-label { font-size: 0.7rem; color: var(--text-dim); text-transform: uppercase; font-weight: 800; display: flex; justify-content: space-between; letter-spacing: 1px; }
        .mt-goal { color: #929e91; font-size: 0.75rem; font-weight: 600; }

        /* MICRO GRID */
        .micro-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; }
        .micro-box { background: rgba(255,255,255,0.03); padding: 12px; border-radius: 14px; text-align: center; border: 1px solid var(--border); }
        .micro-val { display: block; font-size: 1.1rem; font-weight: 800; color: var(--brand); }
        .micro-lbl { font-size: 0.6rem; color: #929e91; text-transform: uppercase; font-weight: 900; }

        /* AI BOX */
        .ai-box { background: rgba(185,243,75, 0.02); padding: 30px; border-radius: 28px; border: 1px solid rgba(185,243,75, 0.1); margin: 40px 0; box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
        textarea { width: 100%; background: rgba(0,0,0,0.4); border: 1px solid var(--border); border-radius: 16px; color: white; padding: 18px; font-size: 16px; resize: none; margin-bottom: 20px; outline: none; transition: 0.3s; }
        textarea:focus { border-color: var(--brand); }
        
        .ai-controls { display: flex; gap: 12px; }
        select { background: #151815; color: white; border: 1px solid var(--border); padding: 14px; border-radius: 14px; outline: none; font-weight: 600; cursor: pointer; }

        .btn-ai { flex: 2; padding: 16px; background: var(--brand); color: #000; border: none; border-radius: 14px; font-weight: 900; cursor: pointer; text-transform: uppercase; letter-spacing: 1px; transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .btn-ai:hover { background: white; transform: translateY(-3px); box-shadow: 0 10px 20px var(--brand-glow); }
        .btn-ai:disabled { opacity: 0.6; cursor: wait; transform: none; }

        #ai-preview { display: none; margin-top: 25px; padding: 25px; background: rgba(0,0,0,0.4); border-radius: 20px; border: 1px dashed var(--brand); animation: fadeIn 0.5s ease-out; }
        .error-toast { background: rgba(255,51,68, 0.1); color: var(--danger); padding: 15px; border-radius: 12px; margin-bottom: 15px; border: 1px solid rgba(255,51,68,0.2); font-size: 0.85rem; display: none; text-align: center; font-weight: bold; }
        
        /* FOOD LOG TABLE */
        .food-table { width: 100%; border-collapse: collapse; margin-top: 30px; }
        .food-table tr { transition: 0.3s; }
        .food-table tr:hover { background: rgba(255,255,255,0.01); }
        .food-table td { padding: 18px 15px; border-bottom: 1px solid rgba(255,255,255,0.02); }
        .meal-tag { font-size: 0.6rem; font-weight: 900; color: var(--brand); background: rgba(185,243,75, 0.05); padding: 4px 8px; border-radius: 6px; text-transform: uppercase; }
        .qty-tag { font-size: 0.7rem; color: var(--text-dim); font-weight: 700; background: rgba(255,255,255,0.03); padding: 2px 8px; border-radius: 4px; margin-top: 4px; display: inline-block; }
        
        .loading { display: none; text-align: center; color: var(--brand); margin: 20px 0; font-weight: 900; letter-spacing: 2px; font-size: 0.75rem; }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<style>
#meal-options {margin:-12px 0 18px; border:1px solid #41483a; border-radius:12px; background:#181b16; overflow:hidden}
#meal-options [role=option] {display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 15px; min-height:46px; cursor:pointer; font-size:15px; font-weight:600; color:#f5f5f5}
#meal-options [role=option]+[role=option] {border-top:1px solid #30352b}
#meal-options small {font-size:12px; font-weight:400; color:#b1baa8; text-align:right}
#meal-options [role=option]:hover,#meal-options [aria-selected=true] {background:#29351c; color:#c5f467}
#meal-hint {position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%)}
@media(max-width:520px){#meal-options small{display:none}}
</style>
<style>
.fp-tools{margin:0 0 20px; color:#eee}
.fp-tools [hidden]{display:none!important}
.fp-tools .fp-line{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:12px 0}
.fp-tools button:not(.btn-ai),.fp-edit{background:#222720;color:#eee;border:1px solid #42493b;border-radius:9px;padding:10px 14px;cursor:pointer;font-size:14px;font-weight:600}
.fp-tools button:hover,.fp-tools button[aria-expanded=true],.fp-edit:hover{color:#c5f467;border-color:#c5f467}
.fp-tools label,.fp-tools small{display:block;color:#c3cabe;font-size:13px;margin:10px 0;line-height:1.5}
.fp-tools input:not([type=hidden]),.fp-tools select{width:100%;min-width:0;background:#121411;color:white;border:1px solid #42493b;border-radius:8px;padding:11px;font-size:16px;margin:4px 0}
.fp-tools .fp-line input,.fp-tools .fp-line select{flex:1 1 85px;width:0}
.fp-tools strong,.fp-tools h2{margin-right:auto}
.fp-tools a,.fp-report summary{color:#c5f467}
.fp-report{padding:16px;border:1px solid #353b32;border-radius:12px;background:#191b18}
.fp-report summary{cursor:pointer;font-weight:600}
.fp-report table{width:100%;white-space:nowrap;text-align:right}
.fp-report td,.fp-report th{padding:10px;font-size:14px}
.fp-report p{margin:14px 0}
.fp-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0 12px}
#recent button,#stars button{margin:3px;overflow-wrap:anywhere;text-align:left}
#save-meal{width:100%;margin-top:10px}
#ai-preview{margin-bottom:0}
#source{overflow-wrap:anywhere}
@media(max-width:650px){.fp-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.ai-box,#ai-preview{padding:14px}.ai-controls{flex-wrap:wrap}.fp-tools .fp-line #measure{flex-basis:100%}.fp-tools button:not(.btn-ai){padding:10px}}
</style>
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-nutrition_log"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <!-- Top Navigation -->
        <div class="nav-bar">
            
            <div class="nav-label">AI Nutrition Assistant</div>
        </div>

        <div class="header">
            <h1>Nutrition <span>Tracker</span></h1>
            <p>Track meals, calories and nutrients.</p>
        </div>

        <?php if($message): ?><div class="toast"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($message); ?></div><?php endif; ?>

        <!-- SMART NEURAL BUFFER -->
        <div class="buffer-card">
            <div class="buffer-title">Remaining Intake Buffer</div>
            <div class="buffer-main">
                <span class="buffer-val <?php echo ($rem_cals < 0) ? 'status-overload' : 'status-sync'; ?>">
                    <?php echo number_format(abs($rem_cals)); ?>
                </span>
                <span class="buffer-label"><?php echo ($rem_cals < 0) ? 'Above target (kcal)' : 'Available KCAL'; ?></span>
            </div>
            
            <div class="buffer-grid">
                <div class="b-node">
                    <span class="b-val <?php echo ($rem_prot < 0) ? 'status-overload' : ''; ?>"><?php echo round($rem_prot); ?>g</span>
                    <span class="b-lbl">Protein</span>
                </div>
                <div class="b-node">
                    <span class="b-val <?php echo ($rem_carb < 0) ? 'status-overload' : ''; ?>"><?php echo round($rem_carb); ?>g</span>
                    <span class="b-lbl">Carbs</span>
                </div>
                <div class="b-node">
                    <span class="b-val <?php echo ($rem_fat < 0) ? 'status-overload' : ''; ?>"><?php echo round($rem_fat); ?>g</span>
                    <span class="b-lbl">Fats</span>
                </div>
            </div>
        </div>

        <!-- ANALYTICS HUB -->
        <div class="analytics-row">
            <div class="glass-card">
                <span class="chart-label">Macro Balance</span>
                <div style="height: 180px;"><canvas id="macroChart"></canvas></div>
            </div>
            <div class="glass-card">
                <span class="chart-label">Calories logged</span>
                <div style="height: 180px;"><canvas id="calGauge"></canvas></div>
                <div style="text-align:center; margin-top:-95px;">
                    <span style="font-size:2.2rem; font-weight:900; color:white;"><?php echo round($total_cals); ?></span>
                    <span style="font-size:0.65rem; color:#4b5563; font-weight:900; display:block; letter-spacing:1px;">/ <?php echo $goal_cals; ?> KCAL</span>
                </div>
            </div>
            <div class="glass-card">
                <span class="chart-label">Micronutrient Feed</span>
                <div class="micro-grid">
                    <div class="micro-box"><span class="micro-val"><?php echo round($total_fiber); ?>g</span><span class="micro-lbl">Fiber</span></div>
                    <div class="micro-box"><span class="micro-val"><?php echo round($total_sodium); ?>mg</span><span class="micro-lbl">Sodium</span></div>
                    <div class="micro-box"><span class="micro-val"><?php echo round($total_sugar); ?>g</span><span class="micro-lbl">Sugar</span></div>
                    <div class="micro-box"><span class="micro-val"><?php echo round($total_potassium); ?>mg</span><span class="micro-lbl">Potas.</span></div>
                </div>
            </div>
        </div>

        <!-- MACRO TARGET DASHBOARD -->
        <div class="macro-dash">
            <div class="macro-target-card mt-prot">
                <div class="mt-label"><span>Protein</span> <span style="color:var(--prot)"><?php echo round($pct_prot); ?>%</span></div>
                <span class="mt-val"><?php echo round($total_protein); ?>g</span>
                <div class="mt-goal">Target: <?php echo $goal_protein; ?>g</div>
            </div>
            <div class="macro-target-card mt-carb">
                <div class="mt-label"><span>Carbohydrates</span> <span style="color:var(--carb)"><?php echo round($pct_carb); ?>%</span></div>
                <span class="mt-val"><?php echo round($total_carbs); ?>g</span>
                <div class="mt-goal">Target: <?php echo $goal_carbs; ?>g</div>
            </div>
            <div class="macro-target-card mt-fat">
                <div class="mt-label"><span>Fats</span> <span style="color:var(--fat)"><?php echo round($pct_fats); ?>%</span></div>
                <span class="mt-val"><?php echo round($total_fats); ?>g</span>
                <div class="mt-goal">Target: <?php echo $goal_fats; ?>g</div>
            </div>
        </div>

        <!-- MEAL ENTRY -->
        <div class="ai-box">
            <div class="error-toast" id="error-box"></div>
            <div class="fp-tools">
    <div class="fp-line">
        <button type="button" data-panel="recent">Recent</button>
        <button type="button" data-panel="stars">Favourites</button>
        <button type="button" id="manual">Manual entry</button>
    </div>
    <div id="recent" hidden></div>
    <div id="stars" hidden></div>
</div>
<textarea id="ai-input" aria-label="Describe your meal" aria-autocomplete="list" aria-controls="meal-options" autocomplete="off" rows="2" placeholder="Describe your meal (e.g., 3 scrambled eggs with 100g spinach and a slice of sourdough toast)"></textarea>
            <div id="meal-options" role="listbox" aria-label="Food suggestions" hidden></div>
            <span id="meal-hint" role="status"></span>
            <div class="ai-controls">
                <select id="meal-type">
                    <option value="Breakfast">Breakfast</option>
                    <option value="Lunch" selected>Lunch</option>
                    <option value="Dinner">Dinner</option>
                    <option value="Snack">Snack</option>
                </select>
                <button type="button" class="btn-ai" id="analyze-btn">Analyze Meal</button>
            </div>
            <div class="loading" id="loader"><i class="fa-solid fa-sync fa-spin"></i> <span id="loading-text">ANALYZING MEAL...</span></div>

            <div id="ai-preview" class="fp-tools">
    <form method="post" id="food-form">
        <input type="hidden" name="csrf_token" value="<?= $nonce ?>">
        <input type="hidden" name="edit_id" value="0">
        <input type="hidden" name="save_food" value="1">
        <input type="hidden" name="quantity"><input type="hidden" name="unit">
        <input type="hidden" name="type">
        <div class="fp-line"><strong id="mode"></strong><button type="button" id="star">☆ Favourite</button><button type="button" id="cancel">Cancel</button></div>
        <small id="source"></small>
        <label id="manual-base" hidden>Base unit for these totals<select id="manual-unit"><option value="g">Grams</option><option value="ml">Millilitres</option><option value="unit">Units</option></select></label>
        <label>Food name<input required name="food" maxlength="120"></label>
        <div class="fp-line">
            <button type="button" id="minus" aria-label="Decrease quantity">−</button>
            <input id="amount" type="number" aria-label="Quantity" min="0.01" max="100000" step="any" required inputmode="decimal">
            <button type="button" id="plus" aria-label="Increase quantity">+</button>
            <select id="measure" aria-label="Measurement"></select>
        </div>
        <label id="factor-wrap" hidden><span id="factor-label"></span><input id="factor" type="number" step="any" min="0.01" max="100000" inputmode="decimal"></label>
        <small id="equiv" aria-live="polite"></small>
        <div class="fp-grid">
        <?php foreach (['calories'=>'Calories (kcal)','protein'=>'Protein (g)','carbs'=>'Carbs (g)','fats'=>'Fat (g)','fiber'=>'Fibre (g)','sugar'=>'Sugar (g)','sodium'=>'Sodium (mg)','potassium'=>'Potassium (mg)'] as $field=>$label): ?>
            <label><?= $label ?><input type="number" name="<?= $field ?>" step="any" required min="0" max="10000000" inputmode="decimal"></label>
        <?php endforeach; ?>
        </div>
        <button class="btn-ai" type="submit" id="save-meal">Save meal</button>
    </form>
</div>
</div>
<section class="fp-tools">
<div class="fp-line"><h2>Today’s meals</h2>
<?php if (!empty($week[$yesterday]) && ($_SESSION['fp_copied'] ?? '') !== $today): ?>
<form method="post" data-ask="Add all <?= (int)$week[$yesterday]['meals'] ?> meals from yesterday? Existing meals will stay, including any duplicates.">
<input type="hidden" name="csrf_token" value="<?= $nonce ?>"><button name="copy_day" value="<?= $today ?>">Copy yesterday’s meals</button>
</form>
<?php endif; ?></div>
<details class="fp-report"><summary>Last 7 days</summary>
<?php $days = array_filter($week); if ($days): ?>
<p><?= count($days) ?> days logged · <?= round(array_sum(array_column($days,'kcal'))/count($days)) ?> kcal per logged day</p>
<div style="overflow:auto"><table><thead><tr><th>Date</th><th>kcal</th><th>Protein (g)</th><th>Carbs (g)</th><th>Fat (g)</th></tr></thead><tbody>
<?php foreach ($week as $date=>$day): ?><tr><td><?= date('D j M',strtotime($date)) ?></td>
<?php foreach (['kcal','protein','carbs','fats'] as $col): ?><td><?= $day ? round($day[$col],1) : '—' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>
<?php else: ?>No meals logged in the last seven days.<?php endif; ?>
</details>
</section>
<!-- RECENT ENTRIES TABLE -->
        <div style="overflow-x:auto;">
            <table class="food-table">
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" style="text-align:center; color:#4b5563; font-weight:700; padding:40px;">No entries recorded for today.</td></tr>
                    <?php endif; ?>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td style="width:80px;"><span class="meal-tag"><?php echo htmlspecialchars($log['meal_type']); ?></span></td>
                        <td>
                            <div style="font-weight:700; font-size:1.05rem;"><?php echo htmlspecialchars($log['food_name']); ?></div>
                            <span class="qty-tag"><?php echo round($log['quantity'],3) . " " . htmlspecialchars($log['unit']); ?></span>
                        </td>
                        <td style="text-align:right;">
                            <div style="font-weight:900; color:white; font-size:1.1rem;"><?php echo round($log['calories']); ?> <span style="font-size:0.6rem; color:#4b5563;">KCAL</span></div>
                        </td>
                        <td style="width:115px; text-align:right;">
                            <button type="button" class="fp-edit" data-edit="<?= (int)$log['id'] ?>">Edit</button>
                            <form method="post" data-ask="Delete this meal?" action="nutrition_log.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$log['id']; ?>" style="color:#374151; transition:0.3s;" aria-label="Delete meal" class="delete-icon"><i class="fa-solid fa-trash-can"></i></button></form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
    </div>

    <script>
     
        if (typeof Chart === "function") { 

        // Initial Charts
        new Chart(document.getElementById('macroChart'), { 
            type: 'doughnut', 
            data: { 
                datasets: [{ 
                    data: [<?php echo $total_protein; ?>, <?php echo $total_carbs; ?>, <?php echo $total_fats; ?>], 
                    backgroundColor: ['#ff4757', '#3498db', '#f1c40f'], 
                    borderWidth: 0 
                }] 
            }, 
            options: { cutout: '82%', plugins: { legend: { display: false } } } 
        });

        new Chart(document.getElementById('calGauge'), { 
            type: 'doughnut', 
            data: { 
                datasets: [{ 
                    data: [<?php echo $pct_cals; ?>, <?php echo 100 - $pct_cals; ?>], 
                    backgroundColor: ['#00f0ff', '#111827'], 
                    borderWidth: 0 
                }] 
            }, 
            options: { 
                rotation: 225, 
                circumference: 270, 
                cutout: '88%', 
                plugins: { legend: { display: false } } 
            } 
        });

        }
        // Request totals for a known portion before analysis. Never relabel a serving as grams.
        function mealPortion(input) {
            const name = input.trim().toLowerCase().replace(/\s+/g, ' ').replace(/\bdaal\b/g, 'dal');
            const drinks = /^(?:(?:whole|skimmed|toned|soy|almond) milk|milk|buttermilk|chaas|lassi|tea|chai|masala chai|milk tea|green tea|black coffee|coffee|cold coffee|banana shake|banana smoothie|protein shake|coconut water|orange juice|lemon water|water)$/;
            const dal = /^(?:(?:chana|moong|masoor|toor|urad|arhar|yellow|green|black|mixed) )?dal(?: tadka| makhani)?$/;
            const grains = /^(?:(?:white|brown|basmati) rice|rice|chawal|rajma|chickpeas|kabuli chana|lentils|quinoa|pasta|noodles)$/;
            const weighed = /^(?:dal chawal|rajma chawal|chole|chana masala|khichdi|khichri|kadhi chawal|paneer|cottage cheese|paneer tikka|paneer bhurji|paneer butter masala|palak paneer|shahi paneer|matar paneer|aloo gobi|bhindi masala|mixed vegetables|sabzi|vegetable pulao|vegetable biryani|chicken biryani|chicken curry|butter chicken|chicken tikka|grilled chicken|chicken breast|mutton curry|fish curry|egg curry|sambar|upma|poha|dalia|daliya|jeera rice|fried rice|oats|oatmeal|overnight oats|muesli|cornflakes|tofu|soya chunks|soy chunks|roasted chana|bhuna chana|sprouts|curd|dahi|greek yogurt|greek yoghurt|yogurt|yoghurt|raita|cheese|spinach|palak|broccoli|green peas|sweet corn|fruit salad|vegetable salad)$/;
            if (drinks.test(name)) return {text:'100 ml ' + name, unit:'ml'};
            const food = name.replace(/^(cooked|dry|raw|uncooked) /, '');
            if (dal.test(food) || grains.test(food) || weighed.test(food)) {
                const cooked = name === food && (dal.test(food) || grains.test(food));
                return {text:'100 g ' + (cooked ? 'cooked ' : '') + name, unit:'g'};
            }
            // Preserve explicit amounts, countable foods and free-form multi-food descriptions.
            return {text:input, unit:null};
        }

  async function fetchAI(text) {
    const response = await fetch('gemini_proxy.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json', 'X-CSRF-Token': '<?php echo $_SESSION['csrf_token']; ?>'
        },
        body: JSON.stringify({ text: text })
    });

    const data = await response.json().catch(() => ({error: 'Server returned a non-JSON response'}));

    if (!response.ok) {
     throw new Error((data.error || 'AI error') + ' | HTTP: ' + (data.http_status ?? response.status) + (data.details ? ' | Details: ' + data.details : ''));
    }

    return data;
}

        (() => {
const $ = id => document.getElementById(id);
const form = $('food-form'), field = key => form.elements.namedItem(key);
const keys = ['calories','protein','carbs','fats','fiber','sugar','sodium','potassium'];
const today = <?= fpJson($logs) ?>, recent = <?= fpJson(array_values($recent)) ?>;
const prefix = 'fitnesspro:' + location.pathname + ':<?= (int)$user_id ?>:';
const amount = $('amount'), measure = $('measure'), factor = $('factor'), desc = $('ai-input');
let base, basis, previous, request = 0;
function error(msg='') {
    $('error-box').textContent=msg;
    $('error-box').style.display=msg?'block':'none';
}
function read(area,key) {
    try { const v=JSON.parse(window[area].getItem(prefix+key)); return Array.isArray(v)?v:[]; }
    catch { return []; }
}
function write(area,key,value) {
    try {window[area].setItem(prefix+key,JSON.stringify(value));return true;} catch {return false;}
}
const favs=()=>read('localStorage','favourites').filter(x=>x && typeof x.food_name==='string');
const identity = item => item.food_name.trim().toLowerCase()+'|'+item.unit;
function refreshStar() {
    const saved=favs().some(item=>identity(item)===identity({food_name:field('food').value,unit:base}));
    $('star').textContent=saved?'★ Remove favourite':'☆ Favourite';
}
function renderList(id,rows) {
    const panel=$(id);
    panel.replaceChildren();
    if(!rows.length) panel.textContent=id==='stars'?'Select ☆ Favourite in a meal preview to save it here.':'Your saved meals will appear here.';
    rows.forEach(item=>{
        const b=document.createElement('button');
        b.type='button';
        b.textContent=item.food_name+' · '+Number(item.quantity)+' '+item.unit;
        b.onclick=()=>openMeal(item,id==='stars'?'Favourite':'Recent meal');
        panel.append(b);
    });
}
function closePanels() {
    document.querySelectorAll('[data-panel]').forEach(b=>{
        $(b.dataset.panel).hidden=true;
        b.setAttribute('aria-expanded','false');
    });
}
document.querySelectorAll('[data-panel]').forEach(b=>{
    const id=b.dataset.panel;
    b.setAttribute('aria-controls',id);
    b.setAttribute('aria-expanded','false');
    b.onclick=()=>{
        const show=$(id).hidden;
        closePanels();
        if(!show)return;
        if(id==='recent') renderList(id,recent);
        if(id==='stars') renderList(id,favs());
        $(id).hidden=false;
        b.setAttribute('aria-expanded','true');
    };
});
function reset() {
    request++;
    $('ai-preview').style.display='none';
    $('analyze-btn').disabled=false;
    $('loader').style.display='none';
    error();
}
desc.addEventListener('input',reset);
$('cancel').onclick=reset;
const round = n=>Math.round(n*1000)/1000;
function recalc() {
    const household = !['unit','g','ml'].includes(measure.value);
    const qty=round(Number(amount.value)*(household?Number(factor.value):1));
    const valid=qty>=0.01 && qty<=100000 && Number.isFinite(qty);
    field('quantity').value=valid?qty:'';
    field('unit').value=base;
    $('equiv').textContent=valid?'Total for '+qty+' '+base:'Enter a valid quantity and serving size.';
    $('save-meal').disabled=!valid;
    $('star').disabled=!valid;
    if(!valid)return;
    previous=qty;
    for(const k of keys)field(k).value=basis[k]===null?'':round(basis[k]*qty);
}
function unitsChanged() {
    const household=!['unit','g','ml'].includes(measure.value);
    $('factor-wrap').hidden=!household;
    factor.required=household;
    factor.disabled=!household;
    $('factor-label').textContent=(base==='g'?'Grams':'Millilitres')+' per '+measure.value;
    factor.value=household && base==='ml'?({cup:240,tablespoon:15}[measure.value]||''):'';
    amount.value=household?1:previous;
    recalc();
}
measure.onchange=unitsChanged;
factor.oninput=amount.oninput=recalc;
for(const k of keys)field(k).oninput=()=>{
    basis[k]=field(k).value===''?null:Number(field(k).value)/previous;
};
function step(dir) {
    const delta=['g','ml'].includes(measure.value)?10:1;
    const next=round(Number(amount.value)+dir*delta);
    if(next>0){amount.value=next;recalc();}
}
$('plus').onclick=()=>step(1);
$('minus').onclick=()=>step(-1);
function openMeal(item,source,editing=false,manual=false) {
    reset();closePanels();
    form.reset();
    base=['unit','g','ml'].includes(item.unit)?item.unit:'unit';
    previous=Number(item.quantity)||1;
    basis=Object.fromEntries(keys.map(k=>[k,item[k]==null?null:Number(item[k])/previous]));
    field('food').value=item.food_name;
    field('edit_id').value=editing?item.id:0;
    $('mode').textContent=editing?'Edit meal':'Add meal';
    $('save-meal').textContent=editing?'Save changes':'Save meal';
    $('source').textContent=source;
    if(editing)$('meal-type').value=item.meal_type;
    measure.replaceChildren();
    function addUnit(unit){measure.add(new Option(({g:'Grams',ml:'Millilitres',unit:'Units'})[unit]||unit,unit));}
    function populate(){
        measure.replaceChildren();
        addUnit(base);
        if(base!=='unit') ['bowl','cup','tablespoon'].forEach(addUnit);
    }
    populate();
    $('manual-base').hidden=!manual;
    $('manual-unit').value=base;
    $('manual-unit').onchange=()=>{const oldBase=base;
        base=$('manual-unit').value;
        if(base==='unit' && oldBase!=='unit' && previous===100 && item.food_name===desc.value.trim() && item.calories===undefined){
            previous=1;
            for(const k of keys)if(basis[k]!==null)basis[k]*=100;
        }
        populate();unitsChanged();refreshStar();};
    unitsChanged();
    refreshStar();
    $('ai-preview').style.display='block';
    $('meal-type').scrollIntoView({block:'start'});
}
field('food').oninput=refreshStar;
$('manual').onclick=()=>openMeal({food_name:desc.value.trim(),quantity:100,unit:'g',fiber:0,sugar:0,sodium:0,potassium:0},'Enter totals for the displayed quantity. Optional nutrients start at zero.',false,true);
document.querySelectorAll('[data-edit]').forEach(b=>b.onclick=()=>{
    const row=today.find(item=>String(item.id)===b.dataset.edit);
    if(row)openMeal(row,'Change the meal type above, portion or nutrition totals.',true);
});
form.onsubmit=()=>{
    if(!field('food').value.trim() || !field('quantity').value){error('Check the food name and quantity.');return false;}
    field('type').value=$('meal-type').value;
    $('save-meal').disabled=true;
};
$('star').onclick=()=>{
    if(!form.reportValidity() || !field('food').value.trim())return;
    const item={food_name:field('food').value.trim(),quantity:previous,unit:base};
    keys.forEach(k=>item[k]=Number(field(k).value));
    const all=favs(), keep=all.filter(x=>identity(x)!==identity(item));
    if(keep.length===all.length)keep.unshift(item);
    if(!write('localStorage','favourites',keep))error('Browser storage is unavailable.');
    refreshStar();renderList('stars',favs());
};
$('analyze-btn').onclick=async()=>{
    if(!desc.value.trim()){error('Enter a meal first.');return;}
    reset();closePanels();
    const serial=request;
    $('analyze-btn').disabled=true;
    $('loader').style.display='block';
    try {
        const portion=mealPortion(desc.value);
        const key=portion.text.trim().toLowerCase().replace(/\s+/g,' ');
        const cache=read('sessionStorage','estimates').filter(e=>e && Date.now()-e.at<86400000);
        const hit=cache.find(e=>e.key===key);
        const res=hit?hit.value:await fetchAI(portion.text);
        if(serial!==request)return;
        if(!res || !res.food_name || !(res.quantity>0) || !['g','ml','unit'].includes(res.unit) ||
            (portion.unit && (res.unit!==portion.unit || Number(res.quantity)!==100))) throw new Error('Enter the exact weight or volume and try again.');
        const item={food_name:res.food_name,quantity:res.quantity,unit:res.unit,calories:res.calories};
        for(const k of keys.slice(1))item[k]=res[k+(['sodium','potassium'].includes(k)?'_mg':'_g')];
        if(keys.some(k=>!Number.isFinite(item[k])||item[k]<0))throw new Error('Incomplete estimate. Try manual entry.');
        if(!hit)write('sessionStorage','estimates',[{key,at:Date.now(),value:res},...cache].slice(0,40));
        openMeal(item,(hit?'Saved estimate':'Gemini estimate')+(portion.unit?' for '+portion.text:'')+'. Review before saving.');
    } catch(e){if(serial===request)error(e.message);}
    finally{if(serial===request){$('loader').style.display='none';$('analyze-btn').disabled=false;}}
};
})();
</script>
<script>
(() => {
    const input = document.getElementById('ai-input');
    const list = document.getElementById('meal-options');
    const status = document.getElementById('meal-hint');
    // Local aliases only. Analysis stays behind the existing Analyze Meal button.
    const foods = [
        ['Eggs & meat', 'Boiled eggs|hard boiled eggs,Scrambled eggs,Fried eggs,Egg whites,Omelette|omelet,Egg bhurji,Egg curry,Chicken breast,Grilled chicken,Chicken curry,Chicken tikka,Butter chicken,Tandoori chicken,Chicken biryani,Chicken sandwich,Chicken soup,Mutton curry,Fish curry,Grilled fish,Salmon,Tuna,Prawns'],
        ['Indian meals', 'Roti|chapati|chapatti|phulka,Multigrain roti,Tandoori roti,Butter naan,Naan,Plain paratha,Aloo paratha|aloo parantha,Paneer paratha,Gobi paratha,Puri|poori,Chole bhature,Chole|chana masala,Rajma,Rajma chawal,Dal|daal,Dal tadka|daal tadka,Dal makhani|daal makhani,Moong dal,Masoor dal,Toor dal,Chana dal|chana daal,Dal chawal,Khichdi|khichri,Kadhi chawal,Paneer|cottage cheese,Paneer tikka,Paneer bhurji,Paneer butter masala,Palak paneer,Shahi paneer,Matar paneer,Aloo gobi,Bhindi masala,Mixed vegetables|sabzi,Vegetable pulao,Vegetable biryani,Idli,Dosa,Masala dosa,Sambar,Upma,Poha,Dalia|daliya,Besan chilla|besan cheela,Moong dal chilla,Uttapam,Medu vada,Dhokla,Pav bhaji,Samosa,Pakora,Momos'],
        ['Grains & protein', 'Rice|chawal,Cooked white rice|white rice,Basmati rice,Brown rice,Jeera rice,Fried rice,Oats,Oatmeal,Overnight oats,Muesli,Cornflakes,Whole wheat bread|brown bread,White bread,Sourdough toast,Bread toast,Quinoa,Pasta,Noodles,Tofu,Soya chunks|soy chunks,Chickpeas|kabuli chana,Roasted chana|bhuna chana,Sprouts,Lentils,Whey protein|protein powder,Protein shake,Protein bar'],
        ['Dairy & drinks', 'Milk,Whole milk,Skimmed milk,Toned milk,Soy milk,Almond milk,Curd|dahi,Greek yogurt|greek yoghurt,Yogurt|yoghurt,Buttermilk|chaas,Lassi,Raita,Cheese,Butter,Ghee,Tea|chai,Masala chai,Milk tea,Green tea,Black coffee,Coffee,Cold coffee,Banana shake,Banana smoothie,Coconut water,Orange juice,Lemon water,Water'],
        ['Fruit & vegetables', 'Banana,Apple,Mango,Orange,Grapes,Papaya,Guava,Watermelon,Pineapple,Strawberries,Blueberries,Avocado,Pomegranate,Dates,Cucumber,Carrot,Tomato,Onion,Spinach|palak,Broccoli,Potato|aloo,Sweet potato,Mushrooms,Green peas,Vegetable salad,Fruit salad,Sweet corn'],
        ['Snacks & extras', 'Almonds|badam,Peanuts,Peanut butter,Cashews|kaju,Walnuts,Chia seeds,Flax seeds,Pumpkin seeds,Mixed nuts,Makhana|fox nuts,Olive oil,Mustard oil,Coconut oil,Honey,Sugar,Jaggery|gur|gud,Dark chocolate,Biscuits,Ice cream,Gulab jamun,Jalebi,Pizza,Burger,French fries,Vegetable sandwich']
    ].flatMap(([group, entries]) => entries.split(',').map(entry => {
        const [name, ...aliases] = entry.split('|');
        return {group, name, keys: [name.toLowerCase(), ...aliases]};
    }));

    let choices = [], active = -1, start = 0, end = 0;
    function close() {
        choices = [];
        active = -1;
        list.hidden = true;
        list.replaceChildren();
        input.removeAttribute('aria-activedescendant');
        status.textContent = '';
    }
    function suggest() {
        close();
        end = input.selectionStart;
        if (end !== input.selectionEnd || /[\p{L}\p{N}]/u.test(input.value.charAt(end))) return;
        const before = input.value.slice(0, end).toLowerCase();
        // Try the longest matching phrase first, preserving earlier items and quantities.
        const tail = before.match(/[a-z]+(?:[ \t]+[a-z]+){0,3}$/);
        if (!tail) return;
        for (const part of tail[0].matchAll(/[a-z]+/g)) {
            start = tail.index + part.index;
            const query = before.slice(start).replace(/[ \t]+/g, ' ');
            if (query.length < 2 || ['and','with','of','plus','kg','ml','gm','grams','cups'].includes(query)) continue;
            const rank = key => key === query ? 0 : key.startsWith(query) ? 1 : key.includes(' ' + query) ? 2 : 3;
            choices = foods.map(food => ({...food, score: Math.min(...food.keys.map(rank))}))
                .filter(food => food.score < 3)
                .sort((a,b) => a.score - b.score || a.name.length - b.name.length).slice(0, 5);
            if (choices.length) break;
        }
        if (!choices.length) return;
        choices.forEach(({name, group}, index) => {
            const row = document.createElement('div');
            row.id = 'meal-option-' + index;
            row.setAttribute('role','option');
            row.setAttribute('aria-selected','false');
            row.textContent = name;
            const label = document.createElement('small');
            label.textContent = group;
            row.append(label);
            row.addEventListener('mousedown', event => event.preventDefault());
            row.addEventListener('click', () => choose(index));
            list.append(row);
        });
        list.hidden = false;
        status.textContent = choices.length + ' suggestions. Use the arrow keys and Enter to select.';
    }
    function choose(index) {
        if (!choices[index]) return;
        const gap = start && /\d/.test(input.value[start - 1]) ? ' ' : '';
        input.setRangeText(gap + choices[index].name, start, end, 'end');
        input.focus();
        input.dispatchEvent(new Event("input"));
        close();
        resetPreview();
    }
    function resetPreview() {
        document.getElementById('ai-preview').style.display = 'none';
        document.getElementById('error-box').style.display = 'none';
    }
    input.addEventListener('input', event => {
        resetPreview();
        if (event.isComposing) close(); else suggest();
    });
    input.addEventListener('compositionend', suggest);
    input.addEventListener('click', suggest);
    input.addEventListener('keydown', event => {
        if (event.isComposing || !choices.length) return;
        if (event.key === 'Escape') return close();
        if (event.key === 'Enter' && active >= 0 && !event.shiftKey) {
            event.preventDefault();
            return choose(active);
        }
        if (!['ArrowDown','ArrowUp'].includes(event.key)) {
            if (['ArrowLeft','ArrowRight','Home','End','Tab'].includes(event.key)) close();
            return;
        }
        event.preventDefault();
        const step = event.key === 'ArrowDown' ? 1 : -1;
        active = active < 0 ? (step > 0 ? 0 : choices.length - 1) : (active + step + choices.length) % choices.length;
        Array.from(list.children).forEach((row,i) => row.setAttribute('aria-selected', String(i === active)));
        input.setAttribute('aria-activedescendant', list.children[active].id);
        list.children[active].scrollIntoView({block:'nearest'});
    });
    input.addEventListener('blur', () => setTimeout(() => {
        if (document.activeElement !== input) close();
    }, 180));
    document.addEventListener('pointerdown', event => {
        if (event.target !== input && !list.contains(event.target)) close();
    });
})();
</script>
</body>
</html>
