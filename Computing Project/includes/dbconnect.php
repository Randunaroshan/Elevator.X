<?php
/**
 * dbconnect.php
 * Database Connection for Elevator X Platform
 */

// Database configuration
$servername = "localhost";
$username = "root";        // Change to your database username
$password = "";            // Change to your database password
$dbname = "elevator_x_db"; // Database name from schema

try {
    // Create PDO connection
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Set PDO attributes for better security and error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    // Uncomment for testing connection
    // echo "Connected successfully!";
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Function to check if email already exists in either table
function emailExists($email, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT email FROM entrepreneurs WHERE email = ? UNION SELECT email FROM investors WHERE email = ?");
        $stmt->execute([$email, $email]);
        return $stmt->rowCount() > 0;
    } catch(PDOException $e) {
        error_log("Email exists check failed: " . $e->getMessage());
        return false;
    }
}

// Function to hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Function to verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Function to get entrepreneur by email with better error handling
function getEntrepreneurByEmail($email, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM entrepreneurs WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        
        // Return false if no data found, otherwise return the data
        return $result !== false ? $result : false;
        
    } catch(PDOException $e) {
        error_log("Get entrepreneur failed: " . $e->getMessage());
        return false;
    }
}

// Function to get investor by email with better error handling
function getInvestorByEmail($email, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM investors WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $result = $stmt->fetch();
        
        // Return false if no data found, otherwise return the data
        return $result !== false ? $result : false;
        
    } catch(PDOException $e) {
        error_log("Get investor failed: " . $e->getMessage());
        return false;
    }
}

// Function to create entrepreneur
function createEntrepreneur($data, $pdo) {
    try {
        $sql = "INSERT INTO entrepreneurs (
            first_name, last_name, email, phone, password_hash,
            business_name, business_category, business_stage, business_location,
            business_description, date_of_birth, nationality,
            support_needed, funding_need, business_plan, how_heard,
            business_website, linkedin_profile, newsletter_subscribe
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            $data['first_name'], $data['last_name'], $data['email'], 
            $data['phone'], $data['password_hash'], $data['business_name'],
            $data['business_category'], $data['business_stage'], $data['business_location'],
            $data['business_description'], $data['date_of_birth'], $data['nationality'],
            $data['support_needed'], $data['funding_need'], $data['business_plan'],
            $data['how_heard'], $data['business_website'], $data['linkedin_profile'],
            $data['newsletter_subscribe']
        ]);
    } catch(PDOException $e) {
        error_log("Create entrepreneur failed: " . $e->getMessage());
        return false;
    }
}

// Function to create investor
function createInvestor($data, $pdo) {
    try {
        $sql = "INSERT INTO investors (
            first_name, last_name, email, phone, password_hash,
            investment_focus, investment_range, business_stage, geographic_preference,
            investment_experience, company_name, job_title, how_heard,
            linkedin_profile, website, additional_info
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            $data['first_name'], $data['last_name'], $data['email'],
            $data['phone'], $data['password_hash'], $data['investment_focus'],
            $data['investment_range'], $data['business_stage'], $data['geographic_preference'],
            $data['investment_experience'], $data['company_name'], $data['job_title'],
            $data['how_heard'], $data['linkedin_profile'], $data['website'],
            $data['additional_info']
        ]);
    } catch(PDOException $e) {
        error_log("Create investor failed: " . $e->getMessage());
        return false;
    }
}

// Function to update last login
function updateLastLogin($table, $id, $pdo) {
    try {
        $sql = "UPDATE {$table} SET updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$id]);
    } catch(PDOException $e) {
        error_log("Update last login failed: " . $e->getMessage());
        return false;
    }
}

// Function to create a mock entrepreneur for testing (when database is empty)
function createMockEntrepreneur($email, $pdo) {
    $mockData = [
        'first_name' => 'Test',
        'last_name' => 'Entrepreneur', 
        'email' => $email,
        'phone' => '+1234567890',
        'password_hash' => hashPassword('password'),
        'business_name' => 'Test Business',
        'business_category' => 'technology',
        'business_stage' => 'idea',
        'business_location' => 'Test City',
        'business_description' => 'Test business description',
        'date_of_birth' => '1990-01-01',
        'nationality' => 'Test',
        'support_needed' => 'mentorship',
        'funding_need' => '10k-50k',
        'business_plan' => 'no',
        'how_heard' => 'testing',
        'business_website' => '',
        'linkedin_profile' => '',
        'newsletter_subscribe' => false
    ];
    
    return createEntrepreneur($mockData, $pdo);
}

// Function to create a mock investor for testing (when database is empty)
function createMockInvestor($email, $pdo) {
    $mockData = [
        'first_name' => 'Test',
        'last_name' => 'Investor',
        'email' => $email,
        'phone' => '+1987654321',
        'password_hash' => hashPassword('password'),
        'investment_focus' => 'technology',
        'investment_range' => '10k-50k',
        'business_stage' => 'idea',
        'geographic_preference' => 'local',
        'investment_experience' => '1-5-investments',
        'company_name' => 'Test Investment Co',
        'job_title' => 'Investor',
        'how_heard' => 'testing',
        'linkedin_profile' => '',
        'website' => '',
        'additional_info' => 'Test investor'
    ];
    
    return createInvestor($mockData, $pdo);
}
?>