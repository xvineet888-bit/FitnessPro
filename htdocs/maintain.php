<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Maintenance & Performance</title>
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
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('https://images.unsplash.com/photo-1517836357463-d25dfeac3438?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            padding: 80px 20px;
            text-align: center;
            border-bottom: 4px solid #3498db;
        }

        .hero h1 { font-size: 4rem; margin: 0; color: white; text-transform: uppercase; letter-spacing: 3px; font-weight: 900; }
        .hero span { color: #3498db; } /* Blue for Stability/Balance */
        .hero p { font-size: 1.3rem; color: #cbd5e1; max-width: 700px; margin: 20px auto 0; font-weight: 300; }

        /* Mobile Hero Fixes */
        @media (max-width: 600px) {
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
            flex: 1; /* Ensure equal width on mobile */
            text-align: center;
        }

        @media (max-width: 480px) {
            .tab-btn { padding: 15px 10px; font-size: 0.9rem; }
        }

        .tab-btn:hover { color: white; background: rgba(255,255,255,0.05); }
        .tab-btn.active { color: #3498db; border-bottom: 3px solid #3498db; background: rgba(52,152,219, 0.05); }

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
            .split-btn { padding: 10px 18px; font-size: 0.8rem; width: 100%; max-width: 300px; text-align: center; }
            .split-selector { gap: 10px; margin: 25px 0; }
        }

        .split-btn:hover { border-color: #3498db; color: white; }
        .split-btn.active-split { background: #3498db; color: white; border-color: #3498db; box-shadow: 0 0 15px rgba(52,152,219, 0.4); }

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
            background: #102a43; /* Dark Blue tint */
            border: 1px solid #3498db;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) { .safety-box { grid-template-columns: 1fr; padding: 20px; } }

        .safety-item h3 { color: #3498db; margin: 0 0 5px 0; display: flex; align-items: center; gap: 10px; font-size: 1.1rem; }
        .safety-item p { color: #d0e1f9; font-size: 0.9rem; margin: 0; line-height: 1.5; }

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
        @media (max-width: 480px) { .day-header { font-size: 1.1rem; padding: 18px; } }

        .day-header:hover { background: #879486; padding-left: 30px; }
        .day-header span { color: #3498db; font-size: 0.8em; }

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
            .ex-img { height: 60px !important; }
            .ex-details h3 { font-size: 1rem !important; }
            .ex-details p { font-size: 0.8rem !important; }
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
            background: rgba(52,152,219, 0.1);
            color: #3498db;
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9rem;
            margin-top: 10px;
            border: 1px solid rgba(52,152,219, 0.3);
        }

        .tag { font-size: 0.7em; padding: 2px 6px; border-radius: 4px; text-transform: uppercase; font-weight: bold; }
        .tag-core { background: #27ae60; color: white; }
        .tag-strength { background: #3498db; color: white; }
        .tag-mobility { background: #e67e22; color: white; }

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
        .video-btn:hover { background: #3498db; border-color: #3498db; transform: translateY(-2px); }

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

        .back-btn { display: inline-block; margin-top: 40px; padding: 15px 30px; background: #394239; color: white; text-decoration: none; border-radius: 30px; font-weight: bold; margin-bottom: 40px; transition: 0.3s; }
        .back-btn:hover { background: #3498db; color: white; }
        
        .center-btn-container { text-align: center; }

    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-maintain"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="hero">
        <h1>Maintenance & <span>Performance</span></h1>
        <p>Sustain your results, improve athleticism, and build a healthy lifestyle.</p>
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
                <h3><i class="fa-solid fa-scale-balanced"></i> CONSISTENCY IS KEY</h3>
                <p>Maintenance doesn't mean stopping. It means finding a rhythm you can keep for years. Don't skip weeks.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-person-running"></i> MOBILITY & HEALTH</h3>
                <p>Use this phase to fix imbalances. Stretch daily and warm up properly to prevent injury and ensure longevity.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-dumbbell"></i> STRENGTH STANDARDS</h3>
                <p>Aim to maintain your 1RM (One Rep Max) strength. You don't need to PR every week, but don't let your strength slide backwards.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-ear-listen"></i> AUTOREGULATION</h3>
                <p>Listen to your body. If you feel great, push hard. If you're tired, it's okay to have a "punch the clock" workout.</p>
            </div>
        </div>

        <!-- SPLIT SELECTOR -->
        <div class="split-selector">
            <button class="split-btn active-split" onclick="switchSplit('ul')">Upper/Lower (4 Day)</button>
            <button class="split-btn" onclick="switchSplit('full')">Full Body (3 Day)</button>
            <button class="split-btn" onclick="switchSplit('athlete')">Athlete Hybrid</button>
        </div>

        <!-- 1. UPPER LOWER (4 DAYS) -->
        <div id="ul" class="workout-plan active-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">The perfect balance. Train hard for 2 days, rest, train 2 days, rest.</p>
            
            <!-- Upper A -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 1: UPPER BODY <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Bench Press.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1571019614242-c5c5dee9f50b?w=200'">
                        <div class="ex-details"><h3>Bench Press <span class="tag tag-strength">Strength</span></h3><p>Maintain your pressing power.</p><span class="sets-badge">3 Sets x 6-8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Seated Cable Row.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1598971861713-54ad16a7e72e?w=200'">
                        <div class="ex-details"><h3>Seated Cable Row</h3><p>Focus on posture and retraction.</p><span class="sets-badge">3 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=cable+row+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/DB Shoulder Press.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1541534741688-6078c65b5a33?w=200'">
                        <div class="ex-details"><h3>DB Shoulder Press</h3><p>Full range of motion.</p><span class="sets-badge">3 Sets x 10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=dumbbell+shoulder+press" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Lat Pulldown.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1598971861713-54ad16a7e72e?w=200'">
                        <div class="ex-details"><h3>Pullups / Lat Pulldown</h3><p>Vertical pulling strength.</p><span class="sets-badge">3 Sets x Failure</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=pullup+technique" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Lower A -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 2: LOWER BODY <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Back Squat.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=200'">
                        <div class="ex-details"><h3>Back Squat <span class="tag tag-strength">Strength</span></h3><p>Technical proficiency focus.</p><span class="sets-badge">3 Sets x 5-8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=squat+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/RDL.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1597452485669-2c7bb5fef90d?w=200'">
                        <div class="ex-details"><h3>Romanian Deadlift</h3><p>Hamstring health.</p><span class="sets-badge">3 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=rdl+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Lunges.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1434682881908-b43d0467b798?w=200'">
                        <div class="ex-details"><h3>Walking Lunges</h3><p>Functional single leg work.</p><span class="sets-badge">2 Sets x 15 Steps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=walking+lunges" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Plank.jpeg" class="ex-img" onerror="this.src='https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?w=200'">
                        <div class="ex-details"><h3>Plank <span class="tag tag-core">Core</span></h3><p>Spinal stability.</p><span class="sets-badge">3 Sets x 60 Seconds</span></div>
                    </div>
                </div>
            </div>
            
            <p style="text-align:center; padding:10px; color:#aaa;">*Repeat Cycle (Upper B, Lower B) with variations like Incline Press and Deadlift.</p>
        </div>

        <!-- 2. FULL BODY (3 DAYS) -->
        <div id="full" class="workout-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">Ideal for busy schedules. Hit everything 3x a week with rest days in between.</p>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">MONDAY: FULL BODY A <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Goblet Squats.jpeg" class="ex-img"><div class="ex-details"><h3>Goblet Squats</h3><span class="sets-badge">3 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=goblet+squat" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/DB Bench Press.jpeg" class="ex-img"><div class="ex-details"><h3>DB Bench Press</h3><span class="sets-badge">3 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=dumbbell+bench+press" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/DB Row.jpeg" class="ex-img"><div class="ex-details"><h3>DB Row</h3><span class="sets-badge">3 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=dumbbell+row" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>

            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">WEDNESDAY: FULL BODY B <span>&#9660;</span></div><div class="day-content"><p style="padding:20px;">Deadlifts, Pushups, Lat Pulldowns, Lunges.</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">FRIDAY: FULL BODY C <span>&#9660;</span></div><div class="day-content"><p style="padding:20px;">Leg Press, Incline Press, Face Pulls, Arms.</p></div></div>
        </div>

        <!-- 3. ATHLETE HYBRID -->
        <div id="athlete" class="workout-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">For those who play sports or run. Combines lifting with athleticism.</p>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 1: EXPLOSIVE POWER <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Box Jumps.jpeg" class="ex-img"><div class="ex-details"><h3>Box Jumps <span class="tag tag-mobility">Power</span></h3><p>Soft landing.</p><span class="sets-badge">3 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=box+jumps" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Kettlebell Swing.jpeg " class="ex-img"><div class="ex-details"><h3>Kettlebell Swing</h3><p>Hips focus.</p><span class="sets-badge">3 Sets x 8 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=kettlebell+swing" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>
            
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">DAY 2: CARDIO / SPORT <span>&#9660;</span></div><div class="day-content"><p style="padding:20px;">Go for a run, play basketball, swim, or hike.</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">DAY 3: STRENGTH <span>&#9660;</span></div><div class="day-content"><p style="padding:20px;">Bench Press, Pullups, Deadlifts, Farmer Carries.</p></div></div>
        </div>

    </div>

    <!-- NUTRITION CONTENT -->
    <div id="nutrition" class="content-area">
        <div class="safety-box" style="background: #1a2634; border-color: #2ecc71;">
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-utensils"></i> EAT AT MAINTENANCE</h3>
                <p>Calculate your TDEE using the calculator in the dashboard. Eat that amount daily to maintain weight.</p>
            </div>
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-chart-pie"></i> 80/20 RULE</h3>
                <p>Eat 80% whole, healthy foods. Use the other 20% for foods you enjoy. This prevents burnout and binges.</p>
            </div>
        </div>

        <h2 style="text-align:center; margin-bottom:30px;">Balanced Lifestyle Plan</h2>
        
        <!-- Meal 1 -->
        <div class="meal-card">
            <div class="meal-title">🥞 Breakfast (Balanced Energy)</div>
            <div class="food-option">
                <strong>Option A: Overnight Oats</strong>
                <span>Oats, Chia Seeds, Milk/Almond Milk, Berries, Scoop of Protein. Prep night before.</span>
            </div>
            <div class="food-option">
                <strong>Option B: Eggs & Toast</strong>
                <span>3 Eggs, 2 Slices Whole Wheat Toast, Fruit on the side.</span>
            </div>
        </div>

        <!-- Meal 2 -->
        <div class="meal-card">
            <div class="meal-title">🥪 Lunch (Healthy & Filling)</div>
            <div class="food-option">
                <strong>Turkey Sandwich</strong>
                <span>Whole grain bread, Turkey breast, Avocado, Lettuce, Tomato.</span>
            </div>
            <div class="food-option">
                <strong>Leftover Stir Fry</strong>
                <span>Lean meat + Veggies + Rice from last night's dinner.</span>
            </div>
        </div>

        <!-- Meal 3 -->
        <div class="meal-card">
            <div class="meal-title">🥜 Snack (Bridge the Gap)</div>
            <div class="food-option">
                <strong>Yogurt & Fruit</strong>
                <span>Greek Yogurt with a Banana or Apple.</span>
            </div>
        </div>

        <!-- Meal 4 -->
        <div class="meal-card">
            <div class="meal-title">🥩 Dinner (Social & Satisfying)</div>
            <div class="food-option">
                <strong>Tacos</strong>
                <span>Lean Ground Beef or Chicken, Soft Corn Tortillas, Salsa, Guacamole, Salad.</span>
            </div>
            <div class="food-option">
                <strong>Salmon & Veg</strong>
                <span>Baked Salmon, Roasted Root Vegetables (Carrots/Potatoes), Asparagus.</span>
            </div>
        </div>
        
        <div class="meal-card" style="border-left-color:#3498db;">
            <div class="meal-title" style="color:#3498db;">💊 Maintenance Stack</div>
            <div class="food-option">
                <strong>Multivitamin</strong>
                <span>Cover your bases.</span>
            </div>
            <div class="food-option">
                <strong>Vitamin D3</strong>
                <span>Essential for immune health and mood, especially if you work indoors.</span>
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
