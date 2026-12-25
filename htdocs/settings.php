<?php
require_once __DIR__ . "/security_session.php";
require_once __DIR__.'/config.php';
require_once __DIR__.'/fp-account-checks.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$msg_type = ""; 

$exports=['workouts'=>'Workouts','nutrition_log'=>'Meals','water_log'=>'Water','sleep_log'=>'Sleep','weight_log'=>'Weight','supplements'=>'Supplements'];
if(($_GET['export_format']??'')==='csv'){
    $table=$_GET['dataset']??'workouts';
    if(!is_string($table)||!isset($exports[$table])){http_response_code(400);exit;}
    $rows=fpQ("SELECT * FROM $table WHERE user_id=?",fpMe())->get_result();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="fitness-'.$table.'-'.date('Ymd').'.csv"');
    $out=fopen('php://output','w');
    fputcsv($out,array_column($rows->fetch_fields(),'name'),',','"','');
    while($r=$rows->fetch_row()){
        foreach($r as $i=>$value)if(preg_match('/^\s*[=+@-]/',(string)$value)&&!is_numeric($value))$r[$i]="'".$value;
        fputcsv($out,$r,',','"','');
    }
    fclose($out);exit;
}
// --- 2. HANDLE JSON EXPORT (For PDF Generator) ---
if (isset($_GET['export_format']) && $_GET['export_format'] == 'json') {
    header('Content-Type: application/json');
    $sql_json = "SELECT date_logged, exercise_name, sets, reps, weight, rpe, notes FROM workouts WHERE user_id='$user_id' ORDER BY date_logged DESC";
    $result_json = mysqli_query($conn, $sql_json);
    $data = [];
    while ($row = mysqli_fetch_assoc($result_json)) {
        $data[] = $row;
    }
    echo json_encode($data);
    exit();
}

// --- 3. HANDLE PASSWORD CHANGE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    $sql = "SELECT password FROM users WHERE id='$user_id'";
    $res = mysqli_query($conn, $sql);
    $row = mysqli_fetch_assoc($res);

    if (is_string($current_pass) && password_verify($current_pass, $row['password'])) {
        if ($new_pass === $confirm_pass) {
            if (fpPasswordLengthOK($new_pass)) {
                $hash = password_hash($new_pass, PASSWORD_DEFAULT);

                fpQ('UPDATE users SET password=? WHERE id=?',$hash,fpMe());
                session_regenerate_id(true);
                $_SESSION['fp_version']=hash('sha256',$hash);
                $message = "Password updated successfully.";
                $msg_type = "success";
            } else {
                $message = "New password must be 12–72 bytes.";
                $msg_type = "error";
            }
        } else {
            $message = "New passwords do not match.";
            $msg_type = "error";
        }
    } else {
        $message = "Current password is incorrect.";
        $msg_type = "error";
    }
}

