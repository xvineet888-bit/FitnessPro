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

// --- 3. HANDLE SAVING FOOD (Post-Redirect-Get) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_food'])) {
    $food = mysqli_real_escape_string($conn, $_POST['food']);
    $qty = (float)($_POST['quantity'] ?? 1);
    $unit = mysqli_real_escape_string($conn, $_POST['unit'] ?? 'unit');
    $cals = (float)($_POST['calories'] ?? 0);
    $prot = (float)($_POST['protein'] ?? 0);
    $carbs = (float)($_POST['carbs'] ?? 0);
    $fats = (float)($_POST['fats'] ?? 0);
    $fiber = (float)($_POST['fiber'] ?? 0);
    $sugar = (float)($_POST['sugar'] ?? 0);
    $sodium = (float)($_POST['sodium'] ?? 0);
    $potassium = (float)($_POST['potassium'] ?? 0);
    $type = mysqli_real_escape_string($conn, $_POST['type']);

    if ($food && $cals >= 0) {
        $sql = "INSERT INTO nutrition_log (user_id, food_name, quantity, unit, calories, protein, carbs, fats, fiber, sugar, sodium, potassium, meal_type, date_logged) 
                VALUES ('$user_id', '$food', '$qty', '$unit', '$cals', '$prot', '$carbs', '$fats', '$fiber', '$sugar', '$sodium', '$potassium', '$type', '$today')";
        
        if (mysqli_query($conn, $sql)) {
            $_SESSION['nutri_msg'] = "Macro data committed! 🔥";
            header("Location: nutrition_log.php");
            exit();
        }
    }
}

