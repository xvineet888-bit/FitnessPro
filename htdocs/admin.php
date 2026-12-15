<?php
require_once __DIR__ . "/security_session.php";
require_once 'config.php';

/**
 * 1. ADMIN ACCESS CONTROL & NEURAL TIME SYNC
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

// Generate CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Sync MySQL Timezone
mysqli_query($conn, "SET time_zone = '+05:30'");

// Verify Admin Role
$check_admin = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
$user_role = 'user';
if ($check_admin) {
    mysqli_stmt_bind_param($check_admin, "i", $user_id);
    mysqli_stmt_execute($check_admin);
    $res_role = mysqli_stmt_get_result($check_admin);
    if ($r_row = mysqli_fetch_assoc($res_role)) {
        $user_role = strtolower($r_row['role']);
    }
    mysqli_stmt_close($check_admin);
}

if ($user_role !== 'admin') {
    echo "<div style='background:#030712; color:#ff4757; height:100vh; display:flex; align-items:center; justify-content:center; font-family:sans-serif; text-align:center;'>
            <div><h1>ACCESS DENIED</h1><p>You do not have admin permissions.</p><br><a href='dashboard.php' style='color:white;'>Return to Dashboard</a></div>
          </div>";
    exit();
}

// Heartbeat
$now_ts = time();
$now_db = date('Y-m-d H:i:s', $now_ts);
$update_seen = mysqli_prepare($conn, "UPDATE users SET last_seen = ? WHERE id = ?");
if ($update_seen) {
    mysqli_stmt_bind_param($update_seen, "si", $now_db, $user_id);
    mysqli_stmt_execute($update_seen);
    mysqli_stmt_close($update_seen);
}

// Helper: Secure Logging
function log_admin_action($conn, $admin_id, $type, $target = null, $details = "") {
    $stmt = mysqli_prepare($conn, "INSERT INTO admin_activity_logs (admin_id, action_type, target_user_id, details) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $target_val = ($target && $target > 0) ? (int)$target : null;
        mysqli_stmt_bind_param($stmt, "isis", $admin_id, $type, $target_val, $details);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $success;
    }
    return false;
}

// Helper: Count Active Admins
function count_active_admins($conn) {
    $res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'admin' AND is_banned = 0");
    return ($res) ? (int)mysqli_fetch_assoc($res)['total'] : 0;
}

/**
 * 2. HANDLE SYSTEM SETTINGS ACTIONS
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_sys'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        header("Location: admin.php?error=csrf");
        exit();
    }

    $all_succeeded = true;

    if (isset($_POST['broadcast_msg'])) {
        $msg = trim($_POST['broadcast_msg']);
        $stmt = mysqli_prepare($conn, "REPLACE INTO system_settings (setting_name, setting_value) VALUES ('broadcast_msg', ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $msg);
            if (mysqli_stmt_execute($stmt)) {
                log_admin_action($conn, $user_id, 'BROADCAST', null, "Msg: $msg");
            } else {
                $all_succeeded = false;
            }
            mysqli_stmt_close($stmt);
        } else {
            $all_succeeded = false;
        }
    }
    if (isset($_POST['reg_lock'])) {
        $val = $_POST['reg_lock'] === '1' ? '1' : '0';
        $stmt = mysqli_prepare($conn, "REPLACE INTO system_settings (setting_name, setting_value) VALUES ('reg_locked', ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $val);
            if (mysqli_stmt_execute($stmt)) {
                log_admin_action($conn, $user_id, 'REG_CONTROL', null, $val === '1' ? "Locked" : "Opened");
            } else {
                $all_succeeded = false;
            }
            mysqli_stmt_close($stmt);
        } else {
            $all_succeeded = false;
        }
    }
    if (isset($_POST['maint_mode'])) {
        $val = $_POST['maint_mode'] === '1' ? '1' : '0';
        $stmt = mysqli_prepare($conn, "REPLACE INTO system_settings (setting_name, setting_value) VALUES ('maintenance_mode', ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $val);
            if (mysqli_stmt_execute($stmt)) {
                log_admin_action($conn, $user_id, 'MAINT_CONTROL', null, $val === '1' ? "Enabled" : "Disabled");
            } else {
                $all_succeeded = false;
            }
            mysqli_stmt_close($stmt);
        } else {
            $all_succeeded = false;
        }
    }

    if ($all_succeeded) {
        header("Location: admin.php?success=sys");
    } else {
        header("Location: admin.php?error=sys_fail");
    }
    exit();
}

/**
 * 3. HANDLE USER MANAGEMENT ACTIONS
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_action'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        header("Location: admin.php?error=csrf");
        exit();
    }

    $tid = filter_input(INPUT_POST, 'target_id', FILTER_VALIDATE_INT);
    $act = trim($_POST['admin_action'] ?? '');

    if ($tid && $tid > 0) {
        // Block self-actions
        if ($tid === $user_id && in_array($act, ['delete', 'demote', 'promote', 'ban'], true)) {
            header("Location: admin.php?error=self_action");
            exit();
        }

        // Fetch Target User Info
        $target_role = 'user';
        $get_role_stmt = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
        if ($get_role_stmt) {
            mysqli_stmt_bind_param($get_role_stmt, "i", $tid);
            mysqli_stmt_execute($get_role_stmt);
            $r_res = mysqli_stmt_get_result($get_role_stmt);
            if ($r_data = mysqli_fetch_assoc($r_res)) {
                $target_role = strtolower($r_data['role']);
            }
            mysqli_stmt_close($get_role_stmt);
        }

        // Last-Admin Protection Check
        if (($act === 'demote' || $act === 'delete' || $act === 'ban') && $target_role === 'admin') {
            if (count_active_admins($conn) <= 1) {
                header("Location: admin.php?error=last_admin");
                exit();
            }
        }

        // --- ACTION HANDLERS ---
        if ($act === 'delete') {
            // FIX ISSUE 1 & 3: Safe Statement Preparation & Post-Commit File Cleanup
            $files_to_delete = [];

            mysqli_begin_transaction($conn);
            try {
                // 1. Check & Prepare Profile Pic Statement (FIX ISSUE 3)
                $pic_stmt = mysqli_prepare($conn, "SELECT profile_pic FROM users WHERE id = ?");
                if (!$pic_stmt) {
                    throw new Exception("Failed to prepare profile pic query.");
                }
                mysqli_stmt_bind_param($pic_stmt, "i", $tid);
                if (!mysqli_stmt_execute($pic_stmt)) {
                    mysqli_stmt_close($pic_stmt);
                    throw new Exception("Failed to execute profile pic query.");
                }
                $pic_res = mysqli_stmt_get_result($pic_stmt);
                if ($pic_row = mysqli_fetch_assoc($pic_res)) {
                    $pic_file = basename($pic_row['profile_pic'] ?? '');
                    if (!empty($pic_file) && $pic_file !== 'default.png') {
                        $files_to_delete[] = "uploads/" . $pic_file;
                    }
                }
                mysqli_stmt_close($pic_stmt);

                // 2. Check & Prepare Media Statement (FIX ISSUE 3)
                $media_stmt = mysqli_prepare($conn, "SELECT image_path FROM progress_photos WHERE user_id = ?");
                if (!$media_stmt) {
                    throw new Exception("Failed to prepare media query.");
                }
                mysqli_stmt_bind_param($media_stmt, "i", $tid);
                if (!mysqli_stmt_execute($media_stmt)) {
                    mysqli_stmt_close($media_stmt);
                    throw new Exception("Failed to execute media query.");
                }
                $media_res = mysqli_stmt_get_result($media_stmt);
                while ($media_row = mysqli_fetch_assoc($media_res)) {
                    $m_file = basename($media_row['image_path'] ?? '');
                    if (!empty($m_file)) {
                        $files_to_delete[] = "uploads/" . $m_file;
                    }
                }
                mysqli_stmt_close($media_stmt);

                // 3. Database Deletions
                $d1 = mysqli_prepare($conn, "DELETE FROM progress_photos WHERE user_id = ?");
                if (!$d1) throw new Exception("Prepare d1 failed");
                mysqli_stmt_bind_param($d1, "i", $tid);
                if (!mysqli_stmt_execute($d1)) throw new Exception("Execute d1 failed");
                mysqli_stmt_close($d1);

                $d2 = mysqli_prepare($conn, "DELETE FROM workouts WHERE user_id = ?");
                if (!$d2) throw new Exception("Prepare d2 failed");
                mysqli_stmt_bind_param($d2, "i", $tid);
                if (!mysqli_stmt_execute($d2)) throw new Exception("Execute d2 failed");
                mysqli_stmt_close($d2);

                // Remove dependent InnoDB records before deleting the member.
                foreach (['nutrition_log', 'sleep_log', 'water_log', 'weight_log'] as $table) {
                    $stmt = mysqli_prepare($conn, "DELETE FROM `$table` WHERE user_id = ?");
                    if (!$stmt) throw new Exception("Dependent record preparation failed");
                    mysqli_stmt_bind_param($stmt, "i", $tid);
                    if (!mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        throw new Exception("Dependent record deletion failed");
                    }
                    mysqli_stmt_close($stmt);
                }

                $d3 = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
                if (!$d3) throw new Exception("Prepare d3 failed");
                mysqli_stmt_bind_param($d3, "i", $tid);
                if (!mysqli_stmt_execute($d3)) throw new Exception("Execute d3 failed");
                if (mysqli_stmt_affected_rows($d3) !== 1) throw new Exception("Member not found");
                mysqli_stmt_close($d3);

                // Commit Transaction FIRST
                if (!mysqli_commit($conn)) throw new Exception("Commit failed");

                // FIX ISSUE 1: Delete physical files ONLY AFTER successful DB commit
                foreach ($files_to_delete as $file_path) {
                    if (file_exists($file_path)) {
                        @unlink($file_path);
                    }
                }

                log_admin_action($conn, $user_id, 'DELETE_USER', $tid, "Account & Storage Files Erased");
                header("Location: admin.php?success=deleted");
                exit();
            } catch (Exception $e) {
                mysqli_rollback($conn);
                error_log("FitnessPro member deletion failed: " . $e->getMessage());
                header("Location: admin.php?error=delete_failed");
                exit();
            }
        } elseif ($act === 'ban') {
            $stmt = mysqli_prepare($conn, "UPDATE users SET is_banned = 1 WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $tid);
                if (mysqli_stmt_execute($stmt)) {
                    log_admin_action($conn, $user_id, 'BAN', $tid, "Access Suspended");
                    header("Location: admin.php?success=banned");
                    exit();
                }
                mysqli_stmt_close($stmt);
            }
        } elseif ($act === 'unban') {
            $stmt = mysqli_prepare($conn, "UPDATE users SET is_banned = 0 WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $tid);
                if (mysqli_stmt_execute($stmt)) {
                    log_admin_action($conn, $user_id, 'UNBAN', $tid, "Access Restored");
                    header("Location: admin.php?success=unbanned");
                    exit();
                }
                mysqli_stmt_close($stmt);
            }
        } elseif ($act === 'promote') {
            $stmt = mysqli_prepare($conn, "UPDATE users SET role = 'admin' WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $tid);
                if (mysqli_stmt_execute($stmt)) {
                    log_admin_action($conn, $user_id, 'PROMOTE', $tid, "Granted Admin Rights");
                    header("Location: admin.php?success=promoted");
                    exit();
                }
                mysqli_stmt_close($stmt);
            }
        } elseif ($act === 'demote') {
            $stmt = mysqli_prepare($conn, "UPDATE users SET role = 'user' WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "i", $tid);
                if (mysqli_stmt_execute($stmt)) {
                    log_admin_action($conn, $user_id, 'DEMOTE', $tid, "Revoked Admin Rights");
                    header("Location: admin.php?success=demoted");
                    exit();
                }
                mysqli_stmt_close($stmt);
            }
        } elseif ($act === 'reset_pass') {
            // FIX ISSUE 2: Generate temp token & set forced password reset flag
            $temp_pass = bin2hex(random_bytes(6)); // 12-char secure random token
            $new_hash = password_hash($temp_pass, PASSWORD_BCRYPT);
            
            // Set password and mark must_change_password flag
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ?, must_change_password = 1 WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "si", $new_hash, $tid);
                if (mysqli_stmt_execute($stmt)) {
                    log_admin_action($conn, $user_id, 'RESET_PASS', $tid, "Generated One-Time Temp Password with Required Change Flag");
                    $_SESSION['temp_pass_notice'] = [
                        'user_id' => $tid,
                        'token' => $temp_pass
                    ];
                    header("Location: admin.php?success=pass_reset");
                    exit();
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

/**
 * 4. DATA FETCHING & PAGINATION
 */
