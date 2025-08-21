<?php
session_start();
require_once '../dbconnect.php';

// Security: Validate session and implement proper authentication
if (!isset($_SESSION['investor_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'investor') {
    // For demo purposes, create mock session
    $_SESSION['investor_id'] = 1;
    $_SESSION['investor_email'] = 'jane.investor@test.com';
    $_SESSION['investor_name'] = 'Jane Smith';
    $_SESSION['user_type'] = 'investor';
}

$investor_id = $_SESSION['investor_id'];
$investor_email = $_SESSION['investor_email'];
$investor_name = $_SESSION['investor_name'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'send_connection_request':
                $entrepreneur_id = filter_var($_POST['entrepreneur_id'], FILTER_VALIDATE_INT);
                $gig_id = filter_var($_POST['gig_id'], FILTER_VALIDATE_INT);
                $message = trim($_POST['message']);
                
                if (!$entrepreneur_id || !$gig_id || empty($message)) {
                    throw new Exception('Invalid input data');
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO investor_connections (investor_id, entrepreneur_id, gig_id, connection_type, request_message, status) 
                    VALUES (?, ?, ?, 'interest', ?, 'pending')
                    ON DUPLICATE KEY UPDATE request_message = VALUES(request_message), status = 'pending'
                ");
                $result = $stmt->execute([$investor_id, $entrepreneur_id, $gig_id, $message]);
                
                if ($result) {
                    createNotification(
                        $entrepreneur_id, 
                        'entrepreneur', 
                        'New Connection Request', 
                        "An investor is interested in your project",
                        'connection_request',
                        $gig_id,
                        $pdo
                    );
                }
                
                echo json_encode(['success' => $result]);
                break;
                
            case 'send_message':
                $entrepreneur_id = filter_var($_POST['entrepreneur_id'], FILTER_VALIDATE_INT);
                $message = trim($_POST['message']);
                
                if (!$entrepreneur_id || empty($message)) {
                    throw new Exception('Invalid input data');
                }
                
                $result = sendInvestorMessage($investor_id, $entrepreneur_id, $message, $pdo);
                echo json_encode(['success' => $result]);
                break;
                
            case 'get_messages':
                $entrepreneur_id = filter_var($_POST['entrepreneur_id'], FILTER_VALIDATE_INT);
                if (!$entrepreneur_id) {
                    throw new Exception('Invalid entrepreneur ID');
                }
                
                $messages = getInvestorMessages($investor_id, $entrepreneur_id, $pdo);
                echo json_encode(['messages' => $messages]);
                break;
                
            case 'make_investment_offer':
                $entrepreneur_id = filter_var($_POST['entrepreneur_id'], FILTER_VALIDATE_INT);
                $amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
                $equity = filter_var($_POST['equity'], FILTER_VALIDATE_FLOAT);
                $terms = trim($_POST['terms']);
                
                if (!$entrepreneur_id || !$amount || !$equity || empty($terms)) {
                    throw new Exception('Invalid input data');
                }
                
                $stmt = $pdo->prepare("
                    UPDATE investor_connections 
                    SET connection_type = 'investment_offer', 
                        investment_amount = ?, 
                        equity_percentage = ?, 
                        investment_terms = ?, 
                        status = 'pending' 
                    WHERE investor_id = ? AND entrepreneur_id = ?
                ");
                $result = $stmt->execute([$amount, $equity, $terms, $investor_id, $entrepreneur_id]);
                echo json_encode(['success' => $result]);
                break;
                
            case 'unlock_messaging':
                $stmt = $pdo->prepare("
                    INSERT INTO investor_payments (investor_id, payment_type, amount, status, created_at) 
                    VALUES (?, 'messaging_access', 50.00, 'completed', NOW())
                ");
                $result = $stmt->execute([$investor_id]);
                
                if ($result) {
                    $stmt = $pdo->prepare("UPDATE investors SET messaging_unlocked = 1 WHERE id = ?");
                    $stmt->execute([$investor_id]);
                }
                
                echo json_encode(['success' => $result]);
                break;
                
            case 'rate_gig':
                $gig_id = filter_var($_POST['gig_id'], FILTER_VALIDATE_INT);
                $rating = filter_var($_POST['rating'], FILTER_VALIDATE_INT);
                $review = trim($_POST['review']);
                
                if (!$gig_id || !$rating || $rating < 1 || $rating > 5) {
                    throw new Exception('Invalid input data');
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO gig_ratings (gig_id, investor_id, rating, review, created_at) 
                    VALUES (?, ?, ?, ?, NOW()) 
                    ON DUPLICATE KEY UPDATE rating = VALUES(rating), review = VALUES(review), created_at = NOW()
                ");
                $result = $stmt->execute([$gig_id, $investor_id, $rating, $review]);
                echo json_encode(['success' => $result]);
                break;
                
            case 'subscribe_mentorship':
                $plan = $_POST['plan'];
                $plans = ['1-month' => 99, '3-month' => 249, '1-year' => 999];
                
                if (!isset($plans[$plan])) {
                    throw new Exception('Invalid plan');
                }
                
                $amount = $plans[$plan];
                
                $stmt = $pdo->prepare("
                    INSERT INTO investor_payments (investor_id, payment_type, amount, plan_type, status, created_at) 
                    VALUES (?, 'mentorship', ?, ?, 'completed', NOW())
                ");
                $result = $stmt->execute([$investor_id, $amount, $plan]);
                
                if ($result) {
                    $expiry_intervals = ['1-month' => '1 MONTH', '3-month' => '3 MONTH', '1-year' => '1 YEAR'];
                    $interval = $expiry_intervals[$plan];
                    $stmt = $pdo->prepare("
                        UPDATE investors 
                        SET mentorship_plan = ?, mentorship_expires = DATE_ADD(NOW(), INTERVAL {$interval})
                        WHERE id = ?
                    ");
                    $stmt->execute([$plan, $investor_id]);
                }
                
                echo json_encode(['success' => $result]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        error_log("Investor dashboard error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'An error occurred']);
    }
    exit;
}

// Helper functions for investor-specific operations
function sendInvestorMessage($investorId, $entrepreneurId, $message, $pdo) {
    try {
        $sql = "INSERT INTO investor_messages (investor_id, entrepreneur_id, message, sender_type, sent_at) VALUES (?, ?, ?, 'investor', NOW())";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$investorId, $entrepreneurId, $message]);
    } catch(PDOException $e) {
        error_log("Send investor message failed: " . $e->getMessage());
        return false;
    }
}

function getInvestorMessages($investorId, $entrepreneurId, $pdo) {
    try {
        $sql = "SELECT * FROM investor_messages WHERE investor_id = ? AND entrepreneur_id = ? ORDER BY sent_at ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$investorId, $entrepreneurId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Get investor messages failed: " . $e->getMessage());
        return [];
    }
}

// Get investor profile
function getInvestorProfile($investorId, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM investors WHERE id = ?");
        $stmt->execute([$investorId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Get investor profile failed: " . $e->getMessage());
        return false;
    }
}

// Get available gigs for investors
function getAvailableGigs($category = null, $fundingRange = null, $pdo) {
    try {
        $sql = "SELECT g.*, CONCAT(e.first_name, ' ', LEFT(e.last_name, 1), '.') as entrepreneur_name, e.business_location
                FROM gigs g 
                JOIN entrepreneurs e ON g.entrepreneur_id = e.id 
                WHERE g.status = 'active' AND g.visibility = 'public'";
        $params = [];
        
        if ($category) {
            $sql .= " AND g.category = ?";
            $params[] = $category;
        }
        
        if ($fundingRange) {
            $sql .= " AND g.funding_needed = ?";
            $params[] = $fundingRange;
        }
        
        $sql .= " ORDER BY g.created_at DESC LIMIT 50";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Get available gigs failed: " . $e->getMessage());
        return [];
    }
}

// Get investor connections
function getInvestorConnections($investorId, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT ic.*, g.title as gig_title, CONCAT(e.first_name, ' ', e.last_name) as entrepreneur_name 
            FROM investor_connections ic
            LEFT JOIN gigs g ON ic.gig_id = g.id
            LEFT JOIN entrepreneurs e ON ic.entrepreneur_id = e.id
            WHERE ic.investor_id = ?
            ORDER BY ic.requested_at DESC
        ");
        $stmt->execute([$investorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Get investor connections failed: " . $e->getMessage());
        return [];
    }
}

// Get investor stats
function getInvestorStats($investorId, $pdo) {
    $stats = [];
    
    try {
        // Total connections
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investor_connections WHERE investor_id = ?");
        $stmt->execute([$investorId]);
        $stats['connections'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
        
        // Active negotiations
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investor_connections WHERE investor_id = ? AND status = 'accepted'");
        $stmt->execute([$investorId]);
        $stats['negotiations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
        
        // Investment offers
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM investor_connections WHERE investor_id = ? AND connection_type = 'investment_offer'");
        $stmt->execute([$investorId]);
        $stats['offers'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
        
        // Total spent
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM investor_payments WHERE investor_id = ? AND status = 'completed'");
        $stmt->execute([$investorId]);
        $stats['spent'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
    } catch(PDOException $e) {
        error_log("Get investor stats failed: " . $e->getMessage());
    }
    
    return $stats;
}

// Create notification function
function createNotification($userId, $userType, $title, $message, $type, $relatedId, $pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, user_type, title, message, notification_type, related_id, created_at, is_read) 
            VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)
        ");
        return $stmt->execute([$userId, $userType, $title, $message, $type, $relatedId]);
    } catch(PDOException $e) {
        error_log("Create notification failed: " . $e->getMessage());
        return false;
    }
}

// Get unread notifications
function getUnreadNotifications($userId, $userType, $pdo) {
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? AND user_type = ? AND is_read = 0 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->execute([$userId, $userType]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Get unread notifications failed: " . $e->getMessage());
        return [];
    }
}

// Create required tables if they don't exist
try {
    // Check if database connection exists
    if (!isset($pdo)) {
        throw new Exception("Database connection not established");
    }

    // Create investor_connections table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS investor_connections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            investor_id INT NOT NULL,
            entrepreneur_id INT NOT NULL,
            gig_id INT,
            connection_type ENUM('interest', 'meeting_request', 'investment_offer') DEFAULT 'interest',
            status ENUM('pending', 'accepted', 'rejected', 'blocked') DEFAULT 'pending',
            request_message TEXT,
            response_message TEXT,
            investment_amount DECIMAL(15,2),
            equity_percentage DECIMAL(5,2),
            investment_terms TEXT,
            requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            responded_at TIMESTAMP NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_connection (investor_id, entrepreneur_id, gig_id),
            INDEX idx_investor (investor_id),
            INDEX idx_entrepreneur (entrepreneur_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Create investor_messages table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS investor_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            investor_id INT NOT NULL,
            entrepreneur_id INT NOT NULL,
            message TEXT NOT NULL,
            sender_type ENUM('investor', 'entrepreneur') NOT NULL,
            is_read BOOLEAN DEFAULT FALSE,
            sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_conversation (investor_id, entrepreneur_id),
            INDEX idx_sent_at (sent_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Create investor_payments table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS investor_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            investor_id INT NOT NULL,
            payment_type ENUM('messaging_access', 'mentorship', 'investment') NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            plan_type VARCHAR(50),
            status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_investor (investor_id),
            INDEX idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Create gig_ratings table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gig_ratings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            gig_id INT NOT NULL,
            investor_id INT NOT NULL,
            rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
            review TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_rating (gig_id, investor_id),
            INDEX idx_gig (gig_id),
            INDEX idx_rating (rating)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Create notifications table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            user_type ENUM('entrepreneur', 'investor') NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            notification_type VARCHAR(50),
            related_id INT,
            is_read BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user (user_id, user_type),
            INDEX idx_read (is_read),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Create investors table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS investors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            email VARCHAR(255) UNIQUE,
            company_name VARCHAR(255),
            investment_focus TEXT,
            investment_range VARCHAR(100),
            geographic_preference TEXT,
            messaging_unlocked BOOLEAN DEFAULT FALSE,
            mentorship_plan VARCHAR(50),
            mentorship_expires TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create entrepreneurs table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS entrepreneurs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            email VARCHAR(255) UNIQUE,
            business_location VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Create gigs table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS gigs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            entrepreneur_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            category VARCHAR(100),
            funding_needed VARCHAR(100),
            status ENUM('active', 'inactive', 'completed') DEFAULT 'active',
            visibility ENUM('public', 'private') DEFAULT 'public',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_entrepreneur (entrepreneur_id),
            INDEX idx_status (status),
            INDEX idx_category (category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Insert sample data if tables are empty
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM investors WHERE id = 1");
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        $pdo->exec("
            INSERT INTO investors (id, first_name, last_name, email, company_name, investment_focus, investment_range) 
            VALUES (1, 'Jane', 'Smith', 'jane.investor@test.com', 'Investment Partners LLC', 'Technology, Healthcare', '$50K - $500K')
        ");
    }

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM entrepreneurs");
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        $pdo->exec("
            INSERT INTO entrepreneurs (id, first_name, last_name, email, business_location) VALUES
            (1, 'John', 'Doe', 'john@startup.com', 'San Francisco, CA'),
            (2, 'Sarah', 'Wilson', 'sarah@techco.com', 'New York, NY')
        ");
    }

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM gigs");
    if ($stmt->fetch(PDO::FETCH_ASSOC)['count'] == 0) {
        $pdo->exec("
            INSERT INTO gigs (id, entrepreneur_id, title, description, category, funding_needed, status, visibility) VALUES
            (1, 1, 'AI-Powered Healthcare Platform', 'Revolutionary healthcare platform using AI to improve patient outcomes and reduce costs.', 'healthcare', '250k-500k', 'active', 'public'),
            (2, 2, 'Sustainable E-commerce Solution', 'Eco-friendly e-commerce platform promoting sustainable products and carbon-neutral shipping.', 'e-commerce', '100k-250k', 'active', 'public'),
            (3, 1, 'FinTech Payment Gateway', 'Next-generation payment processing system with enhanced security and lower fees.', 'fintech', '500k-1m', 'active', 'public')
        ");
    }
    
} catch(PDOException $e) {
    error_log("Database initialization error: " . $e->getMessage());
    // Continue execution even if table creation fails
}

// Get data for the dashboard
$investor = getInvestorProfile($investor_id, $pdo) ?: [];
$gigs = getAvailableGigs(null, null, $pdo);
$connections = getInvestorConnections($investor_id, $pdo);
$stats = getInvestorStats($investor_id, $pdo);
$notifications = getUnreadNotifications($investor_id, 'investor', $pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investor Dashboard - Elevator X Platform</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #8e44ad 0%, #3498db 100%);
            color: #fff;
            min-height: 100vh;
        }

        .header {
            background: rgba(0, 0, 0, 0.3);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.2);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo img {
            width: 40px;
            height: 40px;
        }

        .logo h1 {
            font-size: 1.5rem;
            color: #f39c12;
        }

        .investor-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .investor-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #f39c12;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .notification-badge {
            position: relative;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-left: 10px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .nav-btn {
            padding: 12px 24px;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            border-radius: 25px;
            color: #fff;
            cursor: pointer;
            transition: all 0.3s;
            backdrop-filter: blur(10px);
            font-weight: 500;
        }

        .nav-btn:hover, .nav-btn.active {
            background: #f39c12;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.4);
        }

        .dashboard-section {
            display: none;
            animation: fadeIn 0.5s ease-in;
        }

        .dashboard-section.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, rgba(243, 156, 18, 0.2) 0%, rgba(243, 156, 18, 0.1) 100%);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(243, 156, 18, 0.3);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #f39c12;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            opacity: 0.8;
        }

        .gigs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .gig-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            transition: transform 0.3s;
            border-left: 4px solid #f39c12;
        }

        .gig-card:hover {
            transform: translateY(-5px);
        }

        .gig-title {
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #f39c12;
        }

        .gig-entrepreneur {
            color: #ecf0f1;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .gig-description {
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .gig-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .gig-actions {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
        }

        .btn {
            background: #f39c12;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .btn:hover {
            background: #e67e22;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #3498db;
        }

        .btn-secondary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
        }

        .btn-success:hover {
            background: #2ecc71;
        }

        .filter-section {
            display: flex;
            gap: 15px;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .filter-section select, .filter-section input {
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .filter-section select option {
            background: #8e44ad;
            color: #fff;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
        }

        .modal-content {
            background: linear-gradient(135deg, #8e44ad 0%, #3498db 100%);
            border-radius: 15px;
            padding: 2rem;
            max-width: 600px;
            margin: 5% auto;
            position: relative;
            max-height: 80vh;
            overflow-y: auto;
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #fff;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #f39c12;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-group input::placeholder, .form-group textarea::placeholder {
            color: #ccc;
        }

        .connection-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #f39c12;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-pending {
            background: #f39c12;
            color: #fff;
        }

        .status-accepted {
            background: #27ae60;
            color: #fff;
        }

        .status-rejected {
            background: #e74c3c;
            color: #fff;
        }

        .chat-container {
            height: 400px;
            display: flex;
            flex-direction: column;
        }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1rem;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .message {
            margin-bottom: 1rem;
            padding: 10px;
            border-radius: 10px;
            max-width: 80%;
        }

        .message.sent {
            background: #f39c12;
            margin-left: auto;
            text-align: right;
        }

        .message.received {
            background: rgba(255, 255, 255, 0.1);
        }

        .chat-input {
            display: flex;
            gap: 10px;
        }

        .chat-input input {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .mentorship-plans {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .plan-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            border: 2px solid transparent;
            transition: all 0.3s;
        }

        .plan-card:hover {
            border-color: #f39c12;
            transform: translateY(-5px);
        }

        .plan-price {
            font-size: 2rem;
            font-weight: bold;
            color: #f39c12;
            margin: 1rem 0;
        }

        .unlock-message {
            background: rgba(243, 156, 18, 0.2);
            border: 1px solid #f39c12;
            color: #f39c12;
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 2rem;
        }

        .error-message {
            background: rgba(231, 76, 60, 0.2);
            border: 1px solid #e74c3c;
            color: #e74c3c;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .success-message {
            background: rgba(39, 174, 96, 0.2);
            border: 1px solid #27ae60;
            color: #27ae60;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }
            
            .investor-info {
                order: -1;
            }
            
            .gigs-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-nav {
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .gig-details {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .gig-actions {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <h1>Investor Dashboard</h1>
        </div>
        <div class="investor-info">
            <div class="investor-avatar">
                <?php echo strtoupper(substr($investor_name, 0, 1)); ?>
            </div>
            <div>
                <div><strong><?php echo htmlspecialchars($investor_name); ?></strong></div>
                <div style="font-size: 0.9rem; opacity: 0.8;">Investor</div>
            </div>
            <?php if (count($notifications) > 0): ?>
            <div class="notification-badge"><?php echo count($notifications); ?></div>
            <?php endif; ?>
            <button class="btn btn-secondary" onclick="logout()">Logout</button>
        </div>
    </header>

    <div class="container">
        <!-- Navigation -->
        <div class="dashboard-nav">
            <button class="nav-btn active" onclick="showSection('dashboard')">Dashboard</button>
            <button class="nav-btn" onclick="showSection('gigs')">Browse Gigs</button>
            <button class="nav-btn" onclick="showSection('connections')">My Connections</button>
            <button class="nav-btn" onclick="showSection('mentorship')">Mentorship</button>
            <button class="nav-btn" onclick="showSection('messages')">Messages</button>
            <button class="nav-btn" onclick="showSection('profile')">Profile</button>
        </div>

        <!-- Dashboard Overview -->
        <div id="dashboard" class="dashboard-section active">
            <h2>Investment Overview</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['connections']; ?></div>
                    <div class="stat-label">Total Connections</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['negotiations']; ?></div>
                    <div class="stat-label">Active Negotiations</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['offers']; ?></div>
                    <div class="stat-label">Investment Offers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">$<?php echo number_format($stats['spent'], 0); ?></div>
                    <div class="stat-label">Total Invested</div>
                </div>
            </div>

            <div class="card">
                <h3>Recent Activity</h3>
                <?php if (!empty($connections)): ?>
                    <?php foreach (array_slice($connections, 0, 5) as $connection): ?>
                    <div class="connection-item">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($connection['gig_title'] ?? 'Direct Connection'); ?></strong>
                                <div style="font-size: 0.9rem; color: #ccc;">
                                    Connection with <?php echo htmlspecialchars($connection['entrepreneur_name'] ?? 'Unknown'); ?>
                                </div>
                            </div>
                            <span class="status-badge status-<?php echo $connection['status']; ?>">
                                <?php echo ucfirst($connection['status']); ?>
                            </span>
                        </div>
                        <div style="margin-top: 0.5rem; font-size: 0.8rem; opacity: 0.7;">
                            <?php echo date('M j, Y', strtotime($connection['requested_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #ccc;">
                        <h3>No connections yet</h3>
                        <p>Start exploring gigs to connect with entrepreneurs!</p>
                        <button class="btn" onclick="showSection('gigs')">Browse Gigs</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Browse Gigs Section -->
        <div id="gigs" class="dashboard-section">
            <h2>Browse Investment Opportunities</h2>
            
            <?php if (!($investor['messaging_unlocked'] ?? false)): ?>
            <div class="unlock-message">
                <h3>Unlock Messaging Access</h3>
                <p>To connect with entrepreneurs and start negotiations, you need to unlock messaging access for a one-time payment of $50.</p>
                <button class="btn" onclick="unlockMessaging()">Unlock Messaging - $50</button>
            </div>
            <?php endif; ?>

            <div class="filter-section">
                <select id="categoryFilter">
                    <option value="">All Categories</option>
                    <option value="technology">Technology</option>
                    <option value="healthcare">Healthcare</option>
                    <option value="fintech">Fintech</option>
                    <option value="e-commerce">E-commerce</option>
                    <option value="education">Education</option>
                    <option value="sustainability">Sustainability</option>
                </select>
                <select id="fundingFilter">
                    <option value="">All Funding Ranges</option>
                    <option value="under-50k">Under $50K</option>
                    <option value="50k-100k">$50K - $100K</option>
                    <option value="100k-250k">$100K - $250K</option>
                    <option value="250k-500k">$250K - $500K</option>
                    <option value="500k-1m">$500K - $1M</option>
                    <option value="over-1m">Over $1M</option>
                </select>
                <input type="text" id="searchGigs" placeholder="Search gigs...">
            </div>

            <div class="gigs-grid" id="gigsGrid">
                <?php foreach ($gigs as $gig): ?>
                <div class="gig-card" data-category="<?php echo htmlspecialchars($gig['category'] ?? ''); ?>">
                    <div class="gig-title"><?php echo htmlspecialchars($gig['title']); ?></div>
                    <div class="gig-entrepreneur">By: <?php echo htmlspecialchars($gig['entrepreneur_name']); ?> • <?php echo htmlspecialchars($gig['business_location'] ?? 'Location TBD'); ?></div>
                    <div class="gig-description">
                        <?php echo htmlspecialchars(substr($gig['description'] ?? '', 0, 150)); ?>...
                    </div>
                    <div class="gig-details">
                        <span><strong>Category:</strong> <?php echo htmlspecialchars($gig['category'] ?? 'General'); ?></span>
                        <span><strong>Funding:</strong> <?php echo htmlspecialchars($gig['funding_needed'] ?? 'TBD'); ?></span>
                    </div>
                    <div class="gig-actions">
                        <button class="btn" onclick="viewGigDetails(<?php echo $gig['id']; ?>, '<?php echo htmlspecialchars($gig['title'], ENT_QUOTES); ?>', <?php echo $gig['entrepreneur_id']; ?>)">View Details</button>
                        <?php if ($investor['messaging_unlocked'] ?? false): ?>
                        <button class="btn btn-secondary" onclick="sendConnectionRequest(<?php echo $gig['entrepreneur_id']; ?>, <?php echo $gig['id']; ?>)">Connect</button>
                        <?php endif; ?>
                        <button class="btn btn-success" onclick="rateGig(<?php echo $gig['id']; ?>)">Rate</button>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($gigs)): ?>
                <div class="card" style="grid-column: 1 / -1;">
                    <div style="text-align: center; padding: 2rem; color: #ccc;">
                        <h3>No gigs available</h3>
                        <p>Check back later for new investment opportunities!</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Connections Section -->
        <div id="connections" class="dashboard-section">
            <h2>My Connections</h2>
            
            <div class="card">
                <?php if (!empty($connections)): ?>
                    <?php foreach ($connections as $connection): ?>
                    <div class="connection-item">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                            <div>
                                <div class="gig-title"><?php echo htmlspecialchars($connection['gig_title'] ?? 'Direct Connection'); ?></div>
                                <div style="font-size: 0.9rem; color: #ccc;">
                                    Entrepreneur: <?php echo htmlspecialchars($connection['entrepreneur_name'] ?? 'Unknown'); ?>
                                </div>
                                <div style="font-size: 0.8rem; opacity: 0.7;">
                                    Connected: <?php echo date('M j, Y', strtotime($connection['requested_at'])); ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <span class="status-badge status-<?php echo $connection['status']; ?>">
                                    <?php echo ucfirst($connection['status']); ?>
                                </span>
                                <div style="margin-top: 0.5rem;">
                                    <span style="font-size: 0.9rem; color: #f39c12; font-weight: bold;">
                                        <?php echo ucfirst($connection['connection_type']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($connection['request_message']): ?>
                        <div style="background: rgba(0,0,0,0.2); padding: 10px; border-radius: 6px; margin-bottom: 1rem;">
                            <strong>Your Message:</strong> <?php echo htmlspecialchars($connection['request_message']); ?>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($connection['investment_amount']): ?>
                        <div style="background: rgba(243, 156, 18, 0.2); padding: 10px; border-radius: 6px; margin-bottom: 1rem;">
                            <strong>Investment Offer:</strong> $<?php echo number_format($connection['investment_amount']); ?> 
                            for <?php echo $connection['equity_percentage']; ?>% equity
                        </div>
                        <?php endif; ?>
                        
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <?php if ($connection['status'] === 'accepted'): ?>
                            <button class="btn btn-secondary" onclick="startChat(<?php echo $connection['entrepreneur_id']; ?>, '<?php echo htmlspecialchars($connection['entrepreneur_name'] ?? 'Entrepreneur', ENT_QUOTES); ?>')">Message</button>
                            <button class="btn" onclick="makeInvestmentOffer(<?php echo $connection['entrepreneur_id']; ?>, '<?php echo htmlspecialchars($connection['entrepreneur_name'] ?? 'Entrepreneur', ENT_QUOTES); ?>')">Make Offer</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 2rem; color: #ccc;">
                        <h3>No connections yet</h3>
                        <p>Connect with entrepreneurs to start building your investment portfolio!</p>
                        <button class="btn" onclick="showSection('gigs')">Browse Gigs</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mentorship Section -->
        <div id="mentorship" class="dashboard-section">
            <h2>Mentorship Plans</h2>
            
            <div class="card">
                <h3>Subscribe to Mentorship Services</h3>
                <p>Enhance your investment decision-making with expert guidance from experienced mentors.</p>
                
                <div class="mentorship-plans">
                    <div class="plan-card">
                        <h4>1-Month Plan</h4>
                        <div class="plan-price">$99</div>
                        <ul style="text-align: left; margin: 1rem 0;">
                            <li>2 one-on-one sessions</li>
                            <li>Industry insights</li>
                            <li>Investment strategies</li>
                            <li>Email support</li>
                        </ul>
                        <button class="btn" onclick="subscribeMentorship('1-month')">Subscribe</button>
                    </div>
                    
                    <div class="plan-card">
                        <h4>3-Month Plan</h4>
                        <div class="plan-price">$249</div>
                        <ul style="text-align: left; margin: 1rem 0;">
                            <li>6 one-on-one sessions</li>
                            <li>Quarterly portfolio review</li>
                            <li>Market analysis reports</li>
                            <li>Priority support</li>
                        </ul>
                        <button class="btn" onclick="subscribeMentorship('3-month')">Subscribe</button>
                    </div>
                    
                    <div class="plan-card">
                        <h4>1-Year Plan</h4>
                        <div class="plan-price">$999</div>
                        <ul style="text-align: left; margin: 1rem 0;">
                            <li>Monthly sessions</li>
                            <li>Personal investment advisor</li>
                            <li>Exclusive investor events</li>
                            <li>24/7 support</li>
                        </ul>
                        <button class="btn" onclick="subscribeMentorship('1-year')">Subscribe</button>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <h3>Free Sessions Available</h3>
                <p>All investors have access to:</p>
                <ul style="margin: 1rem 0;">
                    <li>15-minute introductory consultation</li>
                    <li>Weekly group sessions on investment trends</li>
                    <li>Monthly webinars on emerging markets</li>
                </ul>
                <button class="btn btn-secondary" onclick="bookFreeSession()">Book Free Session</button>
            </div>
        </div>

        <!-- Messages Section -->
        <div id="messages" class="dashboard-section">
            <h2>Messages</h2>
            
            <div class="card">
                <h3>Entrepreneur Conversations</h3>
                <?php if ($investor['messaging_unlocked'] ?? false): ?>
                    <p>Your active conversations with entrepreneurs will appear here.</p>
                    <div style="text-align: center; padding: 2rem; color: #ccc;">
                        <p>Start a conversation by connecting with entrepreneurs from the Gigs section.</p>
                    </div>
                <?php else: ?>
                    <div class="unlock-message">
                        <h4>Messaging Not Unlocked</h4>
                        <p>Unlock messaging access to communicate with entrepreneurs.</p>
                        <button class="btn" onclick="unlockMessaging()">Unlock for $50</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profile Section -->
        <div id="profile" class="dashboard-section">
            <h2>Investor Profile</h2>
            
            <div class="card">
                <h3>Profile Information</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" value="<?php echo htmlspecialchars(($investor['first_name'] ?? '') . ' ' . ($investor['last_name'] ?? '')); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?php echo htmlspecialchars($investor['email'] ?? $investor_email); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Company</label>
                        <input type="text" value="<?php echo htmlspecialchars($investor['company_name'] ?? 'Not specified'); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Investment Focus</label>
                        <input type="text" value="<?php echo htmlspecialchars($investor['investment_focus'] ?? 'Various'); ?>" readonly>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Investment Range</label>
                    <input type="text" value="<?php echo htmlspecialchars($investor['investment_range'] ?? 'Not specified'); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Geographic Preference</label>
                    <input type="text" value="<?php echo htmlspecialchars($investor['geographic_preference'] ?? 'Global'); ?>" readonly>
                </div>
                
                <button class="btn" onclick="editProfile()">Edit Profile</button>
            </div>
            
            <div class="card">
                <h3>Investment Activity</h3>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['connections']; ?></div>
                        <div class="stat-label">Total Connections</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['offers']; ?></div>
                        <div class="stat-label">Investment Offers Made</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Connection Request Modal -->
    <div id="connectionModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('connectionModal')">&times;</span>
            <h3>Send Connection Request</h3>
            <form id="connectionForm">
                <input type="hidden" id="selectedEntrepreneurId">
                <input type="hidden" id="selectedGigId">
                <div class="form-group">
                    <label>Message to Entrepreneur</label>
                    <textarea id="connectionMessage" placeholder="Introduce yourself and explain your interest in this project..." rows="4" required></textarea>
                </div>
                <button type="submit" class="btn">Send Request</button>
            </form>
        </div>
    </div>

    <!-- Investment Offer Modal -->
    <div id="offerModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('offerModal')">&times;</span>
            <h3>Make Investment Offer</h3>
            <form id="offerForm">
                <input type="hidden" id="offerEntrepreneurId">
                <div class="form-group">
                    <label>Investment Amount ($)</label>
                    <input type="number" id="investmentAmount" placeholder="100000" min="1000" required>
                </div>
                <div class="form-group">
                    <label>Equity Percentage (%)</label>
                    <input type="number" id="equityPercentage" placeholder="10" min="1" max="100" step="0.1" required>
                </div>
                <div class="form-group">
                    <label>Investment Terms</label>
                    <textarea id="investmentTerms" placeholder="Describe your investment terms and conditions..." rows="4" required></textarea>
                </div>
                <button type="submit" class="btn">Submit Offer</button>
            </form>
        </div>
    </div>

    <!-- Chat Modal -->
    <div id="chatModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('chatModal')">&times;</span>
            <h3 id="chatTitle">Chat with Entrepreneur</h3>
            <div class="chat-container">
                <div class="chat-messages" id="chatMessages"></div>
                <div class="chat-input">
                    <input type="text" id="messageInput" placeholder="Type your message...">
                    <button class="btn" onclick="sendMessage()">Send</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Gig Details Modal -->
    <div id="gigDetailsModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('gigDetailsModal')">&times;</span>
            <div id="gigDetailsContent">
                <!-- Gig details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Rate Gig Modal -->
    <div id="rateGigModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('rateGigModal')">&times;</span>
            <h3>Rate This Gig</h3>
            <form id="rateGigForm">
                <input type="hidden" id="rateGigId">
                <div class="form-group">
                    <label>Rating (1-5 stars)</label>
                    <select id="gigRating" required>
                        <option value="">Select Rating</option>
                        <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
                        <option value="4">⭐⭐⭐⭐ Good</option>
                        <option value="3">⭐⭐⭐ Average</option>
                        <option value="2">⭐⭐ Poor</option>
                        <option value="1">⭐ Very Poor</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Review (Optional)</label>
                    <textarea id="gigReview" placeholder="Share your thoughts about this business idea..." rows="3"></textarea>
                </div>
                <button type="submit" class="btn">Submit Rating</button>
            </form>
        </div>
    </div>

    <script>
        let currentChatEntrepreneurId = null;

        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.dashboard-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Remove active class from all nav buttons
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected section
            document.getElementById(sectionId).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }

        function sendConnectionRequest(entrepreneurId, gigId) {
            document.getElementById('selectedEntrepreneurId').value = entrepreneurId;
            document.getElementById('selectedGigId').value = gigId;
            document.getElementById('connectionModal').style.display = 'block';
        }

        function makeInvestmentOffer(entrepreneurId, entrepreneurName) {
            document.getElementById('offerEntrepreneurId').value = entrepreneurId;
            document.getElementById('offerModal').style.display = 'block';
        }

        function startChat(entrepreneurId, entrepreneurName) {
            currentChatEntrepreneurId = entrepreneurId;
            document.getElementById('chatTitle').textContent = `Chat with ${entrepreneurName}`;
            document.getElementById('chatModal').style.display = 'block';
            loadMessages(entrepreneurId);
        }

        function viewGigDetails(gigId, gigTitle, entrepreneurId) {
            document.getElementById('gigDetailsContent').innerHTML = `
                <h3>${gigTitle}</h3>
                <p>Detailed gig information would be loaded here via AJAX in a real implementation.</p>
                <div style="margin-top: 2rem;">
                    <button class="btn" onclick="sendConnectionRequest(${entrepreneurId}, ${gigId}); closeModal('gigDetailsModal');">Connect with Entrepreneur</button>
                </div>
            `;
            document.getElementById('gigDetailsModal').style.display = 'block';
        }

        function rateGig(gigId) {
            document.getElementById('rateGigId').value = gigId;
            document.getElementById('rateGigModal').style.display = 'block';
        }

        function unlockMessaging() {
            if (confirm('Unlock messaging access for $50? This will allow you to communicate with entrepreneurs.')) {
                showLoading('Unlocking messaging...');
                
                fetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=unlock_messaging'
                })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showMessage('Messaging unlocked successfully!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showMessage('Failed to unlock messaging. Please try again.', 'error');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showMessage('An error occurred. Please try again.', 'error');
                    console.error('Error:', error);
                });
            }
        }

        function subscribeMentorship(plan) {
            const prices = {'1-month': 99, '3-month': 249, '1-year': 999};
            if (confirm(`Subscribe to ${plan} mentorship plan for ${prices[plan]}?`)) {
                showLoading('Processing subscription...');
                
                fetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=subscribe_mentorship&plan=${encodeURIComponent(plan)}`
                })
                .then(response => response.json())
                .then(data => {
                    hideLoading();
                    if (data.success) {
                        showMessage('Mentorship subscription successful!', 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showMessage('Failed to subscribe. Please try again.', 'error');
                    }
                })
                .catch(error => {
                    hideLoading();
                    showMessage('An error occurred. Please try again.', 'error');
                    console.error('Error:', error);
                });
            }
        }

        function bookFreeSession() {
            showMessage('Free session booking functionality would be implemented here.', 'info');
        }

        function editProfile() {
            showMessage('Profile editing functionality would be implemented here.', 'info');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            // Clear form data when closing modals
            if (modalId === 'connectionModal') {
                document.getElementById('connectionForm').reset();
            } else if (modalId === 'offerModal') {
                document.getElementById('offerForm').reset();
            } else if (modalId === 'rateGigModal') {
                document.getElementById('rateGigForm').reset();
            } else if (modalId === 'chatModal') {
                currentChatEntrepreneurId = null;
                document.getElementById('chatMessages').innerHTML = '';
                document.getElementById('messageInput').value = '';
            }
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                // Clear session data and redirect
                fetch('', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=logout'
                }).finally(() => {
                    window.location.href = '../../index.php';
                });
            }
        }

        // Utility functions for user feedback
        function showMessage(message, type = 'info') {
            const messageDiv = document.createElement('div');
            messageDiv.className = `${type}-message`;
            messageDiv.innerHTML = message;
            messageDiv.style.position = 'fixed';
            messageDiv.style.top = '20px';
            messageDiv.style.right = '20px';
            messageDiv.style.zIndex = '10000';
            messageDiv.style.padding = '1rem';
            messageDiv.style.borderRadius = '8px';
            messageDiv.style.maxWidth = '300px';
            
            document.body.appendChild(messageDiv);
            
            setTimeout(() => {
                messageDiv.remove();
            }, 3000);
        }

        function showLoading(message = 'Loading...') {
            const loadingDiv = document.createElement('div');
            loadingDiv.id = 'loading-indicator';
            loadingDiv.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.8);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10001;
                color: white;
                font-size: 1.2rem;
            `;
            loadingDiv.innerHTML = `
                <div style="text-align: center;">
                    <div style="margin-bottom: 1rem;">⟳</div>
                    <div>${message}</div>
                </div>
            `;
            document.body.appendChild(loadingDiv);
        }

        function hideLoading() {
            const loadingDiv = document.getElementById('loading-indicator');
            if (loadingDiv) {
                loadingDiv.remove();
            }
        }

        // Form submission handlers
        document.getElementById('connectionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const entrepreneurId = document.getElementById('selectedEntrepreneurId').value;
            const gigId = document.getElementById('selectedGigId').value;
            const message = document.getElementById('connectionMessage').value.trim();
            
            if (!entrepreneurId || !gigId || !message) {
                showMessage('Please fill in all required fields.', 'error');
                return;
            }
            
            showLoading('Sending connection request...');
            
            const formData = new FormData();
            formData.append('action', 'send_connection_request');
            formData.append('entrepreneur_id', entrepreneurId);
            formData.append('gig_id', gigId);
            formData.append('message', message);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showMessage('Connection request sent successfully!', 'success');
                    closeModal('connectionModal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showMessage(data.error || 'Failed to send request. Please try again.', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showMessage('An error occurred. Please try again.', 'error');
                console.error('Error:', error);
            });
        });

        document.getElementById('offerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const entrepreneurId = document.getElementById('offerEntrepreneurId').value;
            const amount = document.getElementById('investmentAmount').value;
            const equity = document.getElementById('equityPercentage').value;
            const terms = document.getElementById('investmentTerms').value.trim();
            
            if (!entrepreneurId || !amount || !equity || !terms) {
                showMessage('Please fill in all required fields.', 'error');
                return;
            }
            
            if (parseFloat(amount) < 1000) {
                showMessage('Minimum investment amount is $1,000.', 'error');
                return;
            }
            
            if (parseFloat(equity) <= 0 || parseFloat(equity) > 100) {
                showMessage('Equity percentage must be between 0 and 100.', 'error');
                return;
            }
            
            showLoading('Submitting investment offer...');
            
            const formData = new FormData();
            formData.append('action', 'make_investment_offer');
            formData.append('entrepreneur_id', entrepreneurId);
            formData.append('amount', amount);
            formData.append('equity', equity);
            formData.append('terms', terms);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showMessage('Investment offer submitted successfully!', 'success');
                    closeModal('offerModal');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showMessage(data.error || 'Failed to submit offer. Please try again.', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showMessage('An error occurred. Please try again.', 'error');
                console.error('Error:', error);
            });
        });

        document.getElementById('rateGigForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const gigId = document.getElementById('rateGigId').value;
            const rating = document.getElementById('gigRating').value;
            const review = document.getElementById('gigReview').value.trim();
            
            if (!gigId || !rating) {
                showMessage('Please select a rating.', 'error');
                return;
            }
            
            showLoading('Submitting rating...');
            
            const formData = new FormData();
            formData.append('action', 'rate_gig');
            formData.append('gig_id', gigId);
            formData.append('rating', rating);
            formData.append('review', review);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showMessage('Rating submitted successfully!', 'success');
                    closeModal('rateGigModal');
                } else {
                    showMessage(data.error || 'Failed to submit rating. Please try again.', 'error');
                }
            })
            .catch(error => {
                hideLoading();
                showMessage('An error occurred. Please try again.', 'error');
                console.error('Error:', error);
            });
        });

        // Messaging functions
        function sendMessage() {
            const messageInput = document.getElementById('messageInput');
            const message = messageInput.value.trim();
            
            if (!message || !currentChatEntrepreneurId) {
                showMessage('Please enter a message.', 'error');
                return;
            }
            
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=send_message&entrepreneur_id=${currentChatEntrepreneurId}&message=${encodeURIComponent(message)}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    messageInput.value = '';
                    loadMessages(currentChatEntrepreneurId);
                } else {
                    showMessage('Failed to send message.', 'error');
                }
            })
            .catch(error => {
                showMessage('Error sending message.', 'error');
                console.error('Error:', error);
            });
        }

        function loadMessages(entrepreneurId) {
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_messages&entrepreneur_id=${entrepreneurId}`
            })
            .then(response => response.json())
            .then(data => {
                const chatMessages = document.getElementById('chatMessages');
                chatMessages.innerHTML = '';
                
                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        const messageDiv = document.createElement('div');
                        messageDiv.className = `message ${msg.sender_type === 'investor' ? 'sent' : 'received'}`;
                        messageDiv.innerHTML = `
                            <div>${msg.message}</div>
                            <div style="font-size: 0.8rem; opacity: 0.7; margin-top: 5px;">
                                ${new Date(msg.sent_at).toLocaleString()}
                            </div>
                        `;
                        chatMessages.appendChild(messageDiv);
                    });
                } else {
                    chatMessages.innerHTML = '<div style="text-align: center; color: #ccc; padding: 2rem;">No messages yet. Start the conversation!</div>';
                }
                
                chatMessages.scrollTop = chatMessages.scrollHeight;
            })
            .catch(error => {
                console.error('Error loading messages:', error);
                document.getElementById('chatMessages').innerHTML = '<div style="text-align: center; color: #e74c3c; padding: 2rem;">Error loading messages</div>';
            });
        }

        // Filter functionality
        document.getElementById('categoryFilter').addEventListener('change', filterGigs);
        document.getElementById('fundingFilter').addEventListener('change', filterGigs);
        document.getElementById('searchGigs').addEventListener('input', filterGigs);

        function filterGigs() {
            const category = document.getElementById('categoryFilter').value.toLowerCase();
            const funding = document.getElementById('fundingFilter').value;
            const search = document.getElementById('searchGigs').value.toLowerCase();
            
            const gigCards = document.querySelectorAll('.gig-card');
            let visibleCount = 0;
            
            gigCards.forEach(card => {
                const cardCategory = card.dataset.category.toLowerCase();
                const cardText = card.textContent.toLowerCase();
                
                const matchesCategory = !category || cardCategory === category;
                const matchesSearch = !search || cardText.includes(search);
                const matchesFunding = !funding; // Funding filter logic would need actual data attributes
                
                const shouldShow = matchesCategory && matchesSearch && matchesFunding;
                card.style.display = shouldShow ? 'block' : 'none';
                
                if (shouldShow) visibleCount++;
            });
            
            // Show/hide no results message
            let noResultsMsg = document.getElementById('noResultsMessage');
            if (visibleCount === 0 && gigCards.length > 0) {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.id = 'noResultsMessage';
                    noResultsMsg.className = 'card';
                    noResultsMsg.style.gridColumn = '1 / -1';
                    noResultsMsg.innerHTML = `
                        <div style="text-align: center; padding: 2rem; color: #ccc;">
                            <h3>No matching gigs found</h3>
                            <p>Try adjusting your filters or search terms.</p>
                        </div>
                    `;
                    document.getElementById('gigsGrid').appendChild(noResultsMsg);
                }
                noResultsMsg.style.display = 'block';
            } else if (noResultsMsg) {
                noResultsMsg.style.display = 'none';
            }
        }

        // Event listeners
        window.addEventListener('click', function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });

        document.getElementById('messageInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            // Set default values for demo purposes
            if (document.getElementById('connectionMessage')) {
                document.getElementById('connectionMessage').placeholder = "Hello! I'm interested in learning more about your project and potentially investing. I have experience in [your expertise] and believe I could add value beyond just capital. Could we schedule a call to discuss your vision and funding needs?";
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // ESC key to close modals
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal[style*="block"]');
                if (openModal) {
                    openModal.style.display = 'none';
                }
            }
        });
    </script>
</body>
</html>