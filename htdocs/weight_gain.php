<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weight Gain Guide</title>
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- CORE STYLES --- */
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        
        body {
            margin: 0;
            background: #151815; /* Dark Slate */
            color: white;
        }

        /* --- HERO HEADER --- */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)), url('https://images.unsplash.com/photo-1526506118085-60ce8714f8c5?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            padding: 80px 20px;
            text-align: center;
            border-bottom: 4px solid #9b59b6;
        }

        .hero h1 { font-size: 4rem; margin: 0; color: white; text-transform: uppercase; letter-spacing: 3px; font-weight: 900; }
        .hero span { color: #9b59b6; } /* Purple for Mass/Power */
        .hero p { font-size: 1.3rem; color: #cbd5e1; max-width: 700px; margin: 20px auto 0; font-weight: 300; }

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
        }

        .tab-btn:hover { color: white; background: rgba(255,255,255,0.05); }
        .tab-btn.active { color: #9b59b6; border-bottom: 3px solid #9b59b6; background: rgba(155,89,182, 0.05); }

        /* --- SPLIT SELECTOR --- */
        .split-selector {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 40px 0;
            flex-wrap: wrap;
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

        .split-btn:hover { border-color: #9b59b6; color: white; }
        .split-btn.active-split { background: #9b59b6; color: white; border-color: #9b59b6; box-shadow: 0 0 15px rgba(155,89,182, 0.4); }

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
            background: #2a1b35; /* Dark Purple tint */
            border: 1px solid #9b59b6;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) { .safety-box { grid-template-columns: 1fr; } }

        .safety-item h3 { color: #9b59b6; margin: 0 0 5px 0; display: flex; align-items: center; gap: 10px; }
        .safety-item p { color: #e9d8fd; font-size: 0.9rem; margin: 0; line-height: 1.5; }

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
        .day-header:hover { background: #879486; padding-left: 30px; }
        .day-header span { color: #9b59b6; font-size: 0.8em; }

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
        
        @media (max-width: 600px) { .exercise-item { grid-template-columns: 80px 1fr; } .video-btn-container { grid-column: 1 / -1; width: 100%; } }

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
            background: rgba(155,89,182, 0.1);
            color: #9b59b6;
            padding: 4px 10px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 0.9rem;
            margin-top: 10px;
            border: 1px solid rgba(155,89,182, 0.3);
        }

        .tag { font-size: 0.7em; padding: 2px 6px; border-radius: 4px; text-transform: uppercase; font-weight: bold; }
        .tag-strength { background: #8e44ad; color: white; }
        .tag-mass { background: #9b59b6; color: white; }
        .tag-iso { background: #3498db; color: white; }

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
        .video-btn:hover { background: #9b59b6; border-color: #9b59b6; transform: translateY(-2px); }

        /* --- NUTRITION --- */
        .meal-card {
            background: #202520;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border-left: 6px solid #2ecc71;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        .meal-title { font-size: 1.6rem; color: #2ecc71; margin-bottom: 20px; font-weight: bold; }
        .food-option { background: rgba(0,0,0,0.2); padding: 15px; margin-bottom: 10px; border-radius: 8px; border: 1px solid #394239; }
        .food-option strong { display: block; margin-bottom: 5px; color: white; font-size: 1.1rem; }
        .food-option span { color: #a9b3a8; font-size: 0.95rem; }

        .back-btn { display: inline-block; margin-top: 40px; padding: 15px 30px; background: #394239; color: white; text-decoration: none; border-radius: 30px; font-weight: bold; margin-bottom: 40px; transition: 0.3s; }
        .back-btn:hover { background: #9b59b6; color: white; }
        
        .center-btn-container { text-align: center; }

    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-weight_gain"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="hero">
        <h1>Healthy <span>Weight Gain</span></h1>
        <p>A comprehensive guide to packing on size for hardgainers and bodybuilders.</p>
    </div>

    <!-- MAIN TABS -->
    <div class="tab-container">
        <button class="tab-btn active" onclick="switchTab('training')">🏋️ Training Splits</button>
        <button class="tab-btn" onclick="switchTab('nutrition')">🥗 Macro Plan</button>
    </div>

    <!-- TRAINING CONTENT -->
    <div id="training" class="content-area active">
        
        <!-- SAFETY & RULES SECTION -->
        <div class="safety-box">
            <div class="safety-item">
                <h3><i class="fa-solid fa-utensils"></i> EAT BIG TO GET BIG</h3>
                <p>You must be in a caloric surplus. If the scale isn't moving up, you aren't eating enough. Add 500 calories to your maintenance level.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-layer-group"></i> PROGRESSIVE OVERLOAD</h3>
                <p>To grow, you must lift more over time. Add weight, reps, or improve form every single week. Track your lifts.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-glass-water-droplet"></i> LIQUID CALORIES</h3>
                <p>Struggling to eat enough? Drink your calories. Smoothies with peanut butter, oats, and whey are easy hacks for mass.</p>
            </div>
            <div class="safety-item">
                <h3><i class="fa-solid fa-bed"></i> COMPOUND LIFTS</h3>
                <p>Focus 80% of your energy on Squats, Deadlifts, Bench Press, and Rows. These recruit the most muscle fibers for total body growth.</p>
            </div>
        </div>

        <!-- SPLIT SELECTOR -->
        <div class="split-selector">
            <button class="split-btn active-split" onclick="switchSplit('ppl')">Classic PPL (6 Days)</button>
            <button class="split-btn" onclick="switchSplit('bro')">Arnold Split (5 Days)</button>
            <button class="split-btn" onclick="switchSplit('ul')">Heavy Upper/Lower (4 Days)</button>
        </div>

        <!-- 1. PPL SPLIT (6 DAYS) -->
        <div id="ppl" class="workout-plan active-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">The gold standard for hypertrophy. Hits every muscle 2x per week.</p>
            
            <!-- Push Day -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PUSH A (Chest/Delts/Tri) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Bench Press.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Barbell Bench Press <span class="tag tag-strength">Mass</span></h3><p>Touch chest, explosive press.</p><span class="sets-badge">5 Sets x 5-8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Military Press.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Military Press</h3><p>Standing barbell overhead press.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=military+press+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/incline dumbell press.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Incline DB Press</h3><p>Focus on upper shelf.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+dumbbell+press" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Skullcrushers.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Skullcrushers</h3><p>Mass builder for triceps.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=skullcrushers+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Pull Day -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">PULL A (Back/Biceps) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Deadlift.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Deadlift <span class="tag tag-strength">Heavy</span></h3><p>The ultimate mass builder.</p><span class="sets-badge">3 Sets x 5 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=how+to+deadlift" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Barbell Row.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Barbell Row</h3><p>Bent over row for thickness.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=barbell+row+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Lat Pulldown.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Lat Pulldown</h3><p>Wide grip for width.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=lat+pulldown" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Barbell Curl.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Barbell Curls</h3><p>Strict form. Heavy.</p><span class="sets-badge">4 Sets x 8-10 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=barbell+curl" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>

            <!-- Leg Day -->
            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">LEGS A (Quads/Hams) <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item">
                        <img src="images/Back Squat.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Back Squat <span class="tag tag-strength">King</span></h3><p>Deep squats for big legs.</p><span class="sets-badge">5 Sets x 5-8 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=low+bar+squat" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/Leg Press.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Leg Press</h3><p>Heavy volume loading.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=leg+press+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                    <div class="exercise-item">
                        <img src="images/RDL.jpeg" class="ex-img">
                        <div class="ex-details"><h3>Romanian Deadlift</h3><p>Hamstring builder.</p><span class="sets-badge">4 Sets x 10-12 Reps</span></div>
                        <div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=rdl+form" target="_blank" class="video-btn">Watch Demo</a></div>
                    </div>
                </div>
            </div>
            
            <p style="text-align:center; padding:10px; color:#aaa;">*Repeat Cycle (Push B, Pull B, Legs B) focusing on isolation and higher reps.</p>
        </div>

        <!-- 2. BRO SPLIT -->
        <div id="bro" class="workout-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">The classic bodybuilder split. One muscle group per day, focused training.</p>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">MONDAY: CHEST DAY <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/flat bench press.jpeg" class="ex-img"><div class="ex-details"><h3>Flat Bench</h3><span class="sets-badge">5 Sets x 6-10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/incline dumbell press.jpeg" class="ex-img"><div class="ex-details"><h3>Incline DB Press</h3><span class="sets-badge">4 Sets x 10 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=incline+db+press" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Cable Fly.jpeg" class="ex-img"><div class="ex-details"><h3>Cable Fly</h3><span class="sets-badge">4 Sets x 12-15 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=cable+fly" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>

            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">TUESDAY: BACK DAY <span>&#9660;</span></div><div class="day-content"><p>Deadlifts, Rows, Lat Pulldowns, Shrugs.</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">WEDNESDAY: LEG DAY <span>&#9660;</span></div><div class="day-content"><p>Squats, Leg Press, Extensions, Curls, Calves.</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">THURSDAY: SHOULDERS <span>&#9660;</span></div><div class="day-content"><p>OHP, Lateral Raises, Front Raises, Face Pulls.</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">FRIDAY: ARM DAY <span>&#9660;</span></div><div class="day-content"><p>Barbell Curls, Skullcrushers, Preacher Curls, Pushdowns.</p></div></div>
        </div>

        <!-- 3. UPPER LOWER -->
        <div id="ul" class="workout-plan">
            <p style="text-align:center; color:#94a3b8; margin-bottom:20px;">Great for strength accumulation. Heavy compounds focus.</p>

            <div class="day-card">
                <div class="day-header" onclick="toggleDay(this)">DAY 1: UPPER POWER <span>&#9660;</span></div>
                <div class="day-content">
                    <div class="exercise-item"><img src="images/Bench Press.jpeg" class="ex-img"><div class="ex-details"><h3>Bench Press</h3><span class="sets-badge">5 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=bench+press" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Pendlay Row.jpeg" class="ex-img"><div class="ex-details"><h3>Pendlay Row</h3><span class="sets-badge">5 Sets x 5 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=pendlay+row" target="_blank" class="video-btn">Watch Demo</a></div></div>
                    <div class="exercise-item"><img src="images/Overhead Press.jpeg" class="ex-img"><div class="ex-details"><h3>Overhead Press</h3><span class="sets-badge">3 Sets x 6 Reps</span></div><div class="video-btn-container"><a href="https://www.youtube.com/results?search_query=overhead+press" target="_blank" class="video-btn">Watch Demo</a></div></div>
                </div>
            </div>
            
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">DAY 2: LOWER POWER <span>&#9660;</span></div><div class="day-content"><p>Squats (5x5), RDL (3x8), Leg Press (3x10).</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">DAY 3: UPPER HYPERTROPHY <span>&#9660;</span></div><div class="day-content"><p>Incline Bench (3x10), Cable Row (3x12), Lateral Raise (4x15).</p></div></div>
            <div class="day-card"><div class="day-header" onclick="toggleDay(this)">DAY 4: LOWER HYPERTROPHY <span>&#9660;</span></div><div class="day-content"><p>Front Squat (3x10), Lunges (3x12), Leg Curls (4x15).</p></div></div>
        </div>

    </div>

    <!-- NUTRITION CONTENT -->
    <div id="nutrition" class="content-area">
        <div class="safety-box" style="background: #203a20; border-color: #2ecc71;">
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-utensils"></i> FREQUENCY</h3>
                <p>Eat every 3-4 hours. Do not skip meals. If you miss a meal, you miss an opportunity to grow.</p>
            </div>
             <div class="safety-item">
                <h3 style="color: #2ecc71;"><i class="fa-solid fa-drumstick-bite"></i> PROTEIN</h3>
                <p>Aim for 1.6g to 2g of protein per kg of bodyweight. This provides the building blocks for new muscle tissue.</p>
            </div>
        </div>

        <h2 style="text-align:center; margin-bottom:30px;">Hardgainer Meal Plan</h2>
        
        <!-- Meal 1 -->
        <div class="meal-card">
            <div class="meal-title">🥞 Breakfast (High Calorie Start)</div>
            <div class="food-option">
                <strong>Option A: Mass Shake</strong>
                <span>2 Cups Whole Milk, 1 Cup Oats, 2 Scoops Whey, 2 tbsp Peanut Butter, 1 Banana. Blend it. (~1000 kcal)</span>
            </div>
            <div class="food-option">
                <strong>Option B: Eggs & Avo</strong>
                <span>4 Whole Eggs, 2 Slices Toast with Butter, 1 Whole Avocado. (~800 kcal)</span>
            </div>
        </div>

        <!-- Meal 2 -->
        <div class="meal-card">
            <div class="meal-title">🥜 Morning Snack (Dense Energy)</div>
            <div class="food-option">
                <strong>Trail Mix</strong>
                <span>Large handful of Almonds, Cashews, and Dried Fruit. Calorie dense and easy to eat.</span>
            </div>
        </div>

        <!-- Meal 3 -->
        <div class="meal-card">
            <div class="meal-title">🍝 Lunch (Carb Heavy)</div>
            <div class="food-option">
                <strong>Pasta Bolognese</strong>
                <span>200g Ground Beef (15% fat), Large portion of Pasta, Marinara Sauce, Cheese.</span>
            </div>
        </div>

        <!-- Meal 4 -->
        <div class="meal-card">
            <div class="meal-title">🥯 Pre-Workout (Performance)</div>
            <div class="food-option">
                <strong>Bagel & Honey</strong>
                <span>1 Whole Bagel with Cream Cheese or Honey. Fast digesting carbs for energy.</span>
            </div>
        </div>

        <!-- Meal 5 -->
        <div class="meal-card">
            <div class="meal-title">🥩 Dinner (Protein & Fats)</div>
            <div class="food-option">
                <strong>Steak & Potatoes</strong>
                <span>250g Ribeye or Sirloin Steak, Mashed Potatoes with Butter, Green Beans.</span>
            </div>
        </div>
        
        <div class="meal-card" style="border-left-color:#9b59b6;">
            <div class="meal-title" style="color:#9b59b6;">💊 Weight Gain Supplements</div>
            <div class="food-option">
                <strong>Creatine</strong>
                <span>5g Daily. Increases water retention in muscles (good for size) and strength.</span>
            </div>
            <div class="food-option">
                <strong>Mass Gainer (Optional)</strong>
                <span>Only use if you physically cannot eat enough real food.</span>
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
