<?php
require_once __DIR__ . "/security_session.php";
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$one_rm = 0;
$weight = "";
$reps = "";
$exercise_name = "Lift"; // Default

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $weight = (float)$_POST['weight'];
    $reps = (int)$_POST['reps'];
    $exercise_name = htmlspecialchars($_POST['exercise']);

    if ($weight > 0 && $reps > 0 && $reps < 37) {
        if ($reps == 1) {
            $one_rm = $weight;
        } else {
            // Brzycki Formula: Weight * (36 / (37 - Reps))
            $one_rm = $weight * (36 / (37 - $reps));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>1RM Calculator | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --brand: #e74c3c;
            --brand-glow: rgba(231,76,60, 0.3);
            --bg: #101210;
            --card: rgba(27,32,27, 0.8);
            --border: rgba(255,255,255, 0.08);
            --text-dim: #a9b3a8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', 'Segoe UI', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: radial-gradient(circle at 0% 0%, rgba(231,76,60, 0.05) 0%, transparent 50%),
                              radial-gradient(circle at 100% 100%, rgba(185,243,75, 0.05) 0%, transparent 50%);
            padding: 40px 20px;
        }

        .container { width: 100%; max-width: 650px; margin: 0 auto; }

        /* NAV BAR */
        .nav-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; padding: 0 10px; }
        .nav-link { color: var(--text-dim); text-decoration: none; font-size: 0.85rem; font-weight: 700; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .nav-link:hover { color: var(--brand); }
        .exit-btn { background: rgba(231,76,60, 0.1); color: var(--brand); padding: 8px 18px; border-radius: 12px; border: 1px solid rgba(231,76,60, 0.2); text-decoration: none; font-size: 0.85rem; font-weight: 800; transition: 0.3s; }
        .exit-btn:hover { background: var(--brand); color: white; border-color: var(--brand); transform: translateY(-2px); }

        /* HEADER */
        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); margin-top: 5px; font-weight: 500; }

        /* CARD PANEL */
        .panel {
            background: var(--card);
            backdrop-filter: blur(15px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 35px;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            margin-bottom: 30px;
        }

        .form-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        .row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        @media (max-width: 500px) { .row { grid-template-columns: 1fr; } }

        .field-group { display: flex; flex-direction: column; gap: 8px; }
        .field-group label { font-size: 0.75rem; font-weight: 800; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; margin-left: 5px; }

        input, select {
            background: rgba(0,0,0,0.3);
            border: 1px solid var(--border);
            padding: 15px;
            border-radius: 14px;
            color: white;
            font-size: 1rem;
            transition: 0.3s;
            outline: none;
        }
        input:focus, select:focus { border-color: var(--brand); box-shadow: 0 0 0 4px rgba(231,76,60, 0.1); }
        option { background: #151815; }

        .btn-calc {
            width: 100%;
            padding: 18px;
            background: var(--brand);
            color: white;
            border: none;
            border-radius: 16px;
            font-weight: 900;
            font-size: 1rem;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 10px 20px var(--brand-glow);
        }
        .btn-calc:hover { background: white; color: var(--brand); transform: translateY(-3px); }

        /* RESULT DISPLAY */
        .result-stats {
            text-align: center;
            padding: 30px;
            background: rgba(231,76,60, 0.05);
            border: 1px solid var(--brand);
            border-radius: 20px;
            margin-top: 35px;
            animation: slideUp 0.5s ease-out;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .one-rm-val { font-size: 4rem; font-weight: 900; color: white; line-height: 1; margin: 10px 0; text-shadow: 0 0 20px var(--brand-glow); }
        .one-rm-lbl { color: var(--brand); font-size: 0.8rem; text-transform: uppercase; font-weight: 800; letter-spacing: 2px; }

        /* PERCENTAGE TABLE */
        .intensity-card { background: var(--card); border: 1px solid var(--border); border-radius: 24px; padding: 25px; }
        .table-title { font-size: 1rem; font-weight: 800; text-transform: uppercase; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        
        .p-table { width: 100%; border-collapse: collapse; }
        .p-table th { text-align: left; font-size: 0.65rem; color: #929e91; text-transform: uppercase; font-weight: 900; border-bottom: 1px solid var(--border); padding: 12px 10px; }
        .p-table td { padding: 15px 10px; border-bottom: 1px solid rgba(255,255,255,0.02); font-size: 0.95rem; }
        
        .p-val { font-weight: 800; color: var(--brand); }
        .p-load { font-weight: 900; color: white; }
        .p-goal { font-size: 0.8rem; color: var(--text-dim); }

        .back-link { display: block; text-align: center; margin-top: 50px; color: var(--text-dim); text-decoration: none; font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; }
        .back-link:hover { color: white; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-onerepmax"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="nav-bar">
            <a href="workout_journal.php" class="nav-link"><i class="fa-solid fa-book"></i> Training Journal</a>
            
        </div>

        <div class="header">
            <h1>1RM <span>Calculator</span></h1>
            <p>Predictive strength analytics for elite performance.</p>
        </div>

        <div class="panel">
            <form method="post" class="form-grid">
                <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$one_rm): ?>
                <p role="alert">Use a positive weight and 1 to 36 repetitions.</p>
                <?php endif; ?>
                <div class="field-group">
                    <label>Exercise</label>
                    <select name="exercise">
                        <option value="Bench Press" <?php if($exercise_name == 'Bench Press') echo 'selected'; ?>>Barbell Bench Press</option>
                        <option value="Squat" <?php if($exercise_name == 'Squat') echo 'selected'; ?>>Barbell Back Squat</option>
                        <option value="Deadlift" <?php if($exercise_name == 'Deadlift') echo 'selected'; ?>>Deadlift (Conventional/Sumo)</option>
                        <option value="Overhead Press" <?php if($exercise_name == 'Overhead Press') echo 'selected'; ?>>Standing Military Press</option>
                        <option value="Lift" <?php if($exercise_name == 'Lift') echo 'selected'; ?>>Other Compound Lift</option>
                    </select>
                </div>

                <div class="row">
                    <div class="field-group">
                        <label>Weight (kg)</label>
                        <input type="number" name="weight" min="0.5" step="0.5" placeholder="80.0" required value="<?php echo $weight; ?>">
                    </div>
                    <div class="field-group">
                        <label>Repetitions</label>
                        <input type="number" name="reps" min="1" max="36" placeholder="5" required value="<?php echo $reps; ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn-calc">Calculate 1RM</button>
            </form>

            <?php if ($one_rm > 0): ?>
            <div class="result-stats">
                <div class="one-rm-lbl">Predicted 1-Rep Max</div>
                <div class="one-rm-val"><?php echo number_format($one_rm, 1); ?> <span style="font-size:1.5rem; color:var(--text-dim);">kg</span></div>
                <div style="font-size:0.7rem; color:var(--text-dim); font-weight:700; text-transform:uppercase;">Exercise: <?php echo $exercise_name; ?></div>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($one_rm > 0): ?>
        <div class="intensity-card">
            <div class="table-title"><i class="fa-solid fa-gauge-high" style="color:var(--brand);"></i> Intensity Matrix</div>
            <table class="p-table">
                <thead>
                    <tr>
                        <th>% of Max</th>
                        <th>Target Load</th>
                        <th>Training Goal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="p-val">95%</td>
                        <td class="p-load"><?php echo number_format($one_rm * 0.95, 1); ?> kg</td>
                        <td class="p-goal">Peaking / CNS Activation</td>
                    </tr>
                    <tr>
                        <td class="p-val">90%</td>
                        <td class="p-load"><?php echo number_format($one_rm * 0.90, 1); ?> kg</td>
                        <td class="p-goal">Maximal Strength Development</td>
                    </tr>
                    <tr>
                        <td class="p-val">80%</td>
                        <td class="p-load"><?php echo number_format($one_rm * 0.80, 1); ?> kg</td>
                        <td class="p-goal">Hypertrophy / Power Building</td>
                    </tr>
                    <tr>
                        <td class="p-val">70%</td>
                        <td class="p-load"><?php echo number_format($one_rm * 0.70, 1); ?> kg</td>
                        <td class="p-goal">Dynamic Effort / Volume</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        
</body>
</html>
