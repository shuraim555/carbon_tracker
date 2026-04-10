<?php
// ============================================
// BACKEND LOGIC - Yeh server pe run hoga
// ============================================
session_start(); // Session start karo

// Check if user is logged in via session (more secure than localStorage)
$isLoggedIn = isset($_SESSION['user_id']);
$userName = '';
if ($isLoggedIn && isset($_SESSION['user_name'])) {
    $userName = $_SESSION['user_name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carbon Tracker | Home</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: url('https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=1600');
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
            background: linear-gradient(135deg, rgba(0,0,0,0.6) 0%, rgba(0,0,0,0.4) 100%);
            z-index: -1;
        }

        .navbar {
            background: rgba(255, 255, 255, 0.12);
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
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .logo span {
            color: #4ade80;
            text-shadow: 0 0 10px rgba(74,222,128,0.5);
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

        /* User info styles */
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
            font-size: 0.9rem;
        }

        .logout-btn {
            background: rgba(239,68,68,0.8);
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .logout-btn:hover {
            background: #ef4444;
            transform: scale(1.05);
        }

        .login-btn-nav {
            background: rgba(74,222,128,0.2);
            color: #4ade80;
            padding: 6px 20px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .login-btn-nav:hover {
            background: #4ade80;
            color: #1a2a1f;
        }

        .hero {
            max-width: 1200px;
            margin: 4rem auto;
            padding: 0 2rem;
            text-align: center;
            animation: fadeInUp 1s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero h1 {
            font-size: 4rem;
            color: white;
            text-shadow: 3px 3px 10px rgba(0,0,0,0.3);
            margin-bottom: 1rem;
        }

        .hero h1 span {
            color: #4ade80;
            text-shadow: 0 0 20px rgba(74,222,128,0.5);
        }

        .hero p {
            font-size: 1.3rem;
            color: rgba(255,255,255,0.95);
            margin-bottom: 2rem;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
        }

        .btn {
            display: inline-block;
            padding: 14px 40px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            margin: 0 10px;
            font-size: 1.1rem;
        }

        .btn-primary {
            background: #4ade80;
            color: #1a2a1f;
            box-shadow: 0 4px 20px rgba(74,222,128,0.4);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(74,222,128,0.6);
            background: #60e8a0;
        }

        .btn-secondary {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
        }

        .btn-secondary:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-3px);
        }

        .stats-banner {
            background: rgba(0,0,0,0.4);
            backdrop-filter: blur(10px);
            padding: 3rem 2rem;
            margin-top: 2rem;
            border-radius: 20px;
            max-width: 1200px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-grid-home {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #4ade80;
        }

        .stat-label-home {
            color: rgba(255,255,255,0.8);
            margin-top: 0.5rem;
        }

        .features {
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            padding: 4rem 2rem;
            margin-top: 3rem;
        }

        .features-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-title {
            text-align: center;
            font-size: 2.5rem;
            color: white;
            margin-bottom: 3rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .feature-card {
            text-align: center;
            padding: 2rem;
            background: rgba(255,255,255,0.1);
            border-radius: 20px;
            backdrop-filter: blur(5px);
            transition: all 0.3s;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            background: rgba(255,255,255,0.2);
            border-color: rgba(74,222,128,0.5);
        }

        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .feature-card h3 {
            color: white;
            margin-bottom: 1rem;
        }

        .feature-card p {
            color: rgba(255,255,255,0.8);
            line-height: 1.6;
        }

        footer {
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(10px);
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 3rem;
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
            }
            .hero h1 {
                font-size: 2.5rem;
            }
            .hero p {
                font-size: 1rem;
            }
            .btn {
                display: block;
                margin: 10px auto;
                width: 80%;
            }
            .section-title {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body>

    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">Carbon<span>Tracker</span></a>
            <ul class="nav-links">
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="calculator.php">Calculator</a></li>
                <li><a href="suggestions.php">Suggestions</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
            <!-- 🔥 PHP AUTH SECTION - Server-side se dynamic -->
            <div class="user-info-container">
                <?php if ($isLoggedIn): ?>
                    <div class="user-info">
                        <span class="user-name">👋 <?php echo htmlspecialchars($userName); ?></span>
                        <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="login-btn-nav">🔐 Login</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <section class="hero">
        <h1>Track Your <span>Carbon Footprint</span></h1>
        <p>Join the global movement to reduce environmental impact. Monitor, analyze, and reduce your carbon emissions with our advanced tracking platform.</p>
        <a href="calculator.php" class="btn btn-primary">Start Your Journey</a>
        <a href="dashboard.php" class="btn btn-secondary">View Dashboard</a>
    </section>

    <div class="stats-banner">
        <div class="stats-grid-home">
            <div>
                <div class="stat-number">2.5M+</div>
                <div class="stat-label-home">Tons CO2 Saved</div>
            </div>
            <div>
                <div class="stat-number">100K+</div>
                <div class="stat-label-home">Active Users</div>
            </div>
            <div>
                <div class="stat-number">50+</div>
                <div class="stat-label-home">Countries</div>
            </div>
        </div>
    </div>

    <section class="features">
        <div class="features-container">
            <h2 class="section-title">Why Choose Carbon Tracker?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Real-time Analytics</h3>
                    <p>Track your carbon emissions in real-time with detailed analytics and insights.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💡</div>
                    <h3>Smart Suggestions</h3>
                    <p>Get personalized recommendations to reduce your carbon footprint.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🌍</div>
                    <h3>Global Impact</h3>
                    <p>See how your actions contribute to a greener planet.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🏆</div>
                    <h3>Rewards & Badges</h3>
                    <p>Earn achievements as you reduce your carbon footprint.</p>
                </div>
            </div>
        </div>
    </section>

    <footer>
        <p>✨ Made by <strong style="color: #4ade80;">Shuraim</strong> | Together for a greener planet ✨</p>
    </footer>

    <!-- 🔥 JavaScript sirf minor interactions ke liye, auth nahi -->
    <script>
        // Ye sirf UI interactions ke liye hai, authentication PHP handle karega
        console.log('Carbon Tracker - PHP Version');
    </script>
</body>
</html>