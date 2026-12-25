<?php
require_once __DIR__ . "/security_session.php";
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

/**
 * 1. FETCH CLEAN DATA
 * Using DISTINCT name to ensure no visual repetition even if DB has duplicates
 */
$sql = "SELECT DISTINCT name, muscle, difficulty, video_link FROM exercise_library ORDER BY muscle ASC, name ASC";
$result = mysqli_query($conn, $sql);

$muscle_groups = [];
$exercises = [];

if ($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $exercises[] = $row;
        $muscle_groups[] = $row['muscle'];
    }
}
$muscle_groups = array_unique($muscle_groups);
sort($muscle_groups);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>Exercise Library | FitnessPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@700&family=Poppins:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand: #f1c40f;
            --brand-glow: rgba(241,196,15, 0.3);
            --bg: #101210;
            --card: rgba(27,32,27, 0.85);
            --border: rgba(255,255,255, 0.08);
            --text-main: #f8fafc;
            --text-dim: #9ca89b;
            --accent: #b9f34b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        
        body { 
            background: var(--bg); 
            color: var(--text-main); 
            min-height: 100vh;
            background-image: 
                radial-gradient(circle at 50% 0%, rgba(241,196,15, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(185,243,75, 0.05) 0%, transparent 50%);
            padding: 20px 15px 40px 15px;
            overflow-x: hidden;
        }

        .container { width: 100%; max-width: 1000px; margin: 0 auto; }

        /* --- HEADER --- */
        .header { text-align: center; margin: 30px 0 40px 0; }
        .header h1 { font-size: 2.2rem; font-weight: 900; text-transform: uppercase; letter-spacing: -1px; margin: 0; }
        .header h1 span { color: var(--brand); text-shadow: 0 0 15px var(--brand-glow); }
        .header p { color: var(--text-dim); font-size: 0.8rem; margin-top: 5px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }

        /* --- SEARCH & FILTERS --- */
        .controls { 
            background: var(--card); 
            backdrop-filter: blur(15px);
            padding: 25px;
            border-radius: 28px;
            border: 1px solid var(--border);
            margin-bottom: 35px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .search-wrap { position: relative; }
        .search-wrap i { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: var(--brand); }

        #searchInput {
            width: 100%;
            background: rgba(0,0,0,0.4);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 15px 15px 15px 50px;
            color: white;
            font-size: 16px;
            outline: none;
            transition: 0.3s;
        }
        #searchInput:focus { border-color: var(--brand); box-shadow: 0 0 15px var(--brand-glow); }

        .filter-btns { 
            display: flex; 
            gap: 10px; 
            overflow-x: auto; 
            padding-bottom: 8px; 
            scrollbar-width: none;
        }
        .filter-btns::-webkit-scrollbar { display: none; }

        .filter-btn {
            white-space: nowrap;
            background: rgba(255,255,255,0.03);
            color: var(--text-dim);
            border: 1px solid var(--border);
            padding: 10px 22px;
            border-radius: 14px;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 800;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .filter-btn:hover { background: rgba(255,255,255,0.08); color: white; border-color: white; }
        .filter-btn.active { background: var(--brand); color: #000; border-color: var(--brand); box-shadow: 0 0 15px var(--brand-glow); }

        /* --- EXERCISE GRID --- */
        .ex-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .ex-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 25px;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 220px;
            backdrop-filter: blur(10px);
        }
        .ex-card:hover { 
            transform: translateY(-8px) scale(1.02); 
            border-color: var(--brand); 
            background: rgba(255,255,255,0.02);
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
        }

        .ex-name { font-size: 1.15rem; font-weight: 900; color: white; margin-bottom: 12px; letter-spacing: -0.5px; line-height: 1.2; }
        
        .badges { display: flex; gap: 8px; margin-bottom: 25px; flex-wrap: wrap; }
        .badge { padding: 5px 12px; border-radius: 8px; font-size: 0.6rem; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
        
        .b-muscle { background: rgba(185,243,75, 0.1); color: var(--accent); border: 1px solid rgba(185,243,75, 0.2); }
        .b-diff { background: rgba(255,255,255, 0.05); color: #fff; border: 1px solid rgba(255,255,255, 0.1); }
        .b-diff.Beginner { color: #2ecc71; border-color: #2ecc71; background: rgba(46,204,113, 0.05); }
        .b-diff.Advanced { color: var(--danger); border-color: var(--danger); background: rgba(255,71,87, 0.05); }

        .btn-watch {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            padding: 15px;
            background: rgba(255,255,255,0.03);
            color: white;
            text-decoration: none;
            border-radius: 18px;
            font-weight: 900;
            font-size: 0.8rem;
            transition: 0.3s;
            border: 1px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-watch:hover { 
            background: #e74c3c; 
            border-color: #e74c3c; 
            color: white; 
            box-shadow: 0 10px 25px rgba(231,76,60, 0.3);
            transform: scale(1.02);
        }
        .btn-watch i { font-size: 1.2rem; }

        .back-btn { 
            display: block; width: fit-content; margin: 50px auto; 
            color: var(--text-dim); text-decoration: none; font-weight: 800; 
            text-transform: uppercase; font-size: 0.75rem; letter-spacing: 2px;
            padding: 12px 30px; border: 1px solid var(--border); border-radius: 40px;
            transition: 0.3s;
        }
        .back-btn:hover { border-color: white; color: white; transform: translateX(-5px); }

        @media (max-width: 650px) {
            .ex-grid { grid-template-columns: 1fr; }
            .header h1 { font-size: 1.8rem; }
            .controls { padding: 20px; }
        }
    </style>
<link rel="stylesheet" href="premium-athletic.css">

<link rel="stylesheet" href="cinematic-ui.css">
<link rel="stylesheet" href="fp-ui.css?v=1"><script defer src="fp-ui.js?v=1"></script><link rel="stylesheet" href="fp-finish.css?v=20261225"></head>
<body class="fp-cinema fp-workspace fp-exercises"><nav class="fp-nav" aria-label="FitnessPro navigation"><a class="fp-dashboard-return" href="dashboard.php"><span aria-hidden="true">&#8592;</span> Dashboard</a><a class="fp-brand" href="dashboard.php">FITNESS<span>PRO</span></a><div class="fp-links"><a href="workout_journal.php">Training</a><a href="nutrition_log.php">Nutrition</a><a href="community.php">Community</a></div><a class="fp-account" href="profile.php">Profile</a></nav>

    <div class="container">
        <div class="header">
            <h1>Exercise <span>Library</span></h1>
            <p>Learn exercise technique and proper form.</p>
        </div>

        <div class="controls">
            <div class="search-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Search exercise database..." onkeyup="filterGrid()">
            </div>
            
            <div class="filter-btns">
                <button class="filter-btn active" onclick="filterType('all', this)">All Muscle Groups</button>
                <?php foreach($muscle_groups as $group): ?>
                    <button class="filter-btn" onclick="filterType('<?php echo $group; ?>', this)"><?php echo $group; ?></button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ex-grid" id="grid">
            <?php if (empty($exercises)): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 100px 20px; color: var(--text-dim);">
                    <i class="fa-solid fa-satellite-dish fa-4x" style="opacity:0.1; margin-bottom:20px;"></i>
                    <p style="font-weight:800; text-transform:uppercase; letter-spacing:1px;">No exercises found in this category.</p>
                </div>
            <?php endif; ?>

            <?php foreach($exercises as $ex): ?>
                <div class="ex-card" data-muscle="<?php echo $ex['muscle']; ?>" data-name="<?php echo strtolower($ex['name']); ?>">
                    <div>
                        <div class="ex-name"><?php echo htmlspecialchars($ex['name']); ?></div>
                        <div class="badges">
                            <span class="badge b-muscle"><?php echo $ex['muscle']; ?></span>
                            <span class="badge b-diff <?php echo $ex['difficulty']; ?>"><?php echo $ex['difficulty']; ?></span>
                        </div>
                    </div>
                    
                    <a href="<?php echo $ex['video_link']; ?>" target="_blank" class="btn-watch">
                        <i class="fa-brands fa-youtube"></i> Watch Demonstration
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        
    </div>

    <script>
        function filterGrid() {
            const input = document.getElementById('searchInput').value.toLowerCase();
            const cards = document.querySelectorAll('.ex-card');
            const activeFilter = document.querySelector('.filter-btn.active').innerText;

            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                const muscle = card.getAttribute('data-muscle');
                
                const matchesSearch = name.includes(input);
                const matchesFilter = (activeFilter === 'ALL SECTORS' || muscle.toUpperCase() === activeFilter);

                if (matchesSearch && matchesFilter) {
                    card.style.display = "flex";
                } else {
                    card.style.display = "none";
                }
            });
        }

        function filterType(type, btn) {
            const btns = document.querySelectorAll('.filter-btn');
            btns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            filterGrid(); // Trigger the combined logic
        }
    </script>

<script>const fpQuery=new URLSearchParams(location.search).get('q');if(fpQuery){document.getElementById('searchInput').value=fpQuery;filterGrid();}</script></body>
</html>
