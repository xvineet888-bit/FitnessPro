<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Fat Loss Guide</title>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- CORE STYLES --- */
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        
        body {
            margin: 0;
            background: #151815; /* Dark Slate */
            color: white;
            padding-bottom: 40px;
        }

        /* --- HERO HEADER --- */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            padding: 80px 20px;
            text-align: center;
            border-bottom: 4px solid #e74c3c;
        }

        .hero h1 { font-size: 4rem; margin: 0; color: white; text-transform: uppercase; letter-spacing: 3px; font-weight: 900; }
        .hero span { color: #e74c3c; } /* Red for Fire/Burn */
        .hero p { font-size: 1.3rem; color: #cbd5e1; max-width: 700px; margin: 20px auto 0; font-weight: 300; }

        /* Mobile Hero Scaling */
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
            flex: 1; /* Ensure buttons stretch on mobile */
            text-align: center;
        }

        @media (max-width: 480px) {
            .tab-btn { padding: 15px 5px; font-size: 0.85rem; }
        }

        .tab-btn:hover { color: white; background: rgba(255,255,255,0.05); }
        .tab-btn.active { color: #e74c3c; border-bottom: 3px solid #e74c3c; background: rgba(231,76,60, 0.05); }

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

        @media (max-width: 600px) {
            .split-btn { width: 100%; text-align: center; font-size: 0.85rem; padding: 10px; }
            .split-selector { gap: 10px; }
        }

        .split-btn:hover { border-color: #e74c3c; color: white; }
        .split-btn.active-split { background: #e74c3c; color: white; border-color: #e74c3c; box-shadow: 0 0 15px rgba(231,76,60, 0.4); }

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

        /* --- SAFETY & RULES SECTION --- */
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
        .day-header span { color: #e74c3c; font-size: 0.8em; }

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
            background: rgba(231,76,60, 0.1);
            color: #e74c3c;
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9rem;
            margin-top: 10px;
            border: 1px solid rgba(231,76,60, 0.3);
        }

        .tag { font-size: 0.7em; padding: 2px 6px; border-radius: 4px; text-transform: uppercase; font-weight: bold; }
        .tag-super { background: #f39c12; color: #151815; }
        .tag-cardio { background: #3498db; color: white; }
        .tag-burn { background: #e74c3c; color: white; }

        /* --- VIDEO BUTTON --- */
        .video-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #394239;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            font-size: 0.9rem;
            transition: 0.3s;
            border: 1px solid #879486;
        }
        .video-btn:hover { background: #e74c3c; border-color: #e74c3c; transform: translateY(-2px); }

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
        .back-btn:hover { background: #e74c3c; color: white; border-color: #e74c3c; }
        
        .center-btn-container { text-align: center; }

    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-weight_loss"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="hero">
        <h1>Healthy <span>Fat Loss</span></h1>
        <p>Scientific approach to retaining muscle while stripping body fat.</p>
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
                <h3><i class="fa-solid fa-fire"></i> CALORIC DEFICIT IS KING</h3>
                <p>You cannot out-train a bad diet. If you are not in a caloric deficit, no amount of cardio will make you lose weight. Track your intake.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-person-walking"></i> NEAT (Walking)</h3>
                <p>Non-Exercise Activity Thermogenesis accounts for more calorie burn than the gym. Aim for 10,000 steps daily outside of your workout.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-dumbbell"></i> LIFT HEAVY</h3>
                <p>Do not switch to "light weight high reps" to tone. Lifting heavy signals your body to KEEP muscle while burning fat. Intensity preserves mass.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-bed"></i> SLEEP & CORTISOL</h3>
                <p>Lack of sleep raises cortisol, which halts fat loss and eats muscle. Prioritize 7-8 hours of quality sleep.</p>
            </div>
        </div>

        <!-- SPLIT SELECTOR -->
        <div class="split-selector">
            <button class="split-btn active-split" onclick="switchSplit('ppl')">PPL + Cardio (6 Day)</button>
            <button class="split-btn" onclick="switchSplit('bro')">Definition (5 Day)</button>
            <button class="split-btn" onclick="switchSplit('ul')">Metabolic UL (4 Day)</button>
        </div>

        <!-- 1. PPL SPLIT (6 DAYS) -->
        <div id="ppl" class="workout-plan active-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">High frequency lifting to maintain mass, with post-workout cardio to increase expenditure.</p>
            
            <!-- Push Day -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PUSH A (Chest/Shoulders/Tri) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Bench Press.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=200'">
                        <div class="ex-details"><h3>Bench Press</h3><p>Heavy compound to maintain strength.</p><span class="sets-badge">4 Sets x 6-8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Overhead Press.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1541534741688-6078c65b5a33?w=200'">
                        <div class="ex-details"><h3>Overhead Press</h3><p>Standing barbell press.</p><span class="sets-badge">3 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=overhead+press+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/incline dumbell press.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?w=200'">
                        <div class="ex-details"><h3>Incline DB Press</h3><p>Upper chest focus.</p><span class="sets-badge">3 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+db+press" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Lateral Raise.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1532384748853-8f54a8f476e2?w=200'">
                        <div class="ex-details"><h3>Lateral Raises <span class="tag tag-super">Superset</span></h3><p>Superset with Pushups.</p><span class="sets-badge">4 Sets x 15 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lateral+raise+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/LISS Cardio.jpeg" class="ex-img">
                        <div class="ex-details"><h3>LISS Cardio <span class="tag tag-cardio">Burn</span></h3><p>Incline Walk (12% Incline, 3mph). Keep HR around 120-130bpm.</p><span class="sets-badge">20 Minutes</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=proper+liss+walking+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Pull Day -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PULL A (Back/Biceps) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Deadlift.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1526506118085-60ce8714f8c5?w=200'">
                        <div class="ex-details"><h3>Rack Pulls / Deadlift</h3><p>Thickness.</p><span class="sets-badge">3 Sets x 6 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=rack+pulls" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Lat Pulldown.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1598971861713-54ad16a7e72e?w=200'">
                        <div class="ex-details"><h3>Lat Pulldown</h3><p>Controlled negative.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lat+pulldown" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Cable Row.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1594737625785-a2abc99a5d60?w=200'">
                        <div class="ex-details"><h3>Cable Row</h3><p>Squeeze back.</p><span class="sets-badge">4 Sets x 12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=cable+row" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Face Pulls.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1541534741688-6078c65b5a33?w=200'">
                        <div class="ex-details"><h3>Face Pulls</h3><p>Rear delts.</p><span class="sets-badge">4 Sets x 15 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=face+pulls" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Rowing Machine.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Rowing Machine <span class="tag tag-cardio">HIIT</span></h3><p>1 min hard / 1 min easy.</p><span class="sets-badge">15 Minutes</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=rowing+machine+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Leg Day -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">LEGS A (Lower Body) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Goblet Squats.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=200'">
                        <div class="ex-details"><h3>Goblet Squats</h3><p>High reps for calorie burn.</p><span class="sets-badge">4 Sets x 15 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=goblet+squat" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Lunges.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1434682881908-b43d0467b798?w=200'">
                        <div class="ex-details"><h3>Walking Lunges</h3><p>Metabolic fire.</p><span class="sets-badge">3 Sets x 20 Steps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=walking+lunges" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/RDL.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1597452485669-2c7bb5fef90d?w=200'">
                        <div class="ex-details"><h3>DB RDL</h3><p>Hamstrings.</p><span class="sets-badge">4 Sets x 12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=dumbbell+rdl" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Jump Rope.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Jump Rope</h3><p>Active rest between sets.</p><span class="sets-badge">1 min between sets</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=jump+rope+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>
            
            <p style="text-align:center; padding:10px; color:#aaa;">*Repeat Cycle (Push B, Pull B, Legs B) with focus on different variations.</p>
        </div>

        <!-- 2. BRO SPLIT (5 DAYS) -->
        <div id="bro" class="workout-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">Focus on shaping and definition. Cardio added after every session.</p>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">MONDAY: CHEST + ABS <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Bench Press.jpeg" class="ex-img"><div class="ex-details"><h3>Bench Press</h3><span class="sets-badge">4 Sets x 8-10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Incline DB Fly.jpeg" class="ex-img"><div class="ex-details"><h3>Incline DB Fly</h3><span class="sets-badge">4 Sets x 12-15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+dumbbell+fly+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Cable Crunches.jpeg" class="ex-img"><div class="ex-details"><h3>Cable Crunches</h3><span class="sets-badge">4 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=cable+crunch+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Stairmaster.jpeg" class="ex-img"><div class="ex-details"><h3>Stairmaster</h3><span class="sets-badge">20 Minutes Steady</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=stairmaster+workout+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">TUESDAY: BACK + HIIT <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Barbell Row.jpeg" class="ex-img"><div class="ex-details"><h3>Barbell Row</h3><span class="sets-badge">4 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=barbell+row" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Lat Pulldown.jpeg" class="ex-img"><div class="ex-details"><h3>Lat Pulldown</h3><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lat+pulldown" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Sprints (TreadmillBike).jpeg" class="ex-img"><div class="ex-details"><h3>Sprints (Treadmill/Bike)</h3><span class="sets-badge">10 Rounds (30s ON / 30s OFF)</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=hiit+sprint+tutorial" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>
            
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">WEDNESDAY: LEGS + ABS <span>&#9660;</span></div>
            <div class="day-content"><p style="padding:20px;">Squats, Leg Press, Extensions, Hanging Leg Raises.</p></div></div>
            
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">THURSDAY: SHOULDERS + CARDIO <span>&#9660;</span></div>
            <div class="day-content"><p style="padding:20px;">OHP, Lateral Raises, Rear Delt Flyes, 20 Min Incline Walk.</p></div></div>
            
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">FRIDAY: ARMS + HIIT <span>&#9660;</span></div>
            <div class="day-content"><p style="padding:20px;">Superset Biceps/Triceps. Battle Ropes Finisher.</p></div></div>
        </div>

        <!-- 3. UPPER LOWER (4 DAYS) -->
        <div id="ul" class="workout-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">Metabolic conditioning focus. Short rest periods (45-60s) to keep heart rate up.</p>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 1: UPPER BODY (Circuit) <span>&#9660;</span></div>
                <div class="day-content">
                    <p style="color:#e74c3c; margin-bottom:10px; padding:0 20px;">Perform exercises back-to-back with minimal rest.</p>
                    <div class="exercise-item"><img src="images/DB Bench Press.jpeg" class="ex-img"><div class="ex-details"><h3>DB Press</h3><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=dumbbell+bench+press+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Seated Cable Row.jpeg" class="ex-img"><div class="ex-details"><h3>Seated Row</h3><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=seated+cable+row+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/DB Shoulder Press.jpeg" class="ex-img" onerror="this.onerror=null;this.src='images/cinematic/exercise-fallback.svg'"><div class="ex-details"><h3>DB Shoulder Press</h3><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=dumbbell+shoulder+press+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Plank.jpeg" class="ex-img" onerror="this.onerror=null;this.src='images/cinematic/exercise-fallback.svg'"><div class="ex-details"><h3>Plank</h3><span class="sets-badge">4 Sets x 60 Seconds</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=proper+plank+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 2: LOWER BODY (Circuit) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Goblet Squats.jpeg" class="ex-img" onerror="this.onerror=null;this.src='images/cinematic/exercise-fallback.svg'"><div class="ex-details"><h3>Goblet Squat</h3><span class="sets-badge">4 Sets x 15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=goblet+squat" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Reverse Lunges.jpeg" class="ex-img"><div class="ex-details"><h3>Reverse Lunges</h3><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=reverse+lunge+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Box Step Ups.jpeg" class="ex-img"><div class="ex-details"><h3>Box Step Ups</h3><span class="sets-badge">4 Sets x 12 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=box+step+up+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Box Jumps.jpeg" class="ex-img"><div class="ex-details"><h3>Box Jumps</h3><span class="sets-badge">4 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=box+jump+form" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>
            
            <p style="text-align:center; padding:10px; color:#aaa;">*Rest Day, then Repeat.</p>
        </div>

    </div>

    <!-- NUTRITION CONTENT -->
    <div id="nutrition" class="content-area">
        <div class="safety-box" style="background: #064e3b; border-color: #2ecc71;">
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-scale-unbalanced"></i> VOLUME EATING</h3>
                <p>Eat foods that are physically large but low in calories (Leafy greens, Cucumber, Watermelon, Popcorn) to trick your stomach into feeling full.</p>
            </div>
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-martini-glass-empty"></i> LIQUID CALORIES</h3>
                <p>Stop drinking your calories. Soda, Juice, and Alcohol are the enemies of fat loss. Stick to Water, Black Coffee, and Diet Soda.</p>
            </div>
        </div>

        <h2 style="text-align:center; margin-bottom:30px;">Fat Loss Meal Plan</h2>
        
        <!-- Meal 1 -->
        <div class="meal-card">
            <div class="meal-title">🥞 Breakfast (High Protein / Low Fat)</div>
            <div class="food-option">
                <strong>Option A: Egg White Scramble</strong>
                <span>200g Egg Whites, Spinach, Mushrooms, 1 Slice Whole Wheat Toast. (approx. 300 kcal)</span>
            </div>
            <div class="food-option">
                <strong>Option B: Greek Yogurt</strong>
                <span>200g 0% Fat Greek Yogurt, 1/2 Scoop Whey, Berries. (approx. 250 kcal)</span>
            </div>
        </div>

        <!-- Meal 2 -->
        <div class="meal-card">
            <div class="meal-title">🍏 Morning Snack (Suppress Appetite)</div>
            <div class="food-option">
                <strong>Fiber Boost</strong>
                <span>1 Large Apple + Large Glass of Water.</span>
            </div>
        </div>

        <!-- Meal 3 -->
        <div class="meal-card">
            <div class="meal-title">🥗 Lunch (The Big Salad)</div>
            <div class="food-option">
                <strong>Chicken Salad</strong>
                <span>150g Grilled Chicken Breast, Huge Bowl of Lettuce/Cucumber/Tomato, Balsamic Vinegar (No Oil/Ranch).</span>
            </div>
        </div>

        <!-- Meal 4 -->
        <div class="meal-card">
            <div class="meal-title">🥕 Evening Snack (Crunch)</div>
            <div class="food-option">
                <strong>Veggie Sticks</strong>
                <span>Carrots, Celery, Cucumber with 2 tbsp Low-Cal Hummus.</span>
            </div>
        </div>

        <!-- Meal 5 -->
        <div class="meal-card">
            <div class="meal-title">🐟 Dinner (Lean & Green)</div>
            <div class="food-option">
                <strong>White Fish</strong>
                <span>200g Tilapia or Cod, Steamed Broccoli & Cauliflower, Lemon Juice.</span>
            </div>
        </div>
        
        <div class="meal-card" style="border-left-color:#f1c40f;">
            <div class="meal-title" style="color:#f1c40f;">💊 Fat Loss Helpers</div>
            <div class="food-option">
                <strong>Caffeine (Black Coffee)</strong>
                <span>Natural appetite suppressant and metabolism booster.</span>
            </div>
            <div class="food-option">
                <strong>Multivitamin</strong>
                <span>Essential when in a caloric deficit to prevent deficiencies.</span>
            </div>
        </div>
    </div>

    <div class="center-btn-container">
        
    </div>

    <script>
        // TAB SWITCH
        function switchTab(tabName) {
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.content-area').forEach(area => area.classList.remove('active'));
            event.currentTarget.classList.add('active');
            document.getElementById(tabName).classList.add('active');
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
