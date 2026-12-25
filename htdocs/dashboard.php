<?php
/**
 * INDESTRUCTIBLE DASHBOARD V4
 * Integrated Skill Tree & Tactical Cyan UI
 */
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. DIAGNOSTICS & ACCESS CONTROL
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');
$today = date('Y-m-d');

// --- HELPER: TABLE EXISTENCE CHECK (Prevents 500 Errors) ---
function tableExists($conn, $table) {
    $res = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    return (mysqli_num_rows($res) > 0);
}

// --- FETCH SYSTEM SETTINGS ---
$sys = [];
if (tableExists($conn, 'system_settings')) {
    $settings_query = mysqli_query($conn, "SELECT * FROM system_settings");
    while($s = mysqli_fetch_assoc($settings_query)) {
        $sys[$s['setting_name']] = $s['setting_value'];
    }
}
$broadcast = $sys['broadcast_msg'] ?? '';
$is_maintenance = $sys['maintenance_mode'] ?? '0';

// --- FETCH USER PROFILE DATA ---
$sql_user = "SELECT * FROM users WHERE id='$user_id'";
$res_user = mysqli_query($conn, $sql_user);
$user_data = mysqli_fetch_assoc($res_user);

$username = htmlspecialchars($user_data['username'] ?? 'Athlete');
$role = $user_data['role'] ?? 'user';
$streak_val = (int)($user_data['current_streak'] ?? 0);

// --- NEURAL EXPERIENCE (XP) ENGINE (Guarded) ---
$set_count = 0; $water_count = 0; $food_count = 0;
if (tableExists($conn, 'workouts')) {
    $set_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts WHERE user_id='$user_id'");
    $set_count = mysqli_fetch_assoc($set_count_res)['total'];
}
if (tableExists($conn, 'water_log')) {
    $water_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM water_log WHERE user_id='$user_id'");
    $water_count = mysqli_fetch_assoc($water_count_res)['total'];
}
if (tableExists($conn, 'nutrition_log')) {
    $food_count_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM nutrition_log WHERE user_id='$user_id'");
    $food_count = mysqli_fetch_assoc($food_count_res)['total'];
}

$total_xp = ($set_count * 15) + ($water_count * 10) + ($food_count * 10) + ($streak_val * 100);
$level = floor($total_xp / 1000) + 1;
$next_level_xp = $level * 1000;
$current_level_base = ($level - 1) * 1000;
$xp_progress = (($total_xp - $current_level_base) / 1000) * 100;

$rank_titles = [1 => "Initiate", 5 => "Disciplined", 10 => "Warrior", 20 => "Elite", 50 => "Master", 100 => "Legend"];
$current_rank = "Initiate";
foreach($rank_titles as $lv => $title) { if($level >= $lv) $current_rank = $title; }

// --- AUTOMATIC BADGE LOGIC ---
$badges = [];
if ($streak_val >= 7) $badges[] = ['icon' => 'fa-fire', 'label' => 'Consistency King', 'color' => '#f39c12'];
if ($set_count >= 100) $badges[] = ['icon' => 'fa-dumbbell', 'label' => 'Volume Pro', 'color' => '#00f0ff'];
if ($food_count >= 50) $badges[] = ['icon' => 'fa-utensils', 'label' => 'Macro Expert', 'color' => '#2ecc71'];
if ($role === 'admin') $badges[] = ['icon' => 'fa-shield-halved', 'label' => 'Root Access', 'color' => '#ff4757'];

// --- PERFORMANCE RADAR LOGIC (Guarded) ---
$v_power = 0; $v_volume = 0; $v_discipline = min(100, $streak_val * 10); $v_fuel = 0; $v_hydration = 0;

