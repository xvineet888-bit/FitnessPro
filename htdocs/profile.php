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

$user_id = (int) $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $message = 'Invalid session or upload too large. Please try again.';
    } else {
        try {
            $age = (int)($_POST['age'] ?? 0);
            $gender = (string)($_POST['gender'] ?? '');
            $height = (float)($_POST['height'] ?? 0);
            $goal = (string)($_POST['goal'] ?? '');
            if (isset($_POST['goal_weight'])) {
                $raw = trim((string)$_POST['goal_weight']);
                $target = $raw === '' ? 0.0 : filter_var($raw, FILTER_VALIDATE_FLOAT);
                if ($raw !== '' && ($target === false || $target <= 0 || !is_finite($target))) {
                    throw new RuntimeException('Enter a positive goal weight or leave it blank.');
                }
                $stmt = $conn->prepare('UPDATE users SET age=?, gender=?, height=?, goal=?, goal_weight=? WHERE id=?');
                $stmt->bind_param('isdsdi', $age, $gender, $height, $goal, $target, $user_id);
            } else {
                $stmt = $conn->prepare('UPDATE users SET age=?, gender=?, height=?, goal=? WHERE id=?');
                $stmt->bind_param('isdsi', $age, $gender, $height, $goal, $user_id);
            }
            if (!$stmt->execute()) throw new RuntimeException('Profile update failed.');
            $stmt->close();
            $message = 'Profile updated!';
            $file = $_FILES['avatar'] ?? null;
            if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Photo upload failed (code ' . (int)$file['error'] . '). Try a smaller image.');
                $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
                $info = @getimagesize($file['tmp_name']);
                if (!$info || !isset($types[$info[2]]) || $file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Use a valid JPG, PNG or GIF under 5 MB.');
                $filename = 'user_' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
                $dir = __DIR__ . '/uploads/';
                $path = $dir . $filename;
                if (!is_dir($dir) || !move_uploaded_file($file['tmp_name'], $path)) throw new RuntimeException('Could not save photo on server.');
                try {
                    $stmt = $conn->prepare('UPDATE users SET profile_pic=? WHERE id=?');
                    $stmt->bind_param('si', $filename, $user_id);
                    if (!$stmt->execute()) throw new RuntimeException('Could not update photo in database.');
                    $stmt->close();
                } catch (Throwable $e) {
                    @unlink($path);
                    throw new RuntimeException('Could not update photo in database.');
                }
                $message .= ' Photo uploaded!';
            }
        } catch (Throwable $e) {
            $message .= ' ' . ($e instanceof RuntimeException ? $e->getMessage() : 'Unable to save changes. Please try again.');
        }
    }
}

$result = mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id");
$user = mysqli_fetch_assoc($result);
$filename = basename((string)($user['profile_pic'] ?? ''));
if ($filename === '' || !is_file(__DIR__ . '/uploads/' . $filename)) $filename = 'default.png';
$pic_path = 'avatar.php?file=' . rawurlencode($filename);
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
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-profile"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>
    <div class="container">
        <div class="header">
            <h2>Edit Profile</h2>
        </div>

        <?php if($message): ?><div class="message"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            
            <!-- Image Upload -->
            <div class="avatar-wrapper">
                <img src="<?php echo htmlspecialchars($pic_path, ENT_QUOTES, 'UTF-8'); ?>" class="current-avatar">
                <label for="file-input" class="upload-icon"><i class="fa-solid fa-camera"></i></label>
                <input id="file-input" type="file" name="avatar" accept="image/jpeg,image/png,image/gif" onchange="if(this.files.length) document.querySelector('.current-avatar').src = window.URL.createObjectURL(this.files[0])">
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

            <?php if (array_key_exists('goal_weight', $user)): ?>
            <label for="goal-weight">Goal weight (kg, optional)</label>
            <input id="goal-weight" name="goal_weight" type="number" step="any" min="0.01" value="<?= (float)$user['goal_weight'] > 0 ? (float)$user['goal_weight'] : '' ?>">
            <?php endif; ?>
            <label>Main Goal</label>
            <select name="goal">
                <option value="Muscle Gain" <?php if($user['goal'] == 'Muscle Gain') echo 'selected'; ?>>Muscle Gain</option>
                <option value="Weight Loss" <?php if($user['goal'] == 'Weight Loss') echo 'selected'; ?>>Weight Loss</option>
                <option value="Maintain" <?php if($user['goal'] == 'Maintain') echo 'selected'; ?>>Maintain</option>
            </select>

            <button type="submit" class="btn">Save Changes</button>
        </form>
        
    </div>
</body>
</html>