$new_today_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE DATE(created_at) = CURDATE()");
$new_today = ($new_today_res) ? mysqli_fetch_assoc($new_today_res)['total'] : 0;

$total_users_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$total_users = ($total_users_res) ? mysqli_fetch_assoc($total_users_res)['total'] : 0;

$cutoff_time = date('Y-m-d H:i:s', time() - 60);
$online_stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM users WHERE last_seen > ?");
$online_now = 0;
if ($online_stmt) {
    mysqli_stmt_bind_param($online_stmt, "s", $cutoff_time);
    mysqli_stmt_execute($online_stmt);
    $res_online = mysqli_stmt_get_result($online_stmt);
    $online_now = mysqli_fetch_assoc($res_online)['total'] ?? 0;
    mysqli_stmt_close($online_stmt);
}

$tonnage_res = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(weight * reps) as total FROM workouts"));
$total_tonnage = $tonnage_res['total'] ?? 0;

$total_workouts_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM workouts");
$total_workouts = ($total_workouts_res) ? mysqli_fetch_assoc($total_workouts_res)['total'] : 0;

$total_photos_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM progress_photos WHERE is_public=1");
$total_photos = ($total_photos_res) ? mysqli_fetch_assoc($total_photos_res)['total'] : 0;

$settings_res = mysqli_query($conn, "SELECT * FROM system_settings");
$sys = []; 
if ($settings_res) {
    while($s = mysqli_fetch_assoc($settings_res)) { 
        $sys[$s['setting_name']] = $s['setting_value']; 
    }
}

