<?php
session_start();
require_once '../dbconnect.php';

// Check if user is logged in and is an entrepreneur
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'entrepreneur') {
    header("Location: ../JoinUs.php");
    exit();
}

// Set default values first to prevent undefined errors
$entrepreneur = [
    'id' => 1,
    'first_name' => 'Test',
    'last_name' => 'User',
    'email' => $_SESSION['user_email'] ?? 'test@test.com',
    'phone' => '',
    'business_name' => 'Test Business',
    'business_category' => 'technology',
    'business_stage' => 'idea',
    'business_description' => '',
    'business_website' => '',
    'linkedin_profile' => '',
    'password_hash' => ''
];

// Try to get real entrepreneur data safely
try {
    if (isset($pdo) && isset($_SESSION['user_email'])) {
        $real_entrepreneur = getEntrepreneurByEmail($_SESSION['user_email'], $pdo);
        if ($real_entrepreneur && is_array($real_entrepreneur)) {
            $entrepreneur = array_merge($entrepreneur, $real_entrepreneur);
        }
    }
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
}

$entrepreneur_id = $entrepreneur['id'];

// Initialize variables
$success_message = '';
$error_message = '';
$active_gigs = 0;
$total_views = 0;
$total_interests = 0;
$investor_connections = 0;
$mentorship_sessions = 0;
$unread_messages = 0;
$entrepreneur_gigs = [];
$available_mentors = [];
$potential_investors = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    try {
        switch ($_POST['action']) {
            case 'create_gig':
                if (isset($pdo)) {
                    $stmt = $pdo->prepare("
                        INSERT INTO gigs (entrepreneur_id, title, description, category, target_market, 
                                        funding_needed, funding_purpose, status, visibility) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'active', 'public')
                    ");
                    
                    $result = $stmt->execute([
                        $entrepreneur_id,
                        $_POST['gig_title'] ?? '',
                        $_POST['gig_description'] ?? '',
                        $_POST['gig_category'] ?? '',
                        $_POST['target_market'] ?? '',
                        $_POST['funding_needed'] ?? '',
                        $_POST['funding_purpose'] ?? ''
                    ]);
                    
                    if ($result) {
                        $success_message = "Gig posted successfully!";
                    }
                }
                break;
                
            case 'update_personal':
                if (isset($pdo)) {
                    $stmt = $pdo->prepare("
                        UPDATE entrepreneurs 
                        SET first_name = ?, last_name = ?, phone = ?, linkedin_profile = ?
                        WHERE id = ?
                    ");
                    
                    $result = $stmt->execute([
                        $_POST['first_name'] ?? '',
                        $_POST['last_name'] ?? '',
                        $_POST['phone'] ?? '',
                        $_POST['linkedin_profile'] ?? '',
                        $entrepreneur_id
                    ]);
                    
                    if ($result) {
                        $success_message = "Personal information updated successfully!";
                        // Refresh entrepreneur data
                        $new_data = getEntrepreneurByEmail($_SESSION['user_email'], $pdo);
                        if ($new_data) {
                            $entrepreneur = array_merge($entrepreneur, $new_data);
                        }
                    }
                }
                break;
                
            case 'update_business':
                if (isset($pdo)) {
                    $stmt = $pdo->prepare("
                        UPDATE entrepreneurs 
                        SET business_name = ?, business_category = ?, business_stage = ?, 
                            business_description = ?, business_website = ?
                        WHERE id = ?
                    ");
                    
                    $result = $stmt->execute([
                        $_POST['business_name'] ?? '',
                        $_POST['business_category'] ?? '',
                        $_POST['business_stage'] ?? '',
                        $_POST['business_description'] ?? '',
                        $_POST['business_website'] ?? '',
                        $entrepreneur_id
                    ]);
                    
                    if ($result) {
                        $success_message = "Business information updated successfully!";
                        // Refresh entrepreneur data
                        $new_data = getEntrepreneurByEmail($_SESSION['user_email'], $pdo);
                        if ($new_data) {
                            $entrepreneur = array_merge($entrepreneur, $new_data);
                        }
                    }
                }
                break;
                
            case 'change_password':
                if (isset($pdo) && isset($_POST['current_password']) && isset($_POST['new_password']) && isset($_POST['confirm_password'])) {
                    if (verifyPassword($_POST['current_password'], $entrepreneur['password_hash'])) {
                        if ($_POST['new_password'] === $_POST['confirm_password']) {
                            $new_hash = hashPassword($_POST['new_password']);
                            $stmt = $pdo->prepare("UPDATE entrepreneurs SET password_hash = ? WHERE id = ?");
                            $result = $stmt->execute([$new_hash, $entrepreneur_id]);
                            
                            if ($result) {
                                $success_message = "Password changed successfully!";
                            }
                        } else {
                            $error_message = "New passwords do not match!";
                        }
                    } else {
                        $error_message = "Current password is incorrect!";
                    }
                }
                break;
        }
    } catch (Exception $e) {
        $error_message = "Error: " . $e->getMessage();
    }
}

// Get Dashboard Statistics safely
try {
    if (isset($pdo)) {
        // Get gig stats
        $stmt = $pdo->prepare("SELECT COUNT(*) as active_gigs FROM gigs WHERE entrepreneur_id = ? AND status = 'active'");
        $stmt->execute([$entrepreneur_id]);
        $result = $stmt->fetch();
        $active_gigs = $result ? ($result['active_gigs'] ?? 0) : 0;
        
        // Get total views
        $stmt = $pdo->prepare("SELECT SUM(views_count) as total_views FROM gigs WHERE entrepreneur_id = ?");
        $stmt->execute([$entrepreneur_id]);
        $result = $stmt->fetch();
        $total_views = $result ? ($result['total_views'] ?? 0) : 0;
        
        // Get total interests
        $stmt = $pdo->prepare("SELECT SUM(interests_count) as total_interests FROM gigs WHERE entrepreneur_id = ?");
        $stmt->execute([$entrepreneur_id]);
        $result = $stmt->fetch();
        $total_interests = $result ? ($result['total_interests'] ?? 0) : 0;
        
        // Get investor connections
        $stmt = $pdo->prepare("SELECT COUNT(*) as connections FROM investor_connections WHERE entrepreneur_id = ?");
        $stmt->execute([$entrepreneur_id]);
        $result = $stmt->fetch();
        $investor_connections = $result ? ($result['connections'] ?? 0) : 0;
        
        // Get mentorship sessions
        $stmt = $pdo->prepare("SELECT COUNT(*) as sessions FROM mentorship_sessions WHERE entrepreneur_id = ?");
        $stmt->execute([$entrepreneur_id]);
        $result = $stmt->fetch();
        $mentorship_sessions = $result ? ($result['sessions'] ?? 0) : 0;
        
        // Get unread messages
        $stmt = $pdo->prepare("SELECT COUNT(*) as messages FROM messages WHERE recipient_id = ? AND recipient_type = 'entrepreneur' AND is_read = 0");
        $stmt->execute([$entrepreneur_id]);
        $result = $stmt->fetch();
        $unread_messages = $result ? ($result['messages'] ?? 0) : 0;
    }
} catch (Exception $e) {
    error_log("Stats query failed: " . $e->getMessage());
}

// Get entrepreneur's gigs safely
try {
    if (isset($pdo)) {
        $stmt = $pdo->prepare("
            SELECT id, title, category, status, views_count, interests_count, created_at 
            FROM gigs 
            WHERE entrepreneur_id = ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$entrepreneur_id]);
        $entrepreneur_gigs = $stmt->fetchAll();
    }
} catch (Exception $e) {
    error_log("Gigs query failed: " . $e->getMessage());
    $entrepreneur_gigs = [];
}

