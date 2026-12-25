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

// --- 1. AUTO-FETCH DATA (The "Automatic" Part) ---
// Get height from the users table
$sql_user = "SELECT height FROM users WHERE id='$user_id'";
$res_user = mysqli_query($conn, $sql_user);
$user_data = mysqli_fetch_assoc($res_user);
$db_height = $user_data['height'] ?? 0;

// Get the absolute LATEST weight from the weight_log table
$sql_weight = "SELECT weight FROM weight_log WHERE user_id='$user_id' ORDER BY date_logged DESC, id DESC LIMIT 1";
$res_weight = mysqli_query($conn, $sql_weight);
$weight_data = mysqli_fetch_assoc($res_weight);
$db_weight = $weight_data ? $weight_data['weight'] : 0;

// Initial calculation values
$display_height = $db_height;
$display_weight = $db_weight;

// Handle manual form override if user wants to "test" different numbers
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $display_height = (float)$_POST['height'];
    $display_weight = (float)$_POST['weight'];
}

// PHP Side Calculation for the first load
$bmi = 0;
$rotation = -90;
$category = "Enter Stats";
$color = "#64748b";

if ($display_height > 0 && $display_weight > 0) {
    $h_m = $display_height / 100;
    $bmi = round($display_weight / ($h_m * $h_m), 1);
    
    // Map BMI to gauge rotation and category
    $clamped_bmi = max(15, min(40, $bmi));
    $rotation = (($clamped_bmi - 15) / (40 - 15)) * 180 - 90;
    
    if ($bmi < 18.5) { $category = "Underweight"; $color = "#f1c40f"; }
    elseif ($bmi < 25) { $category = "Normal"; $color = "#2ecc71"; }
    elseif ($bmi < 30) { $category = "Overweight"; $color = "#e67e22"; }
    else { $category = "Obese"; $color = "#e74c3c"; }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMI Analyzer | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { margin: 0; min-height: 100vh; background: #151815; color: white; display: flex; justify-content: center; padding: 40px 20px; }

        .glass-card {
            width: 100%;
            max-width: 500px;
            background: rgba(255,255,255, 0.03);
            border: 1px solid rgba(255,255,255, 0.1);
            border-radius: 30px;
            padding: 40px;
            backdrop-filter: blur(15px);
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.4);
        }

        h1 { color: #2ecc71; margin: 0; font-size: 1.8rem; text-transform: uppercase; letter-spacing: 1px; }
        .subtitle { color: #a9b3a8; font-size: 0.85rem; margin-bottom: 30px; }

        /* GAUGE STYLING */
        .gauge-container { position: relative; width: 220px; height: 110px; margin: 0 auto 20px; overflow: hidden; }
        .gauge-arc {
            width: 220px; height: 220px;
            border-radius: 50%;
            background: conic-gradient(from 270deg, #f1c40f 0deg 45deg, #2ecc71 45deg 90deg, #e67e22 90deg 135deg, #e74c3c 135deg 180deg);
            mask: radial-gradient(transparent 65%, black 66%);
            -webkit-mask: radial-gradient(transparent 65%, black 66%);
        }
        .needle {
            position: absolute; bottom: 0; left: 50%;
            width: 4px; height: 95px;
            background: white;
            transform-origin: bottom center;
            transform: translateX(-50%) rotate(<?php echo $rotation; ?>deg);
            transition: transform 1s cubic-bezier(0.17, 0.67, 0.83, 0.67);
            border-radius: 4px;
            z-index: 10;
        }
        .needle-pivot {
            position: absolute; bottom: -8px; left: 50%;
            width: 16px; height: 16px;
            background: white; border-radius: 50%;
            transform: translateX(-50%); z-index: 11;
        }

        /* RESULT TEXT */
        .bmi-val { font-size: 4rem; font-weight: 800; line-height: 1; margin: 10px 0; color: <?php echo $color; ?>; transition: color 0.5s; }
        .bmi-label { font-weight: bold; text-transform: uppercase; letter-spacing: 2px; color: <?php echo $color; ?>; margin-bottom: 20px; }

        /* FORM */
        .input-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 30px; text-align: left; }
        label { display: block; font-size: 0.75rem; color: #9ca89b; margin-bottom: 5px; font-weight: bold; }
        input {
            width: 100%; padding: 12px;
            background: rgba(0,0,0,0.3); border: 1px solid #394239;
            border-radius: 12px; color: white; font-size: 1.1rem; outline: none;
            transition: border-color 0.3s;
        }
        input:focus { border-color: #2ecc71; }

        .btn-sync {
            width: 100%; margin-top: 20px; padding: 14px;
            background: #2ecc71; color: #151815; border: none;
            border-radius: 12px; font-weight: 800; cursor: pointer;
            transition: 0.3s; text-transform: uppercase;
        }
        .btn-sync:hover { background: white; transform: translateY(-2px); }

        .back-link { display: block; margin-top: 30px; color: #9ca89b; text-decoration: none; font-size: 0.9rem; }
        .back-link:hover { color: white; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-bmi"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="glass-card">
        <h1><i class="fa-solid fa-weight-scale"></i> BMI Analyzer</h1>
        <p class="subtitle">Live sync with your profile and weight logs.</p>

        <!-- THE GAUGE -->
        <div class="gauge-container">
            <div class="gauge-arc"></div>
            <div class="needle" id="needle"></div>
            <div class="needle-pivot"></div>
        </div>

        <div class="bmi-val" id="bmiDisplay"><?php echo $bmi ?: '0.0'; ?></div>
        <div class="bmi-label" id="catDisplay"><?php echo $category; ?></div>

        <!-- THE FORM (Handles live calculation) -->
        <form method="POST" id="bmiForm">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="input-grid">
                <div>
                    <label>Height (cm)</label>
                    <input type="number" id="heightInput" name="height" value="<?php echo $display_height; ?>" step="0.1" required>
                </div>
                <div>
                    <label>Weight (kg)</label>
                    <input type="number" id="weightInput" name="weight" value="<?php echo $display_weight; ?>" step="0.1" required>
                </div>
            </div>
            
            <button type="submit" class="btn-sync">
                <i class="fa-solid fa-rotate"></i> Refresh from Logs
            </button>
        </form>

        
    </div>

    <script>
        const heightInp = document.getElementById('heightInput');
        const weightInp = document.getElementById('weightInput');
        const bmiDisp = document.getElementById('bmiDisplay');
        const catDisp = document.getElementById('catDisplay');
        const needle = document.getElementById('needle');

        function updateBMI() {
            const h = parseFloat(heightInp.value);
            const w = parseFloat(weightInp.value);

            if (h > 0 && w > 0) {
                const bmi = (w / ((h / 100) ** 2)).toFixed(1);
                bmiDisp.innerText = bmi;

                // Update Needle Rotation (15 to 40 scale)
                let clamped = Math.max(15, Math.min(40, bmi));
                let rot = ((clamped - 15) / (40 - 15)) * 180 - 90;
                needle.style.transform = `translateX(-50%) rotate(${rot}deg)`;

                // Update Category & Colors
                let cat = "";
                let color = "";

                if (bmi < 18.5) { cat = "Underweight"; color = "#f1c40f"; }
                else if (bmi < 25) { cat = "Normal"; color = "#2ecc71"; }
                else if (bmi < 30) { cat = "Overweight"; color = "#e67e22"; }
                else { cat = "Obese"; color = "#e74c3c"; }

                catDisp.innerText = cat;
                bmiDisp.style.color = color;
                catDisp.style.color = color;
            }
        }

        // Listen for typing/changes to update instantly
        heightInp.addEventListener('input', updateBMI);
        weightInp.addEventListener('input', updateBMI);
    </script>
</body>
</html>
