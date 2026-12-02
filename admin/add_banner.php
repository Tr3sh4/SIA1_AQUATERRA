<?php
session_start();
if (!isset($_SESSION['loggedIn']) || $_SESSION['loggedIn'] !== true) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if ($conn->connect_error) {
    die(json_encode(['status'=>'error','message'=>'DB connection failed']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['bannerTitle'] ?? '';
    $url   = $_POST['bannerTargetUrl'] ?? '';

    if (empty($title) || empty($url) || !isset($_FILES['bannerImage'])) {
        echo json_encode(['status'=>'error','message'=>'All fields are required']);
        exit;
    }

    // Handle image upload
    $targetDir = "uploads/banners/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $fileName = time() . "_" . basename($_FILES['bannerImage']['name']);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES['bannerImage']['tmp_name'], $targetFile)) {
        $stmt = $conn->prepare("INSERT INTO banners (title, url, image_path) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $url, $targetFile);
        if ($stmt->execute()) {
            echo json_encode(['status'=>'success','banner'=>['id'=>$stmt->insert_id,'title'=>$title,'url'=>$url,'image_path'=>$targetFile]]);
        } else {
            echo json_encode(['status'=>'error','message'=>'Failed to save banner in DB']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status'=>'error','message'=>'Failed to upload image']);
    }

    $conn->close();
}
?>
