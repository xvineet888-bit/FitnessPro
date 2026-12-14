<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Muscle Gain Guide</title>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- CORE STYLES --- */
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        
        body {
            margin: 0;
            background: #151815; /* Dark Slate */
            color: white;
            padding-bottom: 50px;
        }

        /* --- HERO HEADER --- */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            padding: 80px 20px;
            text-align: center;
            border-bottom: 4px solid #f39c12;
        }

        .hero h1 { font-size: 4rem; margin: 0; color: white; text-transform: uppercase; letter-spacing: 3px; font-weight: 900; }
        .hero span { color: #f39c12; }
        .hero p { font-size: 1.3rem; color: #cbd5e1; max-width: 700px; margin: 20px auto 0; font-weight: 300; }

        /* Mobile Hero Fixes */
        @media (max-width: 650px) {
            .hero { padding: 50px 15px; }
            .hero h1 { font-size: 2.2rem; letter-spacing: 1px; }
            .hero p { font-size: 1rem; }
        }

        /* --- NAVIGATION TABS --- */
        .tab-container {
            display: flex;
            justify-content: center;
            background: #202520;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 10px rgba(0,0,0,0.3);
            border-bottom: 1px solid #394239;
        }

        .tab-btn {
            padding: 20px 40px;
            background: transparent;
            border: none;
            color: #a9b3a8;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
            flex: 1; /* Stretch on mobile */
            text-align: center;
        }

        @media (max-width: 480px) {
            .tab-btn { padding: 15px 5px; font-size: 0.9rem; }
        }

        .tab-btn:hover { color: white; background: rgba(255,255,255,0.05); }
        .tab-btn.active { color: #f39c12; border-bottom: 3px solid #f39c12; background: rgba(243,156,18, 0.05); }

        /* --- SPLIT SELECTOR --- */
        .split-selector {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 40px 0;
            flex-wrap: wrap;
            padding: 0 10px;
        }

        .split-btn {
            padding: 12px 25px;
            background: #202520;
            border: 1px solid #879486;
            color: #cbd5e1;
            border-radius: 30px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 600;
            font-size: 0.95rem;
        }

        /* Stack split buttons on mobile */
        @media (max-width: 600px) {
            .split-btn { width: 100%; max-width: 320px; text-align: center; padding: 10px; font-size: 0.85rem; }
            .split-selector { gap: 10px; }
        }

        .split-btn:hover { border-color: #f39c12; color: white; }
        .split-btn.active-split { background: #f39c12; color: #151815; border-color: #f39c12; box-shadow: 0 0 15px rgba(243,156,18, 0.4); }

        /* --- CONTENT WRAPPER --- */
        .content-area {
            max-width: 1000px;
            margin: 0 auto 60px;
            padding: 0 20px;
            display: none;
            animation: fadeIn 0.4s ease-out;
        }
        .content-area.active { display: block; }

        .workout-plan { display: none; animation: fadeIn 0.4s ease-out; }
        .workout-plan.active-plan { display: block; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* --- SAFETY & FORM SECTION --- */
        .safety-box {
            background: #281111; /* Dark Red tint */
            border: 1px solid #e74c3c;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) { .safety-box { grid-template-columns: 1fr; padding: 20px; } }

        .safety-item h3 { color: #e74c3c; margin: 0 0 5px 0; display: flex; align-items: center; gap: 10px; font-size: 1.1rem; }
        .safety-item p { color: #ffcccc; font-size: 0.9rem; margin: 0; line-height: 1.5; }

        /* --- ACCORDION & CARDS --- */
        .day-card {
            background: #202520;
            margin-bottom: 20px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #394239;
            box-shadow: 0 4px 6px rgba(0,0,0,0.2);
        }

        .day-header {
            padding: 25px;
            background: linear-gradient(to right, #394239, #202520);
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            font-size: 1.3rem;
            transition: 0.3s;
        }
        @media (max-width: 480px) { .day-header { padding: 18px; font-size: 1.1rem; } }

        .day-header:hover { background: #879486; padding-left: 30px; }
        .day-header span { color: #f39c12; font-size: 0.8em; }

        .day-content { padding: 0; display: none; }
        .day-content.open { display: block; }

        /* --- EXERCISE ITEM --- */
        .exercise-item {
            display: grid;
            grid-template-columns: 120px 1fr auto;
            gap: 25px;
            background: #151815;
            padding: 20px;
            border-bottom: 1px solid #394239;
            align-items: center;
        }
        
        /* Mobile specific stacking for exercises */
        @media (max-width: 650px) { 
            .exercise-item { 
                grid-template-columns: 80px 1fr; 
                gap: 15px; 
                padding: 15px;
            } 
            .video-btn-container { 
                grid-column: 1 / -1; 
                width: 100%; 
            }
            .video-btn {
                width: 100%;
                justify-content: center;
                padding: 12px !important;
            }
            .ex-img { height: 60px !important; width: 80px !important; }
            .ex-details h3 { font-size: 1.05rem !important; }
            .ex-details p { font-size: 0.85rem !important; }
        }

        .exercise-item:last-child { border-bottom: none; }
        .exercise-item:hover { background: #202520; }

        .ex-img {
            width: 100%;
            height: 90px;
            background: #000;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #394239;
        }

        .ex-details h3 { margin: 0 0 8px 0; font-size: 1.2rem; color: white; display: flex; align-items: center; gap: 10px; }
        .ex-details p { margin: 0; color: #a9b3a8; font-size: 0.95rem; line-height: 1.4; }
        
        .sets-badge {
            display: inline-block;
            background: rgba(243,156,18, 0.1);
            color: #f39c12;
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9rem;
            margin-top: 10px;
            border: 1px solid rgba(243,156,18, 0.3);
        }

        .tag { font-size: 0.7em; padding: 2px 6px; border-radius: 4px; text-transform: uppercase; font-weight: bold; }
        .tag-heavy { background: #e74c3c; color: white; }
        .tag-volume { background: #3498db; color: white; }
        .tag-drop { background: #9b59b6; color: white; }

        /* --- VIDEO BUTTON --- */
        .video-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e74c3c;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 0.9rem;
            transition: 0.3s;
            border: 1px solid #c0392b;
        }
        .video-btn:hover { background: #c0392b; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(231,76,60, 0.3); }

        /* --- NUTRITION --- */
        .meal-card {
            background: #202520;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border-left: 6px solid #2ecc71;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        @media (max-width: 480px) { .meal-card { padding: 20px; } }

        .meal-title { font-size: 1.6rem; color: #2ecc71; margin-bottom: 20px; font-weight: bold; }
        @media (max-width: 480px) { .meal-title { font-size: 1.3rem; } }

        .food-option { background: rgba(0,0,0,0.2); padding: 15px; margin-bottom: 10px; border-radius: 8px; border: 1px solid #394239; }
        .food-option strong { display: block; margin-bottom: 5px; color: white; font-size: 1.1rem; }
        .food-option span { color: #a9b3a8; font-size: 0.95rem; }

        .back-btn { display: inline-block; margin-top: 40px; padding: 15px 30px; background: #394239; color: white; text-decoration: none; border-radius: 30px; font-weight: bold; margin-bottom: 40px; transition: 0.3s; border: 1px solid #879486; }
        .back-btn:hover { background: #f39c12; color: #151815; border-color: #f39c12; }
        
        .center-btn-container { text-align: center; } 
                         
                         
                         
                         
                         

    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
</head>
<body class="fp-cinema fp-workspace fp-muscle_gain"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="dashboard.php">Home</a><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="hero">
        <h1>Muscle <span>Gain</span></h1>
        <p>Training and nutrition guidance for building muscle.</p>
    </div>

    <!-- MAIN TABS -->
    <div class="tab-container">
        <button class="tab-btn active" onclick="switchTab('training')">🏋️ Training</button>
        <button class="tab-btn" onclick="switchTab('nutrition')">🥗 Nutrition</button>
    </div>

    <!-- TRAINING CONTENT -->
    <div id="training" class="content-area active">
        
        <!-- SAFETY & RULES SECTION -->
        <div class="safety-box">
            <div class="safety-item">
                <h3><i class="fa-solid fa-triangle-exclamation"></i> NO EGO LIFTING</h3>
                <p>The muscle does not know how much weight is on the bar; it only knows tension. If you swing the weight or use momentum, you are robbing the muscle of growth.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-stopwatch"></i> TEMPO MATTERS</h3>
                <p>Control the eccentric (lowering) phase for 2-3 seconds. This causes the most micro-tears needed for growth. Never drop the weight.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-arrows-left-right-to-line"></i> FULL RANGE OF MOTION</h3>
                <p>Half reps give half results. Stretch the muscle fully at the bottom and squeeze hard at the top.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-bed"></i> RECOVERY IS KEY</h3>
                <p>Muscles grow when you sleep, not when you lift. Aim for 7-9 hours of sleep and keep protein high.</p>
            </div>
        </div>

        <!-- SPLIT SELECTOR -->
        <div class="split-selector">
            <button class="split-btn active-split" onclick="switchSplit('ppl')">Push/Pull/Legs (6 Day)</button>
            <button class="split-btn" onclick="switchSplit('bro')">Pro Bro Split (5 Day)</button>
            <button class="split-btn" onclick="switchSplit('ul')">Power/Hyper (4 Day)</button>
        </div>

        <!-- 1. PPL SPLIT -->
        <div id="ppl" class="workout-plan active-plan">
            
            <!-- Push Day A -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PUSH A (Chest Focus) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Bench Press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Barbell Bench Press <span class="tag tag-heavy">Compound</span></h3><p>Retract scapula. Arch back slightly. Touch chest.</p><span class="sets-badge">5 Sets x 5 Reps (Heavy)</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=how+to+bench+press+jeff+nippard" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://www.puregym.com/media/shtduovg/incline-dumbbell-bench-press.jpg?quality=80" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Incline DB Press</h3><p>Set bench to 30 degrees. Focus on upper shelf.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+dumbbell+press+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://static.strengthlevel.com/images/illustrations/seated-dumbbell-shoulder-press-1000x1000.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Seated DB Shoulder Press</h3><p>Keep elbows slightly in front of body.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=seated+dumbbell+shoulder+press+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://gethealthyu.com/wp-content/uploads/2014/10/Lateral-Raise_Exercise.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Lateral Raises <span class="tag tag-drop">Drop Set</span></h3><p>Lead with elbows. Don't shrug.</p><span class="sets-badge">5 Sets x 15-20 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=perfect+lateral+raise+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Overhead Tricep Extension.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Overhead Tricep Extension</h3><p>Stretch the long head of the tricep.</p><span class="sets-badge">4 Sets x 12-15 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=overhead+tricep+extension+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Pull Day A -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PULL A (Back Focus) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="https://prod-academy-wp-content-uploads.s3.amazonaws.com/2015/07/deadliftfeature.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Deadlift <span class="tag tag-heavy">Power</span></h3><p>Keep bar close to shins. Drive through heels.</p><span class="sets-badge">3 Sets x 5 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=how+to+deadlift+jeff+nippard" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://images.ctfassets.net/8urtyqugdt2l/3MfxpieTD4IprS0zIktKZl/c94589eb28081d5ed3086e21cd5faeb7/desktop-barbell-row.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Barbell Row</h3><p>Torso parallel to floor. Pull to lower chest.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=barbell+row+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://breakingmuscle.com/wp-content/uploads/2022/10/Shutterstock_587379923.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Weighted Pullups</h3><p>Full hang at bottom. Chin over bar.</p><span class="sets-badge">4 Sets x 8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=perfect+pullup+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://tse2.mm.bing.net/th/id/OIP.--hYs085LkVPnVAgUWDouwHaE8?cb=ucfimg2&ucfimg=1&rs=1&pid=ImgDetMain&o=7&rm=3" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>EZ Bar Bicep Curl</h3><p>No swinging. Squeeze biceps hard at top.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=ez+bar+curl+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Leg Day A -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">LEGS A (Quad Focus) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="https://cdn.mos.cms.futurecdn.net/77ZsKt8cMrnqqNsQnhZsy7.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Barbell Squat <span class="tag tag-heavy">King</span></h3><p>Break at hips and knees simultaneously. Depth matters.</p><span class="sets-badge">5 Sets x 5-8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=how+to+squat+properly" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://tse1.mm.bing.net/th/id/OIP.j6pcLtt1saLlph4cr1DQmAHaEc?cb=ucfimg2&ucfimg=1&rs=1&pid=ImgDetMain&o=7&rm=3" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Romanian Deadlift</h3><p>Push hips back. Feel hamstring stretch. Soft knees.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=romanian+deadlift+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="https://th.bing.com/th/id/R.6b1a3e349f31d10e724e90d66ccb96dd?rik=nj3r1MlAGQDPrA&riu=http%3a%2f%2fimages.ctfassets.net%2f8urtyqugdt2l%2fan332LVc89C33kZl3zNAp%2fcc364829dedecb7dde2ef092c289c2bc%2fdesktop-bulgarian-split-squats.jpg&ehk=R%2bnPQMdgTOGZSz%2bb8Vn2JIJdMo7XYCh4TxVeN45hj%2fs%3d&risl=&pid=ImgRaw&r=0" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'">
                        <div class="ex-details"><h3>Bulgarian Split Squat</h3><p>Focus on one leg at a time. Keep torso upright.</p><span class="sets-badge">3 Sets x 10 Reps (Per Leg)</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bulgarian+split+squat+form" target="_blank" class="video-btn"><i class="fa-brands fa-youtube"></i> Demo</a></div>
                    </div>
                </div>
            </div>

             <!-- Push Day B -->
             <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PUSH B (Shoulder Focus) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="https://global.discourse-cdn.com/tnation/uploads/default/original/3X/4/d/4d3fb9c6c92bbad272c3357642aab830e76e190b.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Standing OHP</h3><p>Military press. Brace core.</p><span class="sets-badge">4 Sets x 6-8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=overhead+press+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://static.strengthlevel.com/images/exercises/close-grip-bench-press/howto/close-grip-bench-press-howto-2-800.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Close Grip Bench</h3><p>Focus on triceps.</p><span class="sets-badge">3 Sets x 8-10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=close+grip+bench+press" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://static.strengthlevel.com/images/illustrations/dips-1000x1000.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Dips</h3><p>Lean forward.</p><span class="sets-badge">4 Sets x Failure</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=proper+dip+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://www.newbodyplan.co.uk/wp-content/uploads/2020/10/Screenshot-2020-10-22-at-19.47.21.png" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Cable Flyes</h3><p>Constant tension.</p><span class="sets-badge">3 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=cable+fly+form" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <!-- Pull Day B -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PULL B (Lat Focus) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="https://tse3.mm.bing.net/th/id/OIP.wP6e1rEgc4APgX7bV5V-rwHaFw?cb=ucfimg2&ucfimg=1&rs=1&pid=ImgDetMain&o=7&rm=3" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Lat Pulldowns</h3><p>Wide grip.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lat+pulldown+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://weighttraining.guide/wp-content/uploads/2016/10/lever-t-bar-row-plate-loaded-resized.png" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>T-Bar Row</h3><p>Load up the weight.</p><span class="sets-badge">4 Sets x 8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=t+bar+row+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://cdn.mos.cms.futurecdn.net/3ZAEXcd7cA3W2fMrVQY9EE.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Face Pulls</h3><p>Rear delts.</p><span class="sets-badge">4 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=face+pull+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://d2rf5xu5rxzcu4.cloudfront.net/img/exercises/hammer-curl/hero.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Hammer Curls</h3><p>Brachialis focus.</p><span class="sets-badge">3 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=hammer+curl+form" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <!-- Legs B -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">LEGS B (Hamstring/Glute Focus) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="https://i.pinimg.com/originals/95/51/6e/95516e0c3d9b259956d14006f30d3cb8.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Front Squat</h3><p>Quad dominance.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=front+squat+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://post.healthline.com/wp-content/uploads/2019/06/Lunge_Fitness_Track_Female-1296x728-Header-1296x728.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Walking Lunges</h3><p>Torch the glutes.</p><span class="sets-badge">3 Sets x 20 Steps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=walking+lunge+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="https://static.strengthlevel.com/images/illustrations/lying-leg-curl-1000x1000.jpg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Lying Leg Curl</h3><p>Isolate hammies.</p><span class="sets-badge">4 Sets x 12-15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lying+leg+curl" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

        </div>

        <!-- 2. BRO SPLIT -->
        <div id="bro" class="workout-plan">
             
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">MONDAY: CHEST <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/flat bench press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Flat Bench Press</h3><p>Power builder.</p><span class="sets-badge">5 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/incline dumbell press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Incline DB Press</h3><p>Upper chest.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+db+press" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Pec Deck Fly.webp" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Pec Deck Fly</h3><p>Isolation.</p><span class="sets-badge">4 Sets x 12-15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=pec+deck+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Weighted Pushups.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Weighted Pushups</h3><p>Burnout.</p><span class="sets-badge">3 Sets x Failure</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=weighted+pushups" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">TUESDAY: BACK <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Deadlift.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Deadlift</h3><p>Go heavy.</p><span class="sets-badge">3 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=deadlift+form" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Pullups.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Pullups</h3><p>Wide grip.</p><span class="sets-badge">4 Sets x Failure</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=pullups" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Bent Over Row.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Bent Over Row</h3><p>Thickness.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bent+over+row" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Lat Pulldown.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Lat Pulldown</h3><p>Width.</p><span class="sets-badge">3 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lat+pulldown" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">WEDNESDAY: LEGS <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Back Squat.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Back Squat</h3><p>Deep.</p><span class="sets-badge">5 Sets x 5-8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=squat" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Leg Press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Leg Press</h3><p>Volume.</p><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=leg+press" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Leg Extension.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Leg Extension</h3><p>Burnout.</p><span class="sets-badge">3 Sets x 20 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=leg+extension" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Calf Raise.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Calf Raise</h3><p>Squeeze top.</p><span class="sets-badge">5 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=calf+raise" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">THURSDAY: SHOULDERS <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Military Press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Military Press</h3><p>Heavy overhead.</p><span class="sets-badge">5 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=military+press" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Lateral Raise.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Lateral Raise</h3><p>Side delts.</p><span class="sets-badge">5 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lateral+raise" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Face Pulls.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Face Pulls</h3><p>Rear delts.</p><span class="sets-badge">4 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=face+pulls" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">FRIDAY: ARMS <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Barbell Curl.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Barbell Curl</h3><p>Heavy bicep.</p><span class="sets-badge">4 Sets x 8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=barbell+curl" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Skullcrushers.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Skullcrushers</h3><p>Heavy tricep.</p><span class="sets-badge">4 Sets x 8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=skullcrusher" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Hammer Curls.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Hammer Curls</h3><p>Brachialis.</p><span class="sets-badge">3 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=hammer+curl" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Rope Pushdown.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Rope Pushdown</h3><p>Squeeze hard.</p><span class="sets-badge">3 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=tricep+pushdown" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>
        </div>

        <!-- 3. UPPER LOWER -->
        <div id="ul" class="workout-plan">
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 1: UPPER POWER <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Bench Press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Bench Press</h3><p>Strength.</p><span class="sets-badge">3 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Pendlay Row.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Pendlay Row</h3><p>Explosive.</p><span class="sets-badge">3 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=pendlay+row" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Overhead Press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Overhead Press</h3><p>Strict.</p><span class="sets-badge">3 Sets x 6 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=overhead+press" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>
            
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 2: LOWER POWER <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Squat.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Squat</h3><p>Strength.</p><span class="sets-badge">3 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=squat" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/RDL.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>RDL</h3><p>Hamstrings.</p><span class="sets-badge">3 Sets x 8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=rdl" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 3: UPPER HYPERTROPHY <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/incline dumbell press.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Incline DB Press</h3><p>Volume.</p><span class="sets-badge">3 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+db+press" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Cable Row.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Cable Row</h3><p>Squeeze.</p><span class="sets-badge">3 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=cable+row" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Lateral Raise.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Lateral Raise</h3><p>Shoulders.</p><span class="sets-badge">4 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lateral+raise" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 4: LOWER HYPERTROPHY <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Front Squat.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Front Squat</h3><p>Quads.</p><span class="sets-badge">3 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=front+squat" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Lunges.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Lunges</h3><p>Glutes.</p><span class="sets-badge">3 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lunges" target="_blank" class="video-btn">Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Leg Curl.jpeg" class="ex-img" onerror="this.src='https://placehold.co/120x90/222/f39c12?text=Exercise'"><div class="ex-details"><h3>Leg Curl</h3><p>Isolate.</p><span class="sets-badge">3 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=leg+curl" target="_blank" class="video-btn">Demo</a></div></div>
                </div>
            </div>
        </div>

    </div>

    <!-- NUTRITION CONTENT -->
    <div id="nutrition" class="content-area">
        <div class="safety-box" style="background: #064e3b; border-color: #2ecc71;">
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-apple-whole"></i> EAT WHOLE FOODS</h3>
                <p>Supplements are just that—supplements. 90% of your diet should come from real meat, eggs, rice, potatoes, and vegetables.</p>
            </div>
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-glass-water"></i> HYDRATION</h3>
                <p>A dehydrated muscle is a weak muscle. Drink at least 3-4 liters of water daily.</p>
            </div>
        </div>

        <h2 style="text-align:center; margin-bottom:30px;">Muscle Gain Nutrition</h2>
        
        <!-- Meal 1 -->
        <div class="meal-card">
            <div class="meal-title">🥞 Breakfast (Anabolic Start)</div>
            <div class="food-option">
                <strong>Option A: Pro-Oats</strong>
                <span>100g Oats, 1 Scoop Whey Isolate, 1 Banana, 1 tbsp Peanut Butter, Cinnamon. (approx. 700 kcal)</span>
            </div>
            <div class="food-option">
                <strong>Option B: The Classic</strong>
                <span>4 Whole Eggs, 2 Slices Ezekiel Bread, 1/2 Avocado. (approx. 650 kcal)</span>
            </div>
        </div>

        <!-- Meal 2 -->
        <div class="meal-card">
            <div class="meal-title">🍌 Mid-Morning (Fuel)</div>
            <div class="food-option">
                <strong>Greek Yogurt Bowl</strong>
                <span>200g 0% Greek Yogurt, Handful of Walnuts, Honey, Mixed Berries.</span>
            </div>
        </div>

        <!-- Meal 3 -->
        <div class="meal-card">
            <div class="meal-title">🍗 Lunch (Sustain)</div>
            <div class="food-option">
                <strong>Chicken & Rice</strong>
                <span>200g Chicken Breast (Seasoned), 250g Jasmine Rice, 1 tbsp Olive Oil, Broccoli.</span>
            </div>
        </div>

        <!-- Meal 4 -->
        <div class="meal-card">
            <div class="meal-title">🥪 Pre-Workout (Carb Load)</div>
            <div class="food-option">
                <strong>Quick Energy</strong>
                <span>2 Rice Cakes, 1 tbsp Almond Butter, Sliced Banana, Pinch of Salt (for pumps).</span>
            </div>
        </div>

        <!-- Meal 5 -->
        <div class="meal-card">
            <div class="meal-title">🥩 Dinner (Recovery)</div>
            <div class="food-option">
                <strong>Red Meat Recovery</strong>
                <span>200g Lean Sirloin Steak, 250g Sweet Potato, Asparagus.</span>
            </div>
        </div>
        
        <div class="meal-card" style="border-left-color:#9b59b6;">
            <div class="meal-title" style="color:#9b59b6;">💊 Supplement Stack (Optional)</div>
            <div class="food-option">
                <strong>Creatine Monohydrate</strong>
                <span>5g Daily. The most researched supplement for strength.</span>
            </div>
            <div class="food-option">
                <strong>Pre-Workout (Caffeine)</strong>
                <span>200mg Caffeine 30 mins before training.</span>
            </div>
            <div class="food-option">
                <strong>Omega-3 Fish Oil</strong>
                <span>Joint health and inflammation reduction.</span>
            </div>
        </div>
    </div>

    <div class="center-btn-container">
        <a href="dashboard.php" class="back-btn">&larr; Back to Dashboard</a>
    </div>

    <script>
        // TAB SWITCH
        function switchTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.content-area').forEach(area => area.classList.remove('active'));
            event.currentTarget.classList.add('active');
            document.getElementById(tabName).classList.add('active');
            // Scroll to top of content
            window.scrollTo({ top: document.querySelector('.tab-container').offsetTop, behavior: 'smooth' });
        }

        // SPLIT SWITCH
        function switchSplit(splitId) {
            document.querySelectorAll('.split-btn').forEach(btn => btn.classList.remove('active-split'));
            event.currentTarget.classList.add('active-split');
            document.querySelectorAll('.workout-plan').forEach(plan => plan.classList.remove('active-plan'));
            document.getElementById(splitId).classList.add('active-plan');
        }

        // ACCORDION
        function toggleDay(header) {
            const content = header.nextElementSibling;
            const arrow = header.querySelector('span');
            if (content.classList.contains('open')) {
                content.classList.remove('open');
                arrow.innerHTML = '&#9660;';
            } else {
                content.classList.add('open');
                arrow.innerHTML = '&#9650;';
            }
        }
    </script>
</body>
</html>