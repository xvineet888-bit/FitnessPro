<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. SESSION CHECK
 */
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error_message = "";

// Check if site is in Maintenance Mode
$maint_res = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_name='maintenance_mode'");
$is_maint = mysqli_fetch_assoc($maint_res)['setting_value'] ?? '0';

/**
 * 2. LOGIN PROCESSING
 */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $now = time();
    $_SESSION['login_attempts'] = array_values(array_filter($_SESSION['login_attempts'] ?? [], fn($t) => $t > $now - 300));
    if (count($_SESSION['login_attempts']) >= 5) { http_response_code(429); exit('Too many attempts. Try again in five minutes.'); }
    $_SESSION['login_attempts'][] = $now;
    $user_input = mysqli_real_escape_string($conn, $_POST['auth_user']);
    $password_input = $_POST['auth_pass'];

    $query = "SELECT * FROM users WHERE username = '$user_input' OR email = '$user_input' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password_input, $user['password'])) {
            
            // A. Check if user is BANNED
            if (isset($user['is_banned']) && $user['is_banned'] == 1) {
                $error_message = "Your account has been suspended by an administrator.";
            } 
            // B. Check Maintenance (Only admins can enter)
            elseif ($is_maint == '1' && $user['role'] !== 'admin') {
                $error_message = "The site is currently under maintenance. Only staff can login.";
            }
            else {
                // SUCCESS: Set Sessions
                session_regenerate_id(true);
                unset($_SESSION['login_attempts']);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['fp_version']=hash('sha256',$user['password']);
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $error_message = "Invalid login credentials.";
        }
    } else {
        $error_message = "Invalid login credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Login | FitnessPro</title>
    <!-- Standard Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Clean Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --danger: #ff4757; 
            --bg: #151815; 
            --card: #202520; 
            --border: rgba(255,255,255, 0.1); 
            --text: #f8fafc;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: var(--text); 
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            background: var(--card);
            padding: 40px;
            border-radius: 20px;
            border: 1px solid var(--border);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            text-align: center;
        }

        .logo { font-size: 2rem; font-weight: 800; margin-bottom: 5px; text-transform: uppercase; }
        .logo span { color: var(--brand); }
        .subtitle { color: #a9b3a8; font-size: 0.9rem; margin-bottom: 30px; }

        /* Maintenance & Error Boxes */
        .alert {
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
        }
        .alert-error { background: rgba(255,71,87, 0.1); color: var(--danger); border: 1px solid rgba(255,71,87, 0.2); }
        .alert-maint { background: rgba(241,196,15, 0.1); color: #f1c40f; border: 1px solid rgba(241,196,15, 0.2); justify-content: center; font-weight: bold; }

        /* Form Styling */
        .form-group { text-align: left; margin-bottom: 20px; }
        label { display: block; font-size: 0.75rem; font-weight: 600; color: #a9b3a8; margin-bottom: 8px; text-transform: uppercase; }
        
        .input-box { position: relative; }
        .input-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #9ca89b; }
        
        input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            background: #151815;
            border: 1px solid #394239;
            border-radius: 12px;
            color: white;
            font-size: 1rem;
            outline: none;
            transition: 0.3s;
        }
        input:focus { border-color: var(--brand); }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: var(--brand);
            color: #151815;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }
        .btn-login:hover { background: white; transform: translateY(-2px); }

        .footer { margin-top: 25px; font-size: 0.9rem; color: #a9b3a8; }
        .footer a { color: var(--brand); text-decoration: none; font-weight: 600; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css?v=3">
<link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-login"><aside class="fp-auth-art"><a href="index.php" class="fp-brand">FITNESS<span>PRO</span></a><div><small>YOUR FITNESS JOURNEY</small><h1>Build a stronger you.</h1><p>Train. Recover. Repeat.</p></div></aside>

    <div class="login-card">
        <div class="logo">Fitness<span>Pro</span></div>
        <p class="subtitle">Sign In</p>

        <?php if($is_maint == '1'): ?>
            <div class="alert alert-maint">
                <i class="fa-solid fa-wrench"></i> MAINTENANCE MODE ACTIVE
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo $error_message; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label>Username or Email</label>
                <div class="input-box">
                    <i class="fa-solid fa-user"></i>
                    <input type="text" name="auth_user" required placeholder="Enter credentials">
                </div>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="auth_pass" required placeholder="••••••••">
                </div>
            </div>

            <?php if(isset($_GET["reset"]))echo "<p>Password reset. Sign in again.</p>";?><button type="submit" class="btn-login">login</button>
        </form><p><a style="color:#c5f467" href="forgot.php">Forgot password?</a></p>

        <div class="footer">
            Don't have an account? <a href="register.php">Register</a>
        </div>
    </div>

</body>
</html>