// --- 4. DELETE ENTRY ---
if (isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    mysqli_query($conn, "DELETE FROM nutrition_log WHERE id='$id' AND user_id='$user_id'");
    header("Location: nutrition_log.php");
    exit();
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

// --- 6. FETCH 7-DAY HISTORY FOR TREND ---
$sql_history = "SELECT date_logged, SUM(calories) as daily_total 
                FROM nutrition_log WHERE user_id = '$user_id' 
                AND date_logged > DATE_SUB(NOW(), INTERVAL 7 DAY) 
                GROUP BY date_logged ORDER BY date_logged ASC";
$res_history = mysqli_query($conn, $sql_history);
$history_labels = []; $history_data = [];
while($h_row = mysqli_fetch_assoc($res_history)) {
    $history_labels[] = date('M d', strtotime($h_row['date_logged']));
    $history_data[] = (float)$h_row['daily_total'];
}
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
</head>
<body class="fp-cinema fp-workspace fp-nutrition_log"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="dashboard.php">Home</a><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <!-- Top Navigation -->
        <div class="nav-bar">
            <a href="dashboard.php" class="exit-btn"><i class="fa-solid fa-arrow-left"></i> Dashboard </a>
            <div class="nav-label">AI Nutrition Assistant</div>
        </div>

        <div class="header">
            <h1>Nutrition <span>Tracker</span></h1>
            <p>Track meals, calories and nutrients.</p>
        </div>

        <?php if($message): ?><div class="toast"><i class="fa-solid fa-circle-check"></i> <?php echo $message; ?></div><?php endif; ?>

        <!-- SMART NEURAL BUFFER -->
        <div class="buffer-card">
            <div class="buffer-title">Remaining Intake Buffer</div>
            <div class="buffer-main">
                <span class="buffer-val <?php echo ($rem_cals < 0) ? 'status-overload' : 'status-sync'; ?>">
                    <?php echo number_format(abs($rem_cals)); ?>
                </span>
                <span class="buffer-label"><?php echo ($rem_cals < 0) ? 'System Overload (KCAL)' : 'Available KCAL'; ?></span>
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
                <span class="chart-label">Calorie Burn Progress</span>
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

        <!-- AI MEAL SCANNER -->
        <div class="ai-box">
            <div class="error-toast" id="error-box"></div>
            <textarea id="ai-input" rows="2" placeholder="Describe your meal (e.g., 3 scrambled eggs with 100g spinach and a slice of sourdough toast)"></textarea>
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

            <div id="ai-preview">
                <div style="font-weight:900; color:var(--brand); text-transform:uppercase; margin-bottom:15px; font-size:0.8rem; letter-spacing:1px;" id="food-summary">Detection Complete</div>
                <div style="display:flex; align-items:center; justify-content:center; gap:25px; background:rgba(255,255,255,0.03); padding:15px; border-radius:18px; margin-bottom:20px; border:1px solid var(--border);">
                    <button class="btn-ai" style="width:45px; height:45px; padding:0; flex:none; border-radius:12px; background:rgba(255,255,255,0.05); color:white; border:1px solid var(--border);" type="button" onclick="adjustQty(-1)"><i class="fa-solid fa-minus"></i></button>
                    <div style="text-align:center;">
                        <span id="p-qty" style="font-size:1.8rem; font-weight:900; display:block; line-height:1;">1</span>
                        <span id="p-unit" style="font-size:0.7rem; color:var(--text-dim); font-weight:800; text-transform:uppercase; letter-spacing:1px;">unit</span>
                    </div>
                    <button class="btn-ai" style="width:45px; height:45px; padding:0; flex:none; border-radius:12px; background:rgba(255,255,255,0.05); color:white; border:1px solid var(--border);" type="button" onclick="adjustQty(1)"><i class="fa-solid fa-plus"></i></button>
                </div>
                <div class="micro-grid" style="grid-template-columns: repeat(3, 1fr);">
                    <div class="micro-box"><span class="micro-val" id="p-cals">0</span><span class="micro-lbl">Calories</span></div>
                    <div class="micro-box"><span class="micro-val" id="p-prot">0</span><span class="micro-lbl">Protein</span></div>
                    <div class="micro-box"><span class="micro-val" id="p-carb">0</span><span class="micro-lbl">Carbs</span></div>
                </div>
                <form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="food" id="h_food">
                    <input type="hidden" name="quantity" id="h_qty">
                    <input type="hidden" name="unit" id="h_unit">
                    <input type="hidden" name="calories" id="h_cals">
                    <input type="hidden" name="protein" id="h_prot">
                    <input type="hidden" name="carbs" id="h_carb">
                    <input type="hidden" name="fats" id="h_fats">
                    <input type="hidden" name="fiber" id="h_fiber">
                    <input type="hidden" name="sugar" id="h_sugar">
                    <input type="hidden" name="sodium" id="h_sodium">
                    <input type="hidden" name="potassium" id="h_potassium">
                    <input type="hidden" name="type" id="h_type">
                    <button type="submit" name="save_food" class="btn-ai" style="background:white; color:#000; margin-top:25px; box-shadow: 0 10px 30px rgba(255,255,255,0.1);">Save Meal</button>
                </form>
            </div>
        </div>

        <!-- RECENT ENTRIES TABLE -->
        <div style="overflow-x:auto;">
            <table class="food-table">
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" style="text-align:center; color:#4b5563; font-weight:700; padding:40px;">No entries recorded for today.</td></tr>
                    <?php endif; ?>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td style="width:80px;"><span class="meal-tag"><?php echo $log['meal_type']; ?></span></td>
                        <td>
                            <div style="font-weight:700; font-size:1.05rem;"><?php echo htmlspecialchars($log['food_name']); ?></div>
                            <span class="qty-tag"><?php echo round($log['quantity'],1) . " " . $log['unit']; ?></span>
                        </td>
                        <td style="text-align:right;">
                            <div style="font-weight:900; color:white; font-size:1.1rem;"><?php echo round($log['calories']); ?> <span style="font-size:0.6rem; color:#4b5563;">KCAL</span></div>
                        </td>
                        <td style="width:50px; text-align:right;">
                            <form method="post" action="nutrition_log.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$log['id']; ?>" style="color:#374151; transition:0.3s;" class="delete-icon"><i class="fa-solid fa-trash-can"></i></button></form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
    </div>

    <script>
     
        let currentMacros = {}; 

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

        document.getElementById('analyze-btn').addEventListener('click', async () => {
            const input = document.getElementById('ai-input').value;
            const errorBox = document.getElementById('error-box');
            const analyzeBtn = document.getElementById('analyze-btn');
            if(!input) return;

            analyzeBtn.disabled = true;
            document.getElementById('loader').style.display = 'block';
            document.getElementById('ai-preview').style.display = 'none';
            errorBox.style.display = 'none';

            try {
                const res = await fetchAI(input);
                currentMacros = {
                    name: res.food_name, qty: parseFloat(res.quantity) || 1.0, unit: res.unit || 'unit', 
                    cal: res.calories, p: res.protein_g, c: res.carbs_g, f: res.fats_g, 
                    fib: res.fiber_g, sug: res.sugar_g, sod: res.sodium_mg, pot: res.potassium_mg
                }; 
                updateUI();
                document.getElementById('ai-preview').style.display = 'block';
            } catch (e) { 
                errorBox.innerText = "AI nutrition assistant unavailable: " + e.message;
                errorBox.style.display = 'block';
            } finally { 
                document.getElementById('loader').style.display = 'none'; 
                analyzeBtn.disabled = false;
            }
        });

        function adjustQty(dir) {
            let step = (currentMacros.unit === 'g' || currentMacros.unit === 'ml') ? 10 : 1;
            const ratio = (currentMacros.qty + (dir * step)) / currentMacros.qty;
            if(currentMacros.qty + (dir * step) <= 0) return;
            currentMacros.qty += (dir * step);
            currentMacros.cal *= ratio; currentMacros.p *= ratio; currentMacros.c *= ratio;
            currentMacros.f *= ratio; currentMacros.fib *= ratio; currentMacros.sug *= ratio;
            currentMacros.sod *= ratio; currentMacros.pot *= ratio;
            updateUI();
        }

        function updateUI() {
            document.getElementById('food-summary').innerText = currentMacros.name;
            document.getElementById('p-qty').innerText = Math.round(currentMacros.qty * 10) / 10;
            document.getElementById('p-unit').innerText = currentMacros.unit;
            document.getElementById('p-cals').innerText = Math.round(currentMacros.cal);
            document.getElementById('p-prot').innerText = Math.round(currentMacros.p) + "g";
            document.getElementById('p-carb').innerText = Math.round(currentMacros.c) + "g";
            
            document.getElementById('h_food').value = currentMacros.name;
            document.getElementById('h_qty').value = currentMacros.qty;
            document.getElementById('h_unit').value = currentMacros.unit;
            document.getElementById('h_cals').value = currentMacros.cal;
            document.getElementById('h_prot').value = currentMacros.p;
            document.getElementById('h_carb').value = currentMacros.c;
            document.getElementById('h_fats').value = currentMacros.f;
            document.getElementById('h_fiber').value = currentMacros.fib;
            document.getElementById('h_sugar').value = currentMacros.sug;
            document.getElementById('h_sodium').value = currentMacros.sod;
            document.getElementById('h_potassium').value = currentMacros.pot;
            document.getElementById('h_type').value = document.getElementById('meal-type').value;
        }
    </script>
</body>
</html>