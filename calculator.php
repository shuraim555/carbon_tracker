<?php
// ============================================
// CALCULATOR BACKEND - Database mein save karna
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

// ============================================
// EMISSION FACTORS (kg CO2 per unit)
// ============================================
$emissionFactors = [
    'car' => 0.21,        // per km
    'flight' => 0.25,     // per hour
    'electricity' => 0.45, // per kWh
    'meat' => 4.5,        // per meal
    'public' => 0.08      // per km
];

$activityNames = [
    'car' => 'Car Travel',
    'flight' => 'Flight',
    'electricity' => 'Electricity',
    'meat' => 'Meat Consumption',
    'public' => 'Public Transport'
];

// ============================================
// FORM SUBMISSION HANDLER
// ============================================
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_entry'])) {
    $activityType = $_POST['activity_type'] ?? '';
    $quantity = floatval($_POST['quantity'] ?? 0);
    $entryDate = $_POST['entry_date'] ?? date('Y-m-d');
    
    // Calculate emissions
    if (isset($emissionFactors[$activityType]) && $quantity > 0) {
        $emissions = $quantity * $emissionFactors[$activityType];
        $activityName = $activityNames[$activityType];
        
        // Save to database
        try {
            $stmt = $pdo->prepare("
                INSERT INTO carbon_entries (user_id, activity_type, emissions, quantity, entry_date) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $activityName, $emissions, $quantity, $entryDate]);
            $message = "✅ Carbon entry saved successfully!";
            $messageType = "success";
        } catch(PDOException $e) {
            $message = "❌ Error saving entry: " . $e->getMessage();
            $messageType = "error";
        }
    } else {
        $message = "❌ Please enter valid quantity";
        $messageType = "error";
    }
}

