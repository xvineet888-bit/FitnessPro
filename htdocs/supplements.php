<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. SECURITY & ACCESS CONTROL
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$msg_type = "success";
if (isset($_GET['added'])) $message = 'Supplement added to inventory.';

// --- DATABASE INTEGRITY CHECK (Prevents 500 Errors) ---
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'supplements'");
$db_ready = (mysqli_num_rows($table_check) > 0);

/**
 * 2. HANDLE ADD NEW SUPPLEMENT
 */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_supp'])) {
    if (!$db_ready) {
        $message = "Error: Table 'supplements' not found. Please run the setup SQL.";
        $msg_type = "error";
    } else {
        $name = mysqli_real_escape_string($conn, $_POST['name']);
        $total = (float)$_POST['total_servings'];
        $dose = (float)$_POST['daily_dosage'];

        if (trim($name) === '' || $total <= 0 || $dose <= 0 || $dose > $total) {
            $message = 'Enter a name and a positive dose within your supply.';
            $msg_type = 'error';
        } else {
            $sql = "INSERT INTO supplements (user_id, name, total_servings, remaining_servings, daily_dosage) 
                    VALUES ('$user_id', '$name', '$total', '$total', '$dose')";
            if (mysqli_query($conn, $sql)) {
                header('Location: supplements.php?added=1', true, 303);
                exit;
            } else {
                $message = "Unable to save data.";
                $msg_type = "error";
            }
        }
    }
}

/**
 * 3. HANDLE CONSUME DOSE
 */
if (isset($_POST['consume']) && $db_ready) {
    $supp_id = (int)$_POST['consume'];
    $res = mysqli_query($conn, "SELECT daily_dosage FROM supplements WHERE id='$supp_id' AND user_id='$user_id'");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $dose = $row['daily_dosage'];
        mysqli_query($conn, "UPDATE supplements SET remaining_servings = remaining_servings - $dose WHERE id='$supp_id' AND user_id='$user_id' AND daily_dosage > 0 AND remaining_servings >= $dose");
        header("Location: supplements.php");
        exit();
    }
}

/**
 * 4. HANDLE DELETE
 */
if (isset($_POST['delete']) && $db_ready) {
    $supp_id = (int)$_POST['delete'];
    mysqli_query($conn, "DELETE FROM supplements WHERE id='$supp_id' AND user_id='$user_id'");
    header("Location: supplements.php");
    exit();
}