if(isset($_POST['delete_account']) && !isset($_POST['update_password'])){
    $uid=fpMe();$msg_type='error';
    try{
        if(!$conn->begin_transaction())throw new RuntimeException();
        $acct=fpOne('SELECT password,role FROM users WHERE id=? FOR UPDATE',$uid);
        if(!fpCanRemoveAccount($acct,$_POST['delete_confirm_pass']??''))throw new RuntimeException();
        $trackers=['workouts','nutrition_log','water_log','weight_log','sleep_log','progress_photos'];
        // Verify all required tables before any MyISAM cleanup.
        foreach($trackers as $t)fpQ("SELECT user_id FROM $t LIMIT 0");
        foreach($trackers as $t)fpQ("DELETE FROM $t WHERE user_id=?",$uid);
        fpCleanup($uid);
        if(fpQ('DELETE FROM users WHERE id=?',$uid)->affected_rows!==1 || !$conn->commit())throw new RuntimeException();
    }catch(Throwable $e){
        $conn->rollback();$message='Deletion failed. Check your password. Admins must transfer their role first.';
    }
    if(!$message){
        foreach(glob(__DIR__.'/uploads/*')?:[] as $file){
            if(preg_match('/^(?:vault_'.$uid.'_[a-f0-9]{32}|user_'.$uid.'(?:_[a-f0-9]{16})?)\.(jpg|jpeg|gif|png|webp|mp4|webm|mov)$/i',basename($file))&&!is_link($file)&&is_file($file))@unlink($file);
        }
        $_SESSION=[];session_destroy();header('Cache-Control: no-store');
        ?><!doctype html><html lang="en"><title>Account deleted</title><p>Account deleted. <a href="login.php">Sign in</a></p>
        <script>
        const uid=<?= (int)$uid ?>,dir=location.pathname.replace(/[^/]+$/,'');
        try{
            for(const store of [localStorage,sessionStorage]){
                for(const k of Object.keys(store)){
                    if(k==='fp-inbox:'+dir+'inbox.php:'+uid||k==='fp-layout:'+dir+'dashboard.php:'+uid||k.startsWith('fp-journal:'+dir+'workout_journal.php:'+uid+':')||k.startsWith('fitnesspro:'+dir+'nutrition_log.php:'+uid+':'))store.removeItem(k);
                }
            }
        }catch{}
        location.replace('login.php');
        </script></html><?php exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Account Settings | FitnessPro</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- jsPDF Libraries for PDF Generation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>

    <style>
        :root { --brand: #b9f34b; --danger: #e74c3c; --bg: #151815; --card: rgba(255,255,255, 0.05); }
        * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Tahoma, sans-serif; }
        
        body { 
            margin: 0; min-height: 100vh; 
            background: linear-gradient(135deg, #151815, #202520); 
            color: white; display: flex; flex-direction: column; align-items: center; 
            padding: 20px 15px 50px 15px; 
        }

        .container { width: 100%; max-width: 600px; }

        .header { text-align: center; margin-bottom: 35px; }
        .header h1 { color: var(--brand); margin: 0; font-size: 2.2rem; text-transform: uppercase; letter-spacing: -1px; }
        .header p { color: #a9b3a8; font-size: 0.9rem; margin-top: 5px; }

        .card {
            background: var(--card);
            border: 1px solid rgba(255,255,255, 0.1);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            backdrop-filter: blur(10px);
        }

        h2 { margin-top: 0; font-size: 1.1rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px; margin-bottom: 20px; color: white; text-transform: uppercase; letter-spacing: 1px; }
        
        label { display: block; margin-bottom: 8px; color: #bdc3c7; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; }
        
        input, select, textarea {
            width: 100%;
            padding: 14px;
            background: rgba(0,0,0,0.3);
            border: 1px solid #394239;
            border-radius: 12px;
            color: white;
            font-size: 16px; /* FIXED: 16px prevents iOS zoom on focus */
            margin-bottom: 15px;
            outline: none;
            transition: 0.3s;
        }
        input:focus { border-color: var(--brand); background: rgba(0,0,0,0.5); }

        .btn {
            padding: 16px;
            border-radius: 12px;
            font-weight: 900;
            cursor: pointer;
            border: none;
            transition: 0.3s;
            font-size: 0.95rem;
            display: inline-block;
            text-decoration: none;
            width: 100%;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-blue { background: var(--brand); color: #151815; }
        .btn-blue:active { transform: scale(0.98); background: white; }

        .btn-green { background: #2ecc71; color: #151815; }
        .btn-green:active { transform: scale(0.98); background: white; }

        .btn-red { background: rgba(231,76,60, 0.1); color: var(--danger); border: 1px solid var(--danger); margin-top: 10px; }
        .btn-red:active { background: var(--danger); color: white; }
        
        .delete-actions { display: flex; justify-content: space-between; gap: 10px; }
        @media (max-width: 480px) { .delete-actions { flex-direction: column; } }

        .btn-cancel { background: #394239; color: white; flex: 1; }
        .btn-confirm { background: var(--danger); color: white; flex: 1; }

        .alert { padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center; font-weight: bold; font-size: 0.9rem; }
        .alert-success { background: rgba(46,204,113, 0.15); border: 1px solid #2ecc71; color: #2ecc71; }
        .alert-error { background: rgba(231,76,60, 0.15); border: 1px solid var(--danger); color: var(--danger); }

        .back-link { display: block; text-align: center; color: #a9b3a8; text-decoration: none; margin-top: 25px; font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; }
        .back-link:hover { color: white; }

        .format-selector { display: flex; gap: 10px; margin-bottom: 15px; }
        .radio-label {
            flex: 1;
            background: rgba(255,255,255,0.03);
            border: 1px solid #394239;
            padding: 12px;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
            color: #a9b3a8;
            font-size: 0.85rem;
            font-weight: 700;
        }
        
        input[type="radio"] { display: none; }
        input[type="radio"]:checked + .radio-label {
            background: rgba(185,243,75, 0.15);
            border-color: var(--brand);
            color: var(--brand);
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-settings"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container"><div class="fp-actions"><a class="fp-chip" href="hub.php?tab=blocked">Blocked members</a><a class="fp-chip" href="forgot.php">Recovery code</a><a class="fp-chip" href="contact.php">Send feedback</a></div>
        <div class="header">
            <h1><i class="fa-solid fa-gear"></i> Settings</h1>
            <p>Manage Your Account and Data</p>
        </div>

        <?php if($message): ?>
            <div class="alert <?php echo ($msg_type == 'success') ? 'alert-success' : 'alert-error'; ?>">
                <i class="fa-solid <?php echo ($msg_type == 'success') ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- 1. DATA EXPORT -->
        <div class="card">
            <h2><i class="fa-solid fa-download"></i> Export Data</h2>
            <p style="color:#94a3b8; margin-bottom:20px; font-size:0.85rem;">Choose a log for CSV. PDF includes workout history only.</p>
            
            <form id="exportForm"><label for="dataset">CSV log</label><select id="dataset" class="fp-chip"><?php foreach($exports as $k=>$v):?><option value="<?=$k?>"><?=$v?></option><?php endforeach;?></select>
                <label>File Format</label>
                <div class="format-selector">
                    <input type="radio" name="format" id="fmt_csv" value="csv" checked>
                    <label for="fmt_csv" class="radio-label"><i class="fa-solid fa-file-csv"></i> CSV</label>

                    <input type="radio" name="format" id="fmt_pdf" value="pdf">
                    <label for="fmt_pdf" class="radio-label"><i class="fa-solid fa-file-pdf"></i> PDF</label>
                </div>

                <button type="button" onclick="handleExport()" class="btn btn-green">
                    <i class="fa-solid fa-cloud-arrow-down"></i> Download Data
                </button>
            </form>
        </div>

        <!-- 2. CHANGE PASSWORD -->
        <div class="card">
            <h2><i class="fa-solid fa-lock"></i> Change Password</h2>
            <form method="post">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <label>Current Password</label>
                <input type="password" name="current_password" required placeholder="Verify current password">
                
                <label>New Password</label>
                <input type="password" name="new_password" required placeholder="Minimum 12 characters">
                
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required placeholder="Repeat new password">
                
                <button type="submit" name="update_password" class="btn btn-blue">Update Password</button>
            </form>
        </div>

        <!-- 3. DELETE ACCOUNT -->
        <div class="card" style="border-color: var(--danger);">
            <h2 style="color:var(--danger); border-color: rgba(231,76,60,0.2);"><i class="fa-solid fa-triangle-exclamation"></i> Danger Zone</h2>
            <p style="color:#94a3b8; font-size:0.85rem;">Deleting your account is permanent. Your activity logs will be deleted.</p>
            
            <!-- INITIAL TOGGLE BUTTON -->
            <button id="showDeleteBtn" onclick="toggleDeleteForm()" class="btn btn-red">
                <i class="fa-solid fa-user-xmark"></i> Delete Account
            </button>

            <!-- HIDDEN FORM -->
            <div id="deleteFormContainer" style="display:none; margin-top:20px; border-top:1px solid rgba(231,76,60,0.2); padding-top:20px;">
                <form method="post" data-ask="Delete your account permanently? This cannot be undone.">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <label>Reason for leaving (Optional)</label>
                    <input type="text" name="delete_reason" placeholder="Briefly explain your departure...">

                    <label style="color:var(--danger);">Confirm Password</label>
                    <input type="password" name="delete_confirm_pass" required placeholder="Enter your password to confirm">

                    <div class="delete-actions">
                        <button type="button" onclick="toggleDeleteForm()" class="btn btn-cancel">Cancel</button>
                        <button type="submit" name="delete_account" class="btn btn-confirm">Delete Account</button>
                    </div>
                </form>
            </div>
        </div>

        
    </div>

    <script>
        // Toggle Delete Form Visibility
        function toggleDeleteForm() {
            const btn = document.getElementById('showDeleteBtn');
            const formContainer = document.getElementById('deleteFormContainer');
            
            if (formContainer.style.display === 'none') {
                formContainer.style.display = 'block';
                btn.style.display = 'none';
                // Scroll to view the expanded form
                setTimeout(() => formContainer.scrollIntoView({ behavior: 'smooth', block: 'center' }), 100);
            } else {
                formContainer.style.display = 'none';
                btn.style.display = 'inline-block';
            }
        }

        // Export Logic
        async function handleExport() {
            const format = document.querySelector('input[name="format"]:checked').value;
            const btn = document.querySelector('.btn-green');
            
            if (format === 'csv') {
                window.location.href = 'settings.php?export_format=csv&dataset='+document.getElementById('dataset').value;
            } else if (format === 'pdf') {
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
                btn.disabled = true;
                
                try {
                    const response = await fetch('settings.php?export_format=json');
                    const data = await response.json();

                    if(data.length === 0) {
                        fpAlert("No performance logs found to export!");
                        return;
                    }

                    const { jsPDF } = window.jspdf;
                    const doc = new jsPDF();

                    doc.setFontSize(20);
                    doc.text("FitnessPro Activity Report", 14, 22);
                    
                    doc.setFontSize(10);
                    doc.setTextColor(100);
                    doc.text("Generated: " + new Date().toLocaleString(), 14, 32);

                    const tableColumn = ["Date", "Exercise", "Sets", "Reps", "Load", "RPE", "Notes"];
                    const tableRows = [];

                    data.forEach(row => {
                        tableRows.push([
                            row.date_logged,
                            row.exercise_name,
                            row.sets,
                            row.reps,
                            row.weight + " kg",
                            row.rpe ? row.rpe : "-",
                            row.notes ? row.notes : "-"
                        ]);
                    });

                    doc.autoTable({
                        head: [tableColumn],
                        body: tableRows,
                        startY: 40,
                        theme: 'grid',
                        headStyles: { fillColor: [0, 240, 255], textColor: [15, 23, 42] },
                        styles: { fontSize: 8 }
                    });

                    doc.save("FitnessPro_Signature_Log.pdf");
                    
                } catch (error) {
                    console.error(error);
                    fpAlert("System Link Failure: Could not generate PDF.");
                } finally {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            }
        }
    </script>

</body>
</html>