$logs_res = mysqli_query($conn, "SELECT l.*, u.username as admin_name, t.username as target_name 
                                 FROM admin_activity_logs l 
                                 LEFT JOIN users u ON l.admin_id = u.id 
                                 LEFT JOIN users t ON l.target_user_id = t.id 
                                 ORDER BY l.created_at DESC LIMIT 20");

// Search & Pagination Setup
$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['admin_search'] ?? '');
$search_param = "%" . $search . "%";

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
if ($page < 1) $page = 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Count Query for Pagination
$count_sql = "SELECT COUNT(*) as total FROM users u WHERE 1=1";
$c_params = [];
$c_types = "";

if (!empty($search)) {
    $count_sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
    $c_types .= "ss";
    $c_params[] = $search_param;
    $c_params[] = $search_param;
}
if ($filter === 'online') {
    $count_sql .= " AND u.last_seen > ?";
    $c_types .= "s";
    $c_params[] = $cutoff_time;
} elseif ($filter === 'banned') {
    $count_sql .= " AND u.is_banned = 1";
} elseif ($filter === 'staff') {
    $count_sql .= " AND u.role = 'admin'";
}

$stmt_count = mysqli_prepare($conn, $count_sql);
$filtered_total = 0;
if ($stmt_count) {
    if (!empty($c_params)) {
        mysqli_stmt_bind_param($stmt_count, $c_types, ...$c_params);
    }
    mysqli_stmt_execute($stmt_count);
    $res_c = mysqli_stmt_get_result($stmt_count);
    $filtered_total = mysqli_fetch_assoc($res_c)['total'] ?? 0;
    mysqli_stmt_close($stmt_count);
}
$total_pages = ceil($filtered_total / $per_page);
if ($total_pages < 1) $total_pages = 1;

