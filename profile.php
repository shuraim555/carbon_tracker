<?php
// ============================================
// PROFILE PAGE - View and edit user profile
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
$message = '';
$messageType = '';

// ============================================
// GET USER DATA FROM DATABASE
// ============================================
$stmt = $pdo->prepare("SELECT id, name, email, monthly_goal, created_at FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Set default monthly goal if not set
$monthlyGoal = $user['monthly_goal'] ?? 50;

// ============================================
// HANDLE PROFILE UPDATE
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $newMonthlyGoal = floatval($_POST['monthly_goal'] ?? 50);
    
    if (empty($name) || empty($email)) {
        $message = "Name and email cannot be empty";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address";
        $messageType = "error";
    } else {
        // Check if email already exists for another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        
        if ($stmt->fetch()) {
            $message = "Email already used by another account";
            $messageType = "error";
        } else {
            // Update user profile
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, monthly_goal = ? WHERE id = ?");
            if ($stmt->execute([$name, $email, $newMonthlyGoal, $userId])) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $user['name'] = $name;
                $user['email'] = $email;
                $monthlyGoal = $newMonthlyGoal;
                $message = "Profile updated successfully!";
                $messageType = "success";
            } else {
                $message = "Failed to update profile";
                $messageType = "error";
            }
        }
    }
}

// ============================================
// HANDLE PASSWORD CHANGE
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Verify current password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!password_verify($currentPassword, $userData['password'])) {
        $message = "Current password is incorrect";
        $messageType = "error";
    } elseif (strlen($newPassword) < 6) {
        $message = "New password must be at least 6 characters";
        $messageType = "error";
    } elseif ($newPassword !== $confirmPassword) {
        $message = "New passwords do not match";
        $messageType = "error";
    } else {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashedPassword, $userId])) {
            $message = "Password changed successfully!";
            $messageType = "success";
        } else {
            $message = "Failed to change password";
            $messageType = "error";
        }
    }
}

// ============================================
// HANDLE RESET DATA
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_data'])) {
    $stmt = $pdo->prepare("DELETE FROM carbon_entries WHERE user_id = ?");
    if ($stmt->execute([$userId])) {
        $message = "All your carbon data has been reset!";
        $messageType = "success";
    } else {
        $message = "Failed to reset data";
        $messageType = "error";
    }
}

