<?php
session_start();
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $sql = "SELECT id, first_name, last_name, email, status, created_at FROM users WHERE id=$id";
    $res = $conn->query($sql);
    if($res->num_rows > 0){
        $user = $res->fetch_assoc();
        echo json_encode($user);
    } else {
        echo json_encode(['error'=>'User not found']);
    }
}
$conn->close();
?>
