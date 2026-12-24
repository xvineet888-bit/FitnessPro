<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$result_tdee = "";
$message = "";

// Activity Multipliers
$activity_levels = [
    "1.2" => "Sedentary (little or no exercise)",
    "1.375" => "Lightly active (1-3 days/week)",
    "1.55" => "Moderately active (3-5 days/week)",
    "1.725" => "Very active (6-7 days/week)",
    "1.9" => "Extra active (physical job & heavy training)"
];

// --- 1. HANDLE CALCULATION ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['calculate'])) {
    $age = (int)$_POST['age'];
    $gender = $_POST['gender'];
    $weight = (float)$_POST['weight'];
    $height = (float)$_POST['height'];
    $activity = (float)$_POST['activity'];

    if ($age && $weight && $height) {
        // Mifflin-St Jeor Equation
        if ($gender == 'male') {
            $base_bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) + 5;
        } else {
            $base_bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) - 161;
        }
        $result_tdee = round($base_bmr * $activity);
    }
}

// --- 2. HANDLE SAVE TO PROFILE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_goal'])) {
    $target_cals = (int)$_POST['saved_cals'];
    
    // Balanced split: 20% P / 55% C / 25% F
    $target_prot = round(($target_cals * 0.20) / 4);
    $target_carbs = round(($target_cals * 0.55) / 4);
    $target_fats = round(($target_cals * 0.25) / 9);

    $sql_save = "UPDATE users SET 
                 target_calories='$target_cals', 
                 target_protein='$target_prot', 
                 target_carbs='$target_carbs', 
                 target_fats='$target_fats' 
                 WHERE id='$user_id'";
    
    if(mysqli_query($conn, $sql_save)) {
        $message = "Optimization Complete! Performance macros set.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Calorie Calculator | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --brand: #f1c40f; 
            --bg: #101210; 
            --card: rgba(255,255,255, 0.05); 
            --border: rgba(255,255,255, 0.1);
            --danger: #ff4757;
            --success: #2ecc71;
        }
        
        * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        
        body { 
            margin: 0; 
            min-height: 100vh; 
            background: var(--bg); 
            color: white; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            padding: 15px;
            /* Prevents layout jumping on mobile when address bar hides */
            height: 100%;
        }

        .container { 
            width: 100%; 
            max-width: 600px; 
            background: var(--card); 
            border: 1px solid var(--border); 
            border-radius: 24px; 
            padding: 30px 20px; 
            backdrop-filter: blur(15px); 
            box-shadow: 0 25px 50px -12px rgba(0,0,0, 0.5); 
            margin-bottom: 40px;
        }

        /* TOP NAVIGATION */
        .nav-bar { 
            width: 100%; 
            max-width: 600px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            margin-bottom: 20px; 
        }
        
        .nav-link { color: #a9b3a8; text-decoration: none; font-size: 0.8rem; font-weight: 700; display: flex; align-items: center; gap: 6px; }
        .exit-btn { background: rgba(255,71,87, 0.1); color: var(--danger); padding: 8px 15px; border-radius: 10px; border: 1px solid rgba(255,71,87, 0.2); text-decoration: none; font-size: 0.8rem; font-weight: 800; }

        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: var(--brand); margin: 0; font-size: 1.8rem; text-transform: uppercase; letter-spacing: -0.5px; }
        .header p { color: #9ca89b; font-size: 0.85rem; margin-top: 5px; }

        /* FORM SCALING */
        form { display: flex; flex-direction: column; gap: 15px; }
        
        .input-row { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 12px; 
        }
        /* Mobile: Stack the grid */
        @media (max-width: 480px) { .input-row { grid-template-columns: 1fr; } }

        input, select { 
            width: 100%; 
            padding: 14px; 
            background: rgba(0,0,0, 0.4); 
            border: 1px solid #394239; 
            border-radius: 12px; 
            color: white; 
            font-size: 16px; /* 16px is required to stop iOS Auto-Zoom */
            outline: none; 
            transition: 0.3s; 
        }
        input:focus, select:focus { border-color: var(--brand); background: rgba(0,0,0,0.6); }
        
        .calc-btn { 
            width: 100%; 
            padding: 16px; 
            background: var(--brand); 
            color: #000; 
            border: none; 
            border-radius: 14px; 
            font-weight: 900; 
            cursor: pointer; 
            text-transform: uppercase; 
            letter-spacing: 1px;
            transition: 0.2s; 
        }
        .calc-btn:active { transform: scale(0.98); background: #fff; }

        /* RESULTS BOX */
        .result-box { 
            background: rgba(241,196,15, 0.05); 
            border: 1px solid var(--brand); 
            border-radius: 20px; 
            padding: 25px 15px; 
            margin-top: 30px; 
            text-align: center; 
            animation: slideUp 0.4s ease-out;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }

        .tdee-val { font-size: 3rem; font-weight: 900; color: var(--brand); line-height: 1; }
        .tdee-lbl { color: #9ca89b; font-size: 0.7rem; text-transform: uppercase; font-weight: 800; margin-top: 5px; letter-spacing: 1.5px; }

        /* GOAL BUTTONS - Responsive Grid */
        .goal-grid { 
            display: grid; 
            grid-template-columns: repeat(3, 1fr); 
            gap: 10px; 
            margin-top: 25px; 
        }
        @media (max-width: 500px) { .goal-grid { grid-template-columns: 1fr; } }
        
        .goal-card { 
            background: rgba(255,255,255,0.03); 
            padding: 15px 10px; 
            border-radius: 12px; 
            cursor: pointer; 
            border: 1px solid #394239; 
            color: white; 
            transition: 0.2s;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .goal-card span { font-size: 0.75rem; font-weight: 600; color: #a9b3a8; }
        .goal-card b { font-size: 1.1rem; color: var(--brand); }
        .goal-card:active { border-color: var(--brand); background: rgba(241,196,15, 0.1); transform: scale(0.96); }

        .success-toast { 
            background: rgba(46,204,113, 0.1); 
            border: 1px solid var(--success); 
            color: var(--success); 
            padding: 12px; 
            border-radius: 12px; 
            text-align: center; 
            margin-bottom: 20px; 
            font-size: 0.85rem;
            font-weight: 700;
        }

        .footer-note { 
            margin-top: auto; 
            padding: 20px 0 40px; 
            text-align: center; 
            color: #879486; 
            font-size: 0.75rem; 
            line-height: 1.4;
            max-width: 500px;
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script></head>
<body class="fp-cinema fp-workspace fp-calorie_calculator"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="nav-bar">
        <a href="nutrition_log.php" class="nav-link"><i class="fa-solid fa-utensils"></i> Back</a>
        
    </div>

    <div class="container">
        <div class="header">
            <h1>⚡ Calorie Calculator</h1>
            <p>Calculate your daily calorie needs.</p>
        </div>

        <?php if($message): ?>
            <div class="success-toast"><i class="fa-solid fa-circle-check"></i> <?php echo $message; ?></div>
        <?php endif; ?>

        <form method="post">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="input-row">
                <div>
                    <label style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Sex</label>
                    <select name="gender">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div>
                    <label style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Age</label>
                    <input type="number" name="age" placeholder="Age" required>
                </div>
            </div>
            
            <div class="input-row">
                <div>
                    <label style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Height (cm)</label>
                    <input type="number" name="height" placeholder="175" required>
                </div>
                <div>
                    <label style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Weight (kg)</label>
                    <input type="number" name="weight" placeholder="75" required>
                </div>
            </div>

            <div>
                <label style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Physical Activity Level</label>
                <select name="activity">
                    <?php foreach ($activity_levels as $val => $text): ?>
                        <option value="<?php echo $val; ?>"><?php echo $text; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="calculate" class="calc-btn">Calculate Calories</button>
        </form>

        <?php if ($result_tdee): ?>
        <div class="result-box">
            <div class="tdee-val"><?php echo $result_tdee; ?></div>
            <div class="tdee-lbl">Maintenance Calories (kcal)</div>
            
            <form method="post" class="goal-grid">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" name="save_goal" class="goal-card" onclick="document.getElementById('sc').value='<?php echo $result_tdee - 500; ?>'">
                    <span>Fat Loss</span>
                    <b><?php echo $result_tdee - 500; ?></b>
                </button>
                <button type="submit" name="save_goal" class="goal-card" onclick="document.getElementById('sc').value='<?php echo $result_tdee; ?>'">
                    <span>Maintain</span>
                    <b><?php echo $result_tdee; ?></b>
                </button>
                <button type="submit" name="save_goal" class="goal-card" onclick="document.getElementById('sc').value='<?php echo $result_tdee + 500; ?>'">
                    <span>Mass Gain</span>
                    <b><?php echo $result_tdee + 500; ?></b>
                </button>
                <input type="hidden" name="saved_cals" id="sc">
            </form>
            <p style="font-size: 0.65rem; color: #64748b; margin-top: 15px; font-weight: 600;">Select a goal to set your daily calorie target.</p>
        </div>
        <?php endif; ?>
    </div>

    <div class="footer-note">
        Note: Calculations utilize the Mifflin-St Jeor formula. Macros are automatically optimized to: 20% Protein, 55% Carbs, 25% Fats.
    </div>

</body>
</html>