// ============================================
// LOAD RECENT ACTIVITIES (Last 10 entries)
// ============================================
$stmt = $pdo->prepare("
    SELECT activity_type, emissions, quantity, entry_date 
    FROM carbon_entries 
    WHERE user_id = ? 
    ORDER BY entry_date DESC, created_at DESC 
    LIMIT 10
");
$stmt->execute([$userId]);
$recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// AJAX HANDLER (For real-time calculation)
// ============================================
if (isset($_GET['ajax']) && $_GET['ajax'] == 'calculate') {
    header('Content-Type: application/json');
    $type = $_GET['type'] ?? '';
    $qty = floatval($_GET['qty'] ?? 0);
    
    if (isset($emissionFactors[$type]) && $qty > 0) {
        $emissions = $qty * $emissionFactors[$type];
        $drivingEq = $emissions / 0.21; // km equivalent
        $treesNeeded = $emissions / 50; // trees needed
        
        echo json_encode([
            'success' => true,
            'emissions' => round($emissions, 2),
            'drivingEq' => round($drivingEq, 1),
            'treesNeeded' => round($treesNeeded, 2)
        ]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbon Tracker | Calculator</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-image: url('https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?w=1600');
            background-size: cover;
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
        .nav-links a { text-decoration: none; color: white; padding: 8px 16px; border-radius: 8px; }
        .nav-links a:hover, .nav-links a.active { background: rgba(74,222,128,0.2); color: #4ade80; }
        .user-info { display: flex; align-items: center; gap: 1rem; background: rgba(0,0,0,0.3); padding: 5px 15px; border-radius: 50px; }
        .user-name { color: white; font-weight: 600; }
        .logout-btn { background: rgba(239,68,68,0.8); color: white; border: none; padding: 6px 14px; border-radius: 20px; cursor: pointer; text-decoration: none; }
        .login-btn-nav { background: rgba(74,222,128,0.2); color: #4ade80; padding: 6px 14px; border-radius: 20px; text-decoration: none; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { text-align: center; margin-bottom: 2rem; }
        .page-header h1 { font-size: 3rem; color: white; }
        .page-header h1 span { color: #4ade80; }
        .calculator-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; }
        .form-section, .result-section {
            background: rgba(255,255,255,0.08);
            backdrop-filter: blur(12px);
            border-radius: 24px;
            padding: 2rem;
        }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; color: white; }
        select, input {
            width: 100%;
            padding: 12px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 12px;
            color: white;
        }
        select option { background: #1a1a2e; }
        .btn {
            width: 100%;
            padding: 12px;
            border-radius: 50px;
            border: none;
            background: #4ade80;
            color: #1a2a1f;
            font-weight: bold;
            cursor: pointer;
            font-size: 1rem;
        }
        .btn:hover { background: #60e8a0; transform: translateY(-2px); transition: all 0.3s; }
        .result-card { text-align: center; padding: 1.5rem; background: rgba(74,222,128,0.1); border-radius: 20px; margin-bottom: 1rem; }
        .result-value { font-size: 3rem; font-weight: bold; color: #4ade80; }
        .comparison-item { display: flex; justify-content: space-between; padding: 0.8rem; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .comparison-value { color: #4ade80; font-weight: bold; }
        .activities-list { margin-top: 2rem; background: rgba(255,255,255,0.08); border-radius: 24px; padding: 1.5rem; }
        .activities-title { font-size: 1.3rem; color: white; margin-bottom: 1rem; }
        .activity-item { display: flex; justify-content: space-between; padding: 0.8rem; border-bottom: 1px solid rgba(255,255,255,0.1); color: white; }
        .activity-date { font-size: 0.8rem; color: rgba(255,255,255,0.6); }
        .no-activities { text-align: center; padding: 2rem; color: rgba(255,255,255,0.6); }
        .message {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .message.success { background: rgba(74,222,128,0.2); color: #4ade80; border: 1px solid #4ade80; }
        .message.error { background: rgba(239,68,68,0.2); color: #ef4444; border: 1px solid #ef4444; }
        footer { background: rgba(0,0,0,0.4); color: white; text-align: center; padding: 2rem; margin-top: 3rem; }
        @media (max-width: 768px) { .calculator-grid { grid-template-columns: 1fr; } .nav-container { flex-direction: column; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Carbon<span>Tracker</span></a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="calculator.php" class="active">Calculator</a></li>
                <li><a href="suggestions.php">Suggestions</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
            <div class="user-info">
                <span class="user-name">👋 <?php echo htmlspecialchars($userName); ?></span>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure?')">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Carbon <span>Calculator</span></h1>
            <p>Calculate your daily carbon emissions</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="calculator-grid">
            <div class="form-section">
                <form method="POST" action="" id="carbonForm">
                    <div class="form-group">
                        <label>Activity Type</label>
                        <select id="activityType" name="activity_type" required>
                            <option value="">Select</option>
                            <option value="car">Car Travel (per km)</option>
                            <option value="flight">Flight (per hour)</option>
                            <option value="electricity">Electricity (per kWh)</option>
                            <option value="meat">Meat (per meal)</option>
                            <option value="public">Public Transport (per km)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" id="quantity" name="quantity" step="any" placeholder="Enter value" required>
                    </div>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" id="entry_date" name="entry_date" required>
                    </div>
                    <button type="submit" name="save_entry" class="btn">Calculate & Save</button>
                </form>
            </div>
            <div class="result-section">
                <div class="result-card">
                    <div class="result-value" id="currentResult">0.00</div>
                    <div>kg CO2 equivalent</div>
                </div>
                <div class="comparison-item">
                    <span>Equivalent to driving</span>
                    <span class="comparison-value" id="drivingEq">0 km</span>
                </div>
                <div class="comparison-item">
                    <span>Trees needed to absorb</span>
                    <span class="comparison-value" id="treesNeeded">0 trees</span>
                </div>
            </div>
        </div>

        <div class="activities-list">
            <div class="activities-title">Recent Calculations</div>
            <?php if (count($recentActivities) === 0): ?>
                <div class="no-activities">No calculations yet. Use the calculator above to add your first entry!</div>
            <?php else: ?>
                <?php foreach ($recentActivities as $activity): ?>
                <div class="activity-item">
                    <div>
                        <span><?php echo htmlspecialchars($activity['activity_type']); ?></span>
                        <div class="activity-date">
                            <?php echo date('d M Y', strtotime($activity['entry_date'])); ?>
                            (<?php echo $activity['quantity']; ?> units)
                        </div>
                    </div>
                    <div><?php echo number_format($activity['emissions'], 2); ?> kg CO2e</div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>✨ Made by <strong style="color: #4ade80;">Shuraim</strong> | Together for a greener planet ✨</p>
    </footer>

    <script>
        // Real-time calculation using AJAX (without page reload)
        const activitySelect = document.getElementById('activityType');
        const quantityInput = document.getElementById('quantity');
        const resultSpan = document.getElementById('currentResult');
        const drivingEqSpan = document.getElementById('drivingEq');
        const treesNeededSpan = document.getElementById('treesNeeded');

        async function updateRealTimeCalculation() {
            const type = activitySelect.value;
            const qty = parseFloat(quantityInput.value);
            
            if (!type || isNaN(qty) || qty <= 0) {
                resultSpan.textContent = '0.00';
                drivingEqSpan.textContent = '0 km';
                treesNeededSpan.textContent = '0 trees';
                return;
            }
            
            try {
                const response = await fetch(`calculator.php?ajax=calculate&type=${type}&qty=${qty}`);
                const data = await response.json();
                
                if (data.success) {
                    resultSpan.textContent = data.emissions;
                    drivingEqSpan.textContent = data.drivingEq + ' km';
                    treesNeededSpan.textContent = data.treesNeeded + ' trees';
                }
            } catch (error) {
                console.error('Calculation error:', error);
            }
        }

        // Set default date to today
        const dateInput = document.getElementById('entry_date');
        if (dateInput) {
            const today = new Date().toISOString().split('T')[0];
            dateInput.value = today;
        }
        
        // Add event listeners
        activitySelect.addEventListener('change', updateRealTimeCalculation);
        quantityInput.addEventListener('input', updateRealTimeCalculation);
        
        // Initial calculation (if any values pre-filled)
        updateRealTimeCalculation();
    </script>
</body>
</html>