// Fetch all supplements safely
$result = null;
if ($db_ready) {
    $result = mysqli_query($conn, "SELECT * FROM supplements WHERE user_id='$user_id' ORDER BY id DESC");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Supplement Tracker | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --bg: #101210; 
            --card: rgba(27,32,27, 0.8); 
            --border: rgba(255,255,255, 0.08); 
            --danger: #ff4757;
            --success: #2ecc71;
            --warning: #f1c40f;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh;
            background-image: radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05) 0%, transparent 70%);
            padding: 20px;
        }

        .container { width: 100%; max-width: 800px; margin: 0 auto; }

        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { font-size: 1.8rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 10px var(--brand-glow); }

        /* ADD FORM */
        .glass-card { 
            background: var(--card); 
            border: 1px solid var(--border); 
            border-radius: 24px; 
            padding: 25px; 
            backdrop-filter: blur(15px); 
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }

        form { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .full { grid-column: 1 / -1; }

        label { display: block; font-size: 0.7rem; font-weight: 700; color: #9ca89b; text-transform: uppercase; margin-bottom: 5px; margin-left: 5px; }
        input { 
            width: 100%; padding: 14px; background: rgba(0,0,0,0.3); 
            border: 1px solid var(--border); border-radius: 12px; 
            color: white; font-size: 16px; outline: none; transition: 0.3s;
        }
        input:focus { border-color: var(--brand); background: rgba(0,0,0,0.5); }

        .btn-main { 
            grid-column: 1 / -1; background: var(--brand); color: #000; 
            border: none; padding: 16px; border-radius: 14px; 
            font-weight: 800; cursor: pointer; text-transform: uppercase; 
            margin-top: 5px; transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .btn-main:hover { 
            background: white; 
            transform: translateY(-3px); 
            box-shadow: 0 10px 20px var(--brand-glow); 
        }
        .btn-main:active { transform: scale(0.98); }

        /* SUPP CARDS */
        .supp-grid { display: flex; flex-direction: column; gap: 15px; }
        
        .supp-card { 
            background: var(--card); border: 1px solid var(--border); 
            border-radius: 20px; padding: 20px; position: relative;
            transition: 0.3s;
        }
        .supp-card:hover { border-color: var(--brand); }
        
        .supp-info { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; }
        .supp-name { font-size: 1.1rem; font-weight: 800; color: white; }
        .supp-days { font-size: 0.7rem; font-weight: 700; color: #9ca89b; text-transform: uppercase; }

        /* Progress Bar */
        .bar-bg { width: 100%; height: 10px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .bar-fill { height: 100%; transition: 1s cubic-bezier(0.175, 0.885, 0.32, 1.275); }

        .controls { display: flex; gap: 10px; margin-top: 15px; }
        
        .btn-take { 
            flex: 1; background: rgba(255,255,255,0.05); border: 1px solid var(--border); 
            color: white; padding: 12px; border-radius: 10px; 
            text-decoration: none; font-size: 0.8rem; font-weight: 800; text-align: center;
            transition: 0.3s;
        }
        .btn-take:hover { 
            background: var(--brand); 
            color: #000; 
            border-color: var(--brand); 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px var(--brand-glow);
        }
        
        .btn-del { color: #929e91; padding: 10px; text-decoration: none; font-size: 1rem; transition: 0.3s; }
        .btn-del:hover { color: var(--danger); transform: scale(1.2); }

        .low-stock { color: var(--danger); font-weight: 800; font-size: 0.7rem; margin-top: 5px; display: block; }

        .alert { text-align: center; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-weight: bold; }
        .alert-success { background: rgba(46,204,113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; }
        .alert-error { background: rgba(231,76,60, 0.1); border: 1px solid #e74c3c; color: #e74c3c; }

        /* EXIT BUTTON HOVER */
        .back-link { 
            display: block; 
            text-align: center; 
            margin: 30px auto 40px; 
            color: #9ca89b; 
            text-decoration: none; 
            font-weight: 700; 
            font-size: 0.8rem; 
            text-transform: uppercase; 
            letter-spacing: 2px;
            padding: 12px 25px;
            border-radius: 40px;
            border: 1px solid transparent;
            width: fit-content;
            transition: 0.3s;
        }
        .back-link:hover { 
            color: white; 
            background: rgba(255,255,255,0.05);
            border-color: var(--border);
            transform: translateX(-5px);
        }

        @media (max-width: 480px) {
            form { grid-template-columns: 1fr; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-supplements"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1>Supplement <span>Tracker</span></h1>
            <p style="color:#94a3b8; font-size:0.8rem;">Track supplement intake and remaining servings.</p>
        </div>

        <?php if($message): ?>
            <div class="alert alert-<?php echo $msg_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if(!$db_ready): ?>
            <div class="alert alert-error">
                DATABASE TABLE MISSING: Run the SQL command to create the 'supplements' table.
            </div>
        <?php endif; ?>

        <!-- ADD NEW FORM -->
        <div class="glass-card">
            <form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <div class="full">
                    <label>Supplement Name</label>
                    <input type="text" name="name" placeholder="e.g. Whey Protein, Creatine" required>
                </div>
                <div>
                    <label>Total Servings</label>
                    <input type="number" name="total_servings" placeholder="60" required>
                </div>
                <div>
                    <label>Daily Dose</label>
                    <input type="number" step="0.1" name="daily_dosage" value="1" required>
                </div>
                <button type="submit" name="add_supp" class="btn-main">Add Supplement</button>
            </form>
        </div>

        <!-- LIST OF SUPPS -->
        <div class="supp-grid">
            <?php if($db_ready && $result && mysqli_num_rows($result) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($result)): 
                    $pct = ($row['total_servings'] > 0) ? ($row['remaining_servings'] / $row['total_servings']) * 100 : 0;
                    $days_left = ($row['daily_dosage'] > 0) ? floor($row['remaining_servings'] / $row['daily_dosage']) : 0;
                    
                    $color = '#2ecc71';
                    if($pct < 50) $color = '#f1c40f';
                    if($pct < 20) $color = '#ff4757';
                ?>
                    <div class="supp-card">
                        <div class="supp-info">
                            <div>
                                <span class="supp-name"><?php echo htmlspecialchars($row['name']); ?></span>
                                <div class="supp-days"><?php echo $days_left; ?> Days Left</div>
                            </div>
                            <div style="text-align:right;">
                                <span style="font-size:1.2rem; font-weight:800; color:<?php echo $color; ?>;"><?php echo round($row['remaining_servings'], 1); ?></span>
                                <span style="font-size:0.7rem; color:#64748b;"> / <?php echo $row['total_servings']; ?></span>
                            </div>
                        </div>

                        <div class="bar-bg">
                            <div class="bar-fill" style="width:<?php echo $pct; ?>%; background:<?php echo $color; ?>;"></div>
                        </div>

                        <?php if($row['remaining_servings'] < 5): ?>
                            <span class="low-stock"><i class="fa-solid fa-triangle-exclamation"></i> Refill Needed</span>
                        <?php endif; ?>

                        <div class="controls">
                            <form method="post" action="supplements.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="consume" value="<?php echo (int)$row['id']; ?>" class="btn-take" <?= $row['daily_dosage'] <= 0 || $row['remaining_servings'] < $row['daily_dosage'] ? 'disabled style="opacity:.45;cursor:not-allowed" title="Insufficient supply"' : '' ?>>
                                <i class="fa-solid fa-plus"></i> Take Dose
                            </button></form>
                            <form method="post" action="supplements.php" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><button type="submit" name="delete" value="<?php echo (int)$row['id']; ?>" class="btn-del" data-ask="Remove supplement?">
                                <i class="fa-solid fa-trash-can"></i>
                            </button></form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php elseif($db_ready): ?>
                <p style="text-align:center; color:#4b5563; padding:40px;">No supplements added yet.</p>
            <?php endif; ?>
        </div>

        
    </div>

</body>
</html>
