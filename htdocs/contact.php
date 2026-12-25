<?php
require_once __DIR__ . "/security_session.php";
require_once __DIR__.'/config.php';
$status='';
if($mutation){
    $email=fpPost('email');$body=fpPost('body');$category=fpPost('category');
    if(($_SESSION['ticket_next']??0)>time())$status='Please wait one minute between submissions.';
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||!in_array($category,['Support','Feedback','Bug'],true)||!$body||strlen($body)>4000)$status='Check your email and message.';
    else{
        fpQ('INSERT INTO fp_tickets(uid,email,category,body) VALUES(?,?,?,?)',fpMe(),$email,$category,$body);
        $_SESSION['ticket_next']=time()+60;$_SESSION['ticket_ok']=true;header('Location: contact.php',true,303);exit;
    }
}
if(!empty($_SESSION['ticket_ok'])){$status='Your message was saved for the admin team.';unset($_SESSION['ticket_ok']);}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Contact Support | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { margin: 0; background: #151815; color: white; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #202520; padding: 40px; border-radius: 20px; width: 100%; max-width: 500px; text-align: center; border: 1px solid rgba(255,255,255,0.1); }
        h1 { color: #b9f34b; margin-bottom: 10px; }
        p { color: #a9b3a8; margin-bottom: 30px; }
        .input-group { text-align: left; margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input, textarea { width: 100%; padding: 12px; background: #151815; border: 1px solid #394239; border-radius: 10px; color: white; }
        button { background: #b9f34b; color: #151815; border: none; padding: 15px 30px; border-radius: 10px; font-weight: bold; width: 100%; cursor: pointer; transition: 0.3s; }
        button:hover { background: white; }
        .back { display: block; margin-top: 20px; color: #9ca89b; text-decoration: none; }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-contact">
    <nav class="fp-public-nav" aria-label="Public navigation"><a class="fp-brand" href="index.php">FITNESS<span>PRO</span></a><a href="index.php">Back to home</a></nav>
    <div class="card">
        <h1>Contact Us</h1>
        <p>Need help with your account? Send us a message.</p>
        <p role="status"><?=fpH($status)?></p><form method="post"><?=fpToken()?><label>Topic<select name="category" class="fp-chip"><option>Support</option><option>Feedback</option><option>Bug</option></select></label><div class="input-group"><label>Email</label><input type="email" name="email" maxlength="254" required></div>
            <div class="input-group"><label>Message</label><textarea name="body" maxlength="1000" rows="4" required></textarea></div>
            <button type="submit">Send Message</button>
        </form>
        <a href="index.php" class="back">&larr; Back to Home</a>
    </div>
</body>
</html>
