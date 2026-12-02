<?php
session_start();
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    // Get current status
    $sql = "SELECT status FROM users WHERE id = $id";
    $res = $conn->query($sql);
    if($res->num_rows > 0){
        $row = $res->fetch_assoc();
        $newStatus = $row['status'] === 'Active' ? 'Suspended' : 'Active';
        // Update status
        $update = $conn->query("UPDATE users SET status='$newStatus' WHERE id=$id");
        if($update){
            echo json_encode(['success'=>true,'status'=>$newStatus]);
        } else {
            echo json_encode(['success'=>false]);
        }
    } else echo json_encode(['success'=>false]);
}
$conn->close();
?>
