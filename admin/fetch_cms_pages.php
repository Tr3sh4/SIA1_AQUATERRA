<?php
// fetch_cms_pages.php
session_start();
require_once 'db_config.php'; // Include the database connection

// Security Check
if (!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized access.']);
    exit;
}

try {
    // Ensure column names match your database exactly: id, title, content
    $stmt = $pdo->prepare("SELECT id, title, content FROM cms_pages ORDER BY id ASC");
    $stmt->execute();
    
    $results = $stmt->fetchAll();
    $pages = [];
    
    // Format data for JavaScript
    foreach ($results as $row) {
        $key = 'page_' . $row['id']; 
        $pages[$key] = [
            'id' => (int)$row['id'], 
            'title' => htmlspecialchars($row['title']),
            'content' => $row['content'], // Raw content for the textarea
        ];
    }

    header('Content-Type: application/json');
    echo json_encode(['pages' => $pages]);

} catch (\PDOException $e) {
    error_log("DB Error (fetch_cms_pages): " . $e->getMessage());
    http_response_code(500); 
    echo json_encode(['error' => 'Failed to fetch pages: A server error occurred.']);
}
?>