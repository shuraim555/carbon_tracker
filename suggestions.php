<?php
// ============================================
// SUGGESTIONS PAGE - Eco tips and challenges
// ============================================
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'carbon_tracker';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$message = '';
$messageType = '';

// ============================================
// TIPS DATA (Static tips with IDs)
// ============================================
$tips = [
    'transport' => [
        'icon' => '🚗',
        'title' => 'Sustainable Transport',
        'description' => 'Use public transport, bike, or walk instead of driving alone. Carpool when possible.',
        'co2_saved' => 21,
        'impact' => 'Saves 21kg CO2/year'
    ],
    'energy' => [
        'icon' => '💡',
        'title' => 'Energy Efficiency',
        'description' => 'Switch to LED bulbs, unplug electronics when not in use, use energy-efficient appliances.',
        'co2_saved' => 45,
        'impact' => 'Saves 45kg CO2/year'
    ],
    'diet' => [
        'icon' => '🥬',
        'title' => 'Plant-Based Diet',
        'description' => 'Reduce meat and dairy consumption. Try meatless Mondays!',
        'co2_saved' => 468,
        'impact' => 'Saves 468kg CO2/year'
    ],
    'waste' => [
        'icon' => '♻️',
        'title' => 'Reduce, Reuse, Recycle',
        'description' => 'Properly sort waste, use reusable bags/bottles, compost food scraps.',
        'co2_saved' => 150,
        'impact' => 'Saves 150kg CO2/year'
    ],
    'water' => [
        'icon' => '💧',
        'title' => 'Water Conservation',
        'description' => 'Take shorter showers, fix leaks, use water-efficient fixtures.',
        'co2_saved' => 35,
        'impact' => 'Saves 35kg CO2/year'
    ],
    'heating' => [
        'icon' => '🌡️',
        'title' => 'Smart Heating/Cooling',
        'description' => 'Lower thermostat in winter, use fans instead of AC when possible.',
        'co2_saved' => 200,
        'impact' => 'Saves 200kg CO2/year'
    ]
];

// ============================================
// CREATE TIPS TABLE IF NOT EXISTS
// ============================================
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_tips (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            tip_id VARCHAR(50) NOT NULL,
            completed BOOLEAN DEFAULT FALSE,
            completed_at TIMESTAMP NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_user_tip (user_id, tip_id)
        )
    ");
} catch(PDOException $e) {
    // Table might already exist
}

// ============================================
// GET USER'S COMPLETED TIPS
// ============================================
$stmt = $pdo->prepare("SELECT tip_id FROM user_tips WHERE user_id = ? AND completed = TRUE");
$stmt->execute([$userId]);
$completedTips = $stmt->fetchAll(PDO::FETCH_COLUMN);
$completedCount = count($completedTips);
$totalTips = count($tips);
$challengeProgress = ($totalTips > 0) ? ($completedCount / $totalTips) * 100 : 0;

// ============================================
// HANDLE TIP COMPLETION (AJAX or POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_tip'])) {
    $tipId = $_POST['tip_id'] ?? '';
    
    if (isset($tips[$tipId])) {
        // Check if already completed
        $stmt = $pdo->prepare("SELECT id FROM user_tips WHERE user_id = ? AND tip_id = ?");
        $stmt->execute([$userId, $tipId]);
        
        if ($stmt->fetch()) {
            // Update existing
            $stmt = $pdo->prepare("UPDATE user_tips SET completed = TRUE, completed_at = NOW() WHERE user_id = ? AND tip_id = ?");
            $stmt->execute([$userId, $tipId]);
        } else {
            // Insert new
            $stmt = $pdo->prepare("INSERT INTO user_tips (user_id, tip_id, completed, completed_at) VALUES (?, ?, TRUE, NOW())");
            $stmt->execute([$userId, $tipId]);
        }
        
        $message = "🎉 Great job! You've completed this tip!";
        $messageType = "success";
        
        // Refresh completed tips
        $stmt = $pdo->prepare("SELECT tip_id FROM user_tips WHERE user_id = ? AND completed = TRUE");
        $stmt->execute([$userId]);
        $completedTips = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $completedCount = count($completedTips);
        $challengeProgress = ($totalTips > 0) ? ($completedCount / $totalTips) * 100 : 0;
    }
}

// ============================================
// HANDLE JOIN CHALLENGE
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_challenge'])) {
    $stmt = $pdo->prepare("UPDATE users SET challenge_joined = TRUE, challenge_joined_at = NOW() WHERE id = ?");
    $stmt->execute([$userId]);
    $message = "🎯 You've joined the 30-Day Carbon Reduction Challenge! Start completing tips!";
    $messageType = "success";
}

