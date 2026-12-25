<?php
require_once __DIR__ . "/security_session.php";
require_once 'config.php';

/**
 * 1. SECURITY & ACCESS CONTROL
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$message = "";
$msg_type = "success";

// --- REQUIREMENT 5: GENERATE CSRF TOKEN ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check query feedback
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'deleted') {
        $message = "Media deleted successfully.";
        $msg_type = "success";
    } elseif ($_GET['msg'] === 'delete_failed') {
        $message = "Unable to delete media. Please try again.";
        $msg_type = "error";
    } elseif ($_GET['msg'] === 'invalid_csrf') {
        $message = "Security token mismatch. Request denied.";
        $msg_type = "error";
    }
}

// --- DATABASE INTEGRITY CHECK ---
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM progress_photos LIKE 'is_public'");
$db_ready = ($col_check && mysqli_num_rows($col_check) > 0);

// --- REQUIREMENT 4: PROTECT UPLOADS DIRECTORY ---
$target_dir = "uploads/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}
// Add .htaccess to block script execution if server supports it
$htaccess_file = $target_dir . ".htaccess";
if (!file_exists($htaccess_file)) {
    $htaccess_content = "<FilesMatch \"\.(php|phtml|php3|php4|php5|phps|phar|pl|py|cgi|sh|inc)$\">\n"
                      . "    SetHandler default-handler\n"
                      . "    RemoveHandler .php .phtml .php3 .php4 .php5 .phps .phar .pl .py .cgi .sh .inc\n"
                      . "</FilesMatch>\n"
                      . "Options -ExecCGI -Indexes\n";
    @file_put_contents($htaccess_file, $htaccess_content);
}

/**
 * 2. HANDLE MULTIPLE UPLOAD LOGIC (REQUIREMENTS: 1, 2, 3, 5, 8)
 */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES['media']) && !isset($_POST['delete_id'])) {
    // REQUIREMENT 5: CSRF Token Verification
    $token_posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token_posted)) {
        $message = "Security validation failed. Please try submitting again.";
        $msg_type = "error";
    } elseif (!$db_ready) {
        $message = "Database Error: Please run the SQL update to enable community sharing.";
        $msg_type = "error";
    } else {
        // REQUIREMENT 1: Validate Uploaded Date
        $raw_date = trim($_POST['date'] ?? '');
        $parsed_date = DateTime::createFromFormat('Y-m-d', $raw_date);
        if ($parsed_date && $parsed_date->format('Y-m-d') === $raw_date) {
            $date = $raw_date;
        } else {
            $date = date('Y-m-d'); // Default to current server date if invalid
        }

        $caption = trim($_POST['caption'] ?? '');
        $experience = trim($_POST['experience'] ?? '');
        $is_public = isset($_POST['is_public']) ? 1 : 0;

        $uploaded_count = 0;
        $file_array = $_FILES['media'];

        $allowed_mimes = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
            'mp4'  => 'video/mp4',
            'webm' => 'video/webm',
            'mov'  => 'video/quicktime'
        ];

        // REQUIREMENT 8: Validate upload metadata fields exist
        if (
            isset($file_array['name'], $file_array['type'], $file_array['tmp_name'], $file_array['error'], $file_array['size']) &&
            is_array($file_array['name'])
        ) {
            $insert_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO progress_photos (user_id, image_path, caption, experience, date_uploaded, is_public) VALUES (?, ?, ?, ?, ?, ?)"
            );

            if ($insert_stmt) {
                foreach ($file_array['name'] as $i => $original_name) {
                    if (isset($file_array['error'][$i]) && $file_array['error'][$i] === UPLOAD_ERR_OK) {
                        $file_ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
                        $tmp_name = $file_array['tmp_name'][$i];
                        
                        if (is_uploaded_file($tmp_name) && filesize($tmp_name) <= 10 * 1024 * 1024) {
                            $mime = mime_content_type($tmp_name);

                            if (isset($allowed_mimes[$file_ext]) && $mime === $allowed_mimes[$file_ext]) {
                                // REQUIREMENT 2: Generate Unpredictable Filename
                                $random_hash = bin2hex(random_bytes(16));
                                $new_filename = "vault_" . $user_id . "_" . $random_hash . "." . $file_ext;
                                $target_file = $target_dir . $new_filename;

                                if (move_uploaded_file($tmp_name, $target_file)) {
                                    mysqli_stmt_bind_param(
                                        $insert_stmt,
                                        "issssi",
                                        $user_id,
                                        $new_filename,
                                        $caption,
                                        $experience,
                                        $date,
                                        $is_public
                                    );

                                    // REQUIREMENT 3: Handle Database Insert Failures (Delete Orphaned File)
                                    if (mysqli_stmt_execute($insert_stmt)) {
                                        $uploaded_count++;
                                    } else {
                                        if (file_exists($target_file)) {
                                            @unlink($target_file);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                mysqli_stmt_close($insert_stmt);
            }
        }

        if ($uploaded_count > 0) {
            $message = "Upload Complete: $uploaded_count items added successfully! 🔥";
            $msg_type = "success";
        } else {
            $message = "No valid media detected. Use JPG, PNG, WEBP, MP4, WEBM, or MOV.";
            $msg_type = "error";
        }
    }
}

/**
 * 3. HANDLE DELETE VIA POST METHOD (REQUIREMENTS: 6, 7)
 */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    // REQUIREMENT 6: Verify CSRF token on POST deletion
    $token_posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token_posted)) {
        header("Location: gallery.php?msg=invalid_csrf");
        exit();
    }

    // REQUIREMENT 7: Validate delete ID input integer
    $photo_id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
    
    if ($photo_id && $photo_id > 0) {
        // Fetch media path safely using prepared statement
        $get_stmt = mysqli_prepare($conn, "SELECT image_path FROM progress_photos WHERE id = ? AND user_id = ?");
        if ($get_stmt) {
            mysqli_stmt_bind_param($get_stmt, "ii", $photo_id, $user_id);
            if (mysqli_stmt_execute($get_stmt)) {
                $res_get = mysqli_stmt_get_result($get_stmt);
                
                if ($row = mysqli_fetch_assoc($res_get)) {
                    // REQUIREMENT 9: Validate filename pattern before file operations
                    $filename = basename($row['image_path']);
                    if (preg_match('/^vault_' . $user_id . '_[a-f0-9]{32}\.(jpg|jpeg|png|webp|mp4|webm|mov)$/i', $filename)) {
                        $file_to_delete = $target_dir . $filename;
                        if (file_exists($file_to_delete)) { 
                            @unlink($file_to_delete); 
                        }
                    }
                    
                    // Prepared Statement for record deletion
                    $del_stmt = mysqli_prepare($conn, "DELETE FROM progress_photos WHERE id = ? AND user_id = ?");
                    if ($del_stmt) {
                        mysqli_stmt_bind_param($del_stmt, "ii", $photo_id, $user_id);
                        $executed = mysqli_stmt_execute($del_stmt);
                        mysqli_stmt_close($del_stmt);
                        
                        if ($executed) {
                            mysqli_stmt_close($get_stmt);
                            header("Location: gallery.php?msg=deleted");
                            exit();
                        }
                    }
                }
            }
            mysqli_stmt_close($get_stmt);
        }
    }
    
    header("Location: gallery.php?msg=delete_failed");
    exit();
}

/**
 * 4. FETCH USER'S MEDIA (REQUIREMENT 7)
 */
$result = false;
$fetch_stmt = mysqli_prepare($conn, "SELECT id, user_id, image_path, caption, experience, date_uploaded, is_public FROM progress_photos WHERE user_id = ? ORDER BY date_uploaded DESC, id DESC");
if ($fetch_stmt) {
    mysqli_stmt_bind_param($fetch_stmt, "i", $user_id);
    if (mysqli_stmt_execute($fetch_stmt)) {
        $result = mysqli_stmt_get_result($fetch_stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Progress Photos | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --brand: #f39c12; 
            --accent: #b9f34b; 
            --bg: #101210; 
            --card: rgba(27,32,27, 0.8);
            --border: rgba(255,255,255, 0.08); 
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: white; 
            min-height: 100vh; 
            overflow-x: hidden;
            background-image: radial-gradient(circle at 50% 0%, rgba(185,243,75, 0.05), transparent 70%);
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
        }

        .container { 
            width: 100%; 
            max-width: 1100px; 
            padding: 0 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .header { text-align: center; margin-bottom: 40px; }
        .header h1 { font-size: 2.5rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1.5px; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px rgba(243,156,18, 0.3); }

        /* TABS */
        .nav-tabs { display: flex; justify-content: center; gap: 8px; margin-bottom: 30px; background: rgba(255,255,255, 0.02); padding: 6px; border-radius: 50px; border: 1px solid var(--border); }
        .nav-item { color: #a9b3a8; text-decoration: none; font-weight: 700; font-size: 0.8rem; padding: 10px 20px; border-radius: 40px; display: flex; align-items: center; gap: 6px; transition: 0.3s; }
        .nav-item.active { color: var(--bg); background: white; }

        /* UPLOAD PANEL */
        .upload-panel { background: var(--card); backdrop-filter: blur(20px); border: 1px solid var(--border); padding: 30px; border-radius: 32px; width: 100%; max-width: 700px; margin-bottom: 50px; box-shadow: 0 20px 50px rgba(0,0,0,0.5); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }

        .field-group { display: flex; flex-direction: column; gap: 8px; }
        .field-group label { font-size: 0.65rem; font-weight: 800; color: #879486; text-transform: uppercase; letter-spacing: 1px; }
        .input-ctrl { background: rgba(0,0,0,0.3); border: 1px solid var(--border); padding: 12px; border-radius: 12px; color: white; outline: none; transition: 0.3s; }
        .input-ctrl:focus { border-color: var(--accent); box-shadow: 0 0 10px rgba(185,243,75, 0.1); }

        /* COMMUNITY CARD TOGGLE */
        .community-card {
            grid-column: 1 / -1;
            background: linear-gradient(135deg, rgba(185,243,75, 0.05) 0%, transparent 100%);
            border: 1px solid rgba(185,243,75, 0.15);
            padding: 18px; border-radius: 20px;
            display: flex; justify-content: space-between; align-items: center;
            cursor: pointer; transition: 0.3s;
        }
        .community-card:hover { border-color: var(--accent); background: rgba(185,243,75, 0.08); }
        .community-card strong { color: var(--accent); font-size: 0.95rem; display: flex; align-items: center; gap: 10px; }
        .community-card p { font-size: 0.75rem; color: #9ca89b; margin-top: 2px; }

        .switch { position: relative; display: inline-block; width: 50px; height: 26px; pointer-events: none; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #202520; transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 4px; bottom: 4px; background-color: #a9b3a8; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: rgba(185,243,75, 0.3); }
        input:checked + .slider:before { transform: translateX(24px); background-color: var(--accent); box-shadow: 0 0 10px var(--accent); }

        .btn-upload { grid-column: 1 / -1; background: white; color: var(--bg); border: none; padding: 16px; border-radius: 14px; font-weight: 900; cursor: pointer; transition: 0.3s; text-transform: uppercase; margin-top: 10px; letter-spacing: 1px; }
        .btn-upload:hover { transform: scale(1.02); box-shadow: 0 10px 20px rgba(255,255,255,0.1); }

        /* GRID SYSTEM */
        .vault-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); 
            gap: 25px; 
            width: 100%; 
        }

        .media-card { background: white; padding: 12px 12px 25px 12px; border-radius: 8px; position: relative; box-shadow: 0 15px 40px rgba(0,0,0,0.5); color: #101210; transition: 0.3s; }
        .media-card:hover { transform: translateY(-5px); }

        .status-chip { position: absolute; top: 20px; left: 20px; padding: 4px 10px; border-radius: 50px; font-size: 0.6rem; font-weight: 900; text-transform: uppercase; background: rgba(0,0,0,0.8); backdrop-filter: blur(8px); color: #a9b3a8; border: 1px solid rgba(255,255,255,0.1); z-index: 5; }
        .chip-public { border-color: var(--accent); color: var(--accent); }
        
        .media-content { width: 100%; height: 380px; object-fit: cover; border-radius: 4px; background: #000; display: block; }
        
        .media-info { margin-top: 15px; padding: 0 5px; }
        .media-caption { font-weight: 900; font-size: 1.1rem; display: block; color: #202520; }
        .media-date { font-size: 0.7rem; color: #a9b3a8; font-weight: 700; text-transform: uppercase; }
        .media-experience { font-size: 0.8rem; color: #879486; line-height: 1.5; margin-top: 10px; font-style: italic; border-top: 1px solid #f1f5f9; padding-top: 10px; }
        
        .delete-form { position: absolute; top: -10px; right: -10px; z-index: 10; }
        .btn-purge { background: #ff4757; color: white; width: 34px; height: 34px; border: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 5px 15px rgba(0,0,0,0.3); transition: 0.3s; }
        .btn-purge:hover { transform: rotate(90deg) scale(1.1); }

        .alert { text-align: center; padding: 15px; border-radius: 12px; margin-bottom: 25px; font-weight: bold; width: 100%; max-width: 700px; }
        .alert-success { background: rgba(46,204,113, 0.1); border: 1px solid #2ecc71; color: #2ecc71; }
        .alert-error { background: rgba(231,76,60, 0.1); border: 1px solid #e74c3c; color: #e74c3c; }

        .back-link { display: block; text-align: center; margin: 40px 0; color: #9ca89b; text-decoration: none; font-weight: 800; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 2px; }
        
        .video-container { position: relative; width: 100%; height: 380px; background: #000; border-radius: 4px; overflow: hidden; }
        .video-overlay { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); font-size: 2.5rem; color: white; opacity: 0.6; pointer-events: none; transition: 0.3s; }
        .video-container:hover .video-overlay { opacity: 0; }

        @media (max-width: 600px) {
            .header h1 { font-size: 2rem; }
            .form-grid { grid-template-columns: 1fr; }
            .vault-grid { grid-template-columns: 1fr; }
            .media-content, .video-container { height: 320px; }
            .upload-panel { padding: 20px; border-radius: 24px; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-gallery"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1>Progress <span>Photos</span></h1>
            <p>Track your fitness progress with photos and videos.</p>
        </div>

        <nav class="nav-tabs">
            <a href="gallery.php" class="nav-item active"><i class="fa-solid fa-lock"></i> Progress Photos</a>
            <a href="community.php" class="nav-item"><i class="fa-solid fa-people-group"></i> Community Feed</a>
        </nav>

        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo htmlspecialchars($msg_type); ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="upload-panel">
            <form method="post" enctype="multipart/form-data" class="form-grid">
                <!-- REQUIREMENT 5: CSRF Token Input -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="field-group" style="grid-column: 1 / -1;">
                    <label>Photos and Videos (Select Multiple)</label>
                    <input type="file" name="media[]" class="input-ctrl" accept="image/*,video/*" multiple required>
                </div>
                <div class="field-group">
                    <label>Title</label>
                    <input type="text" name="caption" class="input-ctrl" placeholder="e.g. Phase 2 Peak" required>
                </div>
                <div class="field-group">
                    <label>Date</label>
                    <input type="date" name="date" class="input-ctrl" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="field-group" style="grid-column: 1 / -1;">
                    <label>Notes</label>
                    <textarea name="experience" class="input-ctrl" rows="3" placeholder="Condition details, strength markers..."></textarea>
                </div>
                
                <div class="community-card" onclick="toggleCommunity()">
                    <div class="opt-text">
                        <strong><i class="fa-solid fa-globe"></i> Share with Community</strong>
                        <p>Share this update in the community feed.</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" name="is_public" id="is_public_check" value="1">
                        <span class="slider"></span>
                    </label>
                </div>

                <button type="submit" class="btn-upload">Upload to Gallery</button>
            </form>
        </div>

        <div class="vault-grid">
            <?php if ($result && mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): 
                    // REQUIREMENT 9: Safely sanitize media URL & restrict to expected filename
                    $safe_filename = basename($row['image_path']);
                    $file_ext = strtolower(pathinfo($safe_filename, PATHINFO_EXTENSION));
                    $is_video = in_array($file_ext, ['mp4', 'webm', 'mov'], true);
                    $media_url = "media.php?id=" . (int)$row['id'];
                ?>
                    <div class="media-card">
                        <div class="status-chip <?php echo $row['is_public'] ? 'chip-public' : ''; ?>">
                            <i class="fa-solid fa-<?php echo $row['is_public'] ? 'globe' : 'lock'; ?>"></i>
                            <?php echo $row['is_public'] ? 'Public' : 'Private'; ?>
                        </div>

                        <?php if ($is_video): ?>
                            <div class="video-container">
                                <video class="media-content" 
                                       muted 
                                       loop 
                                       playsinline 
                                       webkit-playsinline 
                                       preload="none"
                                       onmouseover="this.play()" 
                                       onmouseout="this.pause()"
                                       onclick="this.paused ? this.play() : this.pause()">
                                    <source src="<?php echo htmlspecialchars($media_url); ?>" type="video/<?= $file_ext === 'mov' ? 'quicktime' : $file_ext ?>">
                                    Unsupported media format.
                                </video>
                                <div class="video-overlay"><i class="fa-solid fa-play"></i></div>
                            </div>
                        <?php else: ?>
                            <img loading="lazy" decoding="async" src="<?php echo htmlspecialchars($media_url); ?>&amp;preview=1" class="media-content" onerror="this.onerror=null;this.replaceWith(document.createTextNode('Photo unavailable'))" alt="Progress Photo">
                        <?php endif; ?>
                        
                        <div class="media-info">
                            <span class="media-caption"><?php echo htmlspecialchars($row['caption']); ?></span>
                            <span class="media-date"><?php echo date('M d, Y', strtotime($row['date_uploaded'])); ?></span>
                            
                            <?php if (!empty($row['experience'])): ?>
                                <div class="media-experience"><?php echo nl2br(htmlspecialchars($row['experience'])); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- REQUIREMENT 6 & 7: Form-based POST deletion with CSRF -->
                        <form method="post" action="gallery.php" class="delete-form" data-ask="Erase this record permanently?">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <input type="hidden" name="delete_id" value="<?php echo (int)$row['id']; ?>">
                            <button type="submit" class="btn-purge" title="Delete Record">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        
    </div>

    <script>
        function syncUploadLabel() {
            document.querySelector('.btn-upload').textContent =
                document.getElementById('is_public_check').checked ? 'Upload & Share with Community' : 'Upload to Gallery';
        }
        window.addEventListener('pageshow', syncUploadLabel);
        document.getElementById('is_public_check').addEventListener('change', syncUploadLabel);
        function toggleCommunity() {
            const checkbox = document.getElementById('is_public_check');
            checkbox.checked = !checkbox.checked;
            syncUploadLabel();
        }

        // Standardizing video behavior on mobile
        document.querySelectorAll('video').forEach(vid => {
            vid.addEventListener('click', function() {
                if (this.paused) {
                    this.play();
                    this.parentElement.querySelector('.video-overlay').style.opacity = '0';
                } else {
                    this.pause();
                    this.parentElement.querySelector('.video-overlay').style.opacity = '0.6';
                }
            });
        });

        // Intersection Observer for auto-playing videos when they enter the screen
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    if (entry.target.tagName === 'VIDEO') {
                        entry.target.play().catch(e => console.log("Autoplay blocked, user must interact."));
                        entry.target.parentElement.querySelector('.video-overlay').style.opacity = '0';
                    }
                } else {
                    if (entry.target.tagName === 'VIDEO') {
                        entry.target.pause();
                        entry.target.parentElement.querySelector('.video-overlay').style.opacity = '0.6';
                    }
                }
            });
        }, { threshold: 0.6 });

        document.querySelectorAll('video').forEach(v => observer.observe(v));
    </script>

</body>
</html>
<?php
if ($fetch_stmt) {
    mysqli_stmt_close($fetch_stmt);
}
mysqli_close($conn);
?>
