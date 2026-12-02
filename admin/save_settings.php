<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if user has admin role
if (($_SESSION['role'] ?? '') !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

require_once 'db_connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $formType = $_POST['form_type'] ?? '';
        
        // Check if settings table exists, create if not
        $stmt = $pdo->query("SHOW TABLES LIKE 'settings'");
        if ($stmt->rowCount() === 0) {
            // Create settings table
            $pdo->exec("
                CREATE TABLE settings (
                    setting_id INT PRIMARY KEY AUTO_INCREMENT,
                    currency VARCHAR(10) DEFAULT 'PHP',
                    timezone VARCHAR(20) DEFAULT 'UTC+8',
                    language VARCHAR(10) DEFAULT 'en',
                    tax_rate DECIMAL(5,2) DEFAULT 12.00,
                    site_name VARCHAR(255) DEFAULT 'Admin Panel',
                    site_email VARCHAR(255),
                    site_phone VARCHAR(50),
                    site_address TEXT,
                    gateway_stripe TINYINT(1) DEFAULT 1,
                    gateway_paypal TINYINT(1) DEFAULT 0,
                    gateway_gcash TINYINT(1) DEFAULT 0,
                    test_mode TINYINT(1) DEFAULT 0,
                    shipping_method VARCHAR(50) DEFAULT 'flat_rate',
                    flat_rate_fee DECIMAL(10,2) DEFAULT 50.00,
                    free_shipping_threshold DECIMAL(10,2) DEFAULT 1000.00,
                    order_confirm TINYINT(1) DEFAULT 1,
                    shipping_updates TINYINT(1) DEFAULT 1,
                    order_delivered TINYINT(1) DEFAULT 0,
                    low_stock_alerts TINYINT(1) DEFAULT 1,
                    user_registration TINYINT(1) DEFAULT 1,
                    new_order_alerts TINYINT(1) DEFAULT 1,
                    enable_2fa TINYINT(1) DEFAULT 0,
                    force_https TINYINT(1) DEFAULT 0,
                    session_timeout TINYINT(1) DEFAULT 0,
                    ip_whitelist TINYINT(1) DEFAULT 0,
                    session_duration INT DEFAULT 30,
                    max_login_attempts INT DEFAULT 5,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
            ");
            
            // Insert default settings
            $pdo->exec("INSERT INTO settings (setting_id) VALUES (1)");
        }
        
        // Check if settings record exists
        $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
        $existingSettings = $stmt->fetch();
        
        $updateFields = [];
        $updateValues = [];
        
        // Process form data based on form type
        switch ($formType) {
            case 'general':
                $fields = ['currency', 'timezone', 'language', 'tax_rate'];
                foreach ($fields as $field) {
                    if (isset($_POST[$field])) {
                        $updateFields[] = "$field = ?";
                        $updateValues[] = $_POST[$field];
                    }
                }
                $message = 'General settings saved successfully!';
                break;
                
            case 'store':
                $fields = ['site_name', 'site_email', 'site_phone', 'site_address'];
                foreach ($fields as $field) {
                    if (isset($_POST[$field])) {
                        $updateFields[] = "$field = ?";
                        $updateValues[] = $_POST[$field];
                    }
                }
                $message = 'Store information saved successfully!';
                break;
                
            case 'payment':
                $fields = ['gateway_stripe', 'gateway_paypal', 'gateway_gcash', 'test_mode'];
                foreach ($fields as $field) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = isset($_POST[$field]) ? 1 : 0;
                }
                $message = 'Payment settings saved successfully!';
                break;
                
            case 'shipping':
                $fields = ['shipping_method', 'flat_rate_fee', 'free_shipping_threshold'];
                foreach ($fields as $field) {
                    if (isset($_POST[$field])) {
                        $updateFields[] = "$field = ?";
                        $updateValues[] = $_POST[$field];
                    }
                }
                $message = 'Shipping settings saved successfully!';
                break;
                
            case 'notification':
                $fields = [
                    'order_confirm', 'shipping_updates', 'order_delivered',
                    'low_stock_alerts', 'user_registration', 'new_order_alerts'
                ];
                foreach ($fields as $field) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = isset($_POST[$field]) ? 1 : 0;
                }
                $message = 'Notification settings saved successfully!';
                break;
                
            case 'security':
                $fields = [
                    'enable_2fa', 'force_https', 'session_timeout', 
                    'ip_whitelist', 'session_duration', 'max_login_attempts'
                ];
                foreach ($fields as $field) {
                    if (in_array($field, ['session_duration', 'max_login_attempts'])) {
                        if (isset($_POST[$field])) {
                            $updateFields[] = "$field = ?";
                            $updateValues[] = (int)$_POST[$field];
                        }
                    } else {
                        $updateFields[] = "$field = ?";
                        $updateValues[] = isset($_POST[$field]) ? 1 : 0;
                    }
                }
                $message = 'Security settings saved successfully!';
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid form type']);
                exit;
        }
        
        if (empty($updateFields)) {
            echo json_encode(['success' => false, 'message' => 'No fields to update']);
            exit;
        }
        
        // Update or insert settings
        if ($existingSettings) {
            $sql = "UPDATE settings SET " . implode(', ', $updateFields) . " WHERE setting_id = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($updateValues);
        } else {
            // Insert new settings record
            $sql = "INSERT INTO settings (setting_id, " . 
                   implode(', ', array_map(function($f) { 
                       return str_replace(' = ?', '', $f); 
                   }, $updateFields)) . 
                   ") VALUES (1, " . 
                   implode(', ', array_fill(0, count($updateFields), '?')) . 
                   ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($updateValues);
        }
        
        // Log the settings change
        $userId = $_SESSION['userId'] ?? 0;
        $logStmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, action, description, created_at) 
            VALUES (?, 'settings_update', ?, NOW())
        ");
        $logStmt->execute([$userId, "Updated $formType settings"]);
        
        echo json_encode([
            'success' => true, 
            'message' => $message
        ]);
        
    } catch(PDOException $e) {
        error_log("Settings Save Error: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to save settings. Please try again.'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>