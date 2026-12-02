<?php
// update_cms_page.php
session_start();
require_once 'db_config.php'; // Include the database connection

// Security Check
if (!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized or invalid request.']);
    exit;
}

// Sanitize and validate inputs
$page_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$content = $_POST['content'] ?? ''; 

if (!$page_id || $content === '') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Missing Page ID or Content.']);
    exit;
}

try {
    // UPDATED SQL: Using 'last_updated' instead of 'updated_at'
    $stmt = $pdo->prepare("UPDATE cms_pages SET content = :content, last_updated = NOW() WHERE id = :id");
    
    $stmt->execute([
        ':content' => $content,
        ':id' => $page_id
    ]);
    
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => 'Page updated successfully.']);

} catch (\PDOException $e) {
    // The debug error is now logged and returned for frontend visibility
    error_log("DB Error (update_cms_page): " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database update failed.',
        'debug_error' => $e->getMessage() // Shows the actual SQL error message
    ]);
}
?>