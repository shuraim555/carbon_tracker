<?php
// ============================================
// DASHBOARD BACKEND - Database se real data
// ============================================
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Agar login nahi hai toh login page pe bhej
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

// ============================================
// 1. TOTAL EMISSIONS (All time)
// ============================================
$stmt = $pdo->prepare("SELECT SUM(emissions) as total FROM carbon_entries WHERE user_id = ?");
$stmt->execute([$userId]);
$totalEmissions = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// ============================================
// 2. MONTHLY AVERAGE (Last 30 days)
// ============================================
$stmt = $pdo->prepare("
    SELECT AVG(daily_total) as avg_monthly 
    FROM (
        SELECT DATE(entry_date) as date, SUM(emissions) as daily_total
        FROM carbon_entries 
        WHERE user_id = ? AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(entry_date)
    ) as daily_data
");
$stmt->execute([$userId]);
$monthlyAvg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_monthly'] ?? 0;

// ============================================
// 3. CARBON SAVED (Assuming 20% reduction from average)
// ============================================
// Simplified: Agar user ne suggestions follow kiye toh saved calculate karo
$carbonSaved = $totalEmissions * 0.2; // Example logic

// ============================================
// 4. TREES EQUIVALENT (1 tree absorbs ~50kg CO2 per year)
// ============================================
$treesEquivalent = floor($totalEmissions / 50);

// ============================================
// 5. WEEKLY DATA (Last 7 days)
// ============================================
$weeklyData = [];
for ($i = 0; $i < 7; $i++) {
    $weeklyData[$i] = 0;
}

$stmt = $pdo->prepare("
    SELECT DAYOFWEEK(entry_date) as day_of_week, SUM(emissions) as total
    FROM carbon_entries 
    WHERE user_id = ? AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DAYOFWEEK(entry_date)
");
$stmt->execute([$userId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// MySQL DAYOFWEEK: 1=Sunday, 2=Monday, ..., 7=Saturday
// Humein Monday=0, Tuesday=1... chahiye for display
foreach ($results as $row) {
    $dayOfWeek = $row['day_of_week'];
    // Convert to our index (Monday first)
    if ($dayOfWeek == 1) $index = 6; // Sunday
    else $index = $dayOfWeek - 2; // Monday=0, Tuesday=1...
    if ($index >= 0 && $index < 7) {
        $weeklyData[$index] = $row['total'];
    }
}

$maxWeeklyValue = max(array_merge($weeklyData, [1]));

// ============================================
// 6. RECENT ACTIVITIES (Last 10 entries)
// ============================================
$stmt = $pdo->prepare("
    SELECT activity_type, emissions, entry_date 
    FROM carbon_entries 
    WHERE user_id = ? 
    ORDER BY entry_date DESC, created_at DESC 
    LIMIT 10
");
$stmt->execute([$userId]);
$recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbon Tracker | Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1600');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            position: relative;
            min-height: 100vh;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.5) 100%);
            z-index: -1;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.15);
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

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .logo span {
            color: #4ade80;
        }

        .nav-links {
            display: flex;
            gap: 1rem;
            list-style: none;
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            color: white;
            font-weight: 500;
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

        .user-name {
            color: white;
            font-weight: 600;
        }

        .logout-btn {
            background: rgba(239,68,68,0.8);
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 20px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
        }

        .logout-btn:hover {
            background: #ef4444;
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 3rem;
            color: white;
        }

        .page-header p {
            color: rgba(255,255,255,0.9);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-title {
            color: rgba(255,255,255,0.8);
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #4ade80;
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-title {
            font-size: 1.3rem;
            color: white;
            text-align: center;
            margin-bottom: 1rem;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            gap: 2rem;
            justify-content: center;
            padding: 2rem 0;
        }

        .bar-item {
            text-align: center;
            flex: 1;
        }

        .bar {
            background: linear-gradient(180deg, #4ade80 0%, #22c55e 100%);
            height: var(--height);
            min-height: 30px;
            border-radius: 12px 12px 0 0;
            transition: height 0.5s ease;
        }

        .bar-label {
            color: white;
            margin-top: 0.5rem;
        }

        .bar-value {
            color: #4ade80;
            font-weight: bold;
        }

        .activities {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
        }

        .activities-title {
            font-size: 1.3rem;
            color: white;
            margin-bottom: 1rem;
        }

        .activity-item {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: white;
        }

        .activity-date {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.6);
        }

        .no-activities {
            text-align: center;
            padding: 2rem;
            color: rgba(255,255,255,0.6);
        }

        footer {
            background: rgba(0,0,0,0.5);
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 3rem;
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
            }
            .chart-bars {
                flex-direction: column;
                gap: 1rem;
            }
            .bar {
                height: 40px !important;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Carbon<span>Tracker</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="calculator.php">Calculator</a></li>
                <li><a href="suggestions.php">Suggestions</a></li>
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
            <h1>Your Carbon Dashboard</h1>
            <p>Track your progress and environmental impact</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-title">Total Emissions</div>
                <div class="stat-value"><?php echo number_format($totalEmissions, 1); ?></div>
                <div>kg CO2e</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Monthly Average</div>
                <div class="stat-value"><?php echo number_format($monthlyAvg, 1); ?></div>
                <div>kg CO2e/month</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Carbon Saved</div>
                <div class="stat-value"><?php echo number_format($carbonSaved, 1); ?></div>
                <div>kg CO2e</div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Trees Equivalent</div>
                <div class="stat-value"><?php echo $treesEquivalent; ?></div>
                <div>trees planted</div>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-title">Weekly Carbon Emissions</div>
            <div class="chart-bars">
                <?php
                $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                for ($i = 0; $i < 7; $i++):
                    $height = ($weeklyData[$i] / $maxWeeklyValue) * 150;
                    $height = max($height, 5); // Minimum height for visibility
                ?>
                <div class="bar-item">
                    <div class="bar" style="height: <?php echo $height; ?>px;"></div>
                    <div class="bar-label"><?php echo $days[$i]; ?></div>
                    <div class="bar-value"><?php echo number_format($weeklyData[$i], 1); ?> kg</div>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <div class="activities">
            <div class="activities-title">Recent Activities</div>
            <?php if (count($recentActivities) === 0): ?>
                <div class="no-activities">
                    No activities yet. <a href="calculator.php" style="color: #4ade80;">Use the calculator</a> to add your first carbon entry!
                </div>
            <?php else: ?>
                <?php foreach ($recentActivities as $activity): ?>
                <div class="activity-item">
                    <div>
                        <span><?php echo htmlspecialchars($activity['activity_type']); ?></span>
                        <div class="activity-date"><?php echo date('d M Y', strtotime($activity['entry_date'])); ?></div>
                    </div>
                    <div><?php echo number_format($activity['emissions'], 1); ?> kg CO2e</div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>✨ Made by <strong style="color: #4ade80;">Shuraim</strong> | Together for a greener planet ✨</p>
    </footer>

    <script>
        // Sirf animations aur minor interactions ke liye JS, data PHP se aa chuka hai
        console.log('Dashboard loaded - PHP Version');
        
        // Optional: Add animation to bars on load
        window.addEventListener('load', function() {
            const bars = document.querySelectorAll('.bar');
            bars.forEach(bar => {
                const height = bar.style.height;
                bar.style.height = '0px';
                setTimeout(() => {
                    bar.style.height = height;
                }, 100);
            });
        });
    </script>
</body>
</html>