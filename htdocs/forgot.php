<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/fp-account-checks.php';
header('Cache-Control: no-store');
$me=fpMe();$error='';$code='';
if($mutation){
    $_SESSION['reset_times']=array_values(array_filter($_SESSION['reset_times']??[],fn($t)=>$t>time()-300));
    if(count($_SESSION['reset_times'])>=6){http_response_code(429);exit('Try again in five minutes.');}
    $_SESSION['reset_times'][]=time();
    $pass=is_string($_POST['pass']??null)?$_POST['pass']:'';
    if($me){
        if(password_verify($pass,fpOne('SELECT password FROM users WHERE id=?',$me)['password']))$code=fpIssueCode($me);
        else $error='Check your current password.';
    }elseif(!fpPasswordLengthOK($pass) || $pass!==($_POST['again']??null)){
        $error='Use matching passwords of 12–72 bytes.';
    }else{
        try{
            if(!$conn->begin_transaction())throw new RuntimeException();
            $r=fpOne('SELECT u.id,u.password,p.recovery,p.secret_version,(p.expires>NOW()) AS valid_now FROM users u JOIN fp_preferences p ON p.uid=u.id WHERE u.username=? AND u.is_banned=0 AND p.expires>NOW() FOR UPDATE',fpPost('username'));
            if(!fpCanResetPassword($r,fpPost('code')))throw new RuntimeException();
            if(fpQ('UPDATE users SET password=? WHERE id=?',password_hash($pass,PASSWORD_DEFAULT),$r['id'])->affected_rows!==1)throw new RuntimeException();
            if(fpQ('UPDATE fp_preferences SET recovery=NULL,expires=NULL,secret_version=NULL WHERE uid=?',$r['id'])->affected_rows!==1)throw new RuntimeException();
            if(!$conn->commit())throw new RuntimeException();
            session_regenerate_id(true);
            header('Location: login.php?reset=1',true,303);exit;
        }catch(Throwable $e){$conn->rollback();$error='Reset failed. Check the username and unexpired code.';}
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Account recovery | FitnessPro</title><link rel="stylesheet" href="fp-ui.css"><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-finish-recovery" style="background:#101010;color:white;font-family:system-ui"><main class="fp-room"><section><h1><?=$me?'Recovery code':'Reset password'?></h1>
<?php if($code):?><p>Save this single-use code in your password manager now. It expires in 30 days or when your password changes.</p><code style="user-select:all"><?=fpH($code)?></code>
<?php else:?><p role="status"><?=fpH($error)?></p>
<form method="post"><?=fpToken()?>
<?php if($me):?><p>Creating a new code cancels your previous code. Keep it private.</p><label>Current password<input required type="password" name="pass" autocomplete="current-password"></label>
<?php else:?><p>Use your saved code. If you don’t have one, contact support for identity verification.</p><label>Username<input name="username" required autocomplete="username"></label><label>Recovery code<input name="code" required autocomplete="one-time-code"></label><label>New password<input type="password" minlength="12" maxlength="72" name="pass" required autocomplete="new-password"></label><label>Confirm password<input type="password" name="again" required autocomplete="new-password"></label>
<?php endif;?><button class="fp-chip"><?=$me?'Generate code':'Reset password'?></button></form><?php endif;?>
<p><a href="<?=$me?'settings':'login'?>.php">Go back</a> · <a href="contact.php">Support</a></p></section></main></body></html>