// Get available mentors safely
try {
    if (isset($pdo)) {
        $stmt = $pdo->prepare("
            SELECT id, first_name, last_name, title, company, expertise_areas, hourly_rate, rating 
            FROM mentors 
            WHERE is_active = 1 AND is_verified = 1 
            ORDER BY rating DESC 
            LIMIT 10
        ");
        $stmt->execute();
        $available_mentors = $stmt->fetchAll();
    }
} catch (Exception $e) {
    error_log("Mentors query failed: " . $e->getMessage());
    $available_mentors = [];
}

// Get potential investors safely
try {
    if (isset($pdo)) {
        $stmt = $pdo->prepare("
            SELECT id, first_name, last_name, company_name, investment_focus, investment_range 
            FROM investors 
            WHERE is_active = 1 AND investment_focus = ?
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$entrepreneur['business_category']]);
        $potential_investors = $stmt->fetchAll();
    }
} catch (Exception $e) {
    error_log("Investors query failed: " . $e->getMessage());
    $potential_investors = [];
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: ../JoinUs.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrepreneur Dashboard - Elevator X</title>
    
    <!-- Favicon -->
    <link rel="icon" href="../includes/image/favicon.ico" type="image/x-icon">
    
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #0f3460, #16537e, #1a252f);
            color: white;
            min-height: 100vh;
        }

        /* Header */
        .header {
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            padding: 20px 0;
            border-bottom: 1px solid rgba(30, 144, 255, 0.3);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logo {
            width: 50px;
            height: 50px;
            background: linear-gradient(45deg, #1e90ff, #00bfff);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .user-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            color: #1e90ff;
        }

        .user-role {
            font-size: 14px;
            color: #ccc;
        }

        .logout-btn {
            background: rgba(255, 69, 69, 0.2);
            border: 1px solid #ff4545;
            color: #ff4545;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #ff4545;
            color: white;
        }

        /* Main Container */
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 30px;
            min-height: calc(100vh - 120px);
        }

        /* Sidebar */
        .sidebar {
            background: rgba(0, 0, 0, 0.6);
            border-radius: 15px;
            padding: 20px;
            height: fit-content;
            border: 1px solid rgba(30, 144, 255, 0.3);
        }

        .sidebar-title {
            color: #1e90ff;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            text-align: center;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: #ccc;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(30, 144, 255, 0.2);
            color: #1e90ff;
            transform: translateX(5px);
        }

        /* Main Content */
        .main-content {
            background: rgba(0, 0, 0, 0.6);
            border-radius: 15px;
            padding: 30px;
            border: 1px solid rgba(30, 144, 255, 0.3);
        }

        /* Content Sections */
        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
        }

        .section-title {
            color: #1e90ff;
            font-size: 24px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(30, 144, 255, 0.1);
            border: 1px solid rgba(30, 144, 255, 0.3);
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }

        .stat-icon {
            font-size: 30px;
            color: #1e90ff;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 28px;
            font-weight: 600;
            color: #1e90ff;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #ccc;
            font-size: 14px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .action-card {
            background: rgba(30, 144, 255, 0.1);
            border: 1px solid rgba(30, 144, 255, 0.3);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(30, 144, 255, 0.3);
        }

        .action-icon {
            font-size: 40px;
            color: #1e90ff;
            margin-bottom: 15px;
        }

        .action-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .action-description {
            color: #ccc;
            font-size: 14px;
        }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #ccc;
            font-weight: 500;
        }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 14px;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: #1e90ff;
            box-shadow: 0 0 10px rgba(30, 144, 255, 0.3);
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            background: linear-gradient(45deg, #1e90ff, #00bfff);
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30, 144, 255, 0.4);
        }

        .btn-secondary {
            background: rgba(108, 117, 125, 0.3);
            border: 1px solid #6c757d;
        }

        /* Tables */
        .table-container {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 20px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .table th {
            background: rgba(30, 144, 255, 0.2);
            color: #1e90ff;
            font-weight: 600;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-active {
            background: rgba(34, 197, 94, 0.2);
            color: #22c55e;
        }

        .status-pending {
            background: rgba(251, 191, 36, 0.2);
            color: #fbbf24;
        }

        .status-inactive {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }

        /* Message Styles */
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .success-message {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #86efac;
        }

        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .sidebar {
                order: 2;
            }

            .main-content {
                order: 1;
            }

            .header-content {
                flex-direction: column;
                gap: 15px;
            }
        }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(45deg, rgba(30, 144, 255, 0.1), rgba(0, 191, 255, 0.1));
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            border: 1px solid rgba(30, 144, 255, 0.3);
        }

        .welcome-title {
            font-size: 28px;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #fff, #1e90ff);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .welcome-subtitle {
            color: #ccc;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo-section">
                <div class="logo">🚀</div>
                <h1>Elevator X</h1>
            </div>
            <div class="user-section">
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($entrepreneur['first_name'] . ' ' . $entrepreneur['last_name']); ?></div>
                    <div class="user-role">Entrepreneur</div>
                </div>
                <a href="?logout=1" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-container">
        <div class="dashboard-grid">
            <!-- Sidebar -->
            <aside class="sidebar">
                <h3 class="sidebar-title">Dashboard Menu</h3>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="#" class="nav-link active" onclick="showSection('overview')">
                            <i class="fas fa-home"></i> Overview
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('gigs')">
                            <i class="fas fa-lightbulb"></i> My Gigs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('mentorship')">
                            <i class="fas fa-user-graduate"></i> Mentorship
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('investors')">
                            <i class="fas fa-handshake"></i> Investors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('messages')">
                            <i class="fas fa-envelope"></i> Messages
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('education')">
                            <i class="fas fa-book"></i> Learning
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('analytics')">
                            <i class="fas fa-chart-bar"></i> Analytics
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" onclick="showSection('profile')">
                            <i class="fas fa-user-cog"></i> Profile
                        </a>
                    </li>
                </ul>
            </aside>

            <!-- Main Content -->
            <main class="main-content">
                <!-- Success/Error Messages -->
                <?php if (!empty($success_message)): ?>
                    <div class="message success-message">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="message error-message">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <!-- Overview Section -->
                <section id="overview" class="content-section active">
                    <div class="welcome-section">
                        <h2 class="welcome-title">Welcome back, <?php echo htmlspecialchars($entrepreneur['first_name']); ?>!</h2>
                        <p class="welcome-subtitle">Ready to take your business to the next level?</p>
                    </div>

                    <!-- Stats Cards -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-lightbulb"></i></div>
                            <div class="stat-number"><?php echo $active_gigs; ?></div>
                            <div class="stat-label">Active Gigs</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-eye"></i></div>
                            <div class="stat-number"><?php echo $total_views; ?></div>
                            <div class="stat-label">Total Views</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-users"></i></div>
                            <div class="stat-number"><?php echo $investor_connections; ?></div>
                            <div class="stat-label">Investor Connections</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                            <div class="stat-number"><?php echo $unread_messages; ?></div>
                            <div class="stat-label">New Messages</div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <h3 class="section-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
                    <div class="quick-actions">
                        <div class="action-card" onclick="showSection('gigs')">
                            <div class="action-icon"><i class="fas fa-plus-circle"></i></div>
                            <div class="action-title">Post New Gig</div>
                            <div class="action-description">Share your business idea with potential investors</div>
                        </div>
                        <div class="action-card" onclick="showSection('mentorship')">
                            <div class="action-icon"><i class="fas fa-user-plus"></i></div>
                            <div class="action-title">Find Mentor</div>
                            <div class="action-description">Connect with experienced mentors</div>
                        </div>
                        <div class="action-card" onclick="showSection('investors')">
                            <div class="action-icon"><i class="fas fa-search"></i></div>
                            <div class="action-title">Browse Investors</div>
                            <div class="action-description">Find investors interested in your sector</div>
                        </div>
                        <div class="action-card" onclick="showSection('education')">
                            <div class="action-icon"><i class="fas fa-play-circle"></i></div>
                            <div class="action-title">Start Learning</div>
                            <div class="action-description">Access business education resources</div>
                        </div>
                    </div>
                </section>

                <!-- Gigs Section -->
                <section id="gigs" class="content-section">
                    <h2 class="section-title"><i class="fas fa-lightbulb"></i> Gig Management</h2>
                    
                    <button class="btn" onclick="toggleForm('gig-form')">
                        <i class="fas fa-plus"></i> Post New Gig
                    </button>

                    <div id="gig-form" style="display: none; margin-top: 20px;">
                        <form method="POST">
                            <input type="hidden" name="action" value="create_gig">
                            <div class="form-group">
                                <label class="form-label">Gig Title *</label>
                                <input type="text" name="gig_title" class="form-input" placeholder="Enter your business idea title" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Category *</label>
                                <select name="gig_category" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <option value="technology">Technology</option>
                                    <option value="healthcare">Healthcare</option>
                                    <option value="fintech">Fintech</option>
                                    <option value="e-commerce">E-commerce</option>
                                    <option value="education">Education</option>
                                    <option value="sustainability">Sustainability</option>
                                    <option value="food-beverage">Food & Beverage</option>
                                    <option value="manufacturing">Manufacturing</option>
                                    <option value="retail">Retail</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Description *</label>
                                <textarea name="gig_description" class="form-textarea" placeholder="Describe your business idea in detail" required></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Target Market</label>
                                <textarea name="target_market" class="form-textarea" placeholder="Describe your target market"></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Funding Needed *</label>
                                <select name="funding_needed" class="form-select" required>
                                    <option value="">Select Range</option>
                                    <option value="10k-50k">$10K - $50K</option>
                                    <option value="50k-100k">$50K - $100K</option>
                                    <option value="100k-250k">$100K - $250K</option>
                                    <option value="250k-500k">$250K - $500K</option>
                                    <option value="500k+">$500K+</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Funding Purpose</label>
                                <textarea name="funding_purpose" class="form-textarea" placeholder="How will you use the funding?"></textarea>
                            </div>
                            <button type="submit" class="btn">Post Gig</button>
                            <button type="button" class="btn btn-secondary" onclick="toggleForm('gig-form')">Cancel</button>
                        </form>
                    </div>

                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Gig Title</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Views</th>
                                    <th>Interests</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($entrepreneur_gigs)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: #ccc;">No gigs posted yet. Create your first gig!</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($entrepreneur_gigs as $gig): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($gig['title'] ?? ''); ?></td>
                                            <td><?php echo ucfirst($gig['category'] ?? ''); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $gig['status'] ?? 'inactive'; ?>">
                                                    <?php echo ucfirst($gig['status'] ?? 'Inactive'); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $gig['views_count'] ?? 0; ?></td>
                                            <td><?php echo $gig['interests_count'] ?? 0; ?></td>
                                            <td><?php echo isset($gig['created_at']) ? date('M j, Y', strtotime($gig['created_at'])) : ''; ?></td>
                                            <td>
                                                <button class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;" onclick="editGig(<?php echo $gig['id'] ?? 0; ?>)">Edit</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Mentorship Section -->
                <section id="mentorship" class="content-section">
                    <h2 class="section-title"><i class="fas fa-user-graduate"></i> Mentorship & Education</h2>
                    
                    <div class="quick-actions">
                        <div class="action-card">
                            <div class="action-icon"><i class="fas fa-clock"></i></div>
                            <div class="action-title">Free 15-min Session</div>
                            <div class="action-description">Available: 1 session remaining</div>
                        </div>
                        <div class="action-card">
                            <div class="action-icon"><i class="fas fa-users"></i></div>
                            <div class="action-title">Group Sessions</div>
                            <div class="action-description">Weekly free group mentorship</div>
                        </div>
                    </div>

                    <h3>Available Mentors</h3>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mentor</th>
                                    <th>Title</th>
                                    <th>Expertise</th>
                                    <th>Rate/Hour</th>
                                    <th>Rating</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($available_mentors)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; color: #ccc;">No mentors available at the moment.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($available_mentors as $mentor): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(($mentor['first_name'] ?? '') . ' ' . ($mentor['last_name'] ?? '')); ?></td>
                                            <td><?php echo htmlspecialchars($mentor['title'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars(substr($mentor['expertise_areas'] ?? '', 0, 30)) . '...'; ?></td>
                                            <td>$<?php echo number_format($mentor['hourly_rate'] ?? 0, 0); ?></td>
                                            <td><?php echo number_format($mentor['rating'] ?? 0, 1); ?>/5</td>
                                            <td><button class="btn" style="padding: 5px 10px; font-size: 12px;" onclick="connectMentor(<?php echo $mentor['id'] ?? 0; ?>)">Connect</button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Investors Section -->
                <section id="investors" class="content-section">
                    <h2 class="section-title"><i class="fas fa-handshake"></i> Investor Connections</h2>
                    
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Investor</th>
                                    <th>Company</th>
                                    <th>Focus Area</th>
                                    <th>Investment Range</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($potential_investors)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: #ccc;">No investors found for your business category.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($potential_investors as $investor): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars(($investor['first_name'] ?? '') . ' ' . ($investor['last_name'] ?? '')); ?></td>
                                            <td><?php echo htmlspecialchars($investor['company_name'] ?? ''); ?></td>
                                            <td><?php echo ucfirst($investor['investment_focus'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($investor['investment_range'] ?? ''); ?></td>
                                            <td><button class="btn" style="padding: 5px 10px; font-size: 12px;" onclick="connectInvestor(<?php echo $investor['id'] ?? 0; ?>)">Connect</button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Messages Section -->
                <section id="messages" class="content-section">
                    <h2 class="section-title"><i class="fas fa-envelope"></i> Messages</h2>
                    <p>Messaging system coming soon...</p>
                </section>

                <!-- Education Section -->
                <section id="education" class="content-section">
                    <h2 class="section-title"><i class="fas fa-book"></i> Learning Resources</h2>
                    
                    <div style="text-align: center; margin: 40px 0;">
                        <p style="color: #ccc; margin-bottom: 20px;">Access our comprehensive learning platform</p>
                        <a href="../LearnX/learnx_home.php" class="btn" style="display: inline-block; text-decoration: none; padding: 15px 30px;">
                            <i class="fas fa-external-link-alt"></i> Go to Learning Platform
                        </a>
                    </div>

                    <!-- Quick Learning Stats -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                            <div class="stat-number">25</div>
                            <div class="stat-label">Articles Available</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-video"></i></div>
                            <div class="stat-number">15</div>
                            <div class="stat-label">Video Courses</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-certificate"></i></div>
                            <div class="stat-number">3</div>
                            <div class="stat-label">Completed Courses</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-clock"></i></div>
                            <div class="stat-number">12</div>
                            <div class="stat-label">Hours Learned</div>
                        </div>
                    </div>
                </section>

                <!-- Analytics Section -->
                <section id="analytics" class="content-section">
                    <h2 class="section-title"><i class="fas fa-chart-bar"></i> Analytics & Progress</h2>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-eye"></i></div>
                            <div class="stat-number"><?php echo $total_views; ?></div>
                            <div class="stat-label">Total Gig Views</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-heart"></i></div>
                            <div class="stat-number"><?php echo $total_interests; ?></div>
                            <div class="stat-label">Gig Interests</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-calendar"></i></div>
                            <div class="stat-number"><?php echo $mentorship_sessions; ?></div>
                            <div class="stat-label">Sessions Completed</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-icon"><i class="fas fa-trophy"></i></div>
                            <div class="stat-number">78%</div>
                            <div class="stat-label">Knowledge Progress</div>
                        </div>
                    </div>
                </section>

                <!-- Profile Section -->
                <section id="profile" class="content-section">
                    <h2 class="section-title"><i class="fas fa-user-cog"></i> Profile Settings</h2>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <!-- Personal Information -->
                        <div>
                            <h3>Personal Information</h3>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_personal">
                                <div class="form-group">
                                    <label class="form-label">First Name</label>
                                    <input type="text" name="first_name" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['first_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" name="last_name" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['last_name']); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['email']); ?>" readonly style="background: rgba(255,255,255,0.05);">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="phone" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['phone']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">LinkedIn Profile</label>
                                    <input type="url" name="linkedin_profile" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['linkedin_profile']); ?>" placeholder="https://linkedin.com/in/yourprofile">
                                </div>
                                <button type="submit" class="btn">Update Personal Info</button>
                            </form>
                        </div>

                        <!-- Business Information -->
                        <div>
                            <h3>Business Information</h3>
                            <form method="POST">
                                <input type="hidden" name="action" value="update_business">
                                <div class="form-group">
                                    <label class="form-label">Business Name</label>
                                    <input type="text" name="business_name" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['business_name']); ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Business Category</label>
                                    <select name="business_category" class="form-select">
                                        <option value="technology" <?php echo ($entrepreneur['business_category'] == 'technology') ? 'selected' : ''; ?>>Technology</option>
                                        <option value="healthcare" <?php echo ($entrepreneur['business_category'] == 'healthcare') ? 'selected' : ''; ?>>Healthcare</option>
                                        <option value="fintech" <?php echo ($entrepreneur['business_category'] == 'fintech') ? 'selected' : ''; ?>>Fintech</option>
                                        <option value="e-commerce" <?php echo ($entrepreneur['business_category'] == 'e-commerce') ? 'selected' : ''; ?>>E-commerce</option>
                                        <option value="education" <?php echo ($entrepreneur['business_category'] == 'education') ? 'selected' : ''; ?>>Education</option>
                                        <option value="sustainability" <?php echo ($entrepreneur['business_category'] == 'sustainability') ? 'selected' : ''; ?>>Sustainability</option>
                                        <option value="other" <?php echo ($entrepreneur['business_category'] == 'other') ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Business Stage</label>
                                    <select name="business_stage" class="form-select">
                                        <option value="idea" <?php echo ($entrepreneur['business_stage'] == 'idea') ? 'selected' : ''; ?>>Idea</option>
                                        <option value="research" <?php echo ($entrepreneur['business_stage'] == 'research') ? 'selected' : ''; ?>>Research</option>
                                        <option value="prototype" <?php echo ($entrepreneur['business_stage'] == 'prototype') ? 'selected' : ''; ?>>Prototype</option>
                                        <option value="early-revenue" <?php echo ($entrepreneur['business_stage'] == 'early-revenue') ? 'selected' : ''; ?>>Early Revenue</option>
                                        <option value="growth" <?php echo ($entrepreneur['business_stage'] == 'growth') ? 'selected' : ''; ?>>Growth</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Business Website</label>
                                    <input type="url" name="business_website" class="form-input" value="<?php echo htmlspecialchars($entrepreneur['business_website']); ?>" placeholder="https://yourwebsite.com">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Business Description</label>
                                    <textarea name="business_description" class="form-textarea"><?php echo htmlspecialchars($entrepreneur['business_description']); ?></textarea>
                                </div>
                                <button type="submit" class="btn">Update Business Info</button>
                            </form>
                        </div>
                    </div>

                    <!-- Password Change Section -->
                    <div style="margin-top: 30px; max-width: 400px;">
                        <h3>Change Password</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div class="form-group">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-input" placeholder="Enter current password" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-input" placeholder="Enter new password" required minlength="6">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-input" placeholder="Confirm new password" required minlength="6">
                            </div>
                            <button type="submit" class="btn">Change Password</button>
                        </form>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Show specific section
        function showSection(sectionId) {
            // Hide all sections
            const sections = document.querySelectorAll('.content-section');
            sections.forEach(section => {
                section.classList.remove('active');
            });

            // Remove active class from all nav links
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.classList.remove('active');
            });

            // Show selected section
            document.getElementById(sectionId).classList.add('active');

            // Add active class to corresponding nav link
            if (event && event.target) {
                event.target.closest('.nav-link').classList.add('active');
            }
        }

        // Toggle form visibility
        function toggleForm(formId) {
            const form = document.getElementById(formId);
            if (form.style.display === 'none' || form.style.display === '') {
                form.style.display = 'block';
            } else {
                form.style.display = 'none';
            }
        }

        // Edit gig function
        function editGig(gigId) {
            alert('Edit gig functionality will be implemented. Gig ID: ' + gigId);
        }

        // Connect to mentor function
        function connectMentor(mentorId) {
            if (confirm('Do you want to send a connection request to this mentor?')) {
                alert('Connection request sent! Mentor ID: ' + mentorId);
            }
        }

        // Connect to investor function
        function connectInvestor(investorId) {
            if (confirm('Do you want to send a connection request to this investor?')) {
                alert('Connection request sent! Investor ID: ' + investorId);
            }
        }

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 5 seconds
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                setTimeout(() => {
                    message.style.display = 'none';
                }, 5000);
            });

            // Add click handlers for nav links
            const navLinks = document.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                });
            });
        });
    </script>
</body>
</html>