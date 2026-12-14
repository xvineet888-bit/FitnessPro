<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * 1. IDENTITY & ACCESS CONTROL
 */
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
date_default_timezone_set('Asia/Kolkata');

if (!isset($_GET['id'])) {
    header("Location: roster.php");
    exit();
}

$target_id = (int)$_GET['id'];
if ($target_id == $user_id) { header("Location: dashboard.php"); exit(); }

/**
 * 2. AJAX ENDPOINTS (THE REAL-TIME ENGINE)
 */

// A. FETCH MESSAGES (JSON)
if (isset($_GET['action']) && $_GET['action'] === 'fetch') {
    $history = mysqli_query($conn, "SELECT * FROM messages 
                                    WHERE (sender_id = '$user_id' AND receiver_id = '$target_id') 
                                    OR (sender_id = '$target_id' AND receiver_id = '$user_id') 
                                    ORDER BY created_at ASC");
    
    $messages = [];
    while ($m = mysqli_fetch_assoc($history)) {
        $messages[] = [
            'id' => $m['id'],
            'side' => ($m['sender_id'] == $user_id) ? 'out' : 'in',
            'text' => htmlspecialchars($m['message']),
            'time' => date('H:i', strtotime($m['created_at']))
        ];
    }
    
    // Mark incoming as read
    mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = '$target_id' AND receiver_id = '$user_id'");
    
    header('Content-Type: application/json');
    echo json_encode($messages);
    exit();
}

// B. SEND MESSAGE (AJAX POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_send'])) {
    $signal = mysqli_real_escape_string($conn, $_POST['message']);
    if (!empty(trim($signal))) {
        $res = mysqli_query($conn, "INSERT INTO messages (sender_id, receiver_id, message) VALUES ('$user_id', '$target_id', '$signal')");
        echo $res ? "success" : "error";
    }
    exit();
}

/**
 * 3. INITIAL DATA LOAD (FOR PAGE UI)
 */
$target = mysqli_fetch_assoc(mysqli_query($conn, "SELECT username, profile_pic, last_seen FROM users WHERE id = '$target_id' AND is_banned = 0"));
if (!$target) { die("Conversation unavailable."); }

