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
    $id = $_POST['editBannerId'] ?? '';
    $title = $_POST['editBannerTitle'] ?? '';
    $url = $_POST['editBannerTargetUrl'] ?? '';

    if (empty($id) || empty($title) || empty($url)) {
        echo json_encode(['status'=>'error','message'=>'All fields are required']);
        exit;
    }

    // Check if new image uploaded
    $imagePath = null;
    if (isset($_FILES['editBannerImage']) && $_FILES['editBannerImage']['size'] > 0) {
        $targetDir = "uploads/banners/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        $fileName = time() . "_" . basename($_FILES['editBannerImage']['name']);
        $targetFile = $targetDir . $fileName;
        if (move_uploaded_file($_FILES['editBannerImage']['tmp_name'], $targetFile)) {
            $imagePath = $targetFile;
        } else {
            echo json_encode(['status'=>'error','message'=>'Failed to upload new image']);
            exit;
        }
    }

    if ($imagePath) {
        $stmt = $conn->prepare("UPDATE banners SET title=?, url=?, image_path=? WHERE id=?");
        $stmt->bind_param("sssi", $title, $url, $imagePath, $id);
    } else {
        $stmt = $conn->prepare("UPDATE banners SET title=?, url=? WHERE id=?");
        $stmt->bind_param("ssi", $title, $url, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(['status'=>'success']);
    } else {
        echo json_encode(['status'=>'error','message'=>'Failed to update banner']);
    }

    $stmt->close();
    $conn->close();
}
?>