// ============================================
// CHECK IF USER JOINED CHALLENGE
// ============================================
$stmt = $pdo->prepare("SELECT challenge_joined FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);
$hasJoinedChallenge = $userData['challenge_joined'] ?? false;

// ============================================
// GET USER'S TOTAL CARBON SAVINGS FROM COMPLETED TIPS
// ============================================
$totalCarbonSaved = 0;
foreach ($completedTips as $tipId) {
    if (isset($tips[$tipId])) {
        $totalCarbonSaved += $tips[$tipId]['co2_saved'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbon Tracker | Suggestions</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-image: url('https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?q=80&w=974&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D');
            background-size: cover;
            background-attachment: fixed;
            min-height: 100vh;
        }
        body::before { 
            content: ''; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: linear-gradient(135deg, rgba(0,0,0,0.65) 0%, rgba(0,0,0,0.5) 100%); 
            z-index: -1; 
        }
        .navbar { 
            background: rgba(255,255,255,0.12); 
            backdrop-filter: blur(15px); 
            border-bottom: 1px solid rgba(255,255,255,0.2); 
            position: sticky; 
            top: 0; 
            z-index: 1000; 
        }
        .nav-container { 
            max-width: 1200px; 
            margin: 0 auto; 
            padding: 1rem 2rem; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            flex-wrap: wrap; 
            gap: 1rem; 
        }
        .logo { font-size: 1.8rem; font-weight: bold; color: white; text-decoration: none; }
        .logo span { color: #4ade80; }
        .nav-links { display: flex; gap: 1rem; list-style: none; flex-wrap: wrap; }
        .nav-links a { 
            text-decoration: none; 
            color: white; 
            padding: 8px 16px; 
            border-radius: 8px; 
            transition: all 0.3s;
        }
        .nav-links a:hover, .nav-links a.active { 
            background: rgba(74,222,128,0.2); 
            color: #4ade80; 
        }
        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 1rem; 
            background: rgba(0,0,0,0.3); 
            padding: 5px 15px; 
            border-radius: 50px; 
        }
        .user-name { color: white; font-weight: 600; }
        .logout-btn { 
            background: rgba(239,68,68,0.8); 
            color: white; 
            border: none; 
            padding: 6px 14px; 
            border-radius: 20px; 
            cursor: pointer; 
            text-decoration: none;
            transition: all 0.3s;
        }
        .logout-btn:hover { background: #ef4444; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { text-align: center; margin-bottom: 2rem; }
        .page-header h1 { font-size: 3rem; color: white; }
        .page-header h1 span { color: #4ade80; }
        .page-header p { color: rgba(255,255,255,0.8); margin-top: 0.5rem; }
        
        .stats-banner {
            background: rgba(74,222,128,0.1);
            border-radius: 20px;
            padding: 1rem 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 1rem;
            text-align: center;
            border: 1px solid rgba(74,222,128,0.3);
        }
        .stat-item {
            flex: 1;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #4ade80;
        }
        .stat-label {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.7);
        }
        
        .tips-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); 
            gap: 1.5rem; 
            margin-bottom: 2rem; 
        }
        .tip-card { 
            background: rgba(255,255,255,0.08); 
            backdrop-filter: blur(12px); 
            border-radius: 24px; 
            padding: 1.5rem; 
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .tip-card:hover { 
            transform: translateY(-5px); 
            background: rgba(255,255,255,0.12); 
        }
        .tip-card.completed { 
            border: 2px solid #4ade80; 
            background: rgba(74,222,128,0.15);
        }
        .tip-card.completed::after {
            content: '✓';
            position: absolute;
            top: 10px;
            right: 15px;
            font-size: 1.5rem;
            color: #4ade80;
            font-weight: bold;
        }
        .tip-icon { font-size: 2.5rem; margin-bottom: 1rem; }
        .tip-title { font-size: 1.3rem; color: white; margin-bottom: 0.5rem; }
        .tip-description { color: rgba(255,255,255,0.7); line-height: 1.5; }
        .tip-impact { 
            margin-top: 0.8rem; 
            padding-top: 0.8rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            color: #4ade80;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .tip-btn {
            margin-top: 1rem;
            padding: 8px 20px;
            background: rgba(74,222,128,0.2);
            border: 1px solid #4ade80;
            border-radius: 50px;
            color: #4ade80;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        .tip-btn:hover {
            background: #4ade80;
            color: #1a2a1f;
        }
        .tip-btn.completed-btn {
            background: #4ade80;
            color: #1a2a1f;
            cursor: default;
            opacity: 0.7;
        }
        
        .challenge-section { 
            background: rgba(125, 169, 147, 0.3); 
            backdrop-filter: blur(12px); 
            border-radius: 24px; 
            padding: 2rem; 
            text-align: center; 
        }
        .challenge-title { font-size: 1.5rem; color: white; margin-bottom: 0.5rem; }
        .challenge-subtitle { color: rgba(255,255,255,0.7); margin-bottom: 1rem; }
        .progress-bar { 
            background: rgba(255,255,255,0.2); 
            border-radius: 50px; 
            height: 30px; 
            margin: 1rem 0; 
            overflow: hidden; 
        }
        .progress-fill { 
            background: #4ade80; 
            height: 100%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: bold;
            color: #1a2a1f;
            transition: width 0.5s ease;
        }
        .btn-challenge { 
            background: #4ade80; 
            border: none; 
            padding: 12px 30px; 
            border-radius: 50px; 
            font-weight: bold; 
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
        }
        .btn-challenge:hover {
            transform: translateY(-2px);
            background: #60e8a0;
        }
        .btn-challenge:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 1rem;
            text-align: center;
            animation: fadeInUp 0.3s ease;
        }
        .alert-success {
            background: rgba(74,222,128,0.2);
            border: 1px solid #4ade80;
            color: #4ade80;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        footer { 
            background: rgba(0,0,0,0.4); 
            color: white; 
            text-align: center; 
            padding: 2rem; 
            margin-top: 3rem; 
        }
        @media (max-width: 768px) { 
            .nav-container { flex-direction: column; }
            .stats-banner { flex-direction: column; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Carbon<span>Tracker</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="calculator.php">Calculator</a></li>
                <li><a href="suggestions.php" class="active">Suggestions</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
            <div class="user-info">
                <span class="user-name">👋 <?php echo htmlspecialchars($userName); ?></span>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Eco <span>Suggestions</span></h1>
            <p>Personalized tips to reduce your carbon footprint</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- Stats Banner -->
        <div class="stats-banner">
            <div class="stat-item">
                <div class="stat-value"><?php echo $completedCount; ?>/<?php echo $totalTips; ?></div>
                <div class="stat-label">Tips Completed</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo number_format($totalCarbonSaved); ?> kg</div>
                <div class="stat-label">CO2 Saved Potential</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo round($challengeProgress); ?>%</div>
                <div class="stat-label">Challenge Progress</div>
            </div>
        </div>

        <!-- Tips Grid -->
        <div class="tips-grid">
            <?php foreach ($tips as $tipId => $tip): ?>
                <?php $isCompleted = in_array($tipId, $completedTips); ?>
                <div class="tip-card <?php echo $isCompleted ? 'completed' : ''; ?>" data-tip="<?php echo $tipId; ?>">
                    <div class="tip-icon"><?php echo $tip['icon']; ?></div>
                    <div class="tip-title"><?php echo htmlspecialchars($tip['title']); ?></div>
                    <div class="tip-description"><?php echo htmlspecialchars($tip['description']); ?></div>
                    <div class="tip-impact">🌍 <?php echo $tip['impact']; ?></div>
                    
                    <?php if (!$isCompleted): ?>
                        <form method="POST" action="" style="margin-top: 1rem;">
                            <input type="hidden" name="tip_id" value="<?php echo $tipId; ?>">
                            <button type="submit" name="mark_tip" class="tip-btn">✓ Mark as Completed</button>
                        </form>
                    <?php else: ?>
                        <button class="tip-btn completed-btn" disabled>✓ Completed!</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Challenge Section -->
        <div class="challenge-section">
            <div class="challenge-title">🎯 30-Day Carbon Reduction Challenge</div>
            <div class="challenge-subtitle">Complete all <?php echo $totalTips; ?> tips to become a Climate Champion!</div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo $challengeProgress; ?>%">
                    <?php echo round($challengeProgress); ?>% Complete
                </div>
            </div>
            
            <?php if (!$hasJoinedChallenge): ?>
                <form method="POST" action="">
                    <button type="submit" name="join_challenge" class="btn-challenge">🚀 Join Challenge</button>
                </form>
            <?php else: ?>
                <button class="btn-challenge" disabled style="opacity: 0.7;">✅ You're in the Challenge!</button>
                <?php if ($completedCount === $totalTips): ?>
                    <div style="margin-top: 1rem; color: #4ade80; font-weight: bold;">
                        🏆 Congratulations! You've completed all tips! You're a Climate Champion! 🏆
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>✨ Made by <strong style="color: #4ade80;">Shuraim</strong> | Together for a greener planet ✨</p>
    </footer>
</body>
</html>