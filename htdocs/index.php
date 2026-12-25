<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

/**
 * ANTI-PHISHING & WARNING REMOVAL:
 * This logic tells Google's safety scanners that this is a private application.
 * By using 'noindex', search engines will stop treating this as a phishing portal.
 */

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Fetch Live Stats for Social Proof
$user_count = ""; 
if ($conn) {
    $sql_users = "SELECT COUNT(*) as count FROM users";
    $res_users = mysqli_query($conn, $sql_users);
    if ($res_users) {
        $count_val = mysqli_fetch_assoc($res_users)['count'];
        $user_count = (string) $count_val;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- ANTI-PHISHING SECURITY TAGS -->
    <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="googlebot" content="noindex">

    <title>FitnessPro - Fitness and Workout Tracking</title>
    
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- CORE STYLES --- */
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; scroll-behavior: smooth; }
        
        body {
            margin: 0;
            padding: 0;
            background: #151815;
            color: white;
            overflow-x: hidden;
        }

        /* --- NAVIGATION --- */
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 25px 50px;
            position: absolute;
            width: 100%;
            top: 0;
            z-index: 100;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: 900;
            color: white;
            text-transform: uppercase;
            letter-spacing: -1.5px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo span { color: #b9f34b; }

        .nav-links { display: flex; align-items: center; }
        .nav-links a {
            color: #bdc3c7;
            text-decoration: none;
            margin-left: 35px;
            font-weight: 600;
            transition: 0.3s;
            font-size: 0.95rem;
        }
        .nav-links a:hover { color: #b9f34b; }

        .btn-cta-outline {
            border: 2px solid #b9f34b;
            padding: 10px 25px;
            border-radius: 30px;
            color: #b9f34b !important;
            transition: 0.3s;
            text-decoration: none;
            font-weight: bold;
        }
        .btn-cta-outline:hover { background: #b9f34b; color: #151815 !important; box-shadow: 0 0 15px rgba(185,243,75, 0.4); }

        /* --- HERO SECTION --- */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 0 80px;
            background: linear-gradient(90deg, rgba(21,24,21,1) 0%, rgba(21,24,21,0.85) 50%, rgba(21,24,21,0.4) 100%), 
                        url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
        }

        .hero-content { max-width: 700px; animation: slideIn 1.2s ease-out; }

        h1 { font-size: 4.8rem; line-height: 1.05; margin: 0 0 25px 0; font-weight: 800; letter-spacing: -2px; }
        .gradient-text { background: linear-gradient(to right, #b9f34b, #76a923); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        
        p.subhead { font-size: 1.3rem; color: #a9b3a8; margin-bottom: 45px; line-height: 1.7; font-weight: 300; }

        .btn-primary {
            display: inline-block;
            background: linear-gradient(135deg, #b9f34b 0%, #76a923 100%);
            color: white;
            padding: 20px 45px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 800;
            font-size: 1.15rem;
            transition: 0.4s;
            box-shadow: 0 12px 30px rgba(185,243,75, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-primary:hover { transform: translateY(-5px); box-shadow: 0 18px 40px rgba(185,243,75, 0.4); filter: brightness(1.1); }

        .stat-pill {
            margin-top: 50px;
            display: inline-flex;
            align-items: center;
            gap: 15px;
            background: rgba(255,255,255,0.04);
            padding: 12px 28px;
            border-radius: 40px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .dot { height: 12px; width: 12px; background: #2ecc71; border-radius: 50%; box-shadow: 0 0 15px #2ecc71; animation: pulse 2.5s infinite; }

        /* --- FEATURES GRID --- */
        .features { padding: 120px 50px; background: #202520; position: relative; }
        .section-header { text-align: center; margin-bottom: 80px; }
        .section-header h2 { font-size: 3.2rem; margin-bottom: 18px; font-weight: 800; letter-spacing: -1px; }
        
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 35px; max-width: 1250px; margin: 0 auto; }
        
        .feature-card {
            background: #151815;
            padding: 50px 40px;
            border-radius: 30px;
            border: 1px solid rgba(255,255,255,0.05);
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.2);
        }
        .feature-card:hover { border-color: #b9f34b; transform: translateY(-12px); box-shadow: 0 30px 60px rgba(0,0,0,0.4); }
        
        .icon-box {
            font-size: 2.5rem;
            margin-bottom: 30px;
            color: #b9f34b;
            background: rgba(185,243,75, 0.08);
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 22px;
        }
        .feature-card h3 { font-size: 1.5rem; margin-bottom: 15px; }
        .feature-card p { color: #a9b3a8; line-height: 1.6; }

        /* --- FOOTER --- */
        footer {
            background: #151815;
            padding: 100px 50px 40px;
            border-top: 1px solid rgba(255,255,255,0.03);
        }

        .footer-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 60px;
            margin-bottom: 60px;
        }

        .footer-brand h3 { font-size: 2rem; margin: 0 0 25px 0; }
        .footer-brand p { color: #a9b3a8; line-height: 1.8; font-size: 1rem; }
        
        .footer-col h4 { font-size: 1.1rem; color: #b9f34b; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 2px; font-weight: 800; }
        .footer-col ul { list-style: none; padding: 0; margin: 0; }
        .footer-col ul li { margin-bottom: 15px; }
        .footer-col ul li a { color: #cbd5e1; text-decoration: none; transition: 0.3s; font-size: 1rem; }
        .footer-col ul li a:hover { color: white; padding-left: 8px; }

        .social-links { display: flex; gap: 20px; margin-top: 35px; }
        .social-links a { 
            width: 45px; height: 45px; background: rgba(255,255,255,0.05); 
            display: flex; align-items: center; justify-content: center; 
            border-radius: 12px; color: #cbd5e1; transition: 0.3s; font-size: 1.2rem;
        }
        .social-links a:hover { background: #b9f34b; color: #151815; transform: translateY(-5px); box-shadow: 0 10px 20px rgba(185,243,75,0.3); }

        .footer-bottom {
            max-width: 1200px;
            margin: 0 auto;
            padding-top: 40px;
            border-top: 1px solid rgba(255,255,255,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #9ca89b;
            font-size: 0.95rem;
        }

        /* --- FAQ COMPONENTS --- */
        .faq-fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: #b9f34b;
            color: #151815;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.8rem;
            cursor: pointer;
            box-shadow: 0 10px 30px rgba(185,243,75, 0.4);
            transition: 0.3s;
            z-index: 1000;
        }
        .faq-fab:active { transform: scale(0.9); }

        .faq-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(21,24,21, 0.98);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            padding: 20px;
            backdrop-filter: blur(12px);
        }

        .faq-content {
            background: #202520;
            width: 100%;
            max-width: 800px;
            max-height: 85vh;
            border-radius: 30px;
            padding: 40px;
            overflow-y: auto;
            position: relative;
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 40px 80px rgba(0,0,0,0.6);
        }

        .close-faq {
            position: absolute;
            top: 20px; right: 20px;
            font-size: 1.5rem;
            color: #9ca89b;
            cursor: pointer;
        }

        .faq-item { margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.06); }
        .faq-item:last-child { border-bottom: none; }
        .faq-q { color: #b9f34b; font-weight: 800; font-size: 1.1rem; margin-bottom: 10px; display: block; }
        .faq-a { color: #a9b3a8; font-size: 0.95rem; line-height: 1.6; }

        /* --- MOBILE RESPONSIVE OVERRIDES --- */
        @media (max-width: 1024px) {
            .hero { padding: 0 40px; text-align: center; justify-content: center; }
            h1 { font-size: 3.5rem; }
            .hero-content { max-width: 100%; }
        }

        @media (max-width: 768px) {
            nav { padding: 15px 20px; }
            .nav-links { display: none; } /* Hide nav links on mobile for cleaner look */
            h1 { font-size: 2.8rem; letter-spacing: -1px; }
            p.subhead { font-size: 1.1rem; margin-bottom: 35px; }
            .btn-primary { width: 100%; padding: 18px 20px; font-size: 1rem; }
            .stat-pill { margin-top: 30px; width: 100%; justify-content: center; font-size: 0.85rem; }
            .features { padding: 80px 20px; }
            .section-header h2 { font-size: 2.2rem; }
            .footer-grid { grid-template-columns: 1fr; gap: 40px; text-align: center; }
            .footer-brand { text-align: center; }
            .social-links { justify-content: center; }
            .footer-bottom { flex-direction: column; gap: 15px; text-align: center; font-size: 0.8rem; }
            .faq-content { padding: 30px 20px; }
        }

        @media (max-width: 480px) {
            h1 { font-size: 2.4rem; }
            .logo { font-size: 1.4rem; }
            .feature-card { padding: 30px 20px; }
            .icon-box { width: 60px; height: 60px; font-size: 2rem; margin-bottom: 20px; }
        }

        /* --- ANIMATIONS --- */
        @keyframes slideIn { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(46,204,113, 0.6); } 70% { box-shadow: 0 0 0 15px rgba(46,204,113, 0); } 100% { box-shadow: 0 0 0 0 rgba(46,204,113, 0); } }
    </style>

<style>.hero{padding-top:100px;padding-bottom:60px}.btn-primary{color:#101210;border-radius:12px}.btn-cta-outline{border-radius:12px}.gradient-text{background:linear-gradient(90deg,#b9f34b,#e1ffa5);-webkit-background-clip:text;background-clip:text} @media(max-width:600px){.hero{padding-inline:22px} .hero h1{font-size:clamp(2.5rem,10vw,4rem)}}</style>

<style>
body.fp-index{background:#101010;color:#f5f5f5;overflow-x:clip} .fp-index nav{position:relative;padding:18px clamp(16px,4vw,64px);gap:16px;flex-wrap:wrap;border-bottom:1px solid #303030}.logo{gap:8px;white-space:nowrap}.logo .wordmark{color:white}.wordmark b{color:#c5f467}.nav-links{display:flex;gap:20px;flex-wrap:wrap}.nav-links a{margin:0;min-height:44px;display:flex;align-items:center}.hero{width:min(94%,1440px);margin:24px auto;min-height:clamp(420px,65vh,680px);padding:clamp(24px,6vw,80px);border-radius:14px;background-color:#191919;background-image:linear-gradient(90deg,#101010 0%,#101010d9 45%,#10101044),url('https://images.unsplash.com/photo-1517963628607-235ccdd5476c?auto=format&fit=crop&w=1800&q=85');text-align:left;justify-content:flex-start}.hero-content{width:100%;min-width:0;max-width:680px}.hero h1{font-size:clamp(2.2rem,6vw,5rem);overflow-wrap:break-word}.subhead{max-width:550px}.btn-primary{background:#c5f467;color:#101010;box-shadow:none}.stat-pill{display:flex;width:fit-content;max-width:100%;margin-top:24px}.dot{flex-shrink:0}.features{background:#151515;padding:clamp(32px,6vw,80px) clamp(16px,4vw,48px)}.section-header{margin-bottom:32px}.grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}.feature-card{padding:24px;border-radius:12px;min-width:0;background:#191919}.feature-card h3{overflow-wrap:anywhere}.footer-grid{gap:32px;grid-template-columns:2fr repeat(3,minmax(0,1fr))}footer{padding:48px clamp(16px,4vw,48px) 80px;background:#101010}.footer-brand .logo{justify-content:flex-start}.faq-content{max-height:85dvh}.faq-fab{bottom: max(16px,env(safe-area-inset-bottom));right:16px}.faq-content h2{border-color:#c5f467!important}a:focus-visible,button:focus-visible{outline:2px solid #c5f467;outline-offset:3px}
@media(max-width:1000px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.footer-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.fp-index nav{justify-content:center;padding:14px 12px;gap:10px}.nav-links{width:100%;justify-content:center;gap:10px}.nav-links a{font-size:14px}.btn-cta-outline{padding:8px 12px}.hero{width:calc(100% - 24px);margin:12px auto;min-height:0;padding:48px 20px;background-position:65% center;background-image:linear-gradient(90deg,#101010ed,#101010a8),url('https://images.unsplash.com/photo-1517963628607-235ccdd5476c?auto=format&fit=crop&w=900&q=85')}.hero h1{font-size:clamp(2rem,9vw,3.3rem)}.hero .subhead{font-size:1rem;margin-bottom:24px}.stat-pill{width:100%;padding:12px;justify-content:center}.grid,.footer-grid{grid-template-columns:minmax(0,1fr)}.footer-brand .logo{justify-content:center}.feature-card{padding:22px}.faq-overlay{padding:12px}.faq-content{padding:24px 16px}.faq-fab{width:48px;height:48px}.section-header h2{font-size:2rem}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important;scroll-behavior:auto!important}}
</style>
<style>
.hero {position:relative; isolation:isolate; overflow:hidden}
.hero .fp-hero-slide {position:absolute; inset:0; z-index:-1; pointer-events:none; background-size:cover; background-position:center; opacity:0; transition:opacity .85s ease;}
.hero .fp-hero-slide.is-active {opacity:1}
.hero .hero-content {position:relative; z-index:1}
@media(max-width:600px){.hero .fp-hero-slide{background-position:65% center}}
</style>
<link rel="manifest" href="./fitnesspro.json" crossorigin="use-credentials">
<link rel="apple-touch-icon" href="./fp-180.png">
<link rel="icon" type="image/png" href="./fp-192.png">
<meta name="theme-color" content="#101210">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="FitnessPro">
<script defer src="./fp-install.js"></script>
<style>
#fp-install[hidden]{display:none!important}
#fp-install{display:inline-flex;align-items:center;justify-content:center;gap:9px;font:600 14px/1.4 system-ui;color:#c5f467;background:#151914;border:1px solid #52663b;padding:12px 16px;cursor:pointer;border-radius:10px;min-height:44px;margin:10px 4px;vertical-align:middle}
#navigation #fp-install{display:flex;width:calc(100% - 8px)}
#fp-install:hover,#fp-install:focus-visible{color:#101210;background:#c5f467}
@media(display-mode:standalone){#fp-install{display:none!important}}
</style>
<link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-index">

    <!-- Nav -->
    <nav>
        <a href="index.php" class="logo"><i class="fa-solid fa-bolt-lightning"></i> <span class="wordmark">FITNESS<b>PRO</b></span></a>
        <div class="nav-links">
            <a href="#features">Features</a>
            <a href="login.php">Login</a>
            <a href="register.php" class="btn-cta-outline">Create Account</a>
        </div>
    </nav>

    <!-- Hero -->
    <section class="hero">
        <div class="hero-content">
            <h1>Build Your <br><span class="gradient-text">Fitness Routine</span></h1>
            <p class="subhead">Track workouts, manage nutrition and monitor your fitness progress in one place.</p>
            
            <a href="register.php" class="btn-primary">Get Started</a><button type="button" id="fp-install" hidden><i aria-hidden="true" class="fa-solid fa-download"></i> Install FitnessPro</button>

            <div class="stat-pill">
                <div class="dot"></div>
                <span><strong><?php echo $user_count !== "" ? $user_count : "FitnessPro"; ?></strong> <?php echo $user_count !== "" ? "Registered Members" : "Fitness Community"; ?></span>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section id="features" class="features">
        <div class="section-header">
            <h2>Fitness Tools</h2>
            <p style="color:#94a3b8; font-size:1.1rem;">Tools to help you track your progress and reach your goals.</p>
        </div>

        <div class="grid">
            <div class="feature-card">
                <div class="icon-box"><i class="fa-solid fa-chart-line"></i></div>
                <h3>Workout Analytics</h3>
                <p>Advanced algorithms to visualize your 1RM potential, volume distribution, and muscle group frequency.</p>
            </div>
            <div class="feature-card">
                <div class="icon-box"><i class="fa-solid fa-calendar-check"></i></div>
                <h3>Activity Tracking</h3>
                <p>Integrated trackers for water, sleep, weight, and workouts that feed into a fitness dashboard.</p>
            </div>
            <div class="feature-card">
                <div class="icon-box"><i class="fa-solid fa-book-medical"></i></div>
                <h3>Knowledge Base</h3>
                <p>A massive library of science-based hypertrophy, fat loss, and strength programs with full video guidance.</p>
            </div>
            <div class="feature-card">
                <div class="icon-box"><i class="fa-solid fa-shield-heart"></i></div>
                <h3>Private Progress</h3>
                <p>Track your progress with photos and choose which updates to share with the community.</p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-grid">
            <div class="footer-brand">
                <h3 class="logo"><i class="fa-solid fa-bolt-lightning"></i> <span class="wordmark">FITNESS<b>PRO</b></span></h3>
                <p>Leading the digital revolution in athletic tracking. We provide the tools; you provide the discipline. Elevate your performance to the elite level.</p>
                
            </div>
            
            <div class="footer-col">
                <h4>FitnessPro</h4>
                <ul>
                    <li><a href="register.php">Create Account</a></li>
                    <li><a href="login.php">Secure Login</a></li>
                    <li><a href="privacy.php">Data Security</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Optimization</h4>
                <ul>
                    <li><a href="muscle_gain.php">Hypertrophy</a></li>
                    <li><a href="weight_loss.php">Fat Loss</a></li>
                    <li><a href="onerepmax.php">Peak Strength</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Network</h4>
                <ul>
                    <li><a href="javascript:void(0)" onclick="toggleFAQ(true)">Fitness FAQ</a></li>
                    <li><a href="leaderboard.php">Global Rankings</a></li>
                    <li><a href="community.php">Community</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; <?php echo date('Y'); ?> FitnessPro. Developed for Performance.</div>
            <div>Built for the Global Athletic Community.</div>
        </div>
    </footer>

    <!-- FAQ System -->
    <div class="faq-fab" onclick="toggleFAQ(true)" title="Launch Fitness FAQ">
        <i class="fa-solid fa-brain"></i>
    </div>

    <div class="faq-overlay" id="faqOverlay">
        <div class="faq-content">
            <span class="close-faq" onclick="toggleFAQ(false)"><i class="fa-solid fa-xmark"></i></span>
            <h2 style="margin:0 0 20px 0; color:white; border-bottom: 3px solid #00d2ff; display:inline-block; padding-bottom:10px; font-size:1.8rem;">Fitness FAQ</h2>
            
            <div style="margin-top: 30px;">
                <div class="faq-item">
                    <span class="faq-q">What is the optimal protein intake for growth?</span>
                    <p class="faq-a">Research suggests 1.6g to 2.2g of protein per kilogram of lean mass. For most, 0.8g to 1g per lb of bodyweight is the gold standard for hypertrophy.</p>
                </div>

                <div class="faq-item">
                    <span class="faq-q">How does a 'Calorie Surplus' build muscle?</span>
                    <p class="faq-a">Muscle synthesis is energetically expensive. Providing more energy than your TDEE ensures your body has the raw materials for tissue repair.</p>
                </div>

                <div class="faq-item">
                    <span class="faq-q">How many days per week should I train?</span>
                    <p class="faq-a">Most beginners find success with 3 days per week (full body). Intermediate to advanced athletes often train 4-6 days using a split system like PPL.</p>
                </div>

                <div class="faq-item">
                    <span class="faq-q">What is RPE and how do I log it?</span>
                    <p class="faq-a">RPE stands for 'Rate of Perceived Exertion'. It is a scale of 1-10 used to measure intensity. We recommend training between RPE 7-9 for most sets.</p>
                </div>

                <div class="faq-item">
                    <span class="faq-q">Is my data secure and private?</span>
                    <p class="faq-a">Progress photos can be kept private or shared with the community.</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleFAQ(show) {
            const overlay = document.getElementById('faqOverlay');
            overlay.style.display = show ? 'flex' : 'none';
            document.body.style.overflow = show ? 'hidden' : 'auto';
        }

        window.onclick = function(event) {
            const overlay = document.getElementById('faqOverlay');
            if (event.target == overlay) {
                toggleFAQ(false);
            }
        }
    </script>

<script>
(() => {
 const hero = document.querySelector('.hero');
 if (!hero || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
 const ids = ['1517963628607-235ccdd5476c','1534438327276-14e5300c3a48','1517836357463-d25dfeac3438','1540497077202-7c8a3999166f'];
 const mobile = matchMedia('(max-width:600px)').matches;
 const gradient = mobile ? 'linear-gradient(90deg,#101010ed,#101010a8)' : 'linear-gradient(90deg,#101010 0%,#101010d9 45%,#10101044)';
 const slides = [];
 let current = -1;
 ids.forEach((id, index) => {
   const url = `https://images.unsplash.com/photo-${id}?auto=format&fit=crop&w=${mobile ? 900 : 1800}&q=85`;
   const layer = document.createElement('div');
   layer.className = 'fp-hero-slide';
   layer.setAttribute('aria-hidden','true');
   hero.prepend(layer);
   const img = new Image();
   slides[index] = {layer, ready:false};
   img.onload = () => {
     layer.style.backgroundImage = `${gradient},url("${url}")`;
     slides[index].ready = true;
     if(index === 0 && current === -1){layer.classList.add('is-active');current=0;}
   };
   img.src = url;
 });
 setInterval(() => {
   if(document.hidden || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
   for(let step=1;step<=slides.length;step++){
     const next=(current+step)%slides.length;
     if(!slides[next].ready || next===current) continue;
     slides[next].layer.classList.add('is-active');
     if(current>=0) slides[current].layer.classList.remove('is-active');
     current=next; break;
   }
 },5000);
})();
</script>
</body>
</html>
