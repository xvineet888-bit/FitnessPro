<?php
if(!defined('FP_CORE') || !fpMe())exit;
function clubAvatar($r){
    $name=trim($r['username']);
    $initial=preg_match('/^./u',$name,$m)?strtoupper($m[0]):'?';
    $pic=$r['profile_pic']??'';
    return '<span class="club-face" aria-hidden="true">'.fpH($initial).($pic && $pic!=='default.png'?'<img alt="" src="avatar.php?file='.rawurlencode($pic).'" onerror="this.remove()">':'').'</span>';
}
function clubStart($tab){
    $me=fpMe();
    $visible='u.is_banned=0 AND '.fpVisible('u.id');
    $unread=fpOne("SELECT COUNT(*) n FROM fp_notifications n JOIN users u ON u.id=n.actor WHERE n.uid=? AND n.seen=0 AND $visible",$me)['n'];
    $title=['photos'=>'Progress photos','feed'=>'Achievements','following'=>'Following','mine'=>'My milestones','news'=>'Notifications','report'=>'Report a member','queue'=>'Reports & feedback','blocked'=>'Blocked members'];
    $tools=$tab==='queue';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=fpH($title[$tab])?> | FitnessPro</title>
<link rel="stylesheet" href="cinematic-ui.css"><link rel="stylesheet" href="fp-ui.css?v=2"><link rel="stylesheet" href="community-layout.css?v=1"><script defer src="fp-ui.js?v=24"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace club"><nav class="fp-nav" aria-label="FitnessPro">
<a href="dashboard.php" class="fp-dashboard-return">← Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a>
<div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php" aria-current="page">Community</a></div>
<a class="fp-account" href="profile.php">Profile</a></nav>
<div class="club-wrap">
<?php if($tab==='mine'):?><main class="fp-room"><h1>My milestones</h1><?php return; endif;?>
<header class="club-cover"><small><?=$tools?'ADMINISTRATION':'FITNESSPRO / MEMBERS'?></small>
<h1><?=$tools?'Member support':'Community'?></h1>
<div><a href="<?=$tools?'admin.php':'roster.php'?>"><?=$tools?'Admin panel':'Find members'?> ↗</a><a href="<?=$tools?'community.php':'inbox.php'?>"><?=$tools?'Community':'Messages'?></a></div></header>
<nav class="club-tabs" aria-label="Community">
<?php foreach(['photos','feed','following','news'] as $key):?>
<a href="<?=$key==='photos'?'community.php':'hub.php?tab='.$key?>" <?=$key===$tab?'aria-current="page"':''?>><?=$title[$key]?><?php if($key==='news'):?> <b data-fp-news aria-live="polite" <?=$unread?'':'hidden'?>><?=(int)$unread?></b><?php endif;?></a>
<?php endforeach;?></nav>
<div class="club-grid">
<aside class="club-side">
<section class="club-tools"><h2><?=$tools?'Administration':'Quick links'?></h2>
<?php if($tools):?><a href="admin.php">Manage members ↗</a><?php else:?><a href="gallery.php">My photos ↗</a><a href="leaderboard.php">Leaderboard ↗</a><a href="hub.php?tab=blocked">Blocked members ↗</a><?php endif;?>
<a href="contact.php">Send feedback ↗</a>
<?php if($_SESSION['role']==='admin'&&!$tools):?><a href="hub.php?tab=queue">Reports & feedback ↗</a><?php endif;?></section></aside>
<main class="fp-room">
<?php if(!in_array($tab,['following','blocked','report'],true)):?><div class="club-title"><h2><?=$title[$tab]?></h2><?php if($tab==='photos'):?><a href="gallery.php">+ Add photo</a><?php endif;?></div><?php endif;?>
<?php }
function clubEnd(){if(($GLOBALS['tab']??'')==='mine'){echo '</main></div></body></html>';return;}echo '</main></div></div></body></html>';}