// ============================================
// CALCULATE PROGRESS (Current month vs goal)
// ============================================
$currentMonth = date('Y-m');
$stmt = $pdo->prepare("
    SELECT SUM(emissions) as total 
    FROM carbon_entries 
    WHERE user_id = ? AND DATE_FORMAT(entry_date, '%Y-%m') = ?
");
$stmt->execute([$userId, $currentMonth]);
$currentEmissions = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

$progressPercentage = ($monthlyGoal > 0) ? min(($currentEmissions / $monthlyGoal) * 100, 100) : 0;

// ============================================
// GET BADGE BASED ON ACHIEVEMENTS
// ============================================
$stmt = $pdo->prepare("SELECT COUNT(*) as total_entries FROM carbon_entries WHERE user_id = ?");
$stmt->execute([$userId]);
$totalEntries = $stmt->fetch(PDO::FETCH_ASSOC)['total_entries'];

$stmt = $pdo->prepare("SELECT SUM(emissions) as total_emissions FROM carbon_entries WHERE user_id = ?");
$stmt->execute([$userId]);
$totalEmissions = $stmt->fetch(PDO::FETCH_ASSOC)['total_emissions'] ?? 0;

if ($totalEmissions < 100) {
    $badge = "🌱 Eco Beginner";
    $badgeColor = "#a3e635";
} elseif ($totalEmissions < 500) {
    $badge = "🍃 Green Guardian";
    $badgeColor = "#4ade80";
} elseif ($totalEmissions < 1000) {
    $badge = "🌿 Carbon Crusader";
    $badgeColor = "#22c55e";
} else {
    $badge = "🏆 Climate Champion";
    $badgeColor = "#16a34a";
}

// Get avatar initial (first letter of name)
$avatarInitial = strtoupper(substr($user['name'], 0, 1));
$memberSince = date('F Y', strtotime($user['created_at']));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbon Tracker | Profile</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', sans-serif;
            background-image: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=1600');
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
            background: linear-gradient(135deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.5) 100%); 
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
        .profile-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 2rem; }
        .profile-sidebar, .profile-form, .password-section { 
            background: rgba(255,255,255,0.08); 
            backdrop-filter: blur(12px); 
            border-radius: 24px; 
            padding: 2rem; 
        }
        .avatar { 
            width: 100px; 
            height: 100px; 
            background: linear-gradient(135deg, #4ade80, #22c55e); 
            border-radius: 50%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            margin: 0 auto 1rem; 
            font-size: 2.5rem; 
            color: white; 
            font-weight: bold;
        }
        .user-name-large { text-align: center; font-size: 1.5rem; color: white; }
        .user-email { text-align: center; color: rgba(255,255,255,0.7); margin: 0.5rem 0; }
        .user-since { text-align: center; color: rgba(255,255,255,0.5); font-size: 0.8rem; margin-bottom: 1rem; }
        .badge { 
            display: inline-block; 
            background: rgba(74,222,128,0.2); 
            color: <?php echo $badgeColor; ?>; 
            padding: 5px 15px; 
            border-radius: 50px; 
            font-size: 0.8rem;
            text-align: center;
            width: 100%;
        }
        .form-group { margin-bottom: 1.5rem; }
        label { display: block; margin-bottom: 0.5rem; color: white; }
        input, select { 
            width: 100%; 
            padding: 12px; 
            background: rgba(255,255,255,0.1); 
            border: 1px solid rgba(255,255,255,0.2); 
            border-radius: 12px; 
            color: white; 
            transition: all 0.3s;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #4ade80;
            background: rgba(255,255,255,0.15);
        }
        .btn { 
            padding: 10px 24px; 
            border-radius: 50px; 
            border: none; 
            cursor: pointer; 
            font-weight: bold; 
            transition: all 0.3s;
        }
        .btn-primary { 
            background: #4ade80; 
            color: #1a2a1f; 
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            background: #60e8a0;
        }
        .btn-danger { 
            background: rgba(239,68,68,0.8); 
            color: white; 
            margin-left: 1rem; 
        }
        .btn-danger:hover {
            background: #ef4444;
        }
        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
            margin-top: 1rem;
            width: 100%;
        }
        .progress-bar { 
            background: rgba(255,255,255,0.2); 
            border-radius: 50px; 
            height: 30px; 
            margin-top: 0.5rem; 
            overflow: hidden; 
        }
        .progress-fill { 
            background: #4ade80; 
            height: 100%; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 0.8rem;
            color: #1a2a1f;
            font-weight: bold;
            transition: width 0.5s ease;
        }
        .stats-mini {
            display: flex;
            justify-content: space-between;
            margin-top: 1rem;
            text-align: center;
        }
        .stat-mini-item {
            flex: 1;
        }
        .stat-mini-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #4ade80;
        }
        .stat-mini-label {
            font-size: 0.7rem;
            color: rgba(255,255,255,0.6);
        }
        .alert {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 1rem;
            text-align: center;
        }
        .alert-success {
            background: rgba(74,222,128,0.2);
            border: 1px solid #4ade80;
            color: #4ade80;
        }
        .alert-error {
            background: rgba(239,68,68,0.2);
            border: 1px solid #ef4444;
            color: #ef4444;
        }
        .password-section {
            margin-top: 2rem;
        }
        .section-title {
            font-size: 1.2rem;
            color: white;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        footer { 
            background: rgba(0,0,0,0.4); 
            color: white; 
            text-align: center; 
            padding: 2rem; 
            margin-top: 3rem; 
        }
        @media (max-width: 768px) { 
            .profile-grid { grid-template-columns: 1fr; } 
            .nav-container { flex-direction: column; } 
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
                <li><a href="suggestions.php">Suggestions</a></li>
                <li><a href="profile.php" class="active">Profile</a></li>
            </ul>
            <div class="user-info">
                <span class="user-name">👋 <?php echo htmlspecialchars($user['name']); ?></span>
                <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="profile-grid">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="avatar"><?php echo htmlspecialchars($avatarInitial); ?></div>
                <div class="user-name-large"><?php echo htmlspecialchars($user['name']); ?></div>
                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                <div class="user-since">Member since <?php echo $memberSince; ?></div>
                <div class="badge"><?php echo $badge; ?></div>
                
                <div class="stats-mini">
                    <div class="stat-mini-item">
                        <div class="stat-mini-value"><?php echo $totalEntries; ?></div>
                        <div class="stat-mini-label">Entries</div>
                    </div>
                    <div class="stat-mini-item">
                        <div class="stat-mini-value"><?php echo number_format($totalEmissions, 1); ?></div>
                        <div class="stat-mini-label">Total kg CO2</div>
                    </div>
                </div>
            </div>

            <!-- Main Form -->
            <div>
                <div class="profile-form">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Monthly Goal (kg CO2)</label>
                            <input type="number" name="monthly_goal" step="10" value="<?php echo $monthlyGoal; ?>" required>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                        <button type="submit" name="reset_data" class="btn btn-danger" onclick="return confirm('WARNING: This will delete ALL your carbon entries. Are you sure?')">Reset All Data</button>
                    </form>
                    
                    <div style="margin-top: 1.5rem;">
                        <label>Your Progress This Month</label>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $progressPercentage; ?>%">
                                <?php echo round($progressPercentage); ?>% (<?php echo number_format($currentEmissions, 1); ?>/<?php echo $monthlyGoal; ?> kg)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Change Password Section -->
                <div class="password-section">
                    <div class="section-title">Change Password</div>
                    <form method="POST" action="">
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" placeholder="Enter current password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" placeholder="Enter new password (min 6 chars)" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn btn-secondary">Change Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <footer>
        <p>✨ Made by <strong style="color: #4ade80;">Shuraim</strong> | Together for a greener planet ✨</p>
    </footer>
</body>
</html>