// Main Paginated Query
$base_sql = "SELECT u.*, (SELECT COUNT(*) FROM workouts WHERE user_id = u.id) as w_count FROM users u WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $base_sql .= " AND (u.username LIKE ? OR u.email LIKE ?)";
    $types .= "ss";
    $params[] = $search_param;
    $params[] = $search_param;
}
if ($filter === 'online') {
    $base_sql .= " AND u.last_seen > ?";
    $types .= "s";
    $params[] = $cutoff_time;
} elseif ($filter === 'banned') {
    $base_sql .= " AND u.is_banned = 1";
} elseif ($filter === 'staff') {
    $base_sql .= " AND u.role = 'admin'";
}

$base_sql .= " ORDER BY last_seen DESC LIMIT ? OFFSET ?";
$types .= "ii";
$params[] = $per_page;
$params[] = $offset;

$stmt_all = mysqli_prepare($conn, $base_sql);
if ($stmt_all) {
    mysqli_stmt_bind_param($stmt_all, $types, ...$params);
    mysqli_stmt_execute($stmt_all);
    $result_all = mysqli_stmt_get_result($stmt_all);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitnessPro Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root { 
            --brand: #b9f34b; 
            --brand-glow: rgba(185,243,75, 0.4);
            --danger: #ff4757;
            --accent: #b9f34b;
            --bg: #101210; 
            --card: rgba(27,32,27, 0.95); 
            --border: rgba(255,255,255, 0.08); 
            --text-main: #f8fafc;
            --text-dim: #9ca89b;
            --success: #2ed573; 
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background: var(--bg); color: var(--text-main); min-height: 100vh; padding: 10px; }

        .layout-wrapper { display: grid; grid-template-columns: 350px 1fr; gap: 20px; max-width: 1600px; margin: 0 auto; }
        .top-bar { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; background: var(--card); backdrop-filter: blur(30px); padding: 15px 30px; border-radius: 25px; border: 1px solid var(--border); margin-bottom: 10px; box-shadow: 0 15px 40px rgba(0,0,0,0.5); }
        .logo-area h1 { font-weight: 900; font-size: 1.5rem; letter-spacing: -1px; text-transform: uppercase; }
        .logo-area span { color: var(--brand); text-shadow: 0 0 10px var(--brand-glow); }
        #clock { font-family: 'JetBrains Mono', monospace; font-size: 1rem; color: var(--accent); font-weight: 700; background: rgba(0,0,0,0.5); padding: 6px 15px; border-radius: 12px; border: 1px solid var(--border); }
        .exit-btn { color: white; text-decoration: none; font-size: 0.75rem; font-weight: 900; padding: 10px 20px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid var(--border); transition: 0.3s; text-transform: uppercase; }
        .exit-btn:hover { background: var(--danger); border-color: var(--danger); box-shadow: 0 0 20px rgba(255,71,87, 0.4); }

        .card { background: var(--card); border-radius: 25px; padding: 25px; border: 1px solid var(--border); margin-bottom: 20px; backdrop-filter: blur(20px); }
        .section-header { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; color: var(--text-dim); text-transform: uppercase; font-size: 0.7rem; font-weight: 900; letter-spacing: 2px; }
        .section-header i { color: var(--brand); }

        .audit-timeline { position: relative; padding-left: 10px; border-left: 2px solid rgba(255,255,255,0.05); max-height: 400px; overflow-y: auto; padding-right: 10px; }
        .audit-timeline::-webkit-scrollbar { width: 4px; }
        .audit-timeline::-webkit-scrollbar-thumb { background: var(--brand); border-radius: 10px; }
        .log-entry { position: relative; margin-bottom: 15px; }
        .log-entry::before { content: ""; position: absolute; left: -16px; top: 12px; width: 10px; height: 10px; border-radius: 50%; background: #151815; border: 2px solid var(--text-dim); }
        .type-BAN::before, .type-DELETE_USER::before { border-color: var(--danger); background: var(--danger); }
        .type-PROMOTE::before { border-color: var(--brand); background: var(--brand); }
        .log-content { background: rgba(0,0,0,0.4); padding: 12px; border-radius: 15px; }
        .log-title { font-size: 0.7rem; font-weight: 800; color: white; display: block; }
        .log-info { font-size: 0.6rem; color: var(--text-dim); display: flex; flex-direction: column; gap: 2px; margin-top: 5px; font-family: 'JetBrains Mono'; }

        .stat-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .stat-box { background: rgba(255,255,255,0.02); padding: 15px; border-radius: 18px; border: 1px solid var(--border); position: relative; }
        .stat-num { display: block; font-size: 1.6rem; font-weight: 900; color: white; line-height: 1; margin-bottom: 5px; font-family: 'JetBrains Mono'; }
        .stat-label { font-size: 0.6rem; color: var(--text-dim); font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }

        .input-area { width: 100%; background: rgba(0,0,0,0.5); border: 1px solid var(--border); border-radius: 15px; color: white; padding: 15px; resize: none; margin-bottom: 15px; font-size: 0.85rem; outline: none; border-left: 3px solid var(--brand); }
        .toggle-row { display: flex; background: rgba(0,0,0,0.6); border: 1px solid var(--border); border-radius: 15px; margin-bottom: 15px; padding: 5px; }
        .toggle-row input { display: none; }
        .toggle-row label { flex: 1; text-align: center; padding: 10px; border-radius: 10px; cursor: pointer; font-size: 0.65rem; font-weight: 900; color: var(--text-dim); text-transform: uppercase; transition: 0.3s; }
        .toggle-row input:checked + label { background: var(--brand); color: #000; }
        .btn-push { width: 100%; padding: 15px; background: var(--brand); color: #000; border: none; border-radius: 15px; font-weight: 900; cursor: pointer; text-transform: uppercase; font-size: 0.8rem; transition: 0.3s; }
        .btn-push:hover { background: white; transform: translateY(-3px); box-shadow: 0 5px 15px var(--brand-glow); }

        .table-card { background: var(--card); border-radius: 30px; padding: 25px; border: 1px solid var(--border); box-shadow: 0 20px 50px rgba(0,0,0, 0.5); overflow: hidden; }
        .table-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px; }
        .filter-group { display: flex; gap: 8px; }
        .filter-btn { text-decoration: none; padding: 10px 18px; border-radius: 12px; background: rgba(255,255,255,0.05); color: var(--text-dim); font-size: 0.7rem; font-weight: 900; border: 1px solid var(--border); transition: 0.3s; text-transform: uppercase; }
        .filter-btn.active { background: white; color: #000; border-color: white; }

        .admin-search-box { position: relative; width: 100%; max-width: 300px; }
        .admin-search-box input { width: 100%; padding: 12px 15px 12px 45px; background: rgba(0,0,0,0.6); border: 1px solid var(--border); border-radius: 15px; color: white; outline: none; font-size: 0.85rem; border-right: 3px solid var(--accent); }
        .admin-search-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--accent); }

        .table-responsive { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th { text-align: left; padding: 20px 15px; font-size: 0.65rem; color: var(--text-dim); text-transform: uppercase; letter-spacing: 2px; border-bottom: 2px solid var(--border); }
        td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.03); vertical-align: middle; transition: 0.3s; }
        tr:hover td { background: rgba(255,255,255, 0.02); }
        
        .user-identity { display: flex; align-items: center; gap: 12px; }
        .user-avatar { width: 45px; height: 45px; border-radius: 12px; object-fit: cover; border: 2px solid var(--border); background: #000; }
        .user-name { font-weight: 800; font-size: 1rem; color: white; display: block; }
        .status-badge { display: inline-flex; align-items: center; gap: 8px; padding: 8px 15px; border-radius: 50px; font-size: 0.6rem; font-weight: 900; text-transform: uppercase; }
        .online-pill { background: rgba(46,213,115, 0.1); color: var(--success); border: 1px solid rgba(46,213,115, 0.3); }
        .offline-pill { background: rgba(255,255,255, 0.05); color: var(--text-dim); border: 1px solid var(--border); }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }

        .action-tray { display: flex; gap: 8px; justify-content: flex-end; }
        .act-form { display: inline-block; margin: 0; }
        .act-btn { width: 35px; height: 35px; border-radius: 10px; display: flex; align-items: center; justify-content: center; text-decoration: none; color: var(--text-dim); background: rgba(255,255,255,0.04); border: 1px solid var(--border); transition: 0.3s; font-size: 0.9rem; cursor: pointer; }
        .act-btn:hover { color: white; transform: translateY(-3px); }
        .act-trash:hover { background: var(--danger); border-color: var(--danger); }

        .pagination-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 25px; padding-top: 15px; border-top: 1px solid var(--border); }
        .page-link { padding: 8px 16px; border-radius: 10px; background: rgba(255,255,255,0.05); color: white; text-decoration: none; font-size: 0.75rem; font-weight: 800; border: 1px solid var(--border); transition: 0.3s; }
        .page-link:hover { background: var(--brand); color: #000; }
        .page-info { font-size: 0.75rem; color: var(--text-dim); font-weight: 700; }

        .banner-alert { padding: 15px 20px; border-radius: 15px; margin-bottom: 20px; font-weight: bold; font-size: 0.85rem; display: flex; align-items: center; gap: 10px; }
        .banner-success { background: rgba(46,213,115, 0.15); border: 1px solid var(--success); color: var(--success); }
        .banner-error { background: rgba(255,71,87, 0.15); border: 1px solid var(--danger); color: var(--danger); }

        @media (max-width: 1100px) { .layout-wrapper { grid-template-columns: 1fr; } }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
</head>
<body class="fp-cinema fp-admin">

    <div class="layout-wrapper">
        <header class="top-bar">
            <a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a>
            <div class="logo-area">
                <h1>Fitness<span>Pro</span> Admin</h1>
            </div>
            <div class="time-area" style="display:flex; align-items:center; gap:20px;">
                <div id="clock"></div>
                
            </div>
        </header>

        <aside class="sidebar">
            <div class="card">
                <div class="section-header"><i class="fa-solid fa-bolt"></i> Overview</div>
                <div class="stat-grid">
                    <div class="stat-box"><span class="stat-num" style="color:var(--success)"><?php echo (int)$online_now; ?></span><span class="stat-label">Users Online</span></div>
                    <div class="stat-box"><span class="stat-num" style="color:var(--brand)"><?php echo (int)$new_today; ?></span><span class="stat-label">New Today</span></div>
                    <div class="stat-box" style="grid-column: 1 / -1;"><span class="stat-num" style="font-size:1.4rem; color:var(--brand);"><?php echo number_format($total_tonnage); ?> <small style="font-size:0.6rem;">KG</small></span><span class="stat-label">Volume</span></div>
                    <div class="stat-box"><span class="stat-num"><?php echo (int)$total_workouts; ?></span><span class="stat-label">Sessions</span></div>
                    <div class="stat-box"><span class="stat-num"><?php echo (int)$total_photos; ?></span><span class="stat-label">Media</span></div>
                </div>
            </div>

            <div class="card">
                <div class="section-header"><i class="fa-solid fa-terminal"></i> Settings</div>
                <form method="POST" action="admin.php">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <textarea name="broadcast_msg" rows="2" class="input-area" placeholder="Announcement..."><?php echo htmlspecialchars($sys['broadcast_msg'] ?? ''); ?></textarea>
                    
                    <div class="toggle-row">
                        <input type="radio" name="maint_mode" id="m_off" value="0" <?php echo ($sys['maintenance_mode'] ?? '0') === '0' ? 'checked' : ''; ?>>
                        <label for="m_off">Online</label>
                        <input type="radio" name="maint_mode" id="m_on" value="1" <?php echo ($sys['maintenance_mode'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        <label for="m_on">Maintenance Mode</label>
                    </div>

                    <div class="toggle-row">
                        <input type="radio" name="reg_lock" id="r_open" value="0" <?php echo ($sys['reg_locked'] ?? '0') === '0' ? 'checked' : ''; ?>>
                        <label for="r_open">Open</label>
                        <input type="radio" name="reg_lock" id="r_closed" value="1" <?php echo ($sys['reg_locked'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        <label for="r_closed">Closed</label>
                    </div>

                    <button type="submit" name="update_sys" value="1" class="btn-push">Save Settings</button>
                </form>
            </div>

            <div class="card">
                <div class="section-header"><i class="fa-solid fa-clock-rotate-left"></i> Audit</div>
                <div class="audit-timeline">
                    <?php if ($logs_res && mysqli_num_rows($logs_res) > 0): ?>
                        <?php while($l = mysqli_fetch_assoc($logs_res)): ?>
                            <div class="log-entry type-<?php echo htmlspecialchars($l['action_type']); ?>">
                                <div class="log-content">
                                    <span class="log-title"><b><?php echo htmlspecialchars($l['admin_name'] ?? 'System'); ?></b>: <?php echo htmlspecialchars($l['action_type']); ?></span>
                                    <div class="log-info">
                                        <span>Target: <?php echo htmlspecialchars($l['target_name'] ?? 'System'); ?></span>
                                        <span class="log-date" style="color:var(--brand);"><?php echo date('M d, H:i', strtotime($l['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="font-size:0.7rem; color:var(--text-dim);">No activity recorded.</p>
                    <?php endif; ?>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <!-- FEEDBACK MESSAGES -->
            <?php if (isset($_GET['error'])): ?>
                <div class="banner-alert banner-error">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <?php 
                        if ($_GET['error'] === 'last_admin') echo "Action Denied: System requires at least one active administrator.";
                        elseif ($_GET['error'] === 'self_action') echo "Action Denied: You cannot modify rank or delete your current session account.";
                        elseif ($_GET['error'] === 'sys_fail') echo "Database Warning: One or more system settings failed to save.";
                        elseif ($_GET['error'] === 'delete_failed') echo "Member deletion failed. Database changes were rolled back.";
                        elseif ($_GET['error'] === 'csrf') echo "Security token expired. Reload the page and try again.";
                        else echo "Operation failed.";
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['temp_pass_notice'])): ?>
                <div class="banner-alert banner-success" style="flex-direction:column; align-items:flex-start;">
                    <div><i class="fa-solid fa-key"></i> <strong>One-Time Password Token Generated:</strong></div>
                    <div style="font-family:'JetBrains Mono'; font-size:1.1rem; background:rgba(0,0,0,0.5); padding:8px 15px; border-radius:8px; margin-top:5px; border:1px solid var(--success);">
                        User ID <?php echo (int)$_SESSION['temp_pass_notice']['user_id']; ?> Token: <strong><?php echo htmlspecialchars($_SESSION['temp_pass_notice']['token']); ?></strong>
                    </div>
                    <small style="margin-top:5px; color:#cbd5e1;">Provide this temporary token to the user. User will be forced to set a new password on their next login.</small>
                </div>
                <?php unset($_SESSION['temp_pass_notice']); ?>
            <?php endif; ?>

            <div class="table-card">
                <div class="section-header"><i class="fa-solid fa-users-viewfinder"></i> User Management</div>
                
                <div class="table-controls">
                    <div class="filter-group">
                        <a href="?filter=all" class="filter-btn <?php echo $filter==='all'?'active':''; ?>">All</a>
                        <a href="?filter=online" class="filter-btn <?php echo $filter==='online'?'active':''; ?>">Live</a>
                        <a href="?filter=staff" class="filter-btn <?php echo $filter==='staff'?'active':''; ?>">Staff</a>
                        <a href="?filter=banned" class="filter-btn <?php echo $filter==='banned'?'active':''; ?>">Banned</a>
                    </div>

                    <form method="GET" action="admin.php" class="admin-search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="text" name="admin_search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                    </form>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Status</th>
                                <th>Activity</th>
                                <th>Access</th>
                                <th style="text-align:right;">Controls</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($result_all) && mysqli_num_rows($result_all) > 0): ?>
                                <?php while($u = mysqli_fetch_assoc($result_all)): 
                                    $last_seen_ts = strtotime($u['last_seen']);
                                    $diff_seconds = time() - $last_seen_ts;
                                    $is_online = ($diff_seconds < 60);

                                    $raw_pic = basename($u['profile_pic'] ?? '');
                                    $pic = "avatar.php?file=" . (!empty($raw_pic) && $raw_pic !== 'default.png' ? $raw_pic : 'default.png');
                                    
                                    $today_date = date('Y-m-d');
                                    $seen_date = date('Y-m-d', $last_seen_ts);

                                    if ($today_date === $seen_date) {
                                        $formatted_seen = date('h:i A', $last_seen_ts);
                                    } else {
                                        $formatted_seen = date('M d, h:i A', $last_seen_ts);
                                    }
                                ?>
                                    <tr>
                                        <td>
                                            <div class="user-identity">
                                                <img src="<?php echo htmlspecialchars($pic); ?>" class="user-avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'" alt="Avatar">
                                                <div>
                                                    <span class="user-name"><?php echo htmlspecialchars($u['username']); ?></span>
                                                    <span style="font-size:0.65rem; color:var(--text-dim);"><?php echo htmlspecialchars($u['email']); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($is_online): ?>
                                                <div class="status-badge online-pill"><div class="status-dot"></div> LIVE</div>
                                            <?php else: ?>
                                                <div class="status-badge offline-pill">Seen <?php echo htmlspecialchars($formatted_seen); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="font-size: 0.85rem; font-weight: 700;">
                                                <i class="fa-solid fa-dumbbell" style="color:var(--brand); margin-right:5px;"></i>
                                                <?php echo (int)$u['w_count']; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if($u['is_banned']): ?>
                                                <span style="color:var(--danger); font-weight:900; text-transform:uppercase; font-size:0.6rem;">Banned</span>
                                            <?php elseif(strtolower($u['role']) === 'admin'): ?>
                                                <span style="color:var(--brand); font-weight:900; text-transform:uppercase; font-size:0.6rem;">Admin</span>
                                            <?php else: ?>
                                                <span style="color:var(--text-dim); font-weight:900; text-transform:uppercase; font-size:0.6rem;">Member</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-tray">
                                                <?php if((int)$u['id'] !== $user_id): ?>
                                                    <a href="view_user.php?id=<?php echo (int)$u['id']; ?>" class="act-btn" title="View Profile"><i class="fa-solid fa-eye"></i></a>
                                                    
                                                    <form method="POST" action="admin.php" class="act-form" onsubmit="return confirm('Generate secure temporary access token for this account?');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="target_id" value="<?php echo (int)$u['id']; ?>">
                                                        <input type="hidden" name="admin_action" value="reset_pass">
                                                        <button type="submit" class="act-btn" title="Generate Temp Token"><i class="fa-solid fa-key"></i></button>
                                                    </form>

                                                    <form method="POST" action="admin.php" class="act-form">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="target_id" value="<?php echo (int)$u['id']; ?>">
                                                        <input type="hidden" name="admin_action" value="<?php echo strtolower($u['role']) === 'admin' ? 'demote' : 'promote'; ?>">
                                                        <button type="submit" class="act-btn" title="Change Role"><i class="fa-solid fa-shield-halved"></i></button>
                                                    </form>

                                                    <form method="POST" action="admin.php" class="act-form">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="target_id" value="<?php echo (int)$u['id']; ?>">
                                                        <input type="hidden" name="admin_action" value="<?php echo $u['is_banned'] ? 'unban' : 'ban'; ?>">
                                                        <button type="submit" class="act-btn" title="Ban or Unban User"><i class="fa-solid fa-user-<?php echo $u['is_banned'] ? 'check' : 'slash'; ?>"></i></button>
                                                    </form>

                                                    <form method="POST" action="admin.php" class="act-form" onsubmit="return confirm('Permanently delete this user and their files?');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="target_id" value="<?php echo (int)$u['id']; ?>">
                                                        <input type="hidden" name="admin_action" value="delete">
                                                        <button type="submit" class="act-btn act-trash" title="Delete Record"><i class="fa-solid fa-trash-can"></i></button>
                                                    </form>
                                                <?php else: ?>
                                                    <span style="font-size:0.55rem; color:var(--brand); font-weight:900; text-transform:uppercase; border: 1px solid var(--brand); padding: 4px 10px; border-radius: 8px;">Admin</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="5" style="text-align:center; padding: 20px;">No users match your search.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION CONTROLS -->
                <div class="pagination-bar">
                    <span class="page-info">Showing Page <?php echo $page; ?> of <?php echo $total_pages; ?> (<?php echo $filtered_total; ?> total users)</span>
                    <div style="display:flex; gap:10px;">
                        <?php if ($page > 1): ?>
                            <a href="?filter=<?php echo urlencode($filter); ?>&admin_search=<?php echo urlencode($search); ?>&page=<?php echo $page - 1; ?>" class="page-link">&larr; Prev</a>
                        <?php endif; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="?filter=<?php echo urlencode($filter); ?>&admin_search=<?php echo urlencode($search); ?>&page=<?php echo $page + 1; ?>" class="page-link">Next &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            document.getElementById('clock').innerText = now.toLocaleTimeString('en-IN', { 
                timeZone: 'Asia/Kolkata', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true 
            });
        }
        setInterval(updateClock, 1000); 
        updateClock();

        document.querySelectorAll('.toggle-row input').forEach(radio => {
            radio.addEventListener('change', function() {
                const labels = this.parentElement.querySelectorAll('label');
                labels.forEach(l => {
                    l.style.background = 'transparent';
                    l.style.color = 'var(--text-dim)';
                });
                
                const activeLabel = this.parentElement.querySelector(`label[for="${this.id}"]`);
                if (activeLabel) {
                    activeLabel.style.background = 'var(--brand)';
                    activeLabel.style.color = '#000';
                }
            });
        });
    </script>
</body>
</html>
<?php
if (isset($stmt_all) && $stmt_all) {
    mysqli_stmt_close($stmt_all);
}
mysqli_close($conn);
?>