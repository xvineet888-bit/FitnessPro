<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$result_tdee = null;
$base_bmr = null;
$message = '';
$error = '';
$values = ['gender'=>'', 'age'=>'', 'height'=>'', 'weight'=>'', 'activity'=>'1.2'];

$activity_levels = [
    '1.2' => 'Sedentary (little or no exercise)',
    '1.375' => 'Lightly active (1-3 days/week)',
    '1.55' => 'Moderately active (3-5 days/week)',
    '1.725' => 'Very active (6-7 days/week)',
    '1.9' => 'Extra active (physical job & heavy training)'
];

function calorieEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function calorieDecimal($value, $min, $max) {
    if (!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D', $value)) return false;
    $number = (float)$value;
    return is_finite($number) && $number >= $min && $number <= $max ? $number : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        $value = $_POST[$key] ?? '';
        $values[$key] = is_string($value) && strlen($value) <= 32 ? trim($value) : '';
    }

    $age = filter_var($values['age'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>18,'max_range'=>120]]);
    $height = calorieDecimal($values['height'], 100, 250);
    $weight = calorieDecimal($values['weight'], 30, 350);
    $gender = $values['gender'];
    $activity = $values['activity'];
    $calculate = isset($_POST['calculate']) && !isset($_POST['save_goal']);
    $save = ($_POST['save_goal'] ?? null) === 'maintenance' && !isset($_POST['calculate']);

    if (!$calculate && !$save) {
        $error = 'Please calculate your maintenance estimate again.';
    } elseif ($age === false || $height === false || $weight === false ||
        !in_array($gender, ['male','female'], true) || !isset($activity_levels[$activity])) {
        $error = 'Enter a valid adult age, height, weight, sex and activity level. Check that height is in cm and weight in kg.';
    } else {
        // Mifflin-St Jeor resting energy expenditure, followed by activity estimate.
        $base_bmr = 10 * $weight + 6.25 * $height - 5 * $age + ($gender === 'male' ? 5 : -161);
        $estimate = round($base_bmr * (float)$activity);
        // Conservative software guardrails; these are not clinical intake thresholds.
        if (!is_finite($estimate) || $base_bmr <= 0 || $estimate < 1500 || $estimate > 10000) {
            $error = 'This calculator cannot provide a reliable estimate for these inputs. Please consult a qualified healthcare professional for an individual target.';
            $base_bmr = null;
        } else {
            $result_tdee = (int)$estimate;

            if ($save) {
                // Never accept posted calories or macros. Recompute the validated estimate.
                $target_cals = $result_tdee;
                $target_prot = (int)round($target_cals * 0.20 / 4);
                $target_carbs = (int)round($target_cals * 0.55 / 4);
                $target_fats = (int)round($target_cals * 0.25 / 9);
                $stmt = $conn->prepare('UPDATE users SET target_calories=?, target_protein=?, target_carbs=?, target_fats=? WHERE id=?');
                if ($stmt) {
                    $stmt->bind_param('iiiii', $target_cals, $target_prot, $target_carbs, $target_fats, $user_id);
                    if ($stmt->execute()) {
                        $message = 'Maintenance estimate saved to your nutrition tracker.';
                    } else {
                        $error = 'Could not save the target. Please try again.';
                    }
                    $stmt->close();
                } else {
                    $error = 'Could not save the target. Please try again.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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

        .goal-grid { margin: 22px 0 0; }
        .estimate-note { color: #c7c7c7; font-size: .85rem; line-height: 1.6; margin: 16px auto; max-width: 580px; }
        .resting-estimate { font-size: .85rem; color: #c7c7c7; margin-top: 12px; }
        .error-toast { background: #351d21; border: 1px solid #ef777f; color: #ffd6d8; padding: 12px; border-radius: 12px; margin-bottom: 20px; font-size: .9rem; line-height: 1.5; }
        .fp-calorie_calculator label { color: #c4c4c4 !important; }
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
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-calorie_calculator"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1>⚡ Calorie Calculator</h1>
            <p>Estimate daily maintenance energy for adults.</p>
        </div>

        <?php if($message): ?>
            <div class="success-toast" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?php echo calorieEscape($message); ?> <a href="nutrition_log.php">Open Nutrition</a></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-toast" role="alert"><?php echo calorieEscape($error); ?></div>
        <?php endif; ?>

        <form method="post">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="input-row">
                <div>
                    <label for="calc-gender" style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Sex</label>
                    <select id="calc-gender" name="gender" required>
                        <option value="" disabled <?php if ($values['gender'] === '') echo 'selected'; ?>>Select</option>
                        <option value="male" <?php if ($values['gender'] === 'male') echo 'selected'; ?>>Male</option>
                        <option value="female" <?php if ($values['gender'] === 'female') echo 'selected'; ?>>Female</option>
                    </select>
                </div>
                <div>
                    <label for="calc-age" style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Age</label>
                    <input type="number" id="calc-age" name="age" min="18" max="120" step="1" value="<?php echo calorieEscape($values['age']); ?>" placeholder="Age" required>
                </div>
            </div>
            
            <div class="input-row">
                <div>
                    <label for="calc-height" style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Height (cm)</label>
                    <input type="number" id="calc-height" name="height" min="100" max="250" step="0.01" inputmode="decimal" value="<?php echo calorieEscape($values['height']); ?>" placeholder="175" required>
                </div>
                <div>
                    <label for="calc-weight" style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Weight (kg)</label>
                    <input type="number" id="calc-weight" name="weight" min="30" max="350" step="0.01" inputmode="decimal" value="<?php echo calorieEscape($values['weight']); ?>" placeholder="75" required>
                </div>
            </div>

            <div>
                <label for="calc-activity" style="font-size: 0.65rem; color: #64748b; font-weight: 800; text-transform: uppercase; margin-left: 5px; display: block; margin-bottom: 5px;">Physical Activity Level</label>
                <select id="calc-activity" name="activity" required>
                    <?php foreach ($activity_levels as $val => $text): ?>
                        <option value="<?php echo calorieEscape($val); ?>" <?php if ($values['activity'] === $val) echo 'selected'; ?>><?php echo calorieEscape($text); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="calculate" class="calc-btn">Calculate Calories</button>
        </form>

        <?php if ($result_tdee !== null): ?>
        <div class="result-box">
            <div class="tdee-val"><?php echo number_format($result_tdee); ?></div>
            <div class="tdee-lbl">Estimated maintenance (kcal/day)</div>
            <div class="resting-estimate">Estimated resting energy: <?php echo number_format(round($base_bmr)); ?> kcal/day</div>
            <p class="estimate-note">This is an estimate, not a personalized prescription. For weight-change goals, consult a qualified nutrition professional rather than applying a fixed calorie adjustment.</p>
            <form method="post" class="goal-grid">
                <input type="hidden" name="csrf_token" value="<?php echo calorieEscape($_SESSION['csrf_token']); ?>">
                <?php foreach ($values as $field => $value): ?>
                    <input type="hidden" name="<?php echo calorieEscape($field); ?>" value="<?php echo calorieEscape($value); ?>">
                <?php endforeach; ?>
                <button type="submit" name="save_goal" value="maintenance" class="calc-btn">Save Maintenance Estimate</button>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <div class="footer-note">
        Uses the Mifflin-St Jeor equation and activity estimates for adults. Saving uses the existing default macro allocation (20% protein, 55% carbs, 25% fat), not personalized macro advice. This tool is not intended for pregnancy, breastfeeding, or medical nutrition needs.
    </div>

</body>
</html>
