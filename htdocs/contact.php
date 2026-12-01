<?php
require_once __DIR__ . "/security_session.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Support | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { margin: 0; background: #0f172a; color: white; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #1e293b; padding: 40px; border-radius: 20px; width: 100%; max-width: 500px; text-align: center; border: 1px solid rgba(255,255,255,0.1); }
        h1 { color: #00d2ff; margin-bottom: 10px; }
        p { color: #94a3b8; margin-bottom: 30px; }
        .input-group { text-align: left; margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input, textarea { width: 100%; padding: 12px; background: #0f172a; border: 1px solid #334155; border-radius: 10px; color: white; }
        button { background: #00d2ff; color: #0f172a; border: none; padding: 15px 30px; border-radius: 10px; font-weight: bold; width: 100%; cursor: pointer; transition: 0.3s; }
        button:hover { background: white; }
        .back { display: block; margin-top: 20px; color: #64748b; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Contact Us</h1>
        <p>Need help with your account? Send us a message.</p>
        <form onsubmit="alert('Message Sent! We will get back to you soon.'); return false;">
            <div class="input-group"><label>Email</label><input type="email" required></div>
            <div class="input-group"><label>Message</label><textarea rows="4" required></textarea></div>
            <button type="submit">Send Message</button>
        </form>
        <a href="index.php" class="back">&larr; Back to Home</a>
    </div>
</body>
</html>