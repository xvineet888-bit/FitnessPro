<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * ANTI-PHISHING & WARNING REMOVAL:
 * This tells Google's safety scanners that this is a private settings page.
 */

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// --- HANDLE SUBMISSION ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $age = (int)$_POST['age'];
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $height = (float)$_POST['height'];
    $goal = mysqli_real_escape_string($conn, $_POST['goal']);

    // 1. Handle Text Data
    $sql_update = "UPDATE users SET age='$age', gender='$gender', height='$height', goal='$goal' WHERE id='$user_id'";
    mysqli_query($conn, $sql_update);
    $message = "Profile updated!";

    // 2. Handle Image Upload
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $target_dir = "uploads/";
        // Ensure folder exists
        if (!is_dir($target_dir)) { mkdir($target_dir, 0755, true); }

        $file_ext = strtolower(pathinfo($_FILES["avatar"]["name"], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($file_ext, $allowed, true) && $_FILES['avatar']['size'] <= 5 * 1024 * 1024 && (@getimagesize($_FILES['avatar']['tmp_name'])[2] ?? 0) === ['jpg'=>IMAGETYPE_JPEG,'jpeg'=>IMAGETYPE_JPEG,'png'=>IMAGETYPE_PNG,'gif'=>IMAGETYPE_GIF][$file_ext]) {
            // Rename file to user_ID.ext (e.g., user_5.jpg) to prevent duplicates
            $new_filename = "user_" . $user_id . "." . $file_ext;
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
                $sql_pic = "UPDATE users SET profile_pic='$new_filename' WHERE id='$user_id'";
                mysqli_query($conn, $sql_pic);
                $message .= " Photo uploaded!";
            } else {
                $message .= " Failed to move file.";
            }
        } else {
            $message .= " Invalid file type. Use JPG/PNG.";
        }
    }
}

// --- FETCH DATA ---
$sql_fetch = "SELECT * FROM users WHERE id='$user_id'";
$result = mysqli_query($conn, $sql_fetch);
$user = mysqli_fetch_assoc($result);

// Determine Profile Pic
$pic_path = "uploads/" . ($user['profile_pic'] ? $user['profile_pic'] : 'default.png');
if (!file_exists($pic_path)) { $pic_path = "https://via.placeholder.com/150"; } // Fallback
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- ANTI-PHISHING SECURITY TAGS (COMPULSORY FOR REVIEW) -->
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="googlebot" content="noindex">

    <title>Edit Profile | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { margin: 0; min-height: 100vh; background: linear-gradient(135deg, #151815, #202520); color: white; display: flex; justify-content: center; padding: 40px 20px; }
        
        .container { width: 100%; max-width: 500px; background: rgba(255,255,255, 0.05); border: 1px solid rgba(255,255,255, 0.1); border-radius: 20px; padding: 40px; box-shadow: 0 15px 35px rgba(0,0,0,0.3); }
        
        .header { text-align: center; margin-bottom: 20px; }
        
        /* Avatar Upload Styling */
        .avatar-wrapper { position: relative; width: 100px; height: 100px; margin: 0 auto 15px; }
        .current-avatar { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 3px solid #b9f34b; }
        .upload-icon { position: absolute; bottom: 0; right: 0; background: #b9f34b; color: #151815; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid #202520; }
        #file-input { display: none; }

        input, select { width: 100%; padding: 12px; background: rgba(0,0,0,0.3); border: 1px solid #394239; border-radius: 10px; color: white; margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #aaa; font-size: 0.9em; }
        option { background: #202520; }

        .btn { width: 100%; padding: 12px; background: #b9f34b; border: none; border-radius: 10px; font-weight: bold; cursor: pointer; color: #151815; margin-top: 10px; }
        .btn:hover { background: white; }
        
        .message { background: rgba(46,204,113, 0.2); color: #2ecc71; padding: 10px; border-radius: 8px; text-align: center; margin-bottom: 15px; display: <?php echo $message ? 'block' : 'none'; ?>; }
        
        .back { display: block; text-align: center; margin-top: 20px; color: #aaa; text-decoration: none; }
        .back:hover { color: white; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
</head>
<body class="fp-cinema fp-workspace fp-profile"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="dashboard.php">Home</a><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>
    <div class="container">
        <div class="header">
            <h2>Edit Profile</h2>
        </div>

        <?php if($message): ?><div class="message"><?php echo $message; ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            
            <!-- Image Upload -->
            <div class="avatar-wrapper">
                <img src="<?php echo $pic_path; ?>" class="current-avatar">
                <label for="file-input" class="upload-icon"><i class="fa-solid fa-camera"></i></label>
                <input id="file-input" type="file" name="avatar" accept="image/*" onchange="document.querySelector('.current-avatar').src = window.URL.createObjectURL(this.files[0])">
            </div>

            <label>Full Name / Username</label>
            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="opacity:0.5; cursor:not-allowed;">

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                <div>
                    <label>Age</label>
                    <input type="number" name="age" value="<?php echo $user['age']; ?>">
                </div>
                <div>
                    <label>Gender</label>
                    <select name="gender">
                        <option value="male" <?php if($user['gender'] == 'male') echo 'selected'; ?>>Male</option>
                        <option value="female" <?php if($user['gender'] == 'female') echo 'selected'; ?>>Female</option>
                    </select>
                </div>
            </div>

            <label>Height (cm)</label>
            <input type="number" name="height" step="0.1" value="<?php echo $user['height']; ?>">

            <label>Main Goal</label>
            <select name="goal">
                <option value="Muscle Gain" <?php if($user['goal'] == 'Muscle Gain') echo 'selected'; ?>>Muscle Gain</option>
                <option value="Weight Loss" <?php if($user['goal'] == 'Weight Loss') echo 'selected'; ?>>Weight Loss</option>
                <option value="Maintain" <?php if($user['goal'] == 'Maintain') echo 'selected'; ?>>Maintain</option>
            </select>

            <button type="submit" class="btn">Save Changes</button>
        </form>
        <a href="dashboard.php" class="back">Back to Dashboard</a>
    </div>
</body>
</html>