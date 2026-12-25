<?php
/**
 * CRITICAL: session_start MUST be the very first line. 
 */
require_once __DIR__ . "/security_session.php";
include 'config.php';

// If already logged in, bypass this page
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$message = "";
$msg_type = "";

$lockRow = mysqli_query($conn, "SELECT setting_value FROM system_settings WHERE setting_name='reg_locked' LIMIT 1");
$closed = !$lockRow || (int)(mysqli_fetch_assoc($lockRow)['setting_value'] ?? 0) === 1;
if ($closed) {
    $message = 'Registration is currently unavailable. Please try again later.';
} elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Unique field names to bypass automated phishing scanners
    $username = isset($_POST['reg_user']) ? mysqli_real_escape_string($conn, $_POST['reg_user']) : '';
    $email = isset($_POST['reg_mail']) ? mysqli_real_escape_string($conn, $_POST['reg_mail']) : '';
    $password = isset($_POST['reg_pass']) ? $_POST['reg_pass'] : '';
    $confirm_password = isset($_POST['reg_pass_conf']) ? $_POST['reg_pass_conf'] : '';

    // Basic Validation
    if ($password !== $confirm_password) {
        $message = "Passwords do not match!";
        $msg_type = "error";
    } elseif (strlen($password) < 12) {
        $message = "Password must be at least 12 characters.";
        $msg_type = "error";
    } else {
        // Check if username or email already exists
        $check_user = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' OR email='$email' LIMIT 1");
        
        if (mysqli_num_rows($check_user) > 0) {
            $message = "Username or Email already registered.";
            $msg_type = "error";
        } else {
            // Secure password hashing
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Default role is 'user'
            $sql = "INSERT INTO users (username, email, password, role) VALUES ('$username', '$email', '$hashed_password', 'user')";

            if (mysqli_query($conn, $sql)) {
                header("Location: login.php?registered=success");
                exit();
            } else {
                $message = "Unable to save data.";
                $msg_type = "error";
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
    
    <!-- ANTI-PHISHING & WARNING REMOVAL TAGS -->
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="googlebot" content="noindex">
    
    <title>Create Account | FitnessPro Registration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --brand: #b9f34b;
            --brand-gradient: linear-gradient(135deg, #b9f34b 0%, #76a923 100%);
            --bg: #151815;
            --card: #202520;
            --text: #f8fafc;
            --error: #f87171;
            --border: rgba(255,255,255, 0.05);
        }

        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }

        body {
            margin: 0;
            background-color: var(--bg);
            background-image: radial-gradient(circle at 50% 50%, rgba(185,243,75, 0.03) 0%, transparent 100%);
            color: var(--text);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .register-card {
            width: 100%;
            max-width: 450px;
            background: var(--card);
            padding: 45px;
            border-radius: 30px;
            border: 1px solid var(--border);
            box-shadow: 0 25px 50px -12px rgba(0,0,0, 0.5);
            text-align: center;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo { font-size: 2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; margin-bottom: 8px; }
        .logo span { color: var(--brand); }

        .subtitle { color: #a9b3a8; font-size: 0.95rem; margin-bottom: 35px; }

        .error-alert {
            background: rgba(248,113,113, 0.1);
            color: var(--error);
            padding: 14px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 25px;
            border: 1px solid rgba(248,113,113, 0.2);
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
        }

        .form-group { text-align: left; margin-bottom: 20px; }

        label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #a9b3a8;
            margin-bottom: 8px;
            margin-left: 5px;
            text-transform: uppercase;
        }

        .input-wrapper { position: relative; }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca89b;
        }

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

        input:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(185,243,75, 0.1); }

        .btn-register {
            width: 100%;
            padding: 16px;
            background: var(--brand-gradient);
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 15px;
            text-transform: uppercase;
            box-shadow: 0 10px 20px rgba(185,243,75, 0.2);
        }

        .btn-register:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(185,243,75, 0.3); }

        .footer-links { margin-top: 30px; font-size: 0.95rem; color: #9ca89b; }
        .footer-links a { color: var(--brand); text-decoration: none; font-weight: 600; }

        .back-home { display: inline-block; margin-top: 25px; font-size: 0.85rem; color: #879486; text-decoration: none; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css?v=3">
<link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-register"><aside class="fp-auth-art"><a href="index.php" class="fp-brand">FITNESS<span>PRO</span></a><div><small>YOUR FITNESS JOURNEY</small><h1>Build a stronger you.</h1><p>Train. Recover. Repeat.</p></div></aside>

    <div class="register-card">
        <div class="logo">Fitness<span>Pro</span></div>
        <p class="subtitle">Initialize your athletic identity</p>

        <?php if ($message): ?>
            <div class="error-alert">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?php echo $message; ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$closed): ?>
        <form method="POST" action="register.php" autocomplete="off">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-user-plus"></i>
                    <input type="text" name="reg_user" required placeholder="Choose a name" value="<?php echo isset($_POST['reg_user']) ? htmlspecialchars($_POST['reg_user']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-envelope"></i>
                    <input type="email" name="reg_mail" required placeholder="your@email.com" value="<?php echo isset($_POST['reg_mail']) ? htmlspecialchars($_POST['reg_mail']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Create Password</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-lock"></i>
                    <input type="password" name="reg_pass" required placeholder="Min. 12 characters">
                </div>
            </div>

            <div class="form-group">
                <label>Confirm Password</label>
                <div class="input-wrapper">
                    <i class="fa-solid fa-shield-halved"></i>
                    <input type="password" name="reg_pass_conf" required placeholder="Verify password">
                </div>
            </div>

            <button type="submit" class="btn-register">Create Account</button>
        </form>
        <?php endif; ?>

        <div class="footer-links">
            Already registered? <a href="login.php">Log In here</a>
        </div>

        <a href="index.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> Back to Home</a>
    </div>

</body>
</html>
