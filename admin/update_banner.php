<?php
// CRITICAL DEBUGGING LINES
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true) {
    http_response_code(401);
    echo json_encode(['status'=>'error','message'=>'Not logged in']);
    exit;
}

$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'DB connection failed: ' . $conn->connect_error]); 
    exit;
}

// Sanitize and validate inputs
$id = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$url = trim($_POST['url'] ?? '');

// This check *should* now pass if the HTML names are fixed.
if (!$id || $title === '' || $url === '') {
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Missing banner ID, title, or URL.', 
                      'debug_info' => [
                          'id' => $id, 
                          'title' => $title, 
                          'url' => $url,
                          'post_keys' => array_keys($_POST)
                      ]
                    ]); 
    exit;
}

$image_path = null;

// --- 1. Handle image upload if exists ---
if (!empty($_FILES['bannerImage']['name']) && $_FILES['bannerImage']['error'] === UPLOAD_ERR_OK) {
    
    $uploadDir = 'uploads/banners/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
             http_response_code(500);
             echo json_encode(['status'=>'error','message'=>'Failed to create upload directory. Check file permissions.']);
             exit;
        }
    }

    $ext = pathinfo($_FILES['bannerImage']['name'], PATHINFO_EXTENSION);
    $fileName = 'banner_' . $id . '_' . time() . '.' . $ext;
    $targetFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['bannerImage']['tmp_name'], $targetFile)) {
        $image_path = $targetFile;

        // Delete the old file
        $old_path_stmt = $conn->prepare("SELECT image_path FROM banners WHERE id = ?");
        $old_path_stmt->bind_param("i", $id);
        $old_path_stmt->execute();
        $result = $old_path_stmt->get_result();
        
        if ($old_banner = $result->fetch_assoc()) {
            if ($old_banner['image_path'] && file_exists($old_banner['image_path'])) {
                if (strpos($old_banner['image_path'], $uploadDir) === 0) { 
                    @unlink($old_banner['image_path']);
                }
            }
        }
        $old_path_stmt->close();

    } else {
        http_response_code(500);
        echo json_encode(['status'=>'error','message'=>'Image upload failed. Check server limits.']);
        exit;
    }
}


// --- 2. Update banner in DB ---
if ($image_path) {
    $stmt = $conn->prepare("UPDATE banners SET title=?, url=?, image_path=? WHERE id=?");
    $stmt->bind_param("sssi", $title, $url, $image_path, $id);
} else {
    $stmt = $conn->prepare("UPDATE banners SET title=?, url=? WHERE id=?");
    $stmt->bind_param("ssi", $title, $url, $id);
}

if ($stmt->execute()) {
    echo json_encode(['status'=>'success', 'image_path'=>$image_path]);
} else {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'Database update failed.', 'debug_error' => $stmt->error]); 
}

$stmt->close();
$conn->close();
?>