if (tableExists($conn, 'workouts')) {
    $pr_count_res = mysqli_query($conn, "SELECT DISTINCT exercise_name FROM workouts WHERE user_id='$user_id'");
    $pr_count = mysqli_num_rows($pr_count_res);
    $v_power = min(100, $pr_count * 5); 
    
}
// Aggregate independently so multiple meals never multiply workout totals.
$fpDays = [];
for ($fpOffset=13; $fpOffset>=0; $fpOffset--) {
    $fpDate = date('Y-m-d',strtotime("-$fpOffset days"));
    $fpDays[$fpDate] = ['day'=>date('D',strtotime($fpDate)), 'date'=>date('j M',strtotime($fpDate))];
}
$fpStart = array_key_first($fpDays);
$fpEnd = date('Y-m-d',strtotime('tomorrow'));
$fpUser = (int)$user_id;
$fpSources = [
    'workouts'=>['COUNT(*) AS set_count, SUM(weight * reps) AS volume',['set_count','volume']],
    'nutrition_log'=>['COUNT(*) AS meals',['meals']],
    'water_log'=>['SUM(amount_ml) AS water',['water']],
    'sleep_log'=>['SUM(hours) AS sleep',['sleep']]
];
$fpAvailable = [];
foreach ($fpSources as $fpTable=>[$fpSelect,$fpFields]) {
    if (!tableExists($conn,$fpTable)) continue;
    $fpResult = mysqli_query($conn,"SELECT DATE(date_logged) AS log_day, $fpSelect FROM $fpTable
        WHERE user_id=$fpUser AND date_logged >= '$fpStart' AND date_logged < '$fpEnd'
        GROUP BY DATE(date_logged) ORDER BY log_day");
    if (!$fpResult) continue;
    foreach ($fpFields as $fpField) $fpAvailable[]=$fpField;
    while ($fpRow=mysqli_fetch_assoc($fpResult)) {
        foreach ($fpFields as $fpField) {
            if (isset($fpDays[$fpRow['log_day']]) && is_numeric($fpRow[$fpField])) {
                $fpDays[$fpRow['log_day']][$fpField]=(float)$fpRow[$fpField];
            }
        }
    }
    mysqli_free_result($fpResult);
}

$fpLatest = array_slice($fpDays,-7);
$v_volume = min(100,array_sum(array_column($fpLatest,'set_count'))*4);
$v_fuel = count(array_column($fpLatest,'meals'))*100/7;
$v_hydration = count(array_column($fpLatest,'water'))*100/7;

// --- GLOBAL OPERATION (Guarded) ---
$global_op = null; $op_percent = 0;
if (tableExists($conn, 'community_goals')) {
    $goal_res = mysqli_query($conn, "SELECT * FROM community_goals WHERE status='active' LIMIT 1");
    if ($goal_res && mysqli_num_rows($goal_res) > 0) {
        $global_op = mysqli_fetch_assoc($goal_res);
        $total_weight_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(weight * reps) as grand_total FROM workouts"));
        $grand_total = $total_weight_res['grand_total'] ?? 0;
        $op_percent = ($global_op['target_value'] > 0) ? min(100, ($grand_total / $global_op['target_value']) * 100) : 0;
    }
}

// --- DAILY MISSION INTELLIGENCE (Guarded) ---
$has_workout = tableExists($conn, 'workouts') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM workouts WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;
$has_water = tableExists($conn, 'water_log') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM water_log WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;
$has_nutrition = tableExists($conn, 'nutrition_log') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM nutrition_log WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;
$has_weight = tableExists($conn, 'weight_log') && mysqli_num_rows(mysqli_query($conn, "SELECT id FROM weight_log WHERE user_id='$user_id' AND date_logged='$today' LIMIT 1")) > 0;

$mission_count = ($has_workout ? 1 : 0) + ($has_water ? 1 : 0) + ($has_nutrition ? 1 : 0) + ($has_weight ? 1 : 0);
$sync_percent = ($mission_count / 4) * 100;

// --- COMMUNICATIONS ---
$unread_count = 0;
if (tableExists($conn, 'messages')) {
    $unread_res = mysqli_query($conn, "SELECT COUNT(*) as unread FROM messages WHERE receiver_id = '$user_id' AND is_read = 0 AND NOT EXISTS (SELECT 1 FROM fp_preferences WHERE uid='$user_id' AND hidden=1) AND ".fpVisible('messages.sender_id')."");
    $unread_count = mysqli_fetch_assoc($unread_res)['unread'] ?? 0;
}
$pic_path = "avatar.php?file=" . ($user_data['profile_pic'] ? $user_data['profile_pic'] : 'default.png');

// --- MAINTENANCE GUARD ---
if ($is_maintenance == '1' && $role !== 'admin') {
    die("<!DOCTYPE html><html><body style='background:#030712;color:white;text-align:center;padding:100px;font-family:sans-serif;'><h1>🛠️ Maintenance in Progress</h1><p>The site is temporarily available to administrators only.</p></body></html>");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;900&family=JetBrains+Mono:wght@700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="dashboard-v2.css">
<link rel="stylesheet" href="dashboard-art.css">
<link rel="manifest" href="./fitnesspro.json" crossorigin="use-credentials">
<link rel="apple-touch-icon" href="./fp-180.png">
<link rel="icon" type="image/png" href="./fp-192.png">
<meta name="theme-color" content="#101210">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="FitnessPro">
<script defer src="./fp-install.js"></script>
<style>
#fp-install[hidden]{display:none!important}
#fp-install{display:inline-flex;align-items:center;justify-content:center;gap:9px;font:600 14px/1.4 system-ui;color:#c5f467;background:#151914;border:1px solid #52663b;padding:12px 16px;cursor:pointer;border-radius:10px;min-height:44px;margin:10px 4px;vertical-align:middle}
#navigation #fp-install{display:flex;width:calc(100% - 8px)}
#fp-install:hover,#fp-install:focus-visible{color:#101210;background:#c5f467}
@media(display-mode:standalone){#fp-install{display:none!important}}
</style>
<style>
.fp-week{background:#191919;border:1px solid #343434;border-radius:14px;padding:clamp(14px,2vw,24px);margin:20px 0;min-width:0;color:#f7f7f7}
.fw-head,.fw-switch{display:flex;align-items:center;gap:10px}
.fw-head{flex-wrap:wrap;justify-content:space-between}
.fw-head h2{font-size:21px;margin:0}
.fw-switch{background:#101010;border:1px solid #373737;padding:4px;gap:3px;border-radius:10px}
.fw-switch button{padding:9px 13px;background:none;color:#ccc;border:none;border-radius:7px;font-size:13px;font-weight:650;cursor:pointer}
.fw-switch button[aria-pressed=true]{background:#c5f467;color:#121612}
.fp-week p,#fw-metrics span,#fw-metrics small{font-size:13px;line-height:1.5;color:#b8bcb6;font-weight:500;letter-spacing:0}
.fp-week p{margin:10px 0 16px}
#fw-metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr));gap:9px}
#fw-metrics a{background:#111;border:1px solid #303030;border-radius:10px;padding:14px;color:inherit;text-decoration:none;display:flex;flex-direction:column;gap:7px}
#fw-metrics a:hover{border-color:#c5f467}
#fw-metrics i{color:#c5f467;margin-right:8px}
#fw-metrics strong{font-size:clamp(21px,2vw,28px);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
#fw-metrics span:last-child{font-size:12px;margin-top:auto}
.fp-week summary{cursor:pointer;font-size:14px;color:#c5f467;font-weight:600;padding:16px 0 2px}
#fw-scroll{overflow-x:auto;margin-top:12px}
.fp-week table{width:100%;border-collapse:collapse;font-size:13px;white-space:nowrap}
.fp-week th,.fp-week td{text-align:right;padding:11px 9px;border-bottom:1px solid #363636}
.fp-week th:first-child{text-align:left}
.fp-week th{color:#c9cec4}
.fp-week :focus-visible{outline:2px solid #c5f467;outline-offset:2px}
@media(max-width:620px){#fw-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}#fw-metrics a{padding:11px}#fw-metrics a:nth-child(2){grid-column:1/-1;grid-row:2}.fw-switch button{padding:10px 12px}}
</style>
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=24"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head><body class="fp-finish-dashboard">
<aside class="sidebar" id="navigation"><a class="brand" href="dashboard.php"><i class="fa-solid fa-bolt"></i> FITNESS<span>PRO</span></a><nav><details open><summary>Overview</summary><a href="dashboard.php" aria-current="page"><i class="fa-solid fa-house"></i>Dashboard</a><a href="analytics.php" ><i class="fa-solid fa-chart-line"></i>Analytics</a><a href="calendar.php" ><i class="fa-solid fa-calendar"></i>Calendar</a></details><details open><summary>Training</summary><a href="workout_journal.php" ><i class="fa-solid fa-dumbbell"></i>Workout journal</a><a href="exercises.php" ><i class="fa-solid fa-book"></i>Exercise library</a><a href="records.php" ><i class="fa-solid fa-trophy"></i>Personal records</a><a href="gallery.php" ><i class="fa-solid fa-camera"></i>Progress photos</a></details><details open><summary>Health</summary><a href="nutrition_log.php" ><i class="fa-solid fa-utensils"></i>Nutrition</a><a href="weight_log.php" ><i class="fa-solid fa-weight-scale"></i>Weight tracker</a><a href="water_log.php" ><i class="fa-solid fa-droplet"></i>Hydration</a><a href="sleep_log.php" ><i class="fa-solid fa-moon"></i>Sleep</a><a href="recovery.php" ><i class="fa-solid fa-heart-pulse"></i>Recovery</a><a href="supplements.php" ><i class="fa-solid fa-capsules"></i>Supplements</a></details><details open><summary>Community</summary><a href="community.php" ><i class="fa-solid fa-users"></i>Community</a><a href="roster.php" ><i class="fa-solid fa-address-book"></i>Members</a><a href="inbox.php" ><i class="fa-solid fa-comment"></i>Messages</a><a href="leaderboard.php" ><i class="fa-solid fa-ranking-star"></i>Leaderboard</a><a href="skill_tree.php" ><i class="fa-solid fa-medal"></i>Achievements</a></details><details ><summary>Tools & guides</summary><a href="bmi.php" ><i class="fa-solid fa-calculator"></i>BMI calculator</a><a href="calorie_calculator.php" ><i class="fa-solid fa-calculator"></i>Calorie calculator</a><a href="onerepmax.php" ><i class="fa-solid fa-dumbbell"></i>1RM calculator</a><a href="muscle_gain.php" ><i class="fa-solid fa-arrow-up"></i>Muscle gain</a><a href="weight_loss.php" ><i class="fa-solid fa-arrow-down"></i>Fat loss</a><a href="weight_gain.php" ><i class="fa-solid fa-arrow-up"></i>Weight gain</a><a href="maintain.php" ><i class="fa-solid fa-scale-balanced"></i>Maintenance</a></details><?php if ($role === 'admin'): ?><a href="admin.php"><i class="fa-solid fa-shield-halved"></i> Administration</a><?php endif; ?><a href="settings.php"><i class="fa-solid fa-gear"></i> Settings</a><button type="button" id="fp-install" hidden><i aria-hidden="true" class="fa-solid fa-download"></i> Install FitnessPro</button></nav><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button class="logout" type="submit"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log out</button></form></aside>
<div class="workspace"><header><button id="menu" aria-controls="navigation" aria-expanded="false" aria-label="Toggle navigation"><i class="fa-solid fa-bars"></i></button><a class="topbrand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="toplinks"><a href="dashboard.php">Home</a><a href="exercises.php">Explore</a><a href="analytics.php">Progress</a><a href="community.php">Community</a></div><div class="account"><a href="inbox.php" aria-label="Messages"><i class="fa-solid fa-comment"></i> <span data-fp-dms aria-live="polite"><?php echo (int)$unread_count; ?></span></a><a href="profile.php"><img alt="" src="<?php echo htmlspecialchars($pic_path, ENT_QUOTES); ?>"><span><?php echo htmlspecialchars($username, ENT_QUOTES); ?></span></a></div></header>
<main><?php if($broadcast): ?><p class="panel"><?php echo htmlspecialchars($broadcast); ?></p><?php endif; ?>
<div class="fp-actions"><button class="fp-chip" data-search>Search</button><a class="fp-chip" href="hub.php?tab=news">Notifications · <span data-fp-news aria-live="polite"><?= (int)fpOne("SELECT COUNT(*) n FROM fp_notifications n JOIN users u ON u.id=n.actor WHERE n.uid=? AND n.seen=0 AND u.is_banned=0 AND ".fpVisible('u.id'),fpMe())['n']?></span></a><a class="fp-chip" href="hub.php?tab=mine">Milestones</a><details id="fp-widgets" data-user="<?=fpMe()?>"><summary class="fp-chip">Customize</summary><div></div></details></div><section class="welcome"><div><small>THE DAILY EDIT</small><h1>Ready to train, <?php echo htmlspecialchars($username, ENT_QUOTES); ?>.</h1><p id="quote-text">Make today count.</p><a class="primary" href="workout_journal.php">Log a workout <i class="fa-solid fa-arrow-right"></i></a></div><div class="hero-mark" aria-hidden="true"></div></section>
<section class="browse"><div class="sectionhead"><h2>Training & recovery</h2><div class="arrows"><button type="button" aria-label="Scroll left" data-scroll="-1">‹</button><button type="button" aria-label="Scroll right" data-scroll="1">›</button></div></div><div class="rail" tabindex="0" aria-label="Training & recovery"><a class="tile" href="workout_journal.php" style="--art:url('images/Bench Press.jpeg')"><i class="fa-solid fa-dumbbell"></i><strong>Workout journal</strong><span>Explore →</span></a><a class="tile" href="exercises.php" style="--art:url('images/Lat Pulldown.jpeg')"><i class="fa-solid fa-book"></i><strong>Exercise library</strong><span>Explore →</span></a><a class="tile" href="records.php" style="--art:url('images/Deadlift.jpeg')"><i class="fa-solid fa-trophy"></i><strong>Personal records</strong><span>Explore →</span></a><a class="tile" href="recovery.php" style="--art:url('images/cinematic/recovery.webp')"><i class="fa-solid fa-heart-pulse"></i><strong>Recovery</strong><span>Explore →</span></a><a class="tile" href="gallery.php" style="--art:url('images/cinematic/progress.webp')"><i class="fa-solid fa-camera"></i><strong>Progress photos</strong><span>Explore →</span></a></div></section><section class="browse"><div class="sectionhead"><h2>Health & nutrition</h2><div class="arrows"><button type="button" aria-label="Scroll left" data-scroll="-1">‹</button><button type="button" aria-label="Scroll right" data-scroll="1">›</button></div></div><div class="rail" tabindex="0" aria-label="Health & nutrition"><a class="tile" href="nutrition_log.php" style="--art:url('images/cinematic/nutrition.webp')"><i class="fa-solid fa-utensils"></i><strong>Nutrition</strong><span>Explore →</span></a><a class="tile" href="weight_log.php" style="--art:url('images/cinematic/weight.webp')"><i class="fa-solid fa-weight-scale"></i><strong>Weight tracker</strong><span>Explore →</span></a><a class="tile" href="water_log.php" style="--art:url('images/cinematic/hydration.webp')"><i class="fa-solid fa-droplet"></i><strong>Hydration</strong><span>Explore →</span></a><a class="tile" href="sleep_log.php" style="--art:url('images/cinematic/sleep.webp')"><i class="fa-solid fa-moon"></i><strong>Sleep</strong><span>Explore →</span></a><a class="tile" href="supplements.php" style="--art:url('images/cinematic/supplements.webp')"><i class="fa-solid fa-capsules"></i><strong>Supplements</strong><span>Explore →</span></a></div></section><section class="guides"><div class="sectionhead"><h2>Fitness Guides</h2><span>Find a plan for your goal</span></div><div class="guide-grid"><a class="panel guide-card" href="muscle_gain.php"><i class="fa-solid fa-dumbbell" aria-hidden="true"></i><div><h3>Muscle Gain</h3><p>Build strength and muscle</p></div><span aria-hidden="true">→</span></a><a class="panel guide-card" href="weight_loss.php"><i class="fa-solid fa-fire" aria-hidden="true"></i><div><h3>Fat Loss</h3><p>Work toward a leaner physique</p></div><span aria-hidden="true">→</span></a><a class="panel guide-card" href="weight_gain.php"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i><div><h3>Weight Gain</h3><p>Build healthy body mass</p></div><span aria-hidden="true">→</span></a><a class="panel guide-card" href="maintain.php"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i><div><h3>Maintenance</h3><p>Maintain your progress</p></div><span aria-hidden="true">→</span></a></div></section><div class="sectionhead"><h2>Your overview</h2><span>All-time logged activity</span></div><section class="stats"><a class="panel stat" href="workout_journal.php"><i class="fa-solid fa-dumbbell"></i><span>Workout entries</span><strong><?php echo number_format($set_count); ?></strong></a><a class="panel stat" href="nutrition_log.php"><i class="fa-solid fa-utensils"></i><span>Nutrition entries</span><strong><?php echo number_format($food_count); ?></strong></a><a class="panel stat" href="water_log.php"><i class="fa-solid fa-droplet"></i><span>Hydration entries</span><strong><?php echo number_format($water_count); ?></strong></a><a class="panel stat" href="skill_tree.php"><i class="fa-solid fa-fire"></i><span>Current streak</span><strong><?php echo number_format($streak_val); ?></strong></a></section><section class="fp-week" aria-labelledby="fp-week-title">
  <div class="fw-head">
    <h2 id="fp-week-title">Weekly progress</h2>
    <div class="fw-switch" role="group" aria-label="Weekly view">
      <button type="button" data-week="0" aria-pressed="false">Previous 7</button>
      <button type="button" data-week="1" aria-pressed="true">Last 7 days</button>
    </div>
  </div>
  <p id="fw-range" aria-live="polite"></p>
  <div id="fw-metrics"></div>
  <details>
    <summary>Daily breakdown</summary>
    <div id="fw-scroll" tabindex="0" role="region" aria-label="Daily fitness log">
      <table><thead><tr><th scope="col">Day</th><th scope="col">Sets</th><th scope="col">Volume (kg × reps)</th><th scope="col">Meals</th><th scope="col">Water (ml)</th><th scope="col">Sleep (h)</th></tr></thead><tbody id="fw-days"></tbody></table>
    </div>
    <p>— means no entry. Water and sleep averages use logged days only.</p>
  </details>
</section>
<script>
(() => {
    const days = <?= json_encode(array_values($fpDays),JSON_HEX_TAG) ?>;
    const available = <?= json_encode($fpAvailable) ?>;
    const metrics = [
        ['set_count','Training days','workout_journal.php','dumbbell','days','',0],
        ['volume','Volume','analytics.php','chart-line','sum','kg × reps',1],
        ['meals','Meals logged','nutrition_log.php','utensils','sum','',0],
        ['water','Avg. water','water_log.php','droplet','mean','L',2],
        ['sleep','Avg. sleep','sleep_log.php','bed','mean','h',1]
    ];
    const format = (v,digits=1) => v===null ? '—' : v.toLocaleString('en-IN',{maximumFractionDigits:digits});
    function summarise(week,key,mode) {
        const values=week.map(d=>d[key]).filter(Number.isFinite);
        if(!available.includes(key))return {value:null,count:0};
        const total=values.reduce((a,b)=>a+b,0);
        let value=mode==='days'?values.length:total;
        if(mode==='mean')value=values.length?total/values.length/(key==='water'?1000:1):null;
        return {value,count:values.length};
    }
    const get=id=>document.getElementById(id);
    const buttons=document.querySelectorAll('.fw-switch button');
    function render(index) {
        const week=days.slice(index*7,index*7+7);
        const other=days.slice((1-index)*7,(1-index)*7+7);
        const range=w=>w[0].date+' – '+w[6].date;
        get('fw-range').textContent=range(week)+'  ·  Compared with '+range(other);
        buttons.forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.week)===index)));
        const grid=get('fw-metrics');
        grid.replaceChildren();
        for(const [key,label,url,icon,mode,unit,digits] of metrics){
            const current=summarise(week,key,mode), prior=summarise(other,key,mode);
            const link=document.createElement('a');
            link.href=url;
            const title=document.createElement('span');
            const symbol=document.createElement('i');
            symbol.className='fa-solid fa-'+icon;
            symbol.setAttribute('aria-hidden','true');
            title.append(symbol,label);
            const number=document.createElement('strong');
            number.textContent=format(current.value,digits);
            const suffix=document.createElement('small');
            if(current.value!==null)suffix.textContent=mode==='days'?' / 7':unit?' '+unit:'';
            number.append(suffix);
            const note=document.createElement('span');
            if(!available.includes(key))note.textContent='Unavailable';
            else if(!current.count)note.textContent='No logs';
            else if(!prior.count)note.textContent='No comparison';
            else {
                const diff=Number((current.value-prior.value).toFixed(digits));
                note.textContent=diff===0?'No change':(diff>0?'+':'')+format(diff,digits)+(unit?' '+unit:'');
            }
            if(mode==='mean' && current.count)note.textContent+=' · '+current.count+'d logged';
            link.append(title,number,note);
            grid.append(link);
        }
        const body=get('fw-days');
        body.replaceChildren();
        for(const day of week){
            const tr=document.createElement('tr');
            const th=document.createElement('th');
            th.scope='row';th.textContent=day.day+' '+day.date;tr.append(th);
            for(const key of ['set_count','volume','meals','water','sleep']){
                const td=document.createElement('td');
                td.textContent=format(day[key]??null,2);tr.append(td);
            }
            body.append(tr);
        }
    }
    buttons.forEach(b=>b.addEventListener('click',()=>render(Number(b.dataset.week))));
    render(1);
})();
</script>
<div class="split"><section class="panel"><div class="sectionhead"><h2>Today's activity</h2><strong><?php echo (int)$mission_count; ?>/4</strong></div><progress max="100" value="<?php echo (int)$sync_percent; ?>"></progress><p class="muted">Build consistency, one habit at a time.</p><a class="habit" href="workout_journal.php"><i class="fa-solid fa-dumbbell"></i><span>Training</span><small class="<?php echo $has_workout ? 'complete' : ''; ?>"><?php echo $has_workout ? 'Completed' : 'Log now →'; ?></small></a><a class="habit" href="water_log.php"><i class="fa-solid fa-droplet"></i><span>Hydration</span><small class="<?php echo $has_water ? 'complete' : ''; ?>"><?php echo $has_water ? 'Completed' : 'Log now →'; ?></small></a><a class="habit" href="nutrition_log.php"><i class="fa-solid fa-utensils"></i><span>Nutrition</span><small class="<?php echo $has_nutrition ? 'complete' : ''; ?>"><?php echo $has_nutrition ? 'Completed' : 'Log now →'; ?></small></a><a class="habit" href="weight_log.php"><i class="fa-solid fa-weight-scale"></i><span>Weight</span><small class="<?php echo $has_weight ? 'complete' : ''; ?>"><?php echo $has_weight ? 'Completed' : 'Log now →'; ?></small></a></section><section class="panel"><div class="sectionhead"><h2>Fitness overview</h2><a href="analytics.php">Analytics →</a></div><div class="chart"><canvas id="performanceRadar"></canvas></div></section></div><section class="panel rank"><div><small>ATHLETE PROGRESSION</small><h2><?php echo htmlspecialchars($current_rank); ?> · Level <?php echo (int)$level; ?></h2><p><?php echo number_format($total_xp); ?> XP / <?php echo number_format($next_level_xp); ?> XP</p><progress max="100" value="<?php echo (float)$xp_progress; ?>"></progress></div><div><a class="primary" href="skill_tree.php">Achievements →</a><p><?php foreach($badges as $b): ?><span class="tag"><?php echo htmlspecialchars($b['label']); ?></span><?php endforeach; ?></p></div></section></main></div>
<script>document.getElementById('menu').addEventListener('click',function(){const open=document.body.classList.toggle('nav-open');this.setAttribute('aria-expanded',String(open));});</script>
    <script>
        // --- 1. RADAR CHART ---
        const ctxRadar = document.getElementById('performanceRadar').getContext('2d');
        if (typeof Chart !== 'undefined') new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: ['Power', 'Volume', 'Consistency', 'Nutrition', 'Hydration'],
                datasets: [{
                    label: 'Efficiency',
                    data: [<?php echo "$v_power, $v_volume, $v_discipline, $v_fuel, $v_hydration"; ?>],
                    backgroundColor: 'rgba(185,243,75,.15)',
                    borderColor: '#b9f34b',
                    pointBackgroundColor: '#b9f34b',
                    pointBorderColor: '#fff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    r: {
                        angleLines: { color: 'rgba(255,255,255,0.05)' },
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        pointLabels: { color: '#94a3b8', font: { size: 10, weight: 'bold', family: 'JetBrains Mono' } },
                        ticks: { display: false },
                        suggestedMin: 0, suggestedMax: 100
                    }
                },
                plugins: { legend: { display: false } }
            }
        });

        // --- 2. QUOTE ENGINE (3s Rotation) ---
        const quotes = ["Success is not an act, but a habit.", "Consistency beats intensity every time.", "Your only competition is yourself.", "Discipline equals freedom.", "Excellence is a choice.", "Progress over perfection.", "Train like an athlete, eat like a nutritionist.", "The mission is simple: Outwork your excuses."];
        const textEl = document.getElementById('quote-text');
        let index = 0;
        function updateQuote() {
            textEl.classList.add('quote-out');
            setTimeout(() => {
                index = (index + 1) % quotes.length;
                textEl.innerText = `"${quotes[index]}"`;
                textEl.classList.remove('quote-out');
                textEl.classList.add('quote-in');
                void textEl.offsetWidth;
                textEl.classList.remove('quote-in');
            }, 600);
        }
        setInterval(updateQuote, 3000); 
        textEl.innerText = `"${quotes[0]}"`;
    </script>
<script>document.querySelectorAll("[data-scroll]").forEach(b=>b.addEventListener("click",()=>{const r=b.closest(".browse").querySelector(".rail");r.scrollBy({left:Number(b.dataset.scroll)*r.clientWidth*.75,behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"instant":"smooth"});}));</script></body></html>