function isLive($ts) { return (strtotime($ts) > strtotime("-3 minutes")); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Messages | <?php echo $target['username']; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --brand: #b9f34b; 
            --bg: #101210; 
            --card: rgba(27,32,27, 0.98); 
            --border: rgba(255,255,255, 0.08); 
            --text-dim: #9ca89b;
        }
        
        * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        
        /* FIXED VIEWPORT STRATEGY 
           This prevents the body from scrolling and lets flexbox handle the keyboard resize
        */
        html, body { 
            height: 100%; 
            width: 100%; 
            overflow: hidden; 
            margin: 0; 
            padding: 0;
            background: var(--bg);
        }

        body {
            display: flex;
            flex-direction: column;
            color: white;
        }

        /* HEADER - FIXED TOP */
        .header { 
            flex: 0 0 auto;
            background: var(--card); 
            padding: 12px 18px; 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            border-bottom: 1px solid var(--border); 
            z-index: 100;
            backdrop-filter: blur(10px);
        }
        .t-pic { width: 40px; height: 40px; border-radius: 10px; border: 2px solid var(--brand); object-fit: cover; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 5px; }

        /* MESSAGE STREAM - FLEX FILL */
        #stream { 
            flex: 1 1 auto; 
            overflow-y: auto; 
            padding: 20px 15px; 
            display: flex; 
            flex-direction: column; 
            gap: 12px; 
            background: radial-gradient(circle at center, #151815 0%, #101210 100%);
            -webkit-overflow-scrolling: touch; /* Smooth scroll on iOS */
        }
        
        .msg { 
            max-width: 85%; 
            padding: 10px 14px; 
            border-radius: 16px; 
            font-size: 0.95rem; 
            line-height: 1.4; 
            position: relative;
            word-wrap: break-word;
        }

        .out { align-self: flex-end; background: var(--brand); color: #000; font-weight: 600; border-bottom-right-radius: 2px; }
        .in { align-self: flex-start; background: #202520; border-bottom-left-radius: 2px; border: 1px solid var(--border); }
        
        .time { font-size: 0.65rem; opacity: 0.5; display: block; margin-top: 4px; }
        .out .time { text-align: right; color: rgba(0,0,0,0.5); }

        /* INPUT DOCK - FIXED BOTTOM */
        .dock { 
            flex: 0 0 auto;
            padding: 12px 15px; 
            padding-bottom: calc(12px + env(safe-area-inset-bottom)); /* Dynamic padding for iPhones */
            background: var(--card); 
            border-top: 1px solid var(--border); 
            display: flex; 
            gap: 10px; 
            z-index: 100;
        }

        .input-wrap {
            flex: 1;
            position: relative;
        }

        .input { 
            width: 100%;
            background: #000; 
            border: 1px solid var(--border); 
            border-radius: 24px; 
            padding: 12px 18px; 
            color: white; 
            outline: none; 
            font-size: 16px; /* Prevents auto-zoom on iPhone focus */
            transition: 0.2s;
        }
        .input:focus { border-color: var(--brand); }

        .btn-send { 
            background: var(--brand); 
            color: #000; 
            border: none; 
            border-radius: 50%; 
            width: 45px; 
            height: 45px; 
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer; 
            transition: 0.2s;
            flex-shrink: 0;
        }
        .btn-send:active { transform: scale(0.9); }

        /* SCROLLBAR */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
</head>
<body class="fp-cinema fp-nexus_sync">
    <div class="header">
        <a href="inbox.php" style="color:white; text-decoration:none; padding: 5px;"><i class="fa-solid fa-chevron-left"></i></a>
        <img src="avatar.php?file=<?php echo ($target['profile_pic'] ? $target['profile_pic'] : 'default.png'); ?>" class="t-pic" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png'">
        <div style="flex:1;">
            <div style="font-weight:700; font-size: 0.95rem;"><?php echo htmlspecialchars($target['username']); ?></div>
            <div style="font-size:0.6rem; color:<?php echo isLive($target['last_seen']) ? '#2ecc71' : '#64748b'; ?>; text-transform:uppercase; font-weight:900; letter-spacing: 0.5px;">
                <span class="status-dot" style="background: currentColor;"></span>
                <?php echo isLive($target['last_seen']) ? 'ONLINE' : 'OFFLINE'; ?>
            </div>
        </div>
    </div>

    <div id="stream">
        <!-- AI handles message rendering -->
    </div>

    <form class="dock" id="signal-form">
        <div class="input-wrap">
            <input type="text" id="msg-input" class="input" placeholder="Write a message..." required autocomplete="off">
        </div>
        <button type="submit" class="btn-send">
            <i class="fa-solid fa-paper-plane"></i>
        </button>
    </form>

    <script>
        const stream = document.getElementById('stream');
        const form = document.getElementById('signal-form');
        const input = document.getElementById('msg-input');
        let lastMsgCount = 0;
        let isTyping = false;

        // --- 1. FETCH LOGIC ---
        async function fetchSignals() {
            try {
                const response = await fetch(`nexus_sync.php?id=<?php echo $target_id; ?>&action=fetch`);
                const messages = await response.json();
                
                if (messages.length !== lastMsgCount) {
                    renderMessages(messages);
                    lastMsgCount = messages.length;
                    scrollToBottom();
                }
            } catch (e) {
                console.error("Link unstable...");
            }
        }

        // --- 2. RENDER ENGINE ---
        function renderMessages(msgs) {
            stream.innerHTML = msgs.map(m => `
                <div class="msg ${m.side}">
                    ${m.text}
                    <span class="time">${m.time}</span>
                </div>
            `).join('');
        }

        // --- 3. SEND LOGIC ---
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const msg = input.value.trim();
            if (!msg) return;

            const formData = new FormData();
            formData.append('ajax_send', '1');
            formData.append('csrf_token', '<?php echo $_SESSION['csrf_token']; ?>');
            formData.append('message', msg);

            input.value = ''; 
            
            try {
                await fetch(`nexus_sync.php?id=<?php echo $target_id; ?>`, {
                    method: 'POST',
                    body: formData
                });
                fetchSignals();
            } catch (e) {
                alert("Message could not be sent.");
            }
        });

        // --- 4. MOBILE SCROLL OPTIMIZATION ---
        function scrollToBottom() {
            // Wait for DOM update
            setTimeout(() => {
                stream.scrollTop = stream.scrollHeight;
            }, 50);
        }

        // Ensure the input area stays visible on focus
        input.addEventListener('focus', () => {
            isTyping = true;
            // Short delay to allow mobile keyboard to slide up
            setTimeout(scrollToBottom, 300);
        });

        input.addEventListener('blur', () => {
            isTyping = false;
        });

        // Start polling
        fetchSignals();
        setInterval(fetchSignals, 3000);

        // Initial scroll to bottom
        window.onload = scrollToBottom;
    </script>
</body>
